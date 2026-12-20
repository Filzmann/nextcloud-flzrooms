<?php

declare(strict_types=1);

namespace OCA\FlzRooms\PublicApi\V1;

use OCP\EventDispatcher\Event;

/**
 * Öffentlicher V1-Vertrag (Provider-Seite): Ein Consumer (z. B. flzcalendar)
 * bucht über dieses Event einen Raum. Der Provider prüft serverseitig, ob die
 * aufrufende Person (actorUid) für die Zielperson (subjectUid) buchen darf,
 * und legt die Buchung im Namen von subjectUid an.
 *
 * Antwort-Status: booked | denied | conflict | invalid | unavailable.
 * Zeiten im lokalen Format Y-m-d\TH:i (wie die flzrooms-API).
 */
final class RoomBookingRequestEvent extends Event
{
    public const CONTRACT_VERSION = Contract::VERSION;

    private string $status = 'unanswered';
    private ?array $booking = null;

    public function __construct(
        private string $consumerAppId,
        private string $requestedContractVersion,
        private int $roomId,
        private string $start,
        private string $end,
        private string $purpose,
        private string $title,
        private string $subjectUid,
        private string $actorUid,
    ) {
        parent::__construct();
    }

    public function consumerAppId(): string { return $this->consumerAppId; }
    public function requestedContractVersion(): string { return $this->requestedContractVersion; }
    public function roomId(): int { return $this->roomId; }
    public function start(): string { return $this->start; }
    public function end(): string { return $this->end; }
    public function purpose(): string { return $this->purpose; }
    public function title(): string { return $this->title; }
    public function subjectUid(): string { return $this->subjectUid; }
    public function actorUid(): string { return $this->actorUid; }

    public function respond(string $status, ?array $booking = null): void
    {
        if ($this->status !== 'unanswered') return;
        $this->status = $status;
        $this->booking = $booking;
    }

    public function status(): string { return $this->status; }
    /** @return array<string, mixed>|null */
    public function booking(): ?array { return $this->booking; }
}
