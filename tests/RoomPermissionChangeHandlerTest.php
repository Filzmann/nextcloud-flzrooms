<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $appId, string $key, string $default = ''): string;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function isInGroup(string $uid, string $gid): bool;
            public function getUserGroupIds($user): array;
        }
    }
    if (!interface_exists(IUser::class)) {
        interface IUser { public function getUID(): string; }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager { public function get(string $uid): ?IUser; }
    }
    if (!interface_exists(IUserSession::class)) {
        interface IUserSession { public function getUser(): ?IUser; }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface { public function warning(string $message, array $context = []): void; }
    }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
    }
    if (!interface_exists(IEventListener::class)) {
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    if (!interface_exists(PermissionChangeHandler::class)) {
        interface PermissionChangeHandler {
            public function descriptor(): PermissionChangeHandlerDescriptor;
            public function supports(string $objectType, string $object, string $appId): bool;
            public function grant(string $object, string $appId, string $group): array;
            public function revoke(string $object, string $appId, string $group): array;
        }
    }
    if (!interface_exists(DetailedPermissionChangeHandler::class)) {
        interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
            public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
            public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
            public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        }
    }
    if (!class_exists(PermissionChangeHandlerDescriptor::class)) {
        final class PermissionChangeHandlerDescriptor {
            public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
            public function appId(): string { return $this->appId; }
            public function contractVersion(): string { return $this->contractVersion; }
            public function capabilities(): array { return $this->capabilities; }
        }
    }
    if (!class_exists(RegisterPermissionChangeHandlersEvent::class)) {
        final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
            public array $registered = [];
            public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
        }
    }
}

namespace {
    require_once dirname(__FILE__) . '/bootstrap.php';

    final class RchCatalog extends \OCA\FlzRooms\Service\OrganizationRoleCatalogService {
        public function __construct(private array $catalogData) {}
        public function catalog(): array { return $this->catalogData; }
    }

    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCA\FlzRooms\Permission\RoomPermissionChangeHandler;
    use OCA\FlzRooms\Permission\RoomPermissionChangeHandlerListener;
    use OCA\FlzRooms\Service\RoomPermissionPolicyService;
    use OCP\EventDispatcher\Event;
    use OCP\IAppConfig;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;
    use OCP\IUserSession;
    use Psr\Log\LoggerInterface;

