<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Controller;

use OCA\FlzRooms\AppInfo\Application;
use OCA\FlzRooms\Service\RoomAccessService;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\IURLGenerator;

final class PageController extends Controller
{
    public function __construct(
        IRequest $request,
        private TemporaryAdminAccessManager $adminAccess,
        private RoomAccessService $access,
        private IURLGenerator $url,
    )
    {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse|JSONResponse
    {
        $canViewRoomPlan = $this->access->canView();
        // Das Warn-Overlay darf nur gerendert werden, wenn die Privacy-App
        // flz_data_protection mit bestätigter Datenschutzrolle verfügbar ist.
        $dpActive = false;
        try {
            $caps = \OCP\Server::get('\\OC\\CapabilitiesManager')->getCapabilities();
            $dp = $caps['flz_data_protection'] ?? null;
            $dpActive = is_array($dp) && ($dp['available'] ?? false) === true && ($dp['dpo_configured'] ?? false) === true;
        } catch (\Throwable $e) { $dpActive = false; }
        $showMissingAdminGrant = $dpActive && $this->adminAccess->currentAdminNeedsGrant();
        if (!$canViewRoomPlan && !$showMissingAdminGrant)
        {
            return new JSONResponse(['message' => 'Keine Berechtigung.'], Http::STATUS_FORBIDDEN);
        }
        $adminAccessUrl = null;
        if ($showMissingAdminGrant && $this->adminAccess->canManageGrants())
        {
            $adminAccessUrl = $this->url->linkToRoute(
                'settings.AdminSettings.index',
                ['section' => Application::APP_ID],
            ) . '#flz-room-open-admin-access';
        }

        return new TemplateResponse(Application::APP_ID, 'index', [
            'canViewRoomPlan' => $canViewRoomPlan,
            'showMissingAdminGrant' => $showMissingAdminGrant,
            'adminAccessUrl' => $adminAccessUrl,
        ]);
    }
}
