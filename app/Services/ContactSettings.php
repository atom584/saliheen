<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use PDOException;

final class ContactSettings
{
    public const KEY_WHATSAPP = 'whatsapp_number';
    public const DEFAULT_WHATSAPP = '8801713079046';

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

    /** Digits-only number as saved, or '' when the admin has not set one. */
    public static function number(): string
    {
        $record = self::savedRecord(self::KEY_WHATSAPP);
        if ($record === null) {
            return '';
        }
        $digits = preg_replace('/\D+/', '', (string) $record['setting_value']);
        return is_string($digits) ? $digits : '';
    }

    /** Number the floating button uses; falls back to the built-in default. */
    public static function effectiveNumber(): string
    {
        $saved = self::number();
        return $saved !== '' ? $saved : self::DEFAULT_WHATSAPP;
    }

    /** Safe for public pages: never breaks the brochure when the database is down. */
    public static function effectiveNumberSafe(): string
    {
        try {
            return self::effectiveNumber();
        } catch (PDOException) {
            return self::DEFAULT_WHATSAPP;
        }
    }

    /** '+880 1713 079046'-style formatting for display. */
    public static function display(string $digits): string
    {
        if (preg_match('/^(\d{3})(\d{4})(\d+)$/', $digits, $m)) {
            return '+' . $m[1] . ' ' . $m[2] . ' ' . $m[3];
        }
        return $digits === '' ? '' : '+' . $digits;
    }

    /**
     * @param array<string, mixed> $admin
     * @return array{ok: bool, message: string}
     */
    public static function save(string $raw, array $admin): array
    {
        $digits = preg_replace('/\D+/', '', trim($raw));
        $digits = is_string($digits) ? $digits : '';

        if ($digits === '') {
            Setting::forget(self::KEY_WHATSAPP);
            return ['ok' => true, 'message' => 'WhatsApp number cleared. The built-in default is used until a new one is saved.'];
        }

        if (str_starts_with($digits, '00')) {
            $digits = ltrim($digits, '0');
        }
        if (str_starts_with($digits, '0')) {
            $digits = '880' . substr($digits, 1);
        }

        if (!preg_match('/^[1-9]\d{7,14}$/', $digits)) {
            return ['ok' => false, 'message' => 'Enter a valid WhatsApp number with country code, for example +880 1XXX XXXXXX.'];
        }

        Setting::put(self::KEY_WHATSAPP, $digits, isset($admin['id']) ? (int) $admin['id'] : null);
        return ['ok' => true, 'message' => 'WhatsApp number saved. The floating chat button now uses +' . $digits . '.'];
    }
}
