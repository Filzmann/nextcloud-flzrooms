<?php

declare(strict_types=1);

namespace OCP {
    interface IRequest {}
}

namespace OCP\AppFramework {
    class Controller {
        public function __construct(string $appName, \OCP\IRequest $request) {}
    }

    final class Http {
        public const STATUS_CREATED = 201;
        public const STATUS_BAD_REQUEST = 400;
        public const STATUS_FORBIDDEN = 403;
        public const STATUS_NOT_FOUND = 404;
        public const STATUS_CONFLICT = 409;
    }
}

namespace OCP\AppFramework\Http {
    final class JSONResponse {
        public function __construct(private array $data = [], private int $status = 200) {}
        public function getData(): array { return $this->data; }
        public function getStatus(): int { return $this->status; }
    }
}

namespace OCP\AppFramework\Http\Attribute {
    #[\Attribute(\Attribute::TARGET_METHOD)] final class NoAdminRequired {}
    #[\Attribute(\Attribute::TARGET_METHOD)] final class NoCSRFRequired {}
}

namespace Psr\Log {
    interface LoggerInterface {
        public function error(string $message, array $context = []): void;
        public function warning(string $message, array $context = []): void;
    }
}

namespace OCA\FlzRooms\AppInfo {
    final class Application { public const APP_ID = 'flzrooms'; }
}

namespace OCA\FlzRooms\Service {
    final class RoomAccessService {
        public bool $view = true;
        public bool $manageBooking = true;
        public bool $writeBooking = true;
        public bool $deleteBookingAllowed = true;
        public bool $ownBooking = true;
        public bool $manageRooms = true;
        public bool $createOwnBooking = true;
        public function canView(): bool { return $this->view; }
        public function canCreateOwnBooking(): bool { return $this->createOwnBooking; }
        public function currentUid(): string { return 'anna'; }
        public function canManageBooking(object $booking): bool { return $this->manageBooking; }
        public function canWriteBooking(object $booking): bool { return $this->writeBooking; }
        public function canDeleteBooking(object $booking): bool { return $this->deleteBookingAllowed; }
        public function isOwnBooking(object $booking): bool { return $this->ownBooking; }
        public function canManageRooms(): bool { return $this->manageRooms; }
    }

    final class SecretariatBookingInterventionService {
        public bool $allowed = false;
        public array $updates = [];
        public array $deletes = [];
        public function update(int $id, int $roomId, string $start, string $end, string $purpose, string $title, string $reason): int {
            if (!$this->allowed) throw new \DomainException('Keine Berechtigung.');
            if (strlen(trim($reason)) < 10) throw new \InvalidArgumentException('Die Begründung muss 10 bis 500 Zeichen enthalten.');
            $this->updates[] = [$id, $roomId, $start, $end, $purpose, $title, $reason];
            return $id;
        }
        public function delete(int $id, string $reason): void {
            if (!$this->allowed) throw new \DomainException('Keine Berechtigung.');
            if (strlen(trim($reason)) < 10) throw new \InvalidArgumentException('Die Begründung muss 10 bis 500 Zeichen enthalten.');
            $this->deletes[] = [$id, $reason];
        }
    }

    final class BookingService {
        public string $mode = 'success';
        public ?int $deleted = null;
        public int $creates = 0;

        public function month(string $month, RoomAccessService $access): array {
            if ($this->mode === 'generic') throw new \RuntimeException('intern');
            return ['month' => $month];
        }

        public function create(int $roomId, string $start, string $end, string $purpose, string $title, string $uid): int {
            $this->creates++;
            $this->throwConfigured();
            return 17;
        }

        public function existing(int $id): object {
            if ($this->mode === 'missing') throw new \OutOfBoundsException('Buchung nicht gefunden.');
            if ($this->mode === 'existing-error') throw new \RuntimeException('intern');
            return (object)['id' => $id];
        }

        public function update(object $booking, int $roomId, string $start, string $end, string $purpose, string $title): int {
            $this->throwConfigured();
            return 23;
        }

        public function delete(int $id): void {
            if ($this->mode === 'delete-error') throw new \RuntimeException('intern');
            $this->deleted = $id;
        }

        private function throwConfigured(): void {
            if ($this->mode === 'conflict') throw new \OCA\FlzRooms\Exception\BookingConflictException('Bereits belegt.');
            if ($this->mode === 'not-found') throw new \OutOfBoundsException('Raum nicht gefunden.');
            if ($this->mode === 'generic') throw new \InvalidArgumentException('intern');
        }
    }

    final class RoomService {
        public string $mode = 'success';
        public ?int $deleted = null;
        public int $listCalls = 0;

        public function all(): array {
            $this->listCalls++;
            return [new class {
                public function toArray(): array { return ['id' => 2, 'name' => 'Nord', 'description' => '', 'sortOrder' => 0]; }
            }];
        }

