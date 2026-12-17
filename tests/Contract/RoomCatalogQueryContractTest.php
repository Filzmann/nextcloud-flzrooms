<?php

declare(strict_types=1);

namespace OCP\EventDispatcher
{
    class Event
    {
        public function __construct()
        {
        }
    }
    interface IEventListener
    {
        public function handle(Event $event): void;
    }
}
namespace OCA\FlzRooms\Model
{
    final class Room
    {
        private function __construct(
            private ?int $id,
            private string $name,
            private int $sortOrder,
        ) {}
        public static function get(array $data): self
        {
            return new self((int)($data['id'] ?? 0), (string)($data['name'] ?? ''), (int)($data['sortOrder'] ?? 0));
        }
        public function id(): ?int { return $this->id; }
        public function name(): string { return $this->name; }
        public function sortOrder(): int { return $this->sortOrder; }
    }
}
namespace OCA\FlzRooms\Service
{
    final class RoomService
    {
        public array $rooms = [];
        public function all(): array { return $this->rooms; }
    }
}
namespace
{
    use OCA\FlzRooms\Listener\RoomCatalogQueryListener;
    use OCA\FlzRooms\Model\Room;
    use OCA\FlzRooms\PublicApi\V1\RoomCatalogQueryEvent;
    use OCA\FlzRooms\Service\RoomService;

    function roomCatalogRooms(array $expected, ?array $actual, string $message): void {
        if ($actual !== $expected) {
            throw new RuntimeException($message . ' — erwartet: ' . json_encode($expected) . ', erhalten: ' . json_encode($actual));
        }
    }

    // 1) Vertrag: Version 1.0.
    if (RoomCatalogQueryEvent::CONTRACT_VERSION !== '1.0') throw new RuntimeException('RoomCatalogQueryEvent::CONTRACT_VERSION muss 1.0 sein.');

    $rooms = new RoomService();
    $rooms->rooms = [
        Room::get(['id' => 5, 'name' => 'Besprechung Süd', 'sortOrder' => 20]),
        Room::get(['id' => 2, 'name' => 'Konferenzraum', 'sortOrder' => 10]),
        Room::get(['id' => 1, 'name' => 'Kleiner Raum', 'sortOrder' => 10]),
    ];
    $listener = new RoomCatalogQueryListener($rooms);

    // 2) Gültige Anfrage: Katalog wird normalisiert und nach sortOrder/id sortiert.
    $event = new RoomCatalogQueryEvent('flzcalendar', RoomCatalogQueryEvent::CONTRACT_VERSION, 'alice');
    $listener->handle($event);
    roomCatalogRooms([
        ['id' => 1, 'name' => 'Kleiner Raum', 'sortOrder' => 10],
        ['id' => 2, 'name' => 'Konferenzraum', 'sortOrder' => 10],
        ['id' => 5, 'name' => 'Besprechung Süd', 'sortOrder' => 20],
    ], $event->rooms(), 'Katalog muss sortiert geliefert werden.');

    // 3) Versions-Drift: keine passende Vertragsversion -> leere Liste.
    $event = new RoomCatalogQueryEvent('flzcalendar', '9.9', 'alice');
    $listener->handle($event);
    roomCatalogRooms([], $event->rooms(), 'Falsche Vertragsversion muss leeren Katalog liefern.');

    // 4) Leerer Actor -> leere Liste.
    $event = new RoomCatalogQueryEvent('flzcalendar', RoomCatalogQueryEvent::CONTRACT_VERSION, '');
    $listener->handle($event);
    roomCatalogRooms([], $event->rooms(), 'Ohne actorUid darf kein Katalog geliefert werden.');

    // 5) respond() antwortet nur einmal (erster Provider gewinnt).
    $event = new RoomCatalogQueryEvent('flzcalendar', RoomCatalogQueryEvent::CONTRACT_VERSION, 'alice');
    $event->respond([['id' => 9, 'name' => 'Erster', 'sortOrder' => 1]]);
    $event->respond([['id' => 8, 'name' => 'Zweiter', 'sortOrder' => 2]]);
    roomCatalogRooms([['id' => 9, 'name' => 'Erster', 'sortOrder' => 1]], $event->rooms(), 'Erste respond()-Antwort muss gewinnen.');

    // 6) Ungültige Einträge werden verworfen.
    $event = new RoomCatalogQueryEvent('flzcalendar', RoomCatalogQueryEvent::CONTRACT_VERSION, 'alice');
    $event->respond([['id' => 3], ['id' => 4, 'name' => 'OK']]);
    roomCatalogRooms([['id' => 4, 'name' => 'OK', 'sortOrder' => 0]], $event->rooms(), 'Einträge ohne name/id müssen verworfen werden.');

    // 7) Fremd-Event wird ignoriert.
    $event = new RoomCatalogQueryEvent('flzcalendar', RoomCatalogQueryEvent::CONTRACT_VERSION, 'alice');
    $listener->handle(new \OCP\EventDispatcher\Event());
    if ($event->rooms() !== null) throw new RuntimeException('Unbeantwortetes Event muss rooms() === null liefern.');

    echo "RoomCatalogQuery provider contract passed\n";
}
