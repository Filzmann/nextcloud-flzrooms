<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Service;

use OCA\FlzRooms\AppInfo\Application;
use OCA\FlzRooms\Model\Booking;
use OCA\FlzDataProtection\PublicApi\V1\ScopeAuthorizationQueryEvent;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;
use Throwable;

/** Server-side guard for the future, separately audited foreign-booking workflow. */
final class SecretariatForeignBookingInterventionGuard {
    public function __construct(
        private IUserSession $session,
        private RoomPermissionPolicyService $permissions,
        private IEventDispatcher $events,
        private LoggerInterface $logger,
    ) {
    }

    public function allows(Booking $booking): bool {
        return $this->allowsOperation($booking, 'write');
    }

    public function allowsOperation(Booking $booking, string $operation): bool {
        return $this->authorizedActorUid($booking, $operation) !== null;
    }

    public function authorizedActorUid(Booking $booking, string $operation = 'write'): ?string {
        $uid = $this->session->getUser()?->getUID() ?? '';
        if ($uid === '' || hash_equals($booking->userUid(), $uid)) {
            return null;
        }
        $permission = $operation === 'delete'
            ? RoomPermissionPolicyService::BOOKING_INTERVENE_FOREIGN_DELETE
            : RoomPermissionPolicyService::BOOKING_INTERVENE_FOREIGN_WRITE;
        try {
            if (!$this->permissions->isGranted($uid, $permission)
                || !class_exists(ScopeAuthorizationQueryEvent::class)) {
                return null;
            }

            $scope = ScopeAuthorizationQueryEvent::FLZROOMS_SECRETARIAT_FOREIGN_BOOKING_INTERVENTION;
            $contractVersion = ScopeAuthorizationQueryEvent::CONTRACT_VERSION;

            $event = new ScopeAuthorizationQueryEvent(
                Application::APP_ID,
                $scope,
                $contractVersion,
            );
            $this->events->dispatchTyped($event);
            return $event->isAuthorized() ? $uid : null;
        } catch (Throwable $error) {
            $this->logger->warning('Risikoscope für einen Sekretariatseingriff konnte nicht geprüft werden.', [
                'scope' => 'flzrooms-secretariat-foreign-booking-intervention',
                'exception' => $error,
            ]);
            return null;
        }
    }
}
