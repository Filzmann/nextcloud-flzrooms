<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Listener;

use OCA\FlzRooms\PublicApi\V1\RoomCatalogQueryEvent;
use OCA\FlzRooms\Service\RoomService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Provider-Listener für RoomCatalogQueryEvent (öffentlicher V1-Vertrag).
 * Liefert nur den Raumkatalog (id, name, sortOrder) — keine Buchungsdaten.
 * Die Buchungsrechte-Prüfung bleibt beim RoomBookingRequestListener autoritativ.
 *
 * @template-implements IEventListener<RoomCatalogQueryEvent>
 */
final class RoomCatalogQueryListener implements IEventListener
{
    public function __construct(
        private RoomService $rooms,
    ) {
    }

    public function handle(Event $event): void
    {
        if (!$event instanceof RoomCatalogQueryEvent) return;
        if ($event->requestedContractVersion() !== RoomCatalogQueryEvent::CONTRACT_VERSION)
        {
            $event->respond([]);
            return;
        }
        if ($event->actorUid() === '')
        {
            $event->respond([]);
            return;
        }

        $event->respond(array_map(
            static fn($room): array => [
                'id' => (int)$room->id(),
                'name' => (string)$room->name(),
                'sortOrder' => (int)$room->sortOrder(),
            ],
            $this->rooms->all(),
        ));
    }
}
