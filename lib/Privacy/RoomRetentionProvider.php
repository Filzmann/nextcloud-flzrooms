<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Privacy;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;
use OCA\FlzRooms\AppInfo\AppId;
use OCA\FlzRooms\Model\Booking;
use OCA\FlzRooms\Repository\BookingRepository;
use OCA\FlzRooms\Repository\BookingInterventionAuditRepository;
use OCA\FlzRooms\Repository\InterventionNotificationQueueRepository;
use OCA\FlzRooms\Repository\RoomAdminAccessHistoryRepositoryInterface;
use OCA\FlzRooms\Service\RoomRetentionPolicyService;
use OCA\FlzDataProtection\PublicApi\V1\RetentionCandidate;
use OCA\FlzDataProtection\PublicApi\V1\RetentionPolicy;
use OCA\FlzDataProtection\PublicApi\V1\RetentionPreviewPage;
use OCA\FlzDataProtection\PublicApi\V1\RetentionPreviewRequest;
use OCA\FlzDataProtection\PublicApi\V1\RetentionProvider;
use OCA\FlzDataProtection\PublicApi\V1\RetentionProviderDescriptor;

final class RoomRetentionProvider implements RetentionProvider {
    public const POLICY_ID = 'room_booking_review';
    public const ADMIN_HISTORY_POLICY_ID = 'temporary_admin_access_history_review';
    public const INTERVENTION_AUDIT_POLICY_ID = 'secretariat_intervention_audit_12_months';
    public const FAILED_NOTIFICATION_POLICY_ID = 'failed_intervention_notification_30_days';

    public function __construct(
        private BookingRepository $bookings,
        private RoomAdminAccessHistoryRepositoryInterface $adminHistory,
        private RoomRetentionPolicyService $policy,
        private ?BookingInterventionAuditRepository $interventionAudit = null,
        private ?InterventionNotificationQueueRepository $interventionQueue = null,
    ) {}

    public function descriptor(): RetentionProviderDescriptor {
        return new RetentionProviderDescriptor(AppId::VALUE, 'Filzmann Rooms', '1.0', 200);
    }

    public function policies(): array {
        $policy = $this->policy->policy();
        $version = '1.' . $policy['revision'];
        $policies = [
            new RetentionPolicy(
                self::POLICY_ID,
                'Raumbuchungen',
                'Administrative Prüfung beendeter Raumbuchungen nach der app-eigenen Vorschaufrist',
                'COMPLETED_AT',
                $policy['durationPeriod'],
                'REVIEW',
                $version,
            ),
            new RetentionPolicy(
                self::ADMIN_HISTORY_POLICY_ID,
                'Adminfreigabehistorie',
                'Prüfung beendeter app-lokaler Adminfreigaben',
                'COMPLETED_AT',
                $policy['adminHistoryDurationPeriod'],
                'REVIEW',
                $version,
            ),
        ];
        if ($this->interventionAudit !== null && $this->interventionQueue !== null) {
            $policies[] = new RetentionPolicy(
                self::INTERVENTION_AUDIT_POLICY_ID,
                'Audit begründeter organisatorischer Fremdeingriffe',
                'Vollständige Löschung nach der aktuellen app-lokalen Auditfrist',
                'CREATED_AT',
                $policy['interventionAuditDurationPeriod'],
                'REVIEW',
                $version,
            );
            $policies[] = new RetentionPolicy(
                self::FAILED_NOTIFICATION_POLICY_ID,
                'Dauerhaft fehlgeschlagene Eingriffsbenachrichtigungen',
                'Vollständige Löschung nach der aktuellen Fehlerfrist',
                'COMPLETED_AT',
                $policy['failedNotificationDurationPeriod'],
                'REVIEW',
                $version,
            );
        }
        return $policies;
    }

    public function isEnabled(): bool { return $this->interventionAudit !== null || $this->policy->policy()['enabled']; }

