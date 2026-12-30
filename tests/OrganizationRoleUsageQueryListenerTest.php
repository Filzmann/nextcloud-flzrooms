<?php

declare(strict_types=1);

namespace OCP\EventDispatcher { class Event { public function __construct() {} } interface IEventListener { public function handle(Event $event): void; } }
namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): bool;
    }
    interface IUser { public function getUID(): string; }
    interface IUserManager { public function get(string $uid): ?IUser; }
    interface IUserSession { public function getUser(): ?IUser; }
    interface IGroupManager {
        public function isInGroup(string $uid, string $gid): bool;
        public function getUserGroupIds(IUser $user): array;
    }
}
namespace Psr\Log {
    interface LoggerInterface { public function warning(string $message, array $context = []): void; }
}

namespace {
    use OCA\FlzRooms\Listener\OrganizationRoleUsageQueryListener;
    use OCA\FlzRooms\Service\OrganizationRoleCatalogService;
    use OCA\FlzRooms\Service\RoomPermissionPolicyService;
    use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
    use OCP\EventDispatcher\Event;

    final class RoleUsageCatalogFake extends OrganizationRoleCatalogService {
        public array $payload = ['status' => 'VALID', 'message' => null, 'roles' => []];
        public function __construct() {}
        public function catalog(): array { return $this->payload; }
    }

    $makeService = static function (OCP\IAppConfig $config, RoleUsageCatalogFake $catalog): RoomPermissionPolicyService {
        $users = new class implements OCP\IUserManager {
            public function get(string $uid): ?OCP\IUser { return null; }
        };
        $session = new class implements OCP\IUserSession {
            public function getUser(): ?OCP\IUser { return null; }
        };
        $groups = new class implements OCP\IGroupManager {
            public function isInGroup(string $uid, string $gid): bool { return false; }
            public function getUserGroupIds(OCP\IUser $user): array { return []; }
        };
        $logger = new class implements Psr\Log\LoggerInterface {
            public function warning(string $message, array $context = []): void {}
        };
        return new RoomPermissionPolicyService($config, $groups, $users, $session, $catalog, $logger);
    };
    $config = new class implements OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): bool { $this->values[$key] = $value; return true; }
    };
    $catalog = new RoleUsageCatalogFake();
    $catalog->payload['roles'] = [
        ['roleKey' => 'pfk', 'groupId' => 'flz-PFK', 'label' => 'Pflegefachkraft'],
        ['roleKey' => 'secretariat', 'groupId' => 'flz-Sekretariat', 'label' => 'Sekretariat'],
        ['roleKey' => 'bl', 'groupId' => 'flz-BL', 'label' => 'Büroleitung'],
    ];

    // Ohne gespeicherte Zuordnung: Default-Zuordnungen (bei '*' alle verfügbaren Rollen).
    $listener = new OrganizationRoleUsageQueryListener($makeService($config, $catalog));
    $event = new OrganizationRoleUsageQueryEvent();
    $listener->handle($event);
    $used = $event->usedRoleKeys();
    if (array_keys($used) !== ['bl', 'pfk', 'secretariat'] || $used['pfk'] !== ['flzrooms']) {
        throw new RuntimeException('Default-Rollenschlüssel (alle verfügbaren Rollen) müssen unter flzrooms gemeldet werden: ' . json_encode($used));
    }

    // Gespeicherte Zuordnung: nur die persistierten Schlüssel werden gemeldet.
    $config->values['permission_role_assignments_v1'] = json_encode([
        'room.read' => ['bl'],
        'booking.write-own' => ['bl'],
        'booking.delete-own' => ['bl'],
        'booking.title.read' => ['bl'],
        'booking.intervene-foreign.write' => ['secretariat'],
        'booking.intervene-foreign.delete' => ['secretariat'],
        'room.manage' => ['secretariat'],
    ], JSON_THROW_ON_ERROR);
    $listener = new OrganizationRoleUsageQueryListener($makeService($config, $catalog));
    $event = new OrganizationRoleUsageQueryEvent();
    $listener->handle($event);
    $used = $event->usedRoleKeys();
    if (array_keys($used) !== ['bl', 'secretariat'] || $used['bl'] !== ['flzrooms']) {
        throw new RuntimeException('Nur die persistierten Rollenschlüssel dürfen gemeldet werden: ' . json_encode($used));
    }

    // Fremd-Events dürfen ignoriert werden.
    $listener->handle(new Event());

    echo "FLZ Raum role-usage listener test passed\n";
}
