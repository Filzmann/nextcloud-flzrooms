<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IRequest::class)) {
        interface IRequest {}
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager { public function get(string $uid); }
    }
}

namespace OCP\AppFramework {
    if (!class_exists(Controller::class)) {
        class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} }
    }
    if (!class_exists(Http::class)) {
        final class Http {
            public const STATUS_BAD_REQUEST = 400;
            public const STATUS_FORBIDDEN = 403;
            public const STATUS_INTERNAL_SERVER_ERROR = 500;
        }
    }
}

namespace OCP\AppFramework\Http {
    if (!class_exists(JSONResponse::class)) {
        final class JSONResponse {
            public function __construct(private array $data = [], private int $status = 200) {}
            public function getData(): array { return $this->data; }
            public function getStatus(): int { return $this->status; }
        }
    }
    if (!class_exists(DataDownloadResponse::class)) {
        final class DataDownloadResponse {
            public function __construct(private string $content, private string $filename, private string $contentType, private int $status = 200) {}
            public function getContent(): string { return $this->content; }
            public function getFilename(): string { return $this->filename; }
            public function getContentType(): string { return $this->contentType; }
            public function getStatus(): int { return $this->status; }
        }
    }
}

namespace OCP\AppFramework\Http\Attribute {
    if (!class_exists(NoAdminRequired::class)) {
        #[\Attribute(\Attribute::TARGET_METHOD)] final class NoAdminRequired {}
    }
    if (!class_exists(NoCSRFRequired::class)) {
        #[\Attribute(\Attribute::TARGET_METHOD)] final class NoCSRFRequired {}
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface {
            public function error(string $message, array $context = []): void;
            public function warning(string $message, array $context = []): void;
        }
    }
}

namespace OCA\FlzRooms\AppInfo {
    final class Application { public const APP_ID = 'flzrooms'; }
}

namespace OCA\FlzRooms\Repository {
    use OCA\FlzRooms\Model\Booking;

    final class BookingRepository {
            /** @var array<string, list<Booking>> */
            public array $byUid = [];
            public ?string $lastExportUid = null;
            public bool $throwOnRead = false;

            /** @return list<Booking> */
            public function findAllByUserUid(string $uid): array {
                $this->lastExportUid = $uid;
                if ($this->throwOnRead) {
                    throw new \RuntimeException('synthetic db failure');
                }
                return $this->byUid[$uid] ?? [];
            }
    }
}

namespace OCA\FlzRooms\Service {
    final class RoomAccessService {
        public bool $view = true;
        public string $uid = 'anna';
        public function canView(): bool { return $this->view && $this->uid !== ''; }
        public function currentUid(): string { return $this->uid; }
    }
    final class SecretariatBookingInterventionService {}
    final class RoomService {}
    final class HolidayService {}
    final class OrganizationCalendarContextService {
        public function timezone(): \DateTimeZone { return new \DateTimeZone('UTC'); }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzRooms\Controller\ApiController;
    use OCA\FlzRooms\Model\Booking;
    use OCA\FlzRooms\Repository\BookingRepository;
    use OCA\FlzRooms\Service\BookingService;
    use OCA\FlzRooms\Service\HolidayService;
    use OCA\FlzRooms\Service\OrganizationCalendarContextService;
    use OCA\FlzRooms\Service\RoomAccessService;
    use OCA\FlzRooms\Service\RoomService;
    use OCA\FlzRooms\Service\SecretariatBookingInterventionService;

    // Routen-Vertrag: Export-Endpunkt ist GET und auf json|csv beschränkt.
    $routes = require dirname(__DIR__, 2) . '/appinfo/routes.php';
    $exportRoute = null;
    foreach ($routes['routes'] as $route) {
        if (($route['name'] ?? '') === 'api#export') {
            $exportRoute = $route;
        }
    }
    if ($exportRoute === null || $exportRoute['verb'] !== 'GET' || ($exportRoute['requirements']['format'] ?? '') !== 'json|csv') {
        throw new \RuntimeException('api#export muss GET mit Format-Anforderung json|csv sein.');
    }

