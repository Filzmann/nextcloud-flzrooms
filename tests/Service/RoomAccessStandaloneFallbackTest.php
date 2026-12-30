<?php

declare(strict_types=1);

namespace OCP {
    interface IUser { public function getUID(): string; }
    interface IUserSession { public function getUser(): ?IUser; }
    interface IGroupManager { public function isAdmin(string $uid): bool; }
}
namespace OCP\App {
    interface IAppManager { public function isEnabledForUser(string $appId, ?\OCP\IUser $user): bool; }
}
namespace OCA\FlzRooms\Service {
    class RoomPermissionPolicyService {
        public const ROOM_READ='room.read';
        public const BOOKING_WRITE_OWN='booking.write-own';
        public const BOOKING_DELETE_OWN='booking.delete-own';
        public const BOOKING_TITLE_READ='booking.title.read';
        public const ROOM_MANAGE='room.manage';
        public array $grants=[];
        public function isGranted(string $uid,string $permission):bool{return ($this->grants[$permission]??false);}
    }
    class OrganizationRoleCatalogService {
        public string $status='MISSING';
        public function catalog(): array { return ['status'=>$this->status,'message'=>null,'roles'=>[]]; }
    }
    final class SecretariatForeignBookingInterventionGuard { public bool $allowed=false; public function allows(\OCA\FlzRooms\Model\Booking $booking):bool{return $this->allowsOperation($booking,'write');} public function allowsOperation(\OCA\FlzRooms\Model\Booking $booking,string $operation):bool{return $this->allowed&&$booking->userUid()!=='anna';} }
}
namespace {
    function makeAccess(string $uid, bool $admin, bool $appEnabled, string $orgStatus, bool $grantActive=false, array $grants=[]): \OCA\FlzRooms\Service\RoomAccessService {
        $user=new class($uid) implements OCP\IUser { public function __construct(private string $uid){} public function getUID(): string { return $this->uid; } };
        $session=new class($user) implements OCP\IUserSession { public function __construct(private ?OCP\IUser $user){} public function getUser(): ?OCP\IUser{return $this->user;} };
        $groups=new class($admin) implements OCP\IGroupManager { public function __construct(private bool $admin){} public function isAdmin(string $uid): bool{return $this->admin;} };
        $apps=new class($appEnabled) implements OCP\App\IAppManager { public function __construct(private bool $enabled){} public function isEnabledForUser(string $appId, ?OCP\IUser $user): bool{return $appId==='flzrooms' && $user!==null && $this->enabled;} };
        $catalog=new OCA\FlzRooms\Service\OrganizationRoleCatalogService();
        $catalog->status=$orgStatus;
        $temporary=new class($grantActive) implements \OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker { public function __construct(private bool $active){} public function hasActiveGrant(string $uid): bool{return $this->active;} };
        $permissions=new OCA\FlzRooms\Service\RoomPermissionPolicyService();
        $permissions->grants=$grants;
        return new OCA\FlzRooms\Service\RoomAccessService($session,$groups,$temporary,$permissions,new OCA\FlzRooms\Service\SecretariatForeignBookingInterventionGuard(),$apps,$catalog);
    }
    $own=OCA\FlzRooms\Model\Booking::get(['roomId'=>1,'userUid'=>'anna','purpose'=>'AT','title'=>'ASN Nordost','startsAt'=>'2026-07-13T08:00:00+00:00','endsAt'=>'2026-07-13T09:00:00+00:00']);
    $foreign=OCA\FlzRooms\Model\Booking::get(['roomId'=>1,'userUid'=>'bea','purpose'=>'AT','title'=>'ASN West','startsAt'=>'2026-07-13T08:00:00+00:00','endsAt'=>'2026-07-13T09:00:00+00:00']);

    // NEGATIV 1: App fuer die Gruppe deaktiviert, ohne Organization -> kein Nutzungsrecht
    $a=makeAccess('anna',false,false,'MISSING');
    if ($a->canView() || $a->canCreateOwnBooking() || $a->canManageBooking($own) || $a->canViewBookingTitle($own) || $a->canManageRooms() || $a->canInterveneInBooking($foreign)) throw new RuntimeException('Deaktivierte App darf ohne Organization keine Rechte erteilen.');

