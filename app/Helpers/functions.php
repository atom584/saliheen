<?php
declare(strict_types=1);

use App\Core\Config;
use App\Database\Database;
use App\Middleware\CsrfMiddleware;
use App\Models\AuditLog;
use App\Models\RateLimit;
use App\Services\OAuthService;

function config(?string $key = null, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function db(): PDO
{
    return Database::connection();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    $path = (string) config('base_path', '');
    if ($path === '' || $path === '/') {
        return '';
    }
    return '/' . trim($path, '/');
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset_url(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '';
    return url($path) . ($version !== '' ? '?v=' . $version : '');
}

function absolute_url(string $path = ''): string
{
    return rtrim((string) config('app_url'), '/') . url($path);
}

/**
 * @param array<string, scalar> $params
 */
function route(string $name, array $params = []): string
{
    return url(App\Core\Router::url($name, $params));
}

function redirect(string $path, int $status = 302): never
{
    header('Location: ' . (preg_match('#^https?://#i', $path) ? $path : url($path)), true, $status);
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $_POST;
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return str_contains($accept, 'application/json')
        || strtolower($requestedWith) === 'xmlhttprequest'
        || str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function require_csrf(?string $token = null): void
{
    CsrfMiddleware::require($token);
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flash(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($messages) ? $messages : [];
}

function audit_log(string $event, ?string $subjectType = null, ?int $subjectId = null, array $meta = []): void
{
    AuditLog::record($event, $subjectType, $subjectId, $meta);
}

function rate_limit(string $action, string $identifier, int $max, int $windowSeconds): bool
{
    return RateLimit::hit($action, $identifier, $max, $windowSeconds);
}

function clear_rate_limit(string $action, string $identifier): void
{
    RateLimit::clear($action, $identifier);
}

function format_date(?string $value, string $format = 'd M Y'): string
{
    if (!$value) {
        return '—';
    }
    $timestamp = strtotime($value . ' UTC');
    return $timestamp ? date($format, $timestamp) : '—';
}

function timezone_label(string $name): string
{
    try {
        $zone = new DateTimeZone($name);
        $offset = $zone->getOffset(new DateTimeImmutable('now', $zone));
    } catch (Exception) {
        return 'UTC+6';
    }

    $hours = intdiv($offset, 3600);
    $minutes = abs(intdiv($offset % 3600, 60));
    $label = 'UTC' . ($hours >= 0 ? '+' : '') . $hours;
    return $minutes === 0 ? $label : $label . ':' . str_pad((string) $minutes, 2, '0', STR_PAD_LEFT);
}

function service_status_label(string $status): string
{
    return match ($status) {
        'active' => 'Active',
        'pending_approval' => 'Pending Approval',
        'under_review' => 'Under Review',
        'inactive' => 'Inactive',
        'rejected' => 'Rejected',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function service_status_tone(string $status): string
{
    return match ($status) {
        'active' => 'ok',
        'pending_approval' => 'med',
        'under_review' => 'info',
        'inactive' => 'neutral',
        'rejected' => 'high',
        default => 'neutral',
    };
}

function client_service_status(array $service): string
{
    $status = (string) ($service['status'] ?? 'inactive');
    if ($status !== 'active' && ($service['request_status'] ?? '') === 'rejected') {
        return 'rejected';
    }
    return $status;
}

function request_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Pending Approval',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function service_dashboard_url(array $service): string
{
    return url('/client/services/' . $service['slug']);
}

function service_request_ref(int $id): string
{
    return 'SA-SR-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function initials_from_name(string $name): string
{
    $initials = '';
    foreach (preg_split('/\s+/', trim($name)) as $part) {
        if ($part !== '') {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        if (strlen($initials) >= 2) {
            break;
        }
    }
    return $initials;
}

function avatar_url(?string $path): ?string
{
    $path = is_string($path) ? trim($path) : '';
    return $path === '' ? null : url('/' . ltrim($path, '/'));
}

function oauth_configured(string $provider): bool
{
    return OAuthService::configured($provider);
}

function money(float|int|string|null $amount, string $currency = 'BDT'): string
{
    if ($amount === null || $amount === '') {
        return 'Custom quotation';
    }
    $value = (float) $amount;
    $decimals = abs($value - round($value)) > 0.001 ? 2 : 0;
    return trim($currency . ' ' . number_format($value, $decimals));
}

function invoice_reference(int $id): string
{
    return 'SA-INV-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function invoice_status_label(string $status): string
{
    return match ($status) {
        'draft' => 'Draft',
        'sent' => 'Payment due',
        'awaiting_verification' => 'Awaiting verification',
        'paid' => 'Paid',
        'void' => 'Void',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function invoice_status_tone(string $status): string
{
    return match ($status) {
        'paid' => 'ok',
        'sent' => 'med',
        'awaiting_verification' => 'info',
        'void' => 'neutral',
        default => 'neutral',
    };
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'bkash' => 'bKash',
        'bank' => 'Bank transfer',
        'sslcommerz' => 'SSLCommerz',
        default => ucfirst($method),
    };
}

function payment_status_label(string $status): string
{
    return match ($status) {
        'initiated' => 'Initiated',
        'submitted' => 'Awaiting verification',
        'verified' => 'Verified',
        'rejected' => 'Rejected',
        'failed' => 'Failed',
        default => ucfirst($status),
    };
}

function payment_status_tone(string $status): string
{
    return match ($status) {
        'verified' => 'ok',
        'submitted' => 'info',
        'rejected', 'failed' => 'high',
        default => 'neutral',
    };
}

function billing_cycle_label(string $cycle): string
{
    return match ($cycle) {
        'monthly' => 'per month',
        'custom' => 'custom quotation',
        default => 'one-time',
    };
}

/**
 * @return array<int, string>
 */
function split_lines(?string $text): array
{
    if ($text === null || trim($text) === '') {
        return [];
    }
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
}