    final class RchAppConfig implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string {
            return $this->values[$appId . '/' . $key] ?? $default;
        }
        public function setValueString(string $appId, string $key, string $value): void {
            $this->values[$appId . '/' . $key] = $value;
        }
    }
    final class RchGroups implements IGroupManager {
        public function isInGroup(string $uid, string $gid): bool { return false; }
        public function getUserGroupIds($user): array { return []; }
    }
    final class RchUser implements IUser {
        public function __construct(private string $uid) {}
        public function getUID(): string { return $this->uid; }
    }
    final class RchUsers implements IUserManager {
        public function get(string $uid): ?IUser { return new RchUser($uid); }
    }
    final class RchSession implements IUserSession {
        public function getUser(): ?IUser { return null; }
    }
    final class RchLogger implements LoggerInterface {
        public function warning(string $message, array $context = []): void {}
    }

    $catalog = [
        'status' => 'VALID',
        'message' => null,
        'roles' => [
            ['roleKey' => 'secretariat', 'groupId' => 'flz-Sekretariat', 'label' => 'Sekretariat'],
            ['roleKey' => 'bl', 'groupId' => 'flz-BL', 'label' => 'Büroleitung'],
            ['roleKey' => 'pdl', 'groupId' => 'flz-PDL', 'label' => 'PDL'],
        ],
    ];
    $config = new RchAppConfig();
    $service = new RoomPermissionPolicyService(
        $config,
        new RchGroups(),
        new RchUsers(),
        new RchSession(),
        new RchCatalog($catalog),
        new RchLogger(),
    );
    $handler = new RoomPermissionChangeHandler($service);

    $fail = static function (string $message): never {
        throw new RuntimeException($message);
    };
    $assertTrue = static function (bool $cond, string $message) use ($fail): void {
        if (!$cond) $fail($message);
    };
    $assertSame = static function ($expected, $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' | erwartet: ' . var_export($expected, true) . ', erhalten: ' . var_export($actual, true));
    };

    // Descriptor + Supports
    $assertSame('flzrooms', $handler->descriptor()->appId(), 'Descriptor-App-ID');
    $assertSame(['right-change'], $handler->descriptor()->capabilities(), 'Descriptor-Capability');
    $assertTrue($handler->supports('Buchung', 'Eigene Buchung', 'flzrooms'), 'supports eigene App');
    $assertTrue(!$handler->supports('Buchung', 'Eigene Buchung', 'brstunden'), 'supports fremde App abgelehnt');
    $assertTrue($handler->supportsDetailed('Buchung', 'Eigene Buchung', 'booking.write-own', 'flzrooms'), 'supportsDetailed buchbares Recht');
    $assertTrue(!$handler->supportsDetailed('Berechtigung', 'Rechtezuordnung', 'permission.assignments.manage', 'flzrooms'), 'DPO-Zeile bleibt read-only');
    $assertTrue(!$handler->supportsDetailed('Buchung', 'Eigene Buchung', 'unbekannt', 'flzrooms'), 'unbekanntes Recht abgelehnt');

    // Base grant/revoke ohne Permission-Key -> DomainException
    foreach (['grant', 'revoke'] as $method) {
        try {
            $handler->{$method}('Eigene Buchung', 'flzrooms', 'flz-BL');
            $fail('Base ' . $method . ' muss DomainException werfen');
        } catch (DomainException $e) {
            $assertTrue(true, '');
        }
    }

    // Default: booking.write-own gilt für alle Rollen (*)
    $assertSame(['flz-Sekretariat', 'flz-BL', 'flz-PDL'], $service->groupIdsFor('booking.write-own'), 'Default write-own');

    // Revoke: flz-BL entfernt -> native Liste ohne bl
    $result = $handler->revokeDetailed('Buchung', 'Eigene Buchung', 'booking.write-own', 'flzrooms', 'flz-BL');
    $assertSame(['flz-Sekretariat', 'flz-BL', 'flz-PDL'], $result['before'], 'revoke before');
    $assertSame(['flz-Sekretariat', 'flz-PDL'], $result['after'], 'revoke after');
    $assertSame(['flz-Sekretariat', 'flz-PDL'], $service->groupIdsFor('booking.write-own'), 'revoke persistiert nativ');
    $stored = json_decode($config->values['flzrooms/permission_role_assignments_v1'], true);
    $assertSame(['secretariat', 'pdl'], $stored['booking.write-own'], 'revoke schreibt Rollenliste ohne bl');

    // Grant: flz-BL wieder hinein
    $result = $handler->grantDetailed('Buchung', 'Eigene Buchung', 'booking.write-own', 'flzrooms', 'flz-BL');
    $assertSame(['flz-Sekretariat', 'flz-PDL'], $result['before'], 'grant before');
    $assertSame(['flz-Sekretariat', 'flz-BL', 'flz-PDL'], $result['after'], 'grant after');
    $assertSame(['flz-Sekretariat', 'flz-BL', 'flz-PDL'], $service->groupIdsFor('booking.write-own'), 'grant persistiert nativ');

    // Idempotenz: erneutes Grant ändert nichts
    $result = $handler->grantDetailed('Buchung', 'Eigene Buchung', 'booking.write-own', 'flzrooms', 'flz-BL');
    $assertSame($result['before'], $result['after'], 'grant idempotent');

    // Anderes Recht bleibt unberührt
    $assertSame(['flz-Sekretariat'], $service->groupIdsFor('room.manage'), 'room.manage default unberührt');

    // Unbekannte Gruppe -> InvalidArgumentException, keine Änderung
    $beforeStore = $config->values['flzrooms/permission_role_assignments_v1'];
    try {
        $handler->grantDetailed('Raum', 'Raumliste', 'room.manage', 'flzrooms', 'Unbekannte-Gruppe');
        $fail('Unbekannte Gruppe muss InvalidArgumentException werfen');
    } catch (InvalidArgumentException $e) {
        $assertTrue(true, '');
    }
    $assertSame($beforeStore, $config->values['flzrooms/permission_role_assignments_v1'], 'Fehlerfall schreibt nicht');

    // Unbekanntes Recht -> InvalidArgumentException
    try {
        $handler->grantDetailed('Buchung', 'Alle Buchungen', 'booking.manage-all', 'flzrooms', 'flz-BL');
        $fail('Nicht buchbares Recht muss InvalidArgumentException werfen');
    } catch (InvalidArgumentException $e) {
        $assertTrue(true, '');
    }

    // Listener registriert den Handler am Event
    $event = new RegisterPermissionChangeHandlersEvent();
    $listener = new RoomPermissionChangeHandlerListener($handler);
    $assertTrue($listener instanceof \OCP\EventDispatcher\IEventListener, 'Listener erfüllt Eventvertrag');
    $listener->handle(new Event());
    $assertSame([], $event->registered, 'fremde Events werden ignoriert');
    $listener->handle($event);
    $assertSame($handler, $event->registered['flzrooms'] ?? null, 'Handler wird am right-change-Event registriert');

    echo "Room permission change handler tests passed\n";
}