        public function save(?int $id, string $name, string $description, int $sortOrder): int {
            if ($this->mode === 'missing') throw new \OutOfBoundsException('Raum nicht gefunden.');
            if ($this->mode === 'generic') throw new \InvalidArgumentException('intern');
            return $id ?? 31;
        }

        public function delete(int $id): void {
            if ($this->mode === 'missing') throw new \OutOfBoundsException('Raum nicht gefunden.');
            if ($this->mode === 'generic') throw new \RuntimeException('intern');
            $this->deleted = $id;
        }
    }
}

namespace {
    use OCA\FlzRooms\Controller\ApiController;
    use OCA\FlzRooms\Service\BookingService;
    use OCA\FlzRooms\Service\RoomAccessService;
    use OCA\FlzRooms\Service\RoomService;
    use OCA\FlzRooms\Service\SecretariatBookingInterventionService;
    use OCP\AppFramework\Http;

    $request = new class implements OCP\IRequest {};
    $access = new RoomAccessService();
    $bookings = new BookingService();
    $rooms = new RoomService();
    $interventions = new SecretariatBookingInterventionService();
    $logger = new class implements Psr\Log\LoggerInterface {
        public array $errors = [];
        public array $warnings = [];
        public function error(string $message, array $context = []): void { $this->errors[] = $message; }
        public function warning(string $message, array $context = []): void { $this->warnings[] = $message; }
    };
    $controller = new ApiController($request, $access, $bookings, $interventions, $rooms, $logger);

    foreach (['rooms', 'createRoom', 'updateRoom', 'deleteRoom'] as $method) {
        $attributes = (new ReflectionMethod(ApiController::class, $method))->getAttributes(OCP\AppFramework\Http\Attribute\NoAdminRequired::class);
        if (count($attributes) !== 1) throw new RuntimeException("Das fachliche Raumverwaltungsrecht ist für Nichtadmins am Controller nicht erreichbar: {$method}");
    }

    $assert = static function (bool $condition, string $message): void {
        if (!$condition) throw new RuntimeException($message);
    };
    $status = static fn ($response): int => $response->getStatus();
    $data = static fn ($response): array => $response->getData();

    $access->view = false;
    $access->createOwnBooking = false;
    $assert($status($controller->month('2026-07')) === Http::STATUS_FORBIDDEN, 'Monatsansicht ignoriert das Leserecht.');
    $assert($status($controller->createBooking(1, '2026-07-13T08:00', '2026-07-13T09:00', 'AT', 'Team A')) === Http::STATUS_FORBIDDEN, 'Buchungsanlage ignoriert das Leserecht.');
    $assert($bookings->creates === 0, 'Eine verweigerte Buchungsanlage hat den Schreibservice erreicht.');
    $access->view = true;
    $access->createOwnBooking = true;

    $assert($data($controller->month('2026-07'))['month'] === '2026-07', 'Monatsdaten werden nicht durchgereicht.');
    $bookings->mode = 'generic';
    $assert($status($controller->month('ungueltig')) === Http::STATUS_BAD_REQUEST, 'Monatsfehler erhält keinen sicheren Status.');
    $assert($logger->errors === ['Raummonat konnte nicht geladen werden.'], 'Monatsfehler wird nicht protokolliert.');

    $bookings->mode = 'success';
    $response = $controller->createBooking(1, '2026-07-13T08:00', '2026-07-13T09:00', 'AT', 'Team A');
    $assert($status($response) === Http::STATUS_CREATED && $data($response)['id'] === 17, 'Buchungsanlage liefert keinen Created-Vertrag.');
    foreach (['conflict' => Http::STATUS_CONFLICT, 'not-found' => Http::STATUS_NOT_FOUND, 'generic' => Http::STATUS_BAD_REQUEST] as $mode => $expected) {
        $bookings->mode = $mode;
        $assert($status($controller->createBooking(1, '2026-07-13T08:00', '2026-07-13T09:00', 'AT', 'Team A')) === $expected, "Fehlerstatus bei Buchungsanlage ist falsch: {$mode}");
    }