    $repo = new BookingRepository();
    $repo->byUid['anna'] = [
        Booking::get(['id' => 21, 'roomId' => 3, 'userUid' => 'anna', 'purpose' => 'Teambesprechung', 'title' => 'Jour fixe', 'startsAt' => '2026-12-08T09:00:00+00:00', 'endsAt' => '2026-12-08T10:00:00+00:00']),
        Booking::get(['id' => 22, 'roomId' => 3, 'userUid' => 'anna', 'purpose' => 'Kundenworkshop', 'title' => 'Workshop "Q4", mit Komma' . "\n" . 'und Umbruch', 'startsAt' => '2026-12-09T14:00:00+00:00', 'endsAt' => '2026-12-09T16:30:00+00:00']),
        Booking::get(['id' => 23, 'roomId' => 3, 'userUid' => 'anna', 'purpose' => '=SUM(A1:A2)', 'title' => 'Pfad\\Name', 'startsAt' => '2026-12-10T09:00:00+00:00', 'endsAt' => '2026-12-10T10:00:00+00:00']),
    ];
    $repo->byUid['bert'] = [
        Booking::get(['id' => 99, 'roomId' => 4, 'userUid' => 'bert', 'purpose' => 'fremd', 'title' => 'fremde Buchung', 'startsAt' => '2026-12-08T09:00:00+00:00', 'endsAt' => '2026-12-08T10:00:00+00:00']),
    ];

    $access = new RoomAccessService();
    $logger = new class implements \Psr\Log\LoggerInterface {
        public array $errors = [];
        public function error(string $message, array $context = []): void { $this->errors[] = $message; }
        public function warning(string $message, array $context = []): void {}
    };
    $bookings = new BookingService($repo, new RoomService(), new class implements \OCP\IUserManager {
        public function get(string $uid) { return null; }
    }, new HolidayService(), new OrganizationCalendarContextService());
    $controller = new ApiController(
        new class implements \OCP\IRequest {},
        $access,
        $bookings,
        new SecretariatBookingInterventionService(),
        new RoomService(),
        $logger,
    );

    // 1) Keine Sichtberechtigung: 403, Repository wird nicht angefasst.
    $access->view = false;
    $repo->lastExportUid = null;
    $response = $controller->export('json');
    if ($response->getStatus() !== 403 || $repo->lastExportUid !== null) {
        throw new \RuntimeException('Ohne Berechtigung darf kein Export laufen (403 erwartet).');
    }
    $access->view = true;

    // 2) Leere UID (nicht angemeldet): 403, Repository wird nicht angefasst.
    $access->uid = '';
    $repo->lastExportUid = null;
    $response = $controller->export('json');
    if ($response->getStatus() !== 403 || $repo->lastExportUid !== null) {
        throw new \RuntimeException('Ohne Session-UID darf kein Export laufen (403 erwartet).');
    }
    $access->uid = 'anna';

