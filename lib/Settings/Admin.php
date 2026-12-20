<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Settings;

use OCA\FlzRooms\AppInfo\Application;
use OCA\FlzRooms\Service\RoomAccessService;
use OCA\FlzRooms\Service\RoomDemoPackService;
use OCA\FlzRooms\Service\RoomPermissionPolicyService;
use OCA\FlzRooms\Service\RoomRetentionPolicyService;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IGroupManager;
use OCP\Settings\ISettings;

final class Admin implements ISettings
{
    public function __construct(
        private RoomAccessService $access,
        private IGroupManager $groups,
        private RoomPermissionPolicyService $permissions,
        private RoomRetentionPolicyService $retention,
        private TemporaryAdminAccessManager $adminAccess,
        private RoomDemoPackService $demoPack,
    )
    {
    }

    public function getForm(): TemplateResponse
    {
        $uid = $this->access->currentUid();
        if ($uid === '' || !$this->groups->isAdmin($uid))
        {
            return new TemplateResponse(Application::APP_ID, 'admin');
        }

        return new TemplateResponse(Application::APP_ID, 'admin', [
            'isNativeAdmin' => true,
            'canConfigurePermissions' => $this->permissions->canConfigure(),
            'canConfigureRetention' => $this->retention->canConfigure(),
            'canManageAdminAccess' => $this->adminAccess->canManageGrants(),
            'demoContentActive' => $this->demoPack->isActive(),
        ]);
    }

    public function getSection(): string
    {
        return Application::APP_ID;
    }

    public function getPriority(): int
    {
        return 30;
    }
}
