<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $app, string $key, string $default = ''): string;
        public function setValueString(string $app, string $key, string $value): void;
        public function deleteKey(string $app, string $key): void;
        public function deleteValue(string $app, string $key): void;
    }
    interface IUser {
        public function getUID(): string;
        public function getBackendClassName(): ?string;
        public function canChangePassword(): bool;
        public function canChangeDisplayName(): bool;
        public function setPassword(string $password): bool;
        public function setDisplayName(string $displayName): bool;
        public function delete(): bool;
    }
    interface IUserManager {
        public function get(string $uid): ?IUser;
        public function createUser(string $uid, string $password): ?IUser;
    }
    interface IGroup {
        public function getGID(): string;
        public function canAddUser(): bool;
        public function canRemoveUser(): bool;
        public function addUser(IUser $user): void;
        public function removeUser(IUser $user): void;
        public function inGroup(IUser $user): bool;
        /** @return list<IUser> */
        public function getUsers(): array;
        public function delete(): bool;
    }
    interface IGroupManager {
        public function get(string $gid): ?IGroup;
        public function createGroup(string $gid): ?IGroup;
    }
}

namespace OCA\FlzRooms\Service {
    use OCA\FlzRooms\Model\Room;

    final class RoomService {
        /** @var array<int, Room> */
        public array $rooms = [];
        public int $nextId = 1;
        /** @return list<Room> */
        public function all(): array { return array_values($this->rooms); }
        public function get(int $id): ?Room { return $this->rooms[$id] ?? null; }
        public function save(?int $id, string $name, string $description, int $sortOrder): int {
            $id ??= $this->nextId++;
            $this->rooms[$id] = Room::get(['id' => $id, 'name' => $name, 'description' => $description, 'sortOrder' => $sortOrder]);
            return $id;
        }
        public function delete(int $id): void { unset($this->rooms[$id]); }
    }

    final class BookingService {
        /** @var array<int, array{roomId:int, userUid:string}> */
        public array $bookings = [];
        public int $nextId = 1;
        public function create(int $roomId, string $start, string $end, string $purpose, string $title, string $actorUid): int {
            $id = $this->nextId++;
            $this->bookings[$id] = ['roomId' => $roomId, 'userUid' => $actorUid];
            return $id;
        }
        public function deleteAllByUser(string $uid): int {
            $deleted = 0;
            foreach ($this->bookings as $id => $booking) {
                if ($booking['userUid'] === $uid) { unset($this->bookings[$id]); $deleted++; }
            }
            return $deleted;
        }
    }

    final class OrganizationCalendarContextService {
        public function timezone(): \DateTimeZone { return new \DateTimeZone('Europe/Berlin'); }
    }
}

namespace {
    use OCA\FlzRooms\Model\Room;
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

    $assert = static function (bool $condition, string $message): void {
        if (!$condition) throw new RuntimeException($message);
    };

