<?php

declare(strict_types=1);

namespace OCA\FlzRooms\PublicApi\V1;

use OCP\EventDispatcher\Event;

/**
 * Öffentlicher V1-Vertrag (Provider-Seite): Ein Consumer (z. B. flzcalendar,
 * flz_planer) fragt den buchbaren Raumkatalog ab. Der Provider antwortet mit
 * der Liste der buchbaren Räume (id, name, sortOrder) — ohne Buchungsdaten.
 *
 * Antwort: rooms() liefert die Liste nach respond() oder null, wenn kein
 * Provider geantwortet hat. Räume ohne Buchungsrecht des actorUid werden vom
 * Provider nicht geliefert; die Buchungsrechte-Prüfung bei der eigentlichen
 * Buchung bleibt autoritativ (RoomBookingRequestEvent).
 */
final class RoomCatalogQueryEvent extends Event
{
    public const CONTRACT_VERSION = Contract::VERSION;

    /** @var list<array{id: int, name: string, sortOrder: int}>|null */
    private ?array $rooms = null;

    public function __construct(
        private string $consumerAppId,
        private string $requestedContractVersion,
        private string $actorUid,
    ) {
        parent::__construct();
    }

    public function consumerAppId(): string { return $this->consumerAppId; }
    public function requestedContractVersion(): string { return $this->requestedContractVersion; }
    public function actorUid(): string { return $this->actorUid; }

    /**
     * @param list<array{id: int, name: string, sortOrder: int}> $rooms
     */
    public function respond(array $rooms): void
    {
        if ($this->rooms !== null) return;
        $normalized = [];
        foreach ($rooms as $room) {
            if (!is_array($room) || !isset($room['id'], $room['name'])) continue;
            $normalized[] = [
                'id' => (int)$room['id'],
                'name' => (string)$room['name'],
                'sortOrder' => (int)($room['sortOrder'] ?? 0),
            ];
        }
        usort($normalized, static fn(array $a, array $b): int => [$a['sortOrder'], $a['id']] <=> [$b['sortOrder'], $b['id']]);
        $this->rooms = $normalized;
    }

    /** @return list<array{id: int, name: string, sortOrder: int}>|null */
    public function rooms(): ?array { return $this->rooms; }
}
