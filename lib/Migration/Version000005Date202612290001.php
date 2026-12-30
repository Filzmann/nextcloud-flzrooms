<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Migration;

use Closure;
use OCA\FlzRooms\AppInfo\AppId;
use OCP\DB\ISchemaWrapper;
use OCP\IAppConfig;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use Throwable;

/**
 * Graduelle Berechtigungen: booking.manage-own wird zu booking.write-own +
 * booking.delete-own, booking.intervene-foreign zu .write + .delete. Die bisherige
 * Rollenzuordnung wird additiv und idempotent auf beide Operationsschlüssel kopiert.
 */
final class Version000005Date202612290001 extends SimpleMigrationStep
{
    private const CONFIG_KEY = 'permission_role_assignments_v1';

    // Nullable, damit Schema-Tests die Migration ohne DI-Kontext anwenden können.
    public function __construct(private readonly ?IAppConfig $appConfig = null) {}

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        return null;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void
    {
        if ($this->appConfig === null) {
            return;
        }
        $encoded = $this->appConfig->getValueString(AppId::VALUE, self::CONFIG_KEY, '');
        if ($encoded === '') {
            return;
        }
        try {
            $decoded = json_decode($encoded, true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return;
        }
        if (!is_array($decoded)) {
            return;
        }
        $splits = [
            'booking.manage-own' => ['booking.write-own', 'booking.delete-own'],
            'booking.intervene-foreign' => ['booking.intervene-foreign.write', 'booking.intervene-foreign.delete'],
        ];
        $changed = false;
        foreach ($splits as $oldKey => $newKeys) {
            if (!array_key_exists($oldKey, $decoded) || !is_array($decoded[$oldKey])) {
                continue;
            }
            foreach ($newKeys as $newKey) {
                if (!array_key_exists($newKey, $decoded)) {
                    $decoded[$newKey] = array_values($decoded[$oldKey]);
                    $changed = true;
                }
            }
            unset($decoded[$oldKey]);
            $changed = true;
        }
        if (!$changed) {
            return;
        }
        $this->appConfig->setValueString(AppId::VALUE, self::CONFIG_KEY, json_encode($decoded, JSON_THROW_ON_ERROR));
    }
}