    // In-memory Nextcloud user/group/config doubles for the REAL DemoAccountProvisioningService.
    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $app, string $key, string $default = ''): string {
            return $this->values[$app . '/' . $key] ?? $default;
        }
        public function setValueString(string $app, string $key, string $value): void {
            $this->values[$app . '/' . $key] = $value;
        }
        public function deleteKey(string $app, string $key): void { unset($this->values[$app . '/' . $key]); }
        public function deleteValue(string $app, string $key): void { unset($this->values[$app . '/' . $key]); }
    };
    final class FakeUser implements IUser {
        public function __construct(private string $uid, private \ArrayObject $store) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): ?string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return true; }
        public function setDisplayName(string $displayName): bool { return true; }
        public function delete(): bool { unset($this->store[$this->uid]); return true; }
    }
    final class FakeGroup implements IGroup {
        /** @var list<IUser> */
        public array $members = [];
        public function __construct(private string $gid, private \ArrayObject $store) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void { $this->members[] = $user; }
        public function removeUser(IUser $user): void {
            $this->members = array_values(array_filter($this->members, static fn(IUser $m) => $m->getUID() !== $user->getUID()));
        }
        public function inGroup(IUser $user): bool {
            foreach ($this->members as $m) if ($m->getUID() === $user->getUID()) return true;
            return false;
        }
        public function getUsers(): array { return $this->members; }
        public function delete(): bool { unset($this->store[$this->gid]); return true; }
    }
    $userStore = new \ArrayObject();
    $groupStore = new \ArrayObject();
    $users = new class($userStore) implements IUserManager {
        public function __construct(private \ArrayObject $store) {}
        public function get(string $uid): ?IUser { return $this->store[$uid] ?? null; }
        public function createUser(string $uid, string $password): ?IUser {
            $user = new FakeUser($uid, $this->store);
            $this->store[$uid] = $user;
            return $user;
        }
    };
    // A foreign, non-demo account that must never be touched.
    $foreignUser = $users->createUser('echte-person', 'secret');
    $groups = new class($groupStore) implements IGroupManager {
        public function __construct(private \ArrayObject $store) {}
        public function get(string $gid): ?IGroup { return $this->store[$gid] ?? null; }
        public function createGroup(string $gid): ?IGroup {
            $group = new FakeGroup($gid, $this->store);
            $this->store[$gid] = $group;
            return $group;
        }
    };

    $rooms = new RoomService();
    // Foreign pre-existing room sharing a demo name: must be reused but never deleted.
    $rooms->save(50, 'Konferenzraum', 'Echter Raum der Verwaltung', 30);
    // Fully foreign room: must stay untouched.
    $rooms->save(99, 'Archivraum', 'Fremder Raum', 40);
    $bookings = new BookingService();
    $accounts = new DemoAccountProvisioningService($users, $groups, $config);
    $pack = new RoomDemoPackService($accounts, $rooms, $bookings, new OrganizationCalendarContextService(), $config);

    $assert($pack instanceof DemoContentPackInterface, 'RoomDemoPackService implementiert DemoContentPackInterface nicht.');
    $assert($pack->packId() === 'flzrooms-demo', 'packId() ist falsch.');
    $assert($pack->isActive() === false, 'Demo-Pack ist vor der Installation aktiv gemeldet.');

    $result = $pack->install();
    $assert($result['rooms'] === 3 && $result['createdBookings'] === 3, 'Installation legt Demo-Räume und Buchungen an.');
    $assert($pack->isActive() === true, 'Installation setzt den aktiven Demo-Status.');
    $assert($users->get('flz-demo-room') !== null, 'Demokonto wurde nicht provisioniert.');
    $assert(count($bookings->bookings) === 3, 'Demo-Buchungen fehlen.');

    $cleanup = $pack->cleanup();
    $assert($cleanup['deletedRooms'] === 2, 'Nur die zwei vom Pack neu angelegten Räume werden entfernt (vorhandener Konferenzraum bleibt).');
    $assert($cleanup['deletedBookings'] === 3, 'Alle Demo-Buchungen des Demokontos werden entfernt.');
    $assert(($cleanup['accounts']['deletedUsers'] ?? 0) === 1, 'Das Demokonto wird über DemoAccountProvisioningService::cleanup entfernt.');
    $assert($pack->isActive() === false, 'Cleanup setzt den Demo-Status auf inaktiv.');
    $assert($rooms->get(50) !== null && $rooms->get(50)->name() === 'Konferenzraum', 'Vorhandener Fremdraum wurde fälschlich gelöscht.');
    $assert($rooms->get(99) !== null, 'Fremder Raum wurde gelöscht.');
    $assert(count($rooms->all()) === 2, 'Es bleiben genau die Fremdräume übrig.');
    $assert($users->get('flz-demo-room') === null, 'Demokonto wurde nicht gelöscht.');
    $assert($users->get('echte-person') !== null, 'Fremdkonto wurde angerührt.');
    $assert(count($bookings->bookings) === 0, 'Demo-Buchungen sind nicht vollständig entfernt.');

    // Idempotenz: erneutes Cleanup ändert nichts und meldet keine Fehler.
    $again = $pack->cleanup();
    $assert($again['deletedRooms'] === 0 && $again['deletedBookings'] === 0 && ($again['accounts']['deletedUsers'] ?? 0) === 0, 'Cleanup ist nicht idempotent.');
    $assert(count($rooms->all()) === 2 && $users->get('echte-person') !== null, 'Idempotentes Cleanup hat Fremddaten verändert.');

    $pack->setActive(true);
    $assert($pack->isActive() === true, 'setActive(true) wird nicht übernommen.');
    $pack->setActive(false);
    $assert($pack->isActive() === false, 'setActive(false) wird nicht übernommen.');

    echo "Filzmann Rooms demo pack cleanup tests passed\n";
}
