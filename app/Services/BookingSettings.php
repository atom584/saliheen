<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use PDOException;
use Throwable;

final class BookingSettings
{
    public const KEY_URL = 'booking_calendar_url';
    public const KEY_ENABLED = 'booking_enabled';

    /**
     * @return array{setting_value: string, updated_by: int|null, updated_at: string}|null
     */
    public static function savedRecord(string $key = self::KEY_URL): ?array
    {
        try {
            return Setting::find($key);
        } catch (PDOException) {
            return null;
        }
    }

    public static function storedUrl(): string
    {
        $record = self::savedRecord(self::KEY_URL);

        return $record === null ? '' : trim((string) $record['setting_value']);
    }

    public static function isEnabled(): bool
    {
        $record = self::savedRecord(self::KEY_ENABLED);
        if ($record !== null) {
            return trim((string) $record['setting_value']) === '1';
        }

        $url = self::effectiveUrl();
        return $url !== '' && self::isBookingUrl($url);
    }

    public static function fallbackUrl(string $slug = ''): string
    {
        $schedules = config('booking.services', []);
        $candidate = is_array($schedules) && $slug !== '' ? ($schedules[$slug] ?? '') : '';
        if (!is_string($candidate) || trim($candidate) === '') {
            $candidate = config('booking.calendar_url', '');
        }

        return is_string($candidate) ? trim($candidate) : '';
    }

    public static function effectiveUrl(string $slug = ''): string
    {
        $stored = self::storedUrl();

        return $stored !== '' ? $stored : self::fallbackUrl($slug);
    }

    public static function source(string $slug = ''): string
    {
        if (self::storedUrl() !== '') {
            return 'admin';
        }

        return self::fallbackUrl($slug) !== '' ? 'config' : 'none';
    }

    public static function isBookingUrl(string $url): bool
    {
        $url = self::normalize($url);
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if ($host === 'calendar.app.google') {
            return preg_match('~^/[A-Za-z0-9_-]{4,}/?$~', $path) === 1;
        }
        if ($host === 'calendar.google.com') {
            return preg_match('~^/calendar/(?:u/\d+/)?appointments/schedules/[A-Za-z0-9_-]{4,}/?$~', $path) === 1;
        }

        return false;
    }

    public static function normalize(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        } elseif (preg_match('~^(?:calendar\.google\.com|calendar\.app\.google)/~i', $url) === 1) {
            $url = 'https://' . $url;
        }
        if (preg_match('~^http://~i', $url) === 1) {
            $url = 'https://' . substr($url, 7);
        }

        return $url;
    }

    /**
     * @param array<string, mixed> $admin
     * @return array{ok: bool, message: string}
     */
    public static function save(string $url, bool $enabled, array $admin): array
    {
        $url = self::normalize($url);
        if (strlen($url) > 512) {
            return ['ok' => false, 'message' => 'That booking link is too long. Paste only the Google Calendar booking URL.'];
        }
        if ($url !== '' && !self::isBookingUrl($url)) {
            return [
                'ok' => false,
                'message' => 'That is not a Google Calendar booking link. Paste the calendar.app.google link or the full calendar.google.com/calendar/appointments/schedules/… link.',
            ];
        }
        if ($enabled && $url === '') {
            return ['ok' => false, 'message' => 'Add a Google Calendar booking URL before enabling online booking.'];
        }

        $userId = (int) ($admin['id'] ?? 0);
        $userId = $userId > 0 ? $userId : null;
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($url === '') {
                Setting::forget(self::KEY_URL);
            } else {
                Setting::put(self::KEY_URL, $url, $userId);
            }
            Setting::put(self::KEY_ENABLED, $enabled ? '1' : '0', $userId);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return [
            'ok' => true,
            'message' => $enabled
                ? 'Changes saved. Online booking is enabled.'
                : 'Changes saved. Online booking is disabled.',
        ];
    }
}
