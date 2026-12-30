<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCA\FlzRooms\Exception\BookingConflictException;
use OCA\FlzRooms\Model\Booking;
use OCA\FlzRooms\Model\Room;
use OCA\FlzRooms\Repository\BookingRepository;
use OCP\IUserManager;

/**
 * Zweck: Validiert Buchungszeiten, erzwingt Kollisionsfreiheit und baut die Monatsansicht.
 * Zusammenspiel: ApiController -> BookingService -> BookingRepository; RoomAccessService prüft Zielbuchungen davor.
 */
final class BookingService {
    private DateTimeZone $localTimezone;
    private DateTimeZone $utc;

    public function __construct(
        private BookingRepository $bookings,
        private RoomService $rooms,
        private IUserManager $users,
        private HolidayService $holidays,
        OrganizationCalendarContextService $contexts,
    ) {
        $this->localTimezone = $contexts->timezone();
        $this->utc = new DateTimeZone('UTC');
    }

    public function existing(int $id): Booking {
        return $this->bookings->find($id) ?? throw new \OutOfBoundsException('Buchung nicht gefunden.');
    }

    /**
     * Maschinenlesbarer Export aller eigenen Buchungen (Art. 20 DSGVO / EU Data Act).
     * Nur Buchungen des aufrufenden Nutzers; Format json oder csv.
     *
     * @return array{content: string, filename: string, content_type: string}
     */
    public function export(string $uid, string $format): array {
        if (!in_array($format, ['json', 'csv'], true)) {
            throw new \InvalidArgumentException('Ungültiges Exportformat.');
        }

        $utc = $this->utc;
        $rows = array_map(
            static fn(Booking $booking): array => [
                'id' => $booking->id(),
                'room_id' => $booking->roomId(),
                'user_uid' => $booking->userUid(),
                'purpose' => $booking->purpose(),
                'title' => $booking->title(),
                'starts_at' => $booking->startsAt()->setTimezone($utc)->format('c'),
                'ends_at' => $booking->endsAt()->setTimezone($utc)->format('c'),
            ],
            $this->bookings->findAllByUserUid($uid),
        );

        $now = new DateTimeImmutable('now', $this->utc);
        if ($format === 'csv') {
            $handle = fopen('php://temp', 'r+');
            // Leeres Escape-Zeichen: Backslashes bleiben wörtlich; Formelpräfixe werden per csvText neutralisiert (SEC-02).
            fputcsv($handle, array_map([$this, 'csvText'], ['id', 'room_id', 'user_uid', 'purpose', 'title', 'starts_at', 'ends_at']), ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($handle, array_map([$this, 'csvText'], $row), ',', '"', '');
            }
            rewind($handle);
            $content = (string)stream_get_contents($handle);
            fclose($handle);

            return [
                'content' => $content,
                'filename' => sprintf('flzrooms-export-%s-%s.csv', $uid, $now->format('Y-m-d')),
                'content_type' => 'text/csv; charset=utf-8',
            ];
        }

        $payload = [
            'app' => 'flzrooms',
            'format' => 'json',
            'exported_at' => $now->format('c'),
            'user_uid' => $uid,
            'count' => count($rows),
            'bookings' => $rows,
        ];

        return [
            'content' => (string)json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'filename' => sprintf('flzrooms-export-%s-%s.json', $uid, $now->format('Y-m-d')),
            'content_type' => 'application/json; charset=utf-8',
        ];
    }

