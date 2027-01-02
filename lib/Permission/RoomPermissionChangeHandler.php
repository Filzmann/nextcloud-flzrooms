<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Permission;

use DomainException;
use OCA\FlzRooms\Service\RoomPermissionPolicyService;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (right-change).
 *
 * Native Ablage: `permission_role_assignments_v1` in AppConfig (Recht -> Organigrammrollen).
 * grant/revoke bildet die gewählte Gruppe über RoomPermissionPolicyService auf die Rolle ab
 * und schreibt ausschließlich diese native Liste. DPO-/Admin-Zeilen anderer Rechte bleiben
 * read-only; base grant/revoke ohne Permission-Key ist nicht eindeutig und wird abgelehnt.
 */
final class RoomPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    private const WRITABLE_PERMISSIONS = [
        RoomPermissionPolicyService::ROOM_READ,
        RoomPermissionPolicyService::BOOKING_WRITE_OWN,
        RoomPermissionPolicyService::BOOKING_DELETE_OWN,
        RoomPermissionPolicyService::BOOKING_TITLE_READ,
        RoomPermissionPolicyService::BOOKING_INTERVENE_FOREIGN_WRITE,
        RoomPermissionPolicyService::BOOKING_INTERVENE_FOREIGN_DELETE,
        RoomPermissionPolicyService::ROOM_MANAGE,
    ];

    public function __construct(
        private RoomPermissionPolicyService $permissions,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor('flzrooms', 'Filzmann Rooms', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === 'flzrooms';
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === 'flzrooms' && in_array($permission, self::WRITABLE_PERMISSIONS, true);
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->permissions->setGroupAssigned($permission, $group, true);
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->permissions->setGroupAssigned($permission, $group, false);
    }
}
