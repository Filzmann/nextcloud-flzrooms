<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Service;

use DateTimeImmutable;
use OCA\FlzRooms\AppInfo\AppId;
use OCA\FlzRooms\Exception\BookingConflictException;
use OCA\FlzRooms\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzRooms\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert neutrale Räume und Beispielbuchungen unter einem registrierten lokalen Demokonto
 * und räumt sie vollständig wieder auf (Demo-Content-Vertrag V1, DC-01).
 * Vertrag: install()/cleanup() wirken ausschließlich auf app-eigene Demo-Daten und die über die
 * Suite-Demokonto-Registry registrierten Demokonten; Fremddaten bleiben unberührt.
 */
final class RoomDemoPackService implements DemoContentPackInterface {
    /** Owner-App-ID der Demokonten in der gemeinsamen Suite-Registry. */
    private const OWNER_APP_ID = 'flzrooms-demo';
    private const DEMO_UID = 'flz-demo-room';
    private const ACTIVE_KEY = 'demo_content_active';
    private const ROOM_IDS_KEY = 'demo_pack_room_ids';

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private RoomService $rooms,
        private BookingService $bookings,
        private OrganizationCalendarContextService $contexts,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::OWNER_APP_ID;
    }

    /** @return array{accounts:array,rooms:int,createdBookings:int,skippedBookings:int} */
    public function install(): array {
        $accounts = $this->accounts->provision(self::OWNER_APP_ID, [[
            'uid' => self::DEMO_UID, 'displayName' => 'Romy Baum (Raumplaner-Demo)', 'groups' => [],
        ]]);
        $definitions = [
            ['name' => 'Besprechungsraum Nord', 'description' => 'Kleiner Besprechungsraum', 'sortOrder' => 10],
            ['name' => 'Besprechungsraum Süd', 'description' => 'Besprechungsraum für Teams', 'sortOrder' => 20],
            ['name' => 'Konferenzraum', 'description' => 'Großer Raum für Sitzungen und Fortbildungen', 'sortOrder' => 30],
        ];
        $existing = [];
        foreach ($this->rooms->all() as $room) $existing[$room->name()] = $room->id();
        $createdRoomIds = [];
        foreach ($definitions as $definition) {
            if (!isset($existing[$definition['name']])) {
                $existing[$definition['name']] = $this->rooms->save(null, $definition['name'], $definition['description'], $definition['sortOrder']);
                // Nur die vom Pack neu angelegten Räume werden für das Cleanup vorgemerkt;
                // vorgefundene Fremdräume werden lediglich mitbenutzt und nie gelöscht.
                $createdRoomIds[] = $existing[$definition['name']];
            }
        }
        $this->config->setValueString(AppId::VALUE, self::ROOM_IDS_KEY, json_encode($createdRoomIds, JSON_THROW_ON_ERROR));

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
                $this->bookings->create((int)$existing[$name], $day->format('Y-m-d') . 'T' . $start, $day->format('Y-m-d') . 'T' . $end, $purpose, $title, self::DEMO_UID);
                $createdBookings++;
            } catch (BookingConflictException) {
                $skippedBookings++;
            }
        }
        $this->setActive(true);
        return ['accounts' => $accounts, 'rooms' => count($definitions), 'createdBookings' => $createdBookings, 'skippedBookings' => $skippedBookings];
    }

    /**
     * Entfernt alle Demo-Buchungen des Demokontos, die vom Pack angelegten Demo-Räume
     * (Raumlöschung löscht zugehörige Buchungen) und ruft die Demokonten über die
     * gemeinsame Suite-Registry ab. Fremdräume und Fremdkonten bleiben unberührt;
     * der Aufruf ist idempotent.
     *
     * @return array{deletedBookings:int,deletedRooms:int,accounts:array}
     */
    public function cleanup(): array {
        $deletedBookings = $this->bookings->deleteAllByUser(self::DEMO_UID);

        $deletedRooms = 0;
        $roomIds = json_decode($this->config->getValueString(AppId::VALUE, self::ROOM_IDS_KEY, '[]'), true);
        if (is_array($roomIds)) {
            foreach ($roomIds as $roomId) {
                if (!is_int($roomId)) continue;
                if ($this->rooms->get($roomId) !== null) {
                    $this->rooms->delete($roomId);
                    $deletedRooms++;
                }
            }
        }
        $this->config->deleteValue(AppId::VALUE, self::ROOM_IDS_KEY);

        $accounts = $this->accounts->cleanup(self::OWNER_APP_ID);
        $this->setActive(false);
        return ['deletedBookings' => $deletedBookings, 'deletedRooms' => $deletedRooms, 'accounts' => $accounts];
    }

    public function isActive(): bool {
        return $this->config->getValueString(AppId::VALUE, self::ACTIVE_KEY, 'no') === 'yes';
    }

    public function setActive(bool $active): void {
        $this->config->setValueString(AppId::VALUE, self::ACTIVE_KEY, $active ? 'yes' : 'no');
    }
}