    public function month(string $month, RoomAccessService $access): array {
        if (
            !preg_match('/^(\d{4})-(\d{2})$/', $month, $matches)
            || (int)$matches[2] < 1
            || (int)$matches[2] > 12
        ) {
            throw new \InvalidArgumentException('Monat ist ungültig.');
        }

        $start = new DateTimeImmutable($month . '-01 00:00:00', $this->localTimezone);
        $end = $start->modify('+1 month');
        $roomItems = array_map(
            static fn(Room $room): array => $room->toArray(),
            $this->rooms->all(),
        );
        $bookingItems = [];
        foreach ($this->bookings->findRange($start->setTimezone($this->utc), $end->setTimezone($this->utc)) as $booking) {
            $item = $booking->toArray();
            $item['startsAt'] = $booking->startsAt()->setTimezone($this->localTimezone)->format(DATE_ATOM);
            $item['endsAt'] = $booking->endsAt()->setTimezone($this->localTimezone)->format(DATE_ATOM);
            $item['userName'] = $this->users->get($booking->userUid())?->getDisplayName() ?: $booking->userUid();
            $canManageNormally = $access->canWriteBooking($booking);
            $canDeleteNormally = $access->canDeleteBooking($booking);
            $canInterveneWrite = !$canManageNormally && $access->canInterveneInBookingWrite($booking);
            $canInterveneDelete = !$canDeleteNormally && $access->canInterveneInBookingDelete($booking);
            $item['canManage'] = $canManageNormally || $canInterveneWrite;
            $item['canDelete'] = $canDeleteNormally || $canInterveneDelete;
            $item['requiresInterventionReason'] = $canInterveneWrite || $canInterveneDelete;
            if (!$access->canViewBookingTitle($booking)) unset($item['title']);
            $bookingItems[] = $item;
        }

        return [
            'month' => $month,
            'rooms' => $roomItems,
            'bookings' => $bookingItems,
            'holidays' => $this->holidays->forMonth((int)$matches[1], (int)$matches[2]),
            'capabilities' => ['canManageRooms' => $access->canManageRooms()],
        ];
    }

    public function create(int $roomId, string $start, string $end, string $purpose, string $title, string $actorUid): int {
        return $this->save(null, $roomId, $start, $end, $purpose, $title, $actorUid);
    }

    public function update(Booking $existing, int $roomId, string $start, string $end, string $purpose, string $title): int {
        return $this->save($existing->id(), $roomId, $start, $end, $purpose, $title, $existing->userUid());
    }

    public function delete(int $id): void {
        $this->bookings->delete($id);
    }

    /** Löscht alle Buchungen eines Kontos (z. B. Demokonto beim Demo-Cleanup); idempotent. */
    public function deleteAllByUser(string $uid): int {
        $deleted = 0;
        foreach ($this->bookings->findAllByUserUid($uid) as $booking) {
            $id = $booking->id();
            if ($id === null) continue;
            $this->bookings->delete($id);
            $deleted++;
        }
        return $deleted;
    }

    private function save(?int $id, int $roomId, string $start, string $end, string $purpose, string $title, string $userUid): int {
        if ($this->rooms->get($roomId) === null) throw new \OutOfBoundsException('Raum nicht gefunden.');

        $purpose = trim($purpose);
        $title = trim($title);
        if ($purpose === '' || $this->length($purpose) > 255) throw new \InvalidArgumentException('Zweck ist erforderlich.');
        if ($title === '' || $this->length($title) > 255) throw new \InvalidArgumentException('Titel ist erforderlich.');
        if ($userUid === '') throw new \InvalidArgumentException('Buchende Person ist erforderlich.');

        $startsAt = $this->parseLocal($start);
        $endsAt = $this->parseLocal($end);
        if ($startsAt->format('Y-m-d') !== $endsAt->format('Y-m-d') || $startsAt >= $endsAt) {
            throw new \InvalidArgumentException('Beginn und Ende müssen am selben Tag in richtiger Reihenfolge liegen.');
        }
        if ((int)$startsAt->format('i') % 5 !== 0 || (int)$endsAt->format('i') % 5 !== 0) {
            throw new \InvalidArgumentException('Buchungen verwenden 5-Minuten-Schritte.');
        }

        $startUtc = $startsAt->setTimezone($this->utc);
        $endUtc = $endsAt->setTimezone($this->utc);
        if ($this->bookings->overlaps($roomId, $startUtc, $endUtc, $id)) {
            throw new BookingConflictException('Der Raum ist in diesem Zeitraum bereits belegt.');
        }

        return $this->bookings->save(Booking::get([
            'id' => $id,
            'roomId' => $roomId,
            'userUid' => $userUid,
            'purpose' => $purpose,
            'title' => $title,
            'startsAt' => $startUtc,
            'endsAt' => $endUtc,
        ]));
    }

    /** CSV quoting alone does not prevent spreadsheet formula interpretation. */
    private function csvText(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
            ? "'" . $value
            : $value;
    }

    private function parseLocal(string $value): DateTimeImmutable {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $this->localTimezone);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d\TH:i') !== $value
        ) {
            throw new \InvalidArgumentException('Datum oder Uhrzeit ist ungültig.');
        }
        return $date;
    }

    private function length(string $value): int {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }
}
