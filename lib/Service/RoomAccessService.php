<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Service;

use OCA\FlzRooms\AppInfo\AppId;
use OCA\FlzRooms\Model\Booking;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCP\App\IAppManager;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;
use Throwable;

/** Zweck: Buendelt die serverseitige Eigen-/Admin-Grenze fuer Raumdaten. */
final class RoomAccessService {
    /** Nutzungsrechte des Standalone-Fallbacks ohne gueltigen flz_organization-Snapshot (Simon-Entscheid 29.11.2026). */
    private const STANDALONE_FALLBACK_PERMISSIONS = [
        RoomPermissionPolicyService::ROOM_READ,
        RoomPermissionPolicyService::BOOKING_MANAGE_OWN,
        RoomPermissionPolicyService::BOOKING_TITLE_READ,
    ];

    public function __construct(
        private IUserSession $session,
        private IGroupManager $groups,
        private TemporaryAdminAccessChecker $temporaryAdminAccess,
        private RoomPermissionPolicyService $permissions,
        private ?SecretariatForeignBookingInterventionGuard $foreignIntervention = null,
        private ?IAppManager $apps = null,
        private ?OrganizationRoleCatalogService $catalog = null,
    ) {}
    public function currentUser(): ?IUser { return $this->session->getUser(); }
    public function currentUid(): string { return $this->currentUser()?->getUID() ?? ''; }
    public function canView(): bool {
        $uid = $this->currentUid();
        return $uid !== '' && ($this->permissions->isGranted($uid, RoomPermissionPolicyService::ROOM_READ) || $this->standaloneFallbackGranted(RoomPermissionPolicyService::ROOM_READ) || $this->canManageAllBookings());
    }
    public function canManageAllBookings(): bool {
        $uid = $this->currentUid();
        return $uid !== ''
            && $this->groups->isAdmin($uid)
            && $this->temporaryAdminAccess->hasActiveGrant($uid);
    }
    public function canManageRooms(): bool {
        $uid = $this->currentUid();
        if ($uid === '') return false;
        if ($this->groups->isAdmin($uid)) return true;
        // Ohne gueltigen Organization-Snapshot bleibt Raumverwaltung nativen Nextcloud-Admins vorbehalten.
        return $this->organizationValid()
            && $this->permissions->isGranted($uid, RoomPermissionPolicyService::ROOM_MANAGE);
    }
    public function canCreateOwnBooking(): bool {
        $uid = $this->currentUid();
        return $uid !== '' && ($this->permissions->isGranted($uid, RoomPermissionPolicyService::BOOKING_MANAGE_OWN) || $this->standaloneFallbackGranted(RoomPermissionPolicyService::BOOKING_MANAGE_OWN));
    }
    public function canManageBooking(Booking $booking): bool {
        $uid = $this->currentUid();
        return $this->canManageAllBookings() || (
            $uid !== ''
            && hash_equals($booking->userUid(), $uid)
            && ($this->permissions->isGranted($uid, RoomPermissionPolicyService::BOOKING_MANAGE_OWN) || $this->standaloneFallbackGranted(RoomPermissionPolicyService::BOOKING_MANAGE_OWN))
        );
    }
    public function isOwnBooking(Booking $booking): bool {
        $uid = $this->currentUid();
        return $uid !== '' && hash_equals($booking->userUid(), $uid);
    }
    public function canInterveneInBooking(Booking $booking): bool {
        return $this->foreignIntervention?->allows($booking) ?? false;
    }
    public function canViewBookingTitle(Booking $booking): bool {
        $uid = $this->currentUid();
        return $uid !== '' && ($this->permissions->isGranted($uid, RoomPermissionPolicyService::BOOKING_TITLE_READ) || $this->standaloneFallbackGranted(RoomPermissionPolicyService::BOOKING_TITLE_READ));
    }

    /** True, wenn ein gueltiger flz_organization-Snapshot vorliegt; ohne Katalog (Test) gilt die Organization-Logik als aktiv. */
    private function organizationValid(): bool {
        return $this->catalog === null || $this->catalog->catalog()['status'] === 'VALID';
    }

    /** Standalone-Fallback: nur ohne gueltigen Organization-Snapshot und nur bei nativer App-Aktivierung fuer den Session-User. */
    private function standaloneFallbackGranted(string $permission): bool {
        if ($this->apps === null || $this->organizationValid()) return false;
        if (!in_array($permission, self::STANDALONE_FALLBACK_PERMISSIONS, true)) return false;
        $user = $this->session->getUser();
        if ($user === null) return false;
        try {
            return $this->apps->isEnabledForUser(AppId::VALUE, $user);
        } catch (Throwable) {
            return false;
        }
    }
}
