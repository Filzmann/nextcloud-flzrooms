<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Listener;

use OCA\FlzRooms\Service\RoomDemoPackService;
use OCA\FlzRooms\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Setzt bei serverweitem DemoContentStateChangedEvent (DC-01, z. B. über die Gruppe
 * 'Datenschutzbeauftragte' in flz_data_protection ausgelöst) nur den app-eigenen
 * Demo-Content-Status des Raum-Demo-Packs. Die serverseitige Berechtigungsprüfung
 * bleibt davon unberührt und maßgeblich.
 *
 * @template-implements IEventListener<DemoContentStateChangedEvent>
 */
final class DemoContentStateChangedListener implements IEventListener {
    public function __construct(private RoomDemoPackService $demoPack) {
    }

    public function handle(Event $event): void {
        if (!$event instanceof DemoContentStateChangedEvent) {
            return;
        }
        $this->demoPack->setActive($event->isActive());
    }
}
