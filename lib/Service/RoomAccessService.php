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
        RoomPermissionPolicyService::BOOKING_WRITE_OWN,
        RoomPermissionPolicyService::BOOKING_DELETE_OWN,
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
    public function canView(): bool
    {
        return $this->canViewFor($this->currentUser());
    }

    public function canViewFor(?IUser $user): bool
    {
        return $this->grantedFor($user, RoomPermissionPolicyService::ROOM_READ)
            || $this->hasFullAccess($user?->getUID() ?? '');
    }

    public function canManageAllBookings(): bool
    {
        return $this->hasFullAccess($this->currentUid());
    }

    private function hasFullAccess(string $uid): bool
    {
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
    public function canCreateOwnBooking(): bool
    {
        return $this->canCreateOwnBookingFor($this->currentUser());
    }

    public function canCreateOwnBookingFor(?IUser $user): bool
    {
        return $this->grantedFor($user, RoomPermissionPolicyService::BOOKING_WRITE_OWN);
    }

    public function canManageBooking(Booking $booking): bool {
        return $this->canWriteBooking($booking);
    }

    public function canWriteBooking(Booking $booking): bool {
        $uid = $this->currentUid();
        return $this->canManageAllBookings() || (
            $uid !== ''
            && hash_equals($booking->userUid(), $uid)
            && $this->grantedFor($this->currentUser(), RoomPermissionPolicyService::BOOKING_WRITE_OWN)
        );
    }

    public function canDeleteBooking(Booking $booking): bool {
        $uid = $this->currentUid();
        return $this->canManageAllBookings() || (
            $uid !== ''
            && hash_equals($booking->userUid(), $uid)
            && $this->grantedFor($this->currentUser(), RoomPermissionPolicyService::BOOKING_DELETE_OWN)
        );
    }
    public function isOwnBooking(Booking $booking): bool {
        $uid = $this->currentUid();
        return $uid !== '' && hash_equals($booking->userUid(), $uid);
    }
    public function canInterveneInBooking(Booking $booking): bool {
        return $this->canInterveneInBookingWrite($booking);
    }
    public function canInterveneInBookingWrite(Booking $booking): bool {
        return $this->foreignIntervention?->allowsOperation($booking, 'write') ?? false;
    }
    public function canInterveneInBookingDelete(Booking $booking): bool {
        return $this->foreignIntervention?->allowsOperation($booking, 'delete') ?? false;
    }
    public function canViewBookingTitle(Booking $booking): bool {
        return $this->grantedFor($this->currentUser(), RoomPermissionPolicyService::BOOKING_TITLE_READ);
    }

    /** True, wenn ein gueltiger flz_organization-Snapshot vorliegt; ohne Katalog (Test) gilt die Organization-Logik als aktiv. */
    private function organizationValid(): bool {
        return $this->catalog === null || $this->catalog->catalog()['status'] === 'VALID';
    }

    /** Die native App-Aktivierung des geprüften Kontos gilt nur im Standalone-Betrieb. */
    private function grantedFor(?IUser $user, string $permission): bool
    {
        if ($user === null || $user->getUID() === '') return false;
        if ($this->permissions->isGranted($user->getUID(), $permission)) return true;
        if ($this->apps === null || $this->organizationValid()) return false;
        if (!in_array($permission, self::STANDALONE_FALLBACK_PERMISSIONS, true)) return false;
        try {
            return $this->apps->isEnabledForUser(AppId::VALUE, $user);
        } catch (Throwable) {
            return false;
        }
    }
}