    // NEGATIV 2: Nicht-Admin ohne Organization -> keine Raumverwaltung trotz aktivierter App
    $a=makeAccess('anna',false,true,'MISSING');
    if ($a->canManageRooms()) throw new RuntimeException('Raumverwaltung ohne Organization darf nur native Admins zustehen.');

    // NEGATIV 3: Fremdeingriff ohne Organization und ohne Risikoskop-Guard -> fail-closed
    if ($a->canInterveneInBooking($foreign)) throw new RuntimeException('Fremdeingriff ohne Organization muss fail-closed bleiben.');

    // NEGATIV 4: manipulierte fremde Buchungs-ID erteilt auch mit Fallback kein Recht
    if ($a->canManageBooking($foreign) || $a->canManageAllBookings()) throw new RuntimeException('Fremde Buchung darf auch mit Standalone-Fallback nicht verwaltbar sein.');

    // POSITIV 1: aktivierter Nutzer ohne Organization -> lesen + eigene Buchungen + Freititel
    if (!$a->canView() || !$a->canCreateOwnBooking() || !$a->canManageBooking($own) || !$a->canViewBookingTitle($foreign)) throw new RuntimeException('Aktivierter Nutzer ohne Organization muss lesen und eigene Buchungen verwalten duerfen.');
    if ($a->canManageBooking($foreign) || $a->canInterveneInBooking($foreign) || $a->canManageRooms() || $a->canManageAllBookings()) throw new RuntimeException('Standalone-Fallback darf nur die drei Nutzungsrechte gewaehren.');

    // POSITIV 2: nativer Admin ohne Organization -> Raumverwaltung, aber ohne 24h-Freigabe kein Vollzugriff
    $a=makeAccess('anna',true,true,'MISSING');
    if (!$a->canManageRooms() || !$a->canView()) throw new RuntimeException('Nativer Admin ohne Organization muss Raeume verwalten duerfen.');
    if ($a->canManageAllBookings() || $a->canManageBooking($foreign)) throw new RuntimeException('Ohne aktive Admin-Freigabe darf kein Vollzugriff auf fremde Buchungen bestehen.');
    $a=makeAccess('anna',true,true,'MISSING',true);
    if (!$a->canManageAllBookings() || !$a->canManageBooking($foreign)) throw new RuntimeException('Nativer Admin mit aktiver Freigabe muss Vollzugriff erhalten.');

    // REGRESSION: gueltiger Organization-Snapshot -> Fallback inaktiv, bestehende Rollenlogik unveraendert
    $a=makeAccess('anna',false,true,'VALID');
    if ($a->canView() || $a->canCreateOwnBooking() || $a->canManageBooking($own) || $a->canViewBookingTitle($own) || $a->canManageRooms()) throw new RuntimeException('Mit gueltigem Organization-Snapshot muss ohne Rollenzuordnung deny by default gelten.');
    $a=makeAccess('anna',false,true,'VALID',false,[OCA\FlzRooms\Service\RoomPermissionPolicyService::ROOM_READ=>true,OCA\FlzRooms\Service\RoomPermissionPolicyService::BOOKING_WRITE_OWN=>true,OCA\FlzRooms\Service\RoomPermissionPolicyService::BOOKING_DELETE_OWN=>true]);
    if (!$a->canView() || !$a->canCreateOwnBooking() || !$a->canManageBooking($own) || $a->canManageBooking($foreign) || $a->canManageRooms()) throw new RuntimeException('Mit gueltigem Organization-Snapshot muss die bestehende Rollenlogik unveraendert gelten.');
    // Ungueltiger/anderweitig nicht-VALID Snapshot zaehlt als Standalone-Fall
    $a=makeAccess('anna',false,true,'INVALID');
    if (!$a->canView() || !$a->canCreateOwnBooking()) throw new RuntimeException('Nicht-VALID Snapshot muss den Standalone-Fallback anwenden.');

    echo "Filzmann Rooms standalone fallback tests passed\n";
}