    public function preview(RetentionPreviewRequest $request): RetentionPreviewPage {
        $policy = $this->policy->policy();
        if ($request->policyId() === self::INTERVENTION_AUDIT_POLICY_ID && $this->interventionAudit !== null) {
            return $this->previewInterventionAudit($request);
        }
        if ($request->policyId() === self::FAILED_NOTIFICATION_POLICY_ID && $this->interventionQueue !== null) {
            return $this->previewFailedNotifications($request);
        }
        if (!$policy['enabled']) return new RetentionPreviewPage('not_applicable');
        if ($request->policyId() === self::ADMIN_HISTORY_POLICY_ID) {
            return $this->previewAdminHistory($request, $policy['adminHistoryDurationPeriod']);
        }
        if ($request->policyId() !== self::POLICY_ID) return new RetentionPreviewPage('not_applicable');
        $offset = $this->offset($request->cursor());
        $cutoff = (new DateTimeImmutable($request->evaluatedAt()))->sub(new DateInterval($policy['durationPeriod']));
        $rows = $this->bookings->findEndedBefore($cutoff, $request->limit() + 1, $offset);
        $hasMore = count($rows) > $request->limit();
        if ($hasMore) array_pop($rows);
        $candidates = array_map(
            static fn(Booking $booking): RetentionCandidate => new RetentionCandidate(
                self::POLICY_ID,
                'booking:' . $booking->id(),
                $booking->endsAt()->format(DATE_ATOM),
                'REVIEW',
                sprintf('Buchung endete vor dem administrativ konfigurierten REVIEW-Stichtag (%s).', $policy['durationPeriod']),
            ),
            $rows,
        );
        return new RetentionPreviewPage($hasMore ? 'partial' : 'complete', $candidates, [], $hasMore ? (string)($offset + $request->limit()) : null);
    }

    private function previewInterventionAudit(RetentionPreviewRequest $request): RetentionPreviewPage {
        $offset = $this->offset($request->cursor());
        $cutoff = (new DateTimeImmutable($request->evaluatedAt()))->sub(new DateInterval($this->policy->policy()['interventionAuditDurationPeriod']));
        $rows = $this->interventionAudit->olderThan($cutoff, $request->limit() + 1, $offset);
        $hasMore = count($rows) > $request->limit();
        if ($hasMore) array_pop($rows);
        $candidates = array_map(static fn(array $entry): RetentionCandidate => new RetentionCandidate(
            self::INTERVENTION_AUDIT_POLICY_ID,
            'intervention-audit:' . $entry['id'],
            $entry['occurredAt']->format(DATE_ATOM),
            'REVIEW',
            'Auditnachweis liegt außerhalb der aktuellen konfigurierten Frist.',
        ), $rows);
        return new RetentionPreviewPage($hasMore ? 'partial' : 'complete', $candidates, [], $hasMore ? (string)($offset + $request->limit()) : null);
    }

    private function previewFailedNotifications(RetentionPreviewRequest $request): RetentionPreviewPage {
        $offset = $this->offset($request->cursor());
        $cutoff = (new DateTimeImmutable($request->evaluatedAt()))->sub(new DateInterval($this->policy->policy()['failedNotificationDurationPeriod']));
        $rows = $this->interventionQueue->permanentlyFailedBefore($cutoff, $request->limit() + 1, $offset);
        $hasMore = count($rows) > $request->limit();
        if ($hasMore) array_pop($rows);
        $candidates = array_map(static fn(array $entry): RetentionCandidate => new RetentionCandidate(
            self::FAILED_NOTIFICATION_POLICY_ID,
            'intervention-notification:' . $entry['id'],
            $entry['failedAt']->format(DATE_ATOM),
            'REVIEW',
            'Minimaler Fehlernachweis liegt außerhalb der aktuellen konfigurierten Frist.',
        ), $rows);
        return new RetentionPreviewPage($hasMore ? 'partial' : 'complete', $candidates, [], $hasMore ? (string)($offset + $request->limit()) : null);
    }

    private function previewAdminHistory(RetentionPreviewRequest $request, string $durationPeriod): RetentionPreviewPage {
        $offset = $this->offset($request->cursor());
        $cutoff = (new DateTimeImmutable($request->evaluatedAt()))->sub(new DateInterval($durationPeriod));
        $rows = $this->adminHistory->endedBefore($cutoff, $request->limit() + 1, $offset);
        $hasMore = count($rows) > $request->limit();
        if ($hasMore) array_pop($rows);
        $candidates = array_map(
            static function (array $grant): RetentionCandidate {
                $actualEnd = $grant['revokedAt'] !== null && $grant['revokedAt'] < $grant['endsAt']
                    ? $grant['revokedAt']
                    : $grant['endsAt'];
                return new RetentionCandidate(
                    self::ADMIN_HISTORY_POLICY_ID,
                    'admin-grant:' . $grant['id'],
                    $actualEnd->format(DATE_ATOM),
                    'REVIEW',
                    'Adminfreigabe endete vor dem konfigurierten REVIEW-Stichtag.',
                );
            },
            $rows,
        );
        return new RetentionPreviewPage($hasMore ? 'partial' : 'complete', $candidates, [], $hasMore ? (string)($offset + $request->limit()) : null);
    }

    private function offset(?string $cursor): int {
        if ($cursor === null) return 0;
        if (!preg_match('/^(?:0|[1-9][0-9]{0,8})$/', $cursor)) throw new InvalidArgumentException('Ungültiger Raum-Retention-Cursor.');
        return (int)$cursor;
    }
}
