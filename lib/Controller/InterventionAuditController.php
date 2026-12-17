<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Controller;

use DateTimeInterface;
use OCA\FlzRooms\AppInfo\AppId;
use OCA\FlzRooms\Repository\BookingInterventionAuditRepository;
use OCA\FlzRooms\Service\RoomPermissionPolicyService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IL10N;

/** Read-only DPO audit projection; customer-local BR review stays outside app role mapping. */
final class InterventionAuditController extends Controller {
    public function __construct(
        IRequest $request,
        private RoomPermissionPolicyService $privacyRole,
        private BookingInterventionAuditRepository $audit,
        private ?IL10N $l10n = null
    ) {
        parent::__construct(AppId::VALUE, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(int $limit = 50, int $offset = 0): JSONResponse {
        if (!$this->privacyRole->canConfigure()) {
            return new JSONResponse(['message' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
        }
        if ($limit < 1 || $limit > 200 || $offset < 0) {
            return new JSONResponse(['message' => $this->t('Die Paginierung ist ungültig.')], Http::STATUS_BAD_REQUEST);
        }
        $entries = array_map(static function (array $entry): array {
            foreach ($entry as $key => $value) {
                if ($value instanceof DateTimeInterface) $entry[$key] = $value->format(DATE_ATOM);
            }
            return $entry;
        }, $this->audit->recent($limit, $offset));
        return new JSONResponse(['entries' => $entries, 'offset' => $offset, 'limit' => $limit]);
    }
}
