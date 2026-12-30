<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Listener;

use OCA\FlzRooms\Service\RoomPermissionPolicyService;
use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Meldet flz_organization, welche Organisations-Rollenschlüssel die Raumplaner-Logik
 * verwendet (AppConfig-Rechtezuordnungen je Recht, inkl. Defaults).
 * Standalone-Zustand: Provider-Klasse fehlt -> es wird nichts gemeldet.
 *
 * @template-implements IEventListener<OrganizationRoleUsageQueryEvent>
 */
final class OrganizationRoleUsageQueryListener implements IEventListener {
    public function __construct(private RoomPermissionPolicyService $policy) {}

    public function handle(Event $event): void {
        if (!$event instanceof OrganizationRoleUsageQueryEvent) return;
        // Literal statt Application::APP_ID: so bleibt der Listener ohne NC-Framework testbar.
        $event->provideUsedRoleKeys('flzrooms', $this->policy->allUsedRoleKeys());
    }
}
