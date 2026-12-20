<?php

declare(strict_types=1);

namespace OCP\AppFramework {
    if (!class_exists(Controller::class, false)) {
        class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} }
    }
    if (!class_exists(Http::class, false)) {
        final class Http {
            public const STATUS_BAD_REQUEST = 400;
            public const STATUS_FORBIDDEN = 403;
            public const STATUS_INTERNAL_SERVER_ERROR = 500;
        }
    }
}

namespace OCP\AppFramework\Http {
    if (!class_exists(JSONResponse::class, false)) {
        final class JSONResponse {
            public function __construct(public array $data = [], public int $status = 200) {}
            public function getData(): array { return $this->data; }
            public function getStatus(): int { return $this->status; }
        }
    }
}

namespace OCP {
    if (!interface_exists(IRequest::class)) {
        interface IRequest {}
    }
    if (!interface_exists(IUserSession::class)) {
        interface IUserSession { public function getUser(); }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager { public function isAdmin($uid); }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface { public function error(string|\Stringable $message, array $context = []): void; }
    }
}

namespace OCA\FlzRooms\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'flzrooms'; }
    }
}

namespace OCA\FlzRooms\Service {
    if (!class_exists(RoomDemoPackService::class, false)) {
        class RoomDemoPackService {
            public int $cleanupCalls = 0;
            public int $installCalls = 0;
            public bool $throwOnCleanup = false;
            public function install(): array {
                $this->installCalls++;
                return ['accounts' => [], 'rooms' => 3, 'createdBookings' => 3, 'skippedBookings' => 0];
            }
            public function cleanup(): array {
                $this->cleanupCalls++;
                if ($this->throwOnCleanup) {
                    throw new \RuntimeException('SQL password=synthetic-secret');
                }
                return ['deletedUsers' => 1, 'deletedGroups' => 0, 'keptGroups' => [], 'rooms' => 3];
            }
        }
    }
    if (!class_exists(RoomAccessService::class, false)) {
        class RoomAccessService {
            public bool $canManage = true;
            public function canManageAllBookings(): bool { return $this->canManage; }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzRooms\Controller\DemoAdminController;
    use OCA\FlzRooms\Service\RoomDemoPackService;
    use OCP\IGroupManager;
    use OCP\IRequest;
    use OCP\IUserSession;
    use Psr\Log\LoggerInterface;

    $request = new class implements IRequest {};
    $session = new class implements IUserSession {
        public function getUser(): object {
            return new class {
                public function getUID(): string { return 'admin-test'; }
            };
        }
    };
    $groups = new class implements IGroupManager {
        public bool $admin = true;
        public function isAdmin($uid): bool { return $this->admin && $uid === 'admin-test'; }
    };
    $logger = new class implements LoggerInterface {
        public array $errors = [];
        public function error(string|\Stringable $message, array $context = []): void {
            $this->errors[] = compact('message', 'context');
        }
    };
    $demoPack = new RoomDemoPackService();
    $controller = new DemoAdminController($request, $session, $groups, $demoPack, $logger);

    $unconfirmed = $controller->cleanup(false);
    if ($unconfirmed->getStatus() !== 400 || $demoPack->cleanupCalls !== 0) {
        throw new RuntimeException('Ein unbestaetigtes Demo-Cleanup muss ohne Mutation mit HTTP 400 abgewiesen werden.');
    }

    $confirmed = $controller->cleanup(true);
    if ($confirmed->getStatus() !== 200 || $demoPack->cleanupCalls !== 1 || ($confirmed->getData()['result']['deletedUsers'] ?? 0) !== 1) {
        throw new RuntimeException('Ein bestaetigtes Admin-Cleanup muss den Demo-Service genau einmal ausfuehren.');
    }

    $controller->cleanup(false);
    if ($demoPack->cleanupCalls !== 1) {
        throw new RuntimeException('Jedes Demo-Cleanup muss erneut ausdruecklich bestaetigt werden.');
    }

    foreach (['true', '1', 1, null] as $manipulatedConfirmation) {
        $manipulated = $controller->cleanup($manipulatedConfirmation);
        if ($manipulated->getStatus() !== 400 || $demoPack->cleanupCalls !== 1) {
            throw new RuntimeException('Nur das JSON-Boolean true darf das Demo-Cleanup bestaetigen.');
        }
    }

    $groups->admin = false;
    $forbidden = $controller->cleanup(true);
    if ($forbidden->getStatus() !== 403 || $demoPack->cleanupCalls !== 1) {
        throw new RuntimeException('Ein bestaetigtes Nicht-Admin-Cleanup muss ohne Mutation mit HTTP 403 abgewiesen werden.');
    }
    $forbiddenInstall = $controller->install(true);
    if ($forbiddenInstall->getStatus() !== 403 || $demoPack->installCalls !== 0) {
        throw new RuntimeException('Eine Nicht-Admin-Installation muss ohne Mutation mit HTTP 403 abgewiesen werden.');
    }

    $groups->admin = true;
    $demoPack->throwOnCleanup = true;
    $failed = $controller->cleanup(true);
    if ($failed->getStatus() !== 500 || ($failed->getData()['error'] ?? '') !== 'Demo-Daten konnten nicht entfernt werden.') {
        throw new RuntimeException('Interne Demo-Fehler muessen ohne technische Details als generische HTTP-500-Antwort erscheinen.');
    }
    if (str_contains(json_encode($failed->getData()), 'synthetic-secret') || count($logger->errors) !== 1) {
        throw new RuntimeException('Interne Fehlermeldungen duerfen nur im Serverlog und nie in der API-Antwort landen.');
    }

    $unconfirmedInstall = $controller->install(false);
    if ($unconfirmedInstall->getStatus() !== 400 || $demoPack->installCalls !== 0) {
        throw new RuntimeException('Eine unbestaetigte Demo-Installation muss ohne Mutation mit HTTP 400 abgewiesen werden.');
    }

    echo 'Filzmann Rooms demo admin cleanup controller tests passed' . PHP_EOL;
}
