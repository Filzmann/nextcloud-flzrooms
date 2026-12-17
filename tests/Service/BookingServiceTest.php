<?php

declare(strict_types=1);

namespace OCP { interface IUserManager { public function get(string $uid); } }
namespace OCA\FlzRooms\Repository {
    class BookingRepository {
        public bool $overlap=false; public ?\OCA\FlzRooms\Model\Booking $saved=null;
        public function overlaps(int $roomId,\DateTimeImmutable $start,\DateTimeImmutable $end,?int $excludeId=null): bool { return $this->overlap; }
        public function save(\OCA\FlzRooms\Model\Booking $booking): int { $this->saved=$booking; return 7; }
        public function find(int $id): ?\OCA\FlzRooms\Model\Booking { return null; }
        public function delete(int $id): void {}
        public function findRange(\DateTimeImmutable $start,\DateTimeImmutable $end): array { return []; }
    }
}
namespace OCA\FlzRooms\Service {
    class OrganizationCalendarContextService { public function timezone(): \DateTimeZone { return new \DateTimeZone('America/New_York'); } }
    class RoomService { public function get(int $id): ?object { return $id===1 ? (object)['id'=>1] : null; } public function all(): array { return []; } }
}
namespace {
    $repo=new OCA\FlzRooms\Repository\BookingRepository();
    $users=new class implements OCP\IUserManager { public function get(string $uid){ return null; } };
    $holidayCalendar=new class extends OCA\FlzRooms\Service\OrganizationHolidayCalendarService { public function __construct(){} public function forYear(int $year):?array{return ['publicHolidays'=>[]];} };
    $service=new OCA\FlzRooms\Service\BookingService($repo,new OCA\FlzRooms\Service\RoomService(),$users,new OCA\FlzRooms\Service\HolidayService($holidayCalendar),new OCA\FlzRooms\Service\OrganizationCalendarContextService());
    if ($service->create(1,'2026-07-13T08:00','2026-07-13T09:00','Sitzung','Büroteam','admin')!==7) throw new RuntimeException('Gültige Buchung wurde nicht gespeichert.');
    if ($repo->saved?->startsAt()->format('H:i')!=='12:00') throw new RuntimeException('Administrative Fachzeitzone wurde nicht nach UTC normalisiert.');
    if ($repo->saved?->title()!=='Büroteam') throw new RuntimeException('Buchungstitel wurde nicht gespeichert.');
    foreach ([['2026-07-13T00:05','2026-07-13T00:10'],['2026-07-13T21:05','2026-07-13T23:55']] as [$start,$end]) {
        if ($service->create(1,$start,$end,'Sitzung','Randzeit','admin')!==7) throw new RuntimeException('Gültige Fünf-Minuten-Buchung außerhalb der alten Tagesgrenzen wurde abgelehnt.');
    }
    $repo->overlap=true;
    try { $service->create(1,'2026-07-13T08:00','2026-07-13T09:00','Sitzung','Büroteam','admin'); throw new RuntimeException('Überschneidung wurde nicht blockiert.'); } catch (OCA\FlzRooms\Exception\BookingConflictException) {}
    $repo->overlap=false;
    foreach ([['2026-07-13T08:07','2026-07-13T09:00'],['2026-07-13T09:00','2026-07-14T10:00'],['2026-07-13T09:00','2026-07-13T09:00']] as [$start,$end]) {
        try { $service->create(1,$start,$end,'Sitzung','Büroteam','admin'); throw new RuntimeException('Ungültige Zeit wurde akzeptiert.'); } catch (InvalidArgumentException) {}
    }
    try { $service->create(1,'2026-07-13T10:00','2026-07-13T11:00','AT','','admin'); throw new RuntimeException('Leerer Titel wurde akzeptiert.'); } catch (InvalidArgumentException) {}
    echo "Filzmann Rooms booking service tests passed\n";
}
