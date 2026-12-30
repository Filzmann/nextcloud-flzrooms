<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Permission;

use OCA\FlzRooms\Service\RoomPermissionPolicyService;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;

final class RoomPermissionProvider implements PermissionProvider {
    public function __construct(private ?RoomPermissionPolicyService $permissions = null) {}

    public function descriptor(): PermissionProviderDescriptor {
        return new PermissionProviderDescriptor('flzrooms', 'Filzmann Rooms', '1.0', ['permissions']);
    }

    public function collect(): PermissionProviderResult {
        $temporaryAdmin = PermissionCondition::all([PermissionCondition::nextcloudAdmin(), PermissionCondition::temporaryAppAdminGrant()]);
        $dpo = PermissionCondition::group('Datenschutzbeauftragte');
        $rules = [];
        $warnings = [];

        $read = PermissionCondition::any([...$this->groups(RoomPermissionPolicyService::ROOM_READ), $temporaryAdmin]);
        $rules[] = $this->rule('Raum und Buchung', 'Monatsplan', 'Zugewiesene Organigrammrollen und zeitweise freigegebene Nextcloud-Administration dürfen Räume und Buchungen lesen; AS und ASN bleiben serverseitig ausgeschlossen.', RoomPermissionPolicyService::ROOM_READ, 'Lesen', 'app', $read);

        // Jeder Eintrag ist ein echter Runtime-Policy-Key (pro Operation getrennt).
        foreach ([
            [RoomPermissionPolicyService::BOOKING_WRITE_OWN, 'Buchung', 'Eigene Buchung', 'Anlegen, ändern und verschieben', 'Eigene Buchung anlegen/ändern', 'own-booking', true],
            [RoomPermissionPolicyService::BOOKING_DELETE_OWN, 'Buchung', 'Eigene Buchung', 'Löschen', 'Eigene Buchung löschen', 'own-booking', true],
            [RoomPermissionPolicyService::BOOKING_TITLE_READ, 'Buchung', 'Freier Titel', 'Zugewiesene Organigrammrollen dürfen den freien Buchungstitel lesen.', 'Freien Titel lesen', 'booking', false],
            [RoomPermissionPolicyService::BOOKING_INTERVENE_FOREIGN_WRITE, 'Buchung', 'Begründeter Fremdeingriff', 'Zugewiesene Rollen dürfen eine fremde Buchung nur zusätzlich mit aktiver neutraler Risikoscope-Freigabe begründet ändern.', 'Fremde Buchung begründet ändern', 'foreign-booking', false],
            [RoomPermissionPolicyService::BOOKING_INTERVENE_FOREIGN_DELETE, 'Buchung', 'Begründeter Fremdeingriff', 'Zugewiesene Rollen dürfen eine fremde Buchung nur zusätzlich mit aktiver neutraler Risikoscope-Freigabe begründet löschen.', 'Fremde Buchung begründet löschen', 'foreign-booking', false],
        ] as [$permission, $type, $name, $detail, $label, $scope, $requiresSelf]) {
            $policyKey = $permission;
            $condition = $this->roleCondition($policyKey);
            if ($condition === null) {
                $warnings[] = $policyKey . ' has no assigned organization role';
                continue;
            }
            if ($requiresSelf) $condition = PermissionCondition::all([$condition, PermissionCondition::self()]);
            $rules[] = $this->rule($type, $name, $detail, $permission, $label, $scope, $condition);
        }

        $rules[] = $this->rule('Buchung', 'Eingriffsaudit', 'Nur Datenschutzbeauftragte dürfen das app-lokale Eingriffsaudit im autorisierten Prüfpfad lesen.', 'booking.intervention-audit.read', 'Eingriffsaudit lesen', 'intervention-audit', $dpo);
        $rules[] = $this->rule('Buchung', 'Alle Buchungen', 'Fremde Buchungen nur mit zeitlich begrenzter app-lokaler Adminfreigabe verwalten.', 'booking.manage-all', 'Alle Buchungen verwalten', 'all-bookings', $temporaryAdmin);

        $roomManagers = $this->groups(RoomPermissionPolicyService::ROOM_MANAGE);
        $rules[] = $this->rule('Raum', 'Raumliste', 'Zugewiesene Organigrammrollen sowie native Nextcloud-Administration dürfen Räume verwalten; dies erteilt keinen Zugriff auf fremde Buchungen.', RoomPermissionPolicyService::ROOM_MANAGE, 'Räume verwalten', 'all-rooms', PermissionCondition::any([...$roomManagers, PermissionCondition::nextcloudAdmin()]));
        if ($roomManagers === []) $warnings[] = 'room.manage has no assigned organization role; native admin path remains active';

        $rules[] = $this->rule('Berechtigung', 'Rechtezuordnung', 'Nur Datenschutzbeauftragte dürfen App-Rechte Organigrammrollen zuordnen.', 'permission.assignments.manage', 'Rechtezuordnung verwalten', 'app-permissions', $dpo);
        $rules[] = $this->rule('Datenschutz', 'Retention und Holds', 'Nur Datenschutzbeauftragte dürfen Retention-Regeln und Holds verwalten.', 'retention.manage', 'Retention und Holds verwalten', 'retention', $dpo);
        $rules[] = $this->rule('Administration', 'Temporäre Freigaben', 'Nur Datenschutzbeauftragte dürfen temporären Admin-Vollzugriff erteilen oder widerrufen.', 'temporary-admin.manage', 'Temporäre Adminfreigaben verwalten', 'temporary-admin-access', $dpo);

        return new PermissionProviderResult($rules, $warnings === [], $warnings);
    }

    /** @return list<PermissionCondition> */
    private function groups(string $permission): array {
        return array_map(
            static fn(string $groupId): PermissionCondition => PermissionCondition::group($groupId),
            $this->permissions?->groupIdsFor($permission) ?? [],
        );
    }

    private function roleCondition(string $permission): ?PermissionCondition {
        $groups = $this->groups($permission);
        if ($groups === []) return null;
        return count($groups) === 1 ? $groups[0] : PermissionCondition::any($groups);
    }

    private function rule(string $type, string $name, string $detail, string $permission, string $label, string $scope, PermissionCondition $condition): PermissionRule {
        return new PermissionRule($type, $name, $detail, $permission, $label, 'allow', $scope, $condition, 'flzrooms:RoomAccessService', 'high');
    }
}
