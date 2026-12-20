<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $app, string $key, string $default = ''): string;
            public function setValueString(string $app, string $key, string $value): void;
            public function deleteKey(string $app, string $key): void;
            public function getValueBool(string $app, string $key, bool $default = false): bool;
            public function setValueBool(string $app, string $key, bool $value): void;
        }
    }
    if (!interface_exists(IUser::class)) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function canChangePassword(): bool;
            public function canChangeDisplayName(): bool;
            public function setPassword(string $password): bool;
            public function setDisplayName(string $displayName): void;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
        }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {
            public function getGID(): string;
            public function canAddUser(): bool;
            public function canRemoveUser(): bool;
            public function addUser(IUser $user): void;
            public function removeUser(IUser $user): void;
            public function inGroup(IUser $user): bool;
            public function getUsers(): array;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
            public function createGroup(string $gid): ?IGroup;
        }
    }
}

namespace OCA\FlzRooms\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'flzrooms'; }
    }
}

namespace OCA\FlzRooms\Service {
    if (!class_exists(RoomService::class, false)) {
        class RoomService {
            /** @var array<int, array{name:string,id:int}> */
            public array $rooms = [];
            /** @var list<int> */
            public array $deleted = [];
            public function all(): array { return array_map(static fn(array $r) => new class($r) {
                public function __construct(private array $r) {}
                public function name(): string { return $this->r['name']; }
                public function id(): int { return $this->r['id']; }
            }, $this->rooms); }
            public function save(?int $id, string $name, string $description, int $sortOrder): int {
                $id ??= count($this->rooms) + 1;
                $this->rooms[$id] = ['name' => $name, 'id' => $id];
                return $id;
            }
            public function delete(int $id): void { $this->deleted[] = $id; unset($this->rooms[$id]); }
        }
    }
    if (!class_exists(BookingService::class, false)) {
        class BookingService {
            /** @var list<array{roomId:int,start:string,end:string,purpose:string,title:string,actor:string}> */
            public array $created = [];
            public function create(int $roomId, string $start, string $end, string $purpose, string $title, string $actorUid): int {
                $this->created[] = ['roomId' => $roomId, 'start' => $start, 'end' => $end, 'purpose' => $purpose, 'title' => $title, 'actor' => $actorUid];
                return count($this->created);
            }
        }
    }
    if (!class_exists(OrganizationCalendarContextService::class, false)) {
        class OrganizationCalendarContextService {
            public function timezone(): \DateTimeZone { return new \DateTimeZone('Europe/Berlin'); }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzRooms\Service\BookingService;
    use OCA\FlzRooms\Service\OrganizationCalendarContextService;
    use OCA\FlzRooms\Service\RoomDemoPackService;
    use OCA\FlzRooms\Service\RoomService;
    use OCA\FlzRooms\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\FlzRooms\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;

    final class FakeAppConfig implements IAppConfig {
        /** @var array<string, array<string, mixed>> */
        public array $values = [];
        public function getValueString(string $app, string $key, string $default = ''): string {
            return (string)($this->values[$app][$key] ?? $default);
        }
        public function setValueString(string $app, string $key, string $value): void {
            $this->values[$app][$key] = $value;
        }
        public function deleteKey(string $app, string $key): void {
            unset($this->values[$app][$key]);
        }
        public function getValueBool(string $app, string $key, bool $default = false): bool {
            return (bool)($this->values[$app][$key] ?? $default);
        }
        public function setValueBool(string $app, string $key, bool $value): void {
            $this->values[$app][$key] = $value;
        }
    }

    final class FakeUser implements IUser {
        public bool $deleted = false;
        public function __construct(public string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return true; }
        public function setDisplayName(string $displayName): void {}
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeUserManager implements IUserManager {
        /** @var array<string, FakeUser> */
        public array $users = [];
        public function get(string $userId): ?IUser {
            $user = $this->users[$userId] ?? null;
            return $user === null || $user->deleted ? null : $user;
        }
        public function createUser(string $uid, string $password): ?IUser {
            $user = new FakeUser($uid);
            $this->users[$uid] = $user;
            return $user;
        }
    }

    final class FakeGroup implements IGroup {
        /** @var array<string, IUser> */
        public array $members = [];
        public bool $deleted = false;
        public function __construct(public string $gid) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void { $this->members[$user->getUID()] = $user; }
        public function removeUser(IUser $user): void { unset($this->members[$user->getUID()]); }
        public function inGroup(IUser $user): bool { return isset($this->members[$user->getUID()]); }
        public function getUsers(): array { return array_values($this->members); }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeGroupManager implements IGroupManager {
        /** @var array<string, FakeGroup> */
        public array $groups = [];
        public function get(string $gid): ?IGroup {
            $group = $this->groups[$gid] ?? null;
            return $group === null || $group->deleted ? null : $group;
        }
        public function createGroup(string $gid): ?IGroup {
            $group = new FakeGroup($gid);
            $this->groups[$gid] = $group;
            return $group;
        }
    }

    $config = new FakeAppConfig();
    $users = new FakeUserManager();
    $groups = new FakeGroupManager();
    // Fremde Daten, die der Demo-Pack niemals anrühren darf.
    $foreignUser = $users->createUser('real-user', 'secret');
    $foreignGroup = $groups->createGroup('fremde-gruppe');
    $foreignGroup->addUser($foreignUser);

    $rooms = new RoomService();
    $bookings = new BookingService();
    $pack = new RoomDemoPackService(
        new DemoAccountProvisioningService($users, $groups, $config),
        $rooms,
        $bookings,
        new OrganizationCalendarContextService(),
        $config,
    );

    if (!$pack instanceof DemoContentPackInterface) {
        throw new RuntimeException('RoomDemoPackService muss den gemeinsamen Demo-Content-Vertrag V1 implementieren.');
    }
    if ($pack->packId() !== 'flzrooms-demo') {
        throw new RuntimeException('Die Pack-ID muss stabil "flzrooms-demo" sein.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Ohne Installation darf der Demo-Content nicht aktiv gemeldet werden.');
    }

    $pack->setActive(true);
    if (!$pack->isActive() || $config->getValueBool('flzrooms', 'demo_content_active', false) !== true) {
        throw new RuntimeException('setActive(true) muss den app-eigenen AppConfig-Status setzen.');
    }
    $pack->setActive(false);
    if ($pack->isActive()) {
        throw new RuntimeException('setActive(false) muss den app-eigenen AppConfig-Status zuruecksetzen.');
    }

    $installed = $pack->install();
    if (($installed['rooms'] ?? 0) !== 3 || ($installed['createdBookings'] ?? 0) !== 3) {
        throw new RuntimeException('install() muss drei Demo-Raeume und drei Beispielbuchungen anlegen.');
    }
    if ($users->get('flz-demo-room') === null) {
        throw new RuntimeException('Das Demokonto flz-demo-room fehlt nach der Installation.');
    }
    if (!$pack->isActive()) {
        throw new RuntimeException('Nach install() muss der Demo-Content aktiv gemeldet werden.');
    }

    $cleaned = $pack->cleanup();
    if (($cleaned['deletedUsers'] ?? 0) !== 1) {
        throw new RuntimeException('cleanup() muss das Demokonto entfernen.');
    }
    if ($users->get('flz-demo-room') !== null) {
        throw new RuntimeException('Das Demokonto flz-demo-room wurde nicht entfernt.');
    }
    if (count($rooms->deleted) !== 3 || count($rooms->rooms) !== 0) {
        throw new RuntimeException('cleanup() muss alle drei Demo-Raeume entfernen.');
    }
    if ($users->get('real-user') === null || $foreignUser->deleted) {
        throw new RuntimeException('Fremde Konten duerfen durch das Cleanup niemals entfernt werden.');
    }
    if ($groups->get('fremde-gruppe') === null || $foreignGroup->deleted || !$foreignGroup->inGroup($foreignUser)) {
        throw new RuntimeException('Fremde Gruppen duerfen durch das Cleanup niemals entfernt oder geleert werden.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Nach cleanup() darf der Demo-Content nicht mehr aktiv gemeldet werden.');
    }

    $again = $pack->cleanup();
    if (($again['deletedUsers'] ?? 1) !== 0 || count($rooms->deleted) !== 3) {
        throw new RuntimeException('Ein wiederholtes cleanup() muss idempotent sein und nichts weiter entfernen.');
    }
    if ($users->get('real-user') === null || $groups->get('fremde-gruppe') === null) {
        throw new RuntimeException('Auch das idempotente Cleanup darf Fremddaten nicht beruehren.');
    }

    echo 'Filzmann Rooms demo pack cleanup tests passed' . PHP_EOL;
}
