<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Listener;

use OCA\FlzRooms\Exception\BookingConflictException;
use OCA\FlzRooms\Model\Booking;
use OCA\FlzRooms\PublicApi\V1\RoomBookingRequestEvent;
use OCA\FlzRooms\Service\BookingService;
use OCA\FlzRooms\Service\RoomPermissionPolicyService;
use OCA\FlzRooms\Service\SecretariatForeignBookingInterventionGuard;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Provider-Listener für RoomBookingRequestEvent (öffentlicher V1-Vertrag).
 * Serverseitige Rechteprüfung: Eigenbuchung erfordert booking.manage-own;
 * Fremdbuchung nur über den auditierten Interventionspfad (Risikoscope).
 *
 * @template-implements IEventListener<RoomBookingRequestEvent>
 */
final class RoomBookingRequestListener implements IEventListener
{
    public function __construct(
        private RoomPermissionPolicyService $permissions,
        private SecretariatForeignBookingInterventionGuard $guard,
        private BookingService $bookings,
    ) {
    }

    public function handle(Event $event): void
    {
        if (!$event instanceof RoomBookingRequestEvent) return;
        if ($event->requestedContractVersion() !== RoomBookingRequestEvent::CONTRACT_VERSION)
        {
            $event->respond('unavailable');
            return;
        }

        $actor = $event->actorUid();
        $subject = $event->subjectUid();
        if ($actor === '' || $subject === '')
        {
            $event->respond('invalid');
            return;
        }

        if ($actor === $subject)
        {
            if (!$this->permissions->isGranted($actor, RoomPermissionPolicyService::BOOKING_WRITE_OWN))
            {
                $event->respond('denied');
                return;
            }
        }
        else
        {
            if (!$this->permissions->isGranted($actor, RoomPermissionPolicyService::BOOKING_INTERVENE_FOREIGN_WRITE))
            {
                $event->respond('denied');
                return;
            }
            $foreign = Booking::get(['roomId' => $event->roomId(), 'userUid' => $subject, 'startsAt' => $event->start(), 'endsAt' => $event->end()]);
            if ($foreign === null || $this->guard->authorizedActorUid($foreign) !== $actor)
            {
                $event->respond('denied');
                return;
            }
        }

        try
        {
            $id = $this->bookings->create($event->roomId(), $event->start(), $event->end(), $event->purpose(), $event->title(), $subject);
            $event->respond('booked', ['id' => $id]);
        }
        catch (BookingConflictException)
        {
            $event->respond('conflict');
        }
        catch (\OutOfBoundsException | \InvalidArgumentException)
        {
            $event->respond('invalid');
        }
        catch (\Throwable)
        {
            $event->respond('unavailable');
        }
    }
}
