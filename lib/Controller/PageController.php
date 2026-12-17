<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Controller;

use OCA\FlzRooms\AppInfo\Application;
use OCA\FlzRooms\Service\RoomAccessService;
use OCA\FlzRooms\Service\RoomPermissionPolicyService;
use OCA\FlzRooms\Service\RoomRetentionPolicyService;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;

final class PageController extends Controller {
    public function __construct(
        IRequest $request,
        private TemporaryAdminAccessManager $adminAccess,
        private RoomRetentionPolicyService $retentionPolicy,
        private RoomAccessService $access,
        private RoomPermissionPolicyService $permissions,
    ) { parent::__construct(Application::APP_ID,$request); }
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse|JSONResponse {
        $canViewRoomPlan = $this->access->canView();
        $canManageAdminAccess = $this->adminAccess->canManageGrants();
        // Das Warn-Overlay darf nur gerendert werden, wenn die Privacy-App
        // flz_data_protection mit bestätigter Datenschutzrolle verfügbar ist.
        $dpActive = false;
        try {
            $caps = \OCP\Server::get('\\OC\\CapabilitiesManager')->getCapabilities();
            $dp = $caps['flz_data_protection'] ?? null;
            $dpActive = is_array($dp) && ($dp['available'] ?? false) === true && ($dp['dpo_configured'] ?? false) === true;
        } catch (\Throwable $e) { $dpActive = false; }
        $showMissingAdminGrant = $dpActive && $this->adminAccess->currentAdminNeedsGrant();
        $canConfigureRetention = $this->retentionPolicy->canConfigure();
        $canConfigurePermissions = $this->permissions->canConfigure();
        $canManageRooms = $this->access->canManageRooms();
        if (!$canViewRoomPlan && !$canManageRooms && !$canManageAdminAccess && !$showMissingAdminGrant && !$canConfigureRetention && !$canConfigurePermissions) {
            return new JSONResponse(['message' => 'Keine Berechtigung.'], Http::STATUS_FORBIDDEN);
        }
        return new TemplateResponse(Application::APP_ID, 'index', [
            'canViewRoomPlan' => $canViewRoomPlan,
            'canManageRooms' => $canManageRooms,
            'canManageAdminAccess' => $canManageAdminAccess,
            'showMissingAdminGrant' => $showMissingAdminGrant,
            'showAdminAccessLink' => $canManageAdminAccess && $showMissingAdminGrant,
            'canConfigureRetention' => $canConfigureRetention,
            'canConfigurePermissions' => $canConfigurePermissions,
        ]);
    }
}