    // 3) JSON-Export: nur eigene Buchungen, korrekte Metadaten und gemappte Zeilen.
    $response = $controller->export('json');
    if (!$response instanceof \OCP\AppFramework\Http\DataDownloadResponse) {
        throw new \RuntimeException('JSON-Export muss ein DataDownloadResponse liefern.');
    }
    if ($repo->lastExportUid !== 'anna') {
        throw new \RuntimeException('Export muss auf den aufrufenden Nutzer begrenzt sein.');
    }
    $payload = json_decode($response->getContent(), true);
    if (!is_array($payload) || ($payload['app'] ?? '') !== 'flzrooms' || ($payload['user_uid'] ?? '') !== 'anna' || ($payload['count'] ?? -1) !== 3) {
        throw new \RuntimeException('JSON-Payload muss app/user_uid/count korrekt gesetzt haben.');
    }
    $first = $payload['bookings'][0] ?? [];
    if (($first['id'] ?? null) !== 21 || ($first['room_id'] ?? null) !== 3 || ($first['starts_at'] ?? '') !== '2026-12-08T09:00:00+00:00') {
        throw new \RuntimeException('JSON-Zeilen müssen die Buchungsdaten gemappt enthalten.');
    }
    if (str_contains($response->getContent(), 'fremde Buchung')) {
        throw new \RuntimeException('Export darf keine Fremddaten enthalten.');
    }
    if (!str_starts_with($response->getFilename(), 'flzrooms-export-anna-') || !str_ends_with($response->getFilename(), '.json')) {
        throw new \RuntimeException('JSON-Dateiname muss flzrooms-export-<uid>-<datum>.json sein.');
    }
    if ($response->getContentType() !== 'application/json; charset=utf-8') {
        throw new \RuntimeException('JSON-Content-Type falsch.');
    }

    // 4) CSV-Export: Header + escaping (Anführungszeichen, Komma, Umbruch).
    $response = $controller->export('csv');
    $lines = explode("\n", $response->getContent());
    if (trim($lines[0]) !== 'id,room_id,user_uid,purpose,title,starts_at,ends_at') {
        throw new \RuntimeException('CSV-Header falsch: ' . $lines[0]);
    }
    if (!str_contains($response->getContent(), '"Workshop ""Q4"", mit Komma') || !str_contains($response->getContent(), "und Umbruch\"")) {
        throw new \RuntimeException('CSV-Escaping von Anführungszeichen/Komma/Umbruch fehlt.');
    }
    if (!str_contains($response->getContent(), '21,3,anna,Teambesprechung,"Jour fixe",2026-12-08T09:00:00+00:00,2026-12-08T10:00:00+00:00')) {
        throw new \RuntimeException('CSV-Datenzeile fehlt oder ist falsch.');
    }
    if ($response->getContentType() !== 'text/csv; charset=utf-8' || !str_ends_with($response->getFilename(), '.csv')) {
        throw new \RuntimeException('CSV-Content-Type/Dateiname falsch.');
    }
    // Formel-Neutralisierung (SEC-02): führendes =, +, -, @ (auch nach Leerzeichen) erhält ein Apostroph-Präfix.
    if (!str_contains($response->getContent(), "'=SUM(A1:A2)")) {
        throw new \RuntimeException('CSV-Formelpräfix muss neutralisiert werden (Apostroph-Präfix).');
    }
    // Backslash-Escape deaktiviert: Backslashes bleiben wörtlich, keine zusätzlichen Zellen.
    if (!str_contains($response->getContent(), 'Pfad\\Name') || str_contains($response->getContent(), 'Pfad\\"')) {
        throw new \RuntimeException('Backslash muss wörtlich bleiben (leeres Escape-Zeichen).');
    }

    // 5) Ungültiges Format: 400, Repository wird nicht gelesen.
    $repo->lastExportUid = null;
    $response = $controller->export('xml');
    if ($response->getStatus() !== 400 || ($response->getData()['message'] ?? '') !== 'Ungültiges Exportformat.' || $repo->lastExportUid !== null) {
        throw new \RuntimeException('Ungültiges Format muss 400 liefern, ohne das Repository zu lesen.');
    }

    // 6) Unerwarteter Fehler: 500 + Logeintrag, kein Download.
    $repo->throwOnRead = true;
    $response = $controller->export('json');
    if ($response->getStatus() !== 500 || ($response->getData()['message'] ?? '') !== 'Der Export konnte nicht erstellt werden.' || $logger->errors === []) {
        throw new \RuntimeException('Fehlerpfad muss 500 + Log liefern.');
    }
    $repo->throwOnRead = false;

    echo 'FlzRooms ApiController export tests passed' . PHP_EOL;
}
