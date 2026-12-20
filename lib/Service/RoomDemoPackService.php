<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Service;

use DateTimeImmutable;
use OCA\FlzRooms\AppInfo\Application;
use OCA\FlzRooms\Exception\BookingConflictException;
use OCA\FlzRooms\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzRooms\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert neutrale Räume und Beispielbuchungen unter einem registrierten lokalen Demokonto und räumt sie vollständig wieder auf.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf app-eigene Daten und die über die gemeinsame
 * Suite-Demokonto-Registry registrierten Demokonten; setActive() setzt nur den app-eigenen AppConfig-Status.
 */
final class RoomDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'flzrooms-demo';
    private const ACTIVE_KEY = 'demo_content_active';
    private const ROOM_DEFINITIONS = [
        ['name' => 'Besprechungsraum Nord', 'description' => 'Kleiner Besprechungsraum', 'sortOrder' => 10],
        ['name' => 'Besprechungsraum Süd', 'description' => 'Besprechungsraum für Teams', 'sortOrder' => 20],
        ['name' => 'Konferenzraum', 'description' => 'Großer Raum für Sitzungen und Fortbildungen', 'sortOrder' => 30],
    ];
    private const DEMO_ACCOUNT = ['uid' => 'flz-demo-room', 'displayName' => 'Romy Baum (Raumplaner-Demo)', 'groups' => []];

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private RoomService $rooms,
        private BookingService $bookings,
        private OrganizationCalendarContextService $contexts,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /** @return array{accounts:array,rooms:int,createdBookings:int,skippedBookings:int} */
    public function install(): array {
        $accounts = $this->accounts->provision(self::PACK_ID, [self::DEMO_ACCOUNT]);
        $existing = [];
        foreach ($this->rooms->all() as $room) $existing[$room->name()] = $room->id();
        foreach (self::ROOM_DEFINITIONS as $definition) {
            if (!isset($existing[$definition['name']])) $existing[$definition['name']] = $this->rooms->save(null, $definition['name'], $definition['description'], $definition['sortOrder']);
        }

        $day = new DateTimeImmutable('next monday', $this->contexts->timezone());
        $samples = [
            ['Besprechungsraum Nord', '10:00', '11:00', 'AT', 'ASN Team A'],
            ['Besprechungsraum Süd', '12:00', '13:30', 'Sitzung', 'Büroteam Süd'],
            ['Konferenzraum', '14:00', '16:00', 'Fortbildung', 'Arbeitsschutz'],
        ];
        $createdBookings = 0;
        $skippedBookings = 0;
        foreach ($samples as [$name, $start, $end, $purpose, $title]) {
            try {
                $this->bookings->create((int)$existing[$name], $day->format('Y-m-d') . 'T' . $start, $day->format('Y-m-d') . 'T' . $end, $purpose, $title, self::DEMO_ACCOUNT['uid']);
                $createdBookings++;
            } catch (BookingConflictException) {
                $skippedBookings++;
            }
        }
        $this->setActive(true);
        return ['accounts' => $accounts, 'rooms' => count(self::ROOM_DEFINITIONS), 'createdBookings' => $createdBookings, 'skippedBookings' => $skippedBookings];
    }

    /**
     * Entfernt die app-eigenen Demo-Räume (Raumloeschung loescht die zugehoerigen Buchungen) und ruft das Cleanup der
     * registrierten Demokonten des Packs auf. Idempotent; Fremddaten werden weder hier noch im Provisioning-Service angefasst.
     *
     * @return array{rooms:list<string>,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $removedRooms = [];
        foreach ($this->rooms->all() as $room) {
            foreach (self::ROOM_DEFINITIONS as $definition) {
                if ($room->name() === $definition['name']) {
                    $this->rooms->delete($room->id());
                    $removedRooms[] = $room->name();
                }
            }
        }
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['rooms' => $removedRooms] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }
}