    $bookings->mode = 'success';
    $access->writeBooking = false;
    $access->deleteBookingAllowed = false;
    $assert($status($controller->updateBooking(3, 1, '2026-07-13T08:00', '2026-07-13T09:00', 'AT', 'Team A')) === Http::STATUS_FORBIDDEN, 'Fremde Buchung kann geändert werden.');
    $assert($status($controller->deleteBooking(3)) === Http::STATUS_FORBIDDEN, 'Fremde Buchung kann gelöscht werden.');
    // Nur Löschen erlaubt, Bearbeiten nicht: updateBooking verweigert, deleteBooking ohne Intervention verweigert (kein eigenes Buch).
    $access->deleteBookingAllowed = true;
    $assert($status($controller->updateBooking(3, 1, '2026-07-13T08:00', '2026-07-13T09:00', 'AT', 'Team A')) === Http::STATUS_FORBIDDEN, 'Bearbeiten darf ohne write-Recht nicht möglich sein.');
    $access->writeBooking = true;
    $access->deleteBookingAllowed = false;
    $assert($status($controller->deleteBooking(3)) === Http::STATUS_FORBIDDEN, 'Löschen darf ohne delete-Recht nicht möglich sein.');
    // Fremdeingriff-Pfad: weder write noch delete am eigenen Objekt -> Intervention mit Begründung.
    $access->writeBooking = false;
    $access->deleteBookingAllowed = false;
    $assert($interventions->updates === [] && $interventions->deletes === [], 'Verweigerter Fremdeingriff hatte eine Nebenwirkung.');
    $interventions->allowed = true;
    $reason = 'Organisatorischer Raumkonflikt wurde abgestimmt.';
    $assert($data($controller->updateBooking(3, 2, '2026-07-13T10:00', '2026-07-13T11:00', 'AT', 'Team A', $reason))['id'] === 3, 'Freigegebener Sekretariatseingriff wurde nicht geändert.');
    $assert($data($controller->deleteBooking(3, $reason))['deleted'] === true, 'Freigegebener Sekretariatseingriff wurde nicht gelöscht.');
    $assert($status($controller->updateBooking(3, 2, '2026-07-13T10:00', '2026-07-13T11:00', 'AT', 'Team A', 'zu kurz')) === Http::STATUS_BAD_REQUEST, 'Ungültige Eingriffsbegründung wurde akzeptiert.');
    $interventions->allowed = false;
    $access->manageBooking = true;
    $access->writeBooking = true;
    $access->deleteBookingAllowed = true;
    $assert($data($controller->updateBooking(3, 1, '2026-07-13T08:00', '2026-07-13T09:00', 'AT', 'Team A'))['id'] === 23, 'Buchungsänderung liefert falsche ID.');
    foreach (['conflict' => Http::STATUS_CONFLICT, 'missing' => Http::STATUS_NOT_FOUND, 'generic' => Http::STATUS_BAD_REQUEST] as $mode => $expected) {
        $bookings->mode = $mode;
        $assert($status($controller->updateBooking(3, 1, '2026-07-13T08:00', '2026-07-13T09:00', 'AT', 'Team A')) === $expected, "Fehlerstatus bei Buchungsänderung ist falsch: {$mode}");
    }
    $bookings->mode = 'success';
    $assert($data($controller->deleteBooking(4))['deleted'] === true && $bookings->deleted === 4, 'Buchung wird nicht gelöscht.');
    foreach (['missing' => Http::STATUS_NOT_FOUND, 'delete-error' => Http::STATUS_BAD_REQUEST] as $mode => $expected) {
        $bookings->mode = $mode;
        $assert($status($controller->deleteBooking(4)) === $expected, "Fehlerstatus beim Buchungslöschen ist falsch: {$mode}");
    }

    $access->manageRooms = false;
    $beforeListCalls = $rooms->listCalls;
    $assert($status($controller->rooms()) === Http::STATUS_FORBIDDEN, 'Raumliste kann ohne Raumverwaltungsrecht gelesen werden.');
    $assert($rooms->listCalls === $beforeListCalls, 'Eine verweigerte Raumlistenabfrage hat den Fachservice erreicht.');
    $assert($status($controller->createRoom('Nord')) === Http::STATUS_FORBIDDEN, 'Raum kann ohne Adminrecht angelegt werden.');
    $assert($status($controller->updateRoom(2, 'Nord')) === Http::STATUS_FORBIDDEN, 'Raum kann ohne Adminrecht geändert werden.');
    $assert($status($controller->deleteRoom(2)) === Http::STATUS_FORBIDDEN, 'Raum kann ohne Adminrecht gelöscht werden.');
    $access->manageRooms = true;

    $roomList = $controller->rooms();
    $assert($status($roomList) === 200 && count($data($roomList)['rooms'] ?? []) === 1, 'Berechtigte Raumverwaltung erhält keine isolierte Raumliste.');

    $rooms->mode = 'success';
    $assert($status($controller->createRoom('Nord')) === Http::STATUS_CREATED, 'Raumanlage liefert keinen Created-Vertrag.');
    $assert($data($controller->updateRoom(2, 'Nord'))['id'] === 2, 'Raumänderung liefert falsche ID.');
    $assert($data($controller->deleteRoom(2))['deleted'] === true && $rooms->deleted === 2, 'Raum wird nicht gelöscht.');
    foreach (['missing' => Http::STATUS_NOT_FOUND, 'generic' => Http::STATUS_BAD_REQUEST] as $mode => $expected) {
        $rooms->mode = $mode;
        if ($mode === 'generic') {
            $assert($status($controller->createRoom('Nord')) === $expected, 'Fehlerstatus bei Raumanlage ist falsch.');
        }
        $assert($status($controller->updateRoom(2, 'Nord')) === $expected, "Fehlerstatus bei Raumänderung ist falsch: {$mode}");
        $assert($status($controller->deleteRoom(2)) === $expected, "Fehlerstatus beim Raumlöschen ist falsch: {$mode}");
    }

    echo "Filzmann Rooms controller execution tests passed\n";
}
