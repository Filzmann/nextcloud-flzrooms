<?php

declare(strict_types=1);

// Contract-Test: Backup/Restore-Verhalten des persönlichen Admin-Layouts.
// App-seitiger Vertrag: Das Layout liegt als IUserConfig-Array unter
// app=flzrooms, key=admin_dashboard_layout, subjectgebunden pro UID. Ein Backup
// (exportierte User-Config) muss nach Restore auf einer frischen Instanz das
// Layout exakt reproduzieren; Fremd- und Standardwerte bleiben ausgeschlossen.

namespace OCP\Config {
    interface IUserConfig {
        public function getValueArray(string $userId, string $appId, string $key, array $default = [], bool $lazy = false): array;
        public function setValueArray(string $userId, string $appId, string $key, array $value, bool $lazy = false): void;
        public function deleteUserConfig(string $userId, string $app, string $key): void;
        public function deleteApp(string $app): void;
    }
}
namespace Psr\Log { interface LoggerInterface { public function warning(string $message, array $context = []): void; } }

namespace {
    use OCA\FlzRooms\Service\RoomAdminLayoutService;

    $makeConfig = static function (array $seed = []): OCP\Config\IUserConfig {
        return new class($seed) implements OCP\Config\IUserConfig {
            public function __construct(public array $values = []) {}
            public function getValueArray(string $userId, string $appId, string $key, array $default = [], bool $lazy = false): array { return $this->values[$userId][$appId][$key] ?? $default; }
            public function setValueArray(string $userId, string $appId, string $key, array $value, bool $lazy = false): void { $this->values[$userId][$appId][$key] = $value; }
            public function deleteUserConfig(string $userId, string $app, string $key): void { unset($this->values[$userId][$app][$key]); }
            public function deleteApp(string $app): void { foreach ($this->values as $uid => &$apps) { unset($apps[$app]); } }
        };
    };
    $logger = static fn (): Psr\Log\LoggerInterface => new class implements Psr\Log\LoggerInterface {
        public array $warnings = [];
        public function warning(string $message, array $context = []): void { $this->warnings[] = $message; }
    };

    // Ausgangssystem: admin hat ein gespeichertes Layout, other nicht
    $sourceConfig = $makeConfig();
    $source = new RoomAdminLayoutService($sourceConfig, $logger());
    $saved = $source->save('admin', ['version' => 1, 'scopes' => ['main' => ['order' => ['demo', 'rooms'], 'collapsed' => ['demo']]], 'organigram' => ['zoom' => 100]]);

    // Backup: serialisierte Kopie der gespeicherten User-Config (plattform-äquivalenter Export)
    $backup = unserialize(serialize($sourceConfig->values));

    // Restore auf frischer Instanz
    $restored = new RoomAdminLayoutService($makeConfig($backup), $logger());
    if ($restored->layout('admin') !== $saved) throw new RuntimeException('Restore reproduziert das persönliche Layout nicht exakt.');
    if ($restored->personalDataForUid('admin') !== $saved) throw new RuntimeException('Nach Restore ist das Layout nicht mehr subjectgebunden projizierbar.');

    // Fremd- und Standardwerte bleiben ausgeschlossen
    if ($restored->layout('other') !== ['version' => 1, 'scopes' => ['main' => ['order' => ['rooms', 'demo'], 'collapsed' => []]], 'organigram' => ['zoom' => 100]]) throw new RuntimeException('Restore hat Fremdwerten ein Layout untergeschoben.');
    if ($restored->personalDataForUid('other') !== null) throw new RuntimeException('Restore projiziert Standardwerte als Personendaten.');

    // Backup eines Kontos ohne gespeichertes Layout: Restore liefert Default, keine Personendaten
    $emptyBackup = ['admin' => ['flzrooms' => []]];
    $restoredEmpty = new RoomAdminLayoutService($makeConfig($emptyBackup), $logger());
    if ($restoredEmpty->personalDataForUid('admin') !== null) throw new RuntimeException('Leeres Backup darf keine Personendaten erzeugen.');

    // Korruptes Backup: Restore fällt auf Standard zurück und bleibt diagnostizierbar
    $corruptBackup = ['admin' => ['flzrooms' => ['admin_dashboard_layout' => ['version' => 2]]]];
    $restoredCorrupt = new RoomAdminLayoutService($makeConfig($corruptBackup), $corruptLogger = $logger());
    $default = ['version' => 1, 'scopes' => ['main' => ['order' => ['rooms', 'demo'], 'collapsed' => []]], 'organigram' => ['zoom' => 100]];
    if ($restoredCorrupt->layout('admin') !== $default) throw new RuntimeException('Korruptes Backup muss auf das Standardlayout zurückfallen.');
    try {
        $restoredCorrupt->personalDataForUid('admin');
        throw new RuntimeException('Korruptes Backup wurde als Personendaten akzeptiert.');
    } catch (InvalidArgumentException) {
    }
    if ($corruptLogger->warnings === []) throw new RuntimeException('Korruptes Backup bleibt undiagnostiziert.');

    echo "Filzmann Rooms admin layout backup/restore test passed\n";
}
