<?php

declare(strict_types=1);

namespace OCP\EventDispatcher
{
    class Event
    {
        public function __construct()
        {
        }
    }
    interface IEventDispatcher
    {
        public function dispatchTyped(object $event): object;
    }
    interface IEventListener
    {
        public function handle(Event $event): void;
    }
}
namespace OCA\FlzRooms\Service
{
    final class RoomPermissionPolicyService
    {
        public const BOOKING_WRITE_OWN = 'booking.write-own';
        public const BOOKING_INTERVENE_FOREIGN_WRITE = 'booking.intervene-foreign.write';
        /** @var array<string, list<string>> uid => granted permissions */
        public array $grants = [];
        public function isGranted(string $uid, string $permission): bool
        {
            return in_array($permission, $this->grants[$uid] ?? [], true);
        }
    }
    final class SecretariatForeignBookingInterventionGuard
    {
        public ?string $allowedActor = null;
        public function authorizedActorUid(object $booking): ?string
        {
            return $this->allowedActor;
        }
    }
    final class BookingService
    {
        public array $calls = [];
        public ?\Throwable $failure = null;
        public function create(int $roomId, string $start, string $end, string $purpose, string $title, string $userUid): int
        {
            if ($this->failure !== null) throw $this->failure;
            $this->calls[] = [$roomId, $start, $end, $purpose, $title, $userUid];
            return 42;
        }
    }
}
namespace
{
    use OCA\FlzRooms\Exception\BookingConflictException;
    use OCA\FlzRooms\Listener\RoomBookingRequestListener;
    use OCA\FlzRooms\PublicApi\V1\RoomBookingRequestEvent;
    use OCA\FlzRooms\Service\BookingService;
    use OCA\FlzRooms\Service\RoomPermissionPolicyService;
    use OCA\FlzRooms\Service\SecretariatForeignBookingInterventionGuard;

    $permissions = new RoomPermissionPolicyService();
    $guard = new SecretariatForeignBookingInterventionGuard();
    $bookings = new BookingService();
    $listener = new RoomBookingRequestListener($permissions, $guard, $bookings);

    $makeEvent = static fn(string $actor, string $subject, string $version = RoomBookingRequestEvent::CONTRACT_VERSION): RoomBookingRequestEvent =>
        new RoomBookingRequestEvent('flzcalendar', $version, 1, '2026-12-08T10:00', '2026-12-08T11:00', 'Meeting', 'Team-Meeting', $subject, $actor);

    // 1) Eigenbuchung mit booking.manage-own: booked, Buchung im Namen des Subjects.
    $permissions->grants = ['alice' => [RoomPermissionPolicyService::BOOKING_WRITE_OWN]];
    $event = $makeEvent('alice', 'alice');
    $listener->handle($event);
    if ($event->status() !== 'booked' || $event->booking() !== ['id' => 42] || $bookings->calls[0][5] !== 'alice')
    {
        throw new RuntimeException('own booking: expected booked for subject alice, got ' . $event->status());
    }

    // 2) Eigenbuchung ohne Recht: denied, kein create.
    $bookings->calls = [];
    $event = $makeEvent('mallory', 'mallory');
    $listener->handle($event);
    if ($event->status() !== 'denied' || $bookings->calls !== [])
    {
        throw new RuntimeException('own booking without grant: expected denied without create.');
    }

    // 3) Fremdbuchung ohne Interventionsrecht: denied.
    $permissions->grants = ['alice' => [RoomPermissionPolicyService::BOOKING_WRITE_OWN]];
    $event = $makeEvent('alice', 'bob');
    $listener->handle($event);
    if ($event->status() !== 'denied')
    {
        throw new RuntimeException('foreign booking without intervene grant: expected denied.');
    }

    // 4) Fremdbuchung mit Interventionsrecht, aber RiskScope verweigert: denied.
    $permissions->grants = ['alice' => [RoomPermissionPolicyService::BOOKING_INTERVENE_FOREIGN_WRITE]];
    $guard->allowedActor = null;
    $event = $makeEvent('alice', 'bob');
    $listener->handle($event);
    if ($event->status() !== 'denied')
    {
        throw new RuntimeException('foreign booking with guard rejection: expected denied.');
    }

    // 5) Fremdbuchung mit Interventionsrecht und autorisiertem RiskScope: booked.
    $guard->allowedActor = 'alice';
    $bookings->calls = [];
    $event = $makeEvent('alice', 'bob');
    $listener->handle($event);
    if ($event->status() !== 'booked' || $bookings->calls[0][5] !== 'bob')
    {
        throw new RuntimeException('authorized foreign booking: expected booked for subject bob.');
    }

    // 6) Konflikt: conflict.
    $permissions->grants = ['alice' => [RoomPermissionPolicyService::BOOKING_WRITE_OWN]];
    $bookings->failure = new BookingConflictException('Raum belegt.');
    $event = $makeEvent('alice', 'alice');
    $listener->handle($event);
    if ($event->status() !== 'conflict')
    {
        throw new RuntimeException('conflict: expected conflict.');
    }

    // 7) Leere Akteurs-UID: invalid.
    $bookings->failure = null;
    $event = $makeEvent('', 'alice');
    $listener->handle($event);
    if ($event->status() !== 'invalid')
    {
        throw new RuntimeException('empty actor: expected invalid.');
    }

    // 8) Inkompatible Vertragsversion: unavailable.
    $event = $makeEvent('alice', 'alice', '9.9');
    $listener->handle($event);
    if ($event->status() !== 'unavailable')
    {
        throw new RuntimeException('wrong contract version: expected unavailable.');
    }

    echo "RoomBookingRequest provider contract passed\n";
}
