<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use PDOException;
use Throwable;

final class PaymentSettings
{
    public const KEY_BKASH = 'payment_bkash_number';
    public const KEY_BANK = 'payment_bank_details';
    public const KEY_INSTRUCTIONS = 'payment_instructions';

    /**
     * @return array{setting_value: string, updated_by: int|null, updated_at: string}|null
     */
    public static function savedRecord(string $key): ?array
    {
        try {
            return Setting::find($key);
        } catch (PDOException) {
            return null;
        }
    }

    public static function value(string $key): string
    {
        $record = self::savedRecord($key);
        return $record === null ? '' : trim((string) $record['setting_value']);
    }

    public static function bkashNumber(): string
    {
        return self::value(self::KEY_BKASH);
    }

    public static function bankDetails(): string
    {
        return self::value(self::KEY_BANK);
    }

    public static function instructions(): string
    {
        return self::value(self::KEY_INSTRUCTIONS);
    }

    public static function sslcommerzConfigured(): bool
    {
        return (string) config('payments.sslcommerz.store_id', '') !== ''
            && (string) config('payments.sslcommerz.store_password', '') !== '';
    }

    /**
     * @return array{bkash: bool, bank: bool, sslcommerz: bool}
     */
    public static function availability(): array
    {
        return [
            'bkash' => self::bkashNumber() !== '',
            'bank' => self::bankDetails() !== '',
            'sslcommerz' => self::sslcommerzConfigured(),
        ];
    }

    /**
     * @param array<string, mixed> $admin
     * @return array{ok: bool, message: string}
     */
    public static function save(string $bkash, string $bank, string $instructions, array $admin): array
    {
        $bkash = trim($bkash);
        $bank = trim($bank);
        $instructions = trim($instructions);
        if ($bkash !== '' && !preg_match('/^\+?[0-9][0-9\s-]{6,19}$/', $bkash)) {
            return ['ok' => false, 'message' => 'Enter a valid bKash number, for example 01XXXXXXXXX.'];
        }
        if (mb_strlen($bank) > 1500 || mb_strlen($instructions) > 1500) {
            return ['ok' => false, 'message' => 'Payment instructions are too long. Keep each field under 1500 characters.'];
        }

        $userId = (int) ($admin['id'] ?? 0);
        $userId = $userId > 0 ? $userId : null;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            self::persist(self::KEY_BKASH, $bkash, $userId);
            self::persist(self::KEY_BANK, $bank, $userId);
            self::persist(self::KEY_INSTRUCTIONS, $instructions, $userId);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return ['ok' => true, 'message' => 'Payment collection details saved.'];
    }

    private static function persist(string $key, string $value, ?int $userId): void
    {
        if ($value === '') {
            Setting::forget($key);
            return;
        }
        Setting::put($key, $value, $userId);
    }
}
