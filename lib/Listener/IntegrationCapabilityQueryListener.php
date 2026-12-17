<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Listener;

use OCA\FlzRooms\AppInfo\Application;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilities;
use OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilityQueryEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/** @template-implements IEventListener<IntegrationCapabilityQueryEvent> */
final class IntegrationCapabilityQueryListener implements IEventListener {
    public function handle(Event $event): void
    {
        if (!$event instanceof IntegrationCapabilityQueryEvent) return;

        // Only provide capabilities if the IntegrationCapabilities class exists
        // Standalone-Zustand: Provider fehlt -> keine Capabilities anmelden
        if (!class_exists(IntegrationCapabilities::class)) return;

        $event->provide(Application::APP_ID, [
            IntegrationCapabilities::ROOM_AVAILABILITY_READ,
            IntegrationCapabilities::ROOM_BOOKING_WRITE,
        ]);
    }
}
