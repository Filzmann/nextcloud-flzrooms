<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Repository;

use DateTimeImmutable;
use OCA\FlzRooms\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;

/**
 * App-lokale Erweiterung des Kategorie-A-AdminAccess-Vertrags um die
 * Retention-Historie beendeter Adminfreigaben (Tabelle flz_room_admin_access).
 */
interface RoomAdminAccessHistoryRepositoryInterface extends TemporaryAdminAccessRepositoryInterface {
    public function endedBefore(DateTimeImmutable $cutoff, int $limit, int $offset): array;

    public function findForUpdate(int $id): ?array;

    public function deleteIfActualEnd(int $id, DateTimeImmutable $actualEnd): bool;
}
