<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class Setting
{
    /**
     * @return array{setting_value: string, updated_by: int|null, updated_at: string}|null
     */
    public static function find(string $key): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT setting_value, updated_by, updated_at FROM settings WHERE setting_key = :key LIMIT 1'
        );
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function put(string $key, string $value, ?int $userId = null): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO settings (setting_key, setting_value, updated_by)
             VALUES (:key, :value, :user)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
        );
        $stmt->execute([':key' => $key, ':value' => $value, ':user' => $userId]);
    }

    public static function forget(string $key): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM settings WHERE setting_key = :key');
        $stmt->execute([':key' => $key]);
    }
}
