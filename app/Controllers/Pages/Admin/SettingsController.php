<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Admin;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Services\BookingSettings;
use App\Services\ContactSettings;
use App\Services\PaymentSettings;
use PDOException;

final class SettingsController
{
    public static function handle(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $formError = null;
        $submittedUrl = '';
        $submittedEnabled = false;

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            CsrfMiddleware::require();
            $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

            if ($action === 'save-whatsapp') {
                $raw = isset($_POST['whatsapp_number']) && is_string($_POST['whatsapp_number']) ? $_POST['whatsapp_number'] : '';
                try {
                    $result = ContactSettings::save($raw, $admin);
                } catch (PDOException $error) {
                    error_log('WhatsApp setting save failed: ' . $error->getMessage());
                    $result = ['ok' => false, 'message' => 'The WhatsApp number could not be saved. Try again.'];
                }
                if ($result['ok']) {
                    audit_log('settings.whatsapp_number', 'setting', null, ['set' => trim($raw) !== '']);
                    flash('success', $result['message']);
                } else {
                    flash('error', $result['message']);
                }
                redirect('/admin/settings#contact');
            }

            if ($action === 'save-payments') {
                $bkash = isset($_POST['payment_bkash_number']) && is_string($_POST['payment_bkash_number']) ? $_POST['payment_bkash_number'] : '';
                $bank = isset($_POST['payment_bank_details']) && is_string($_POST['payment_bank_details']) ? $_POST['payment_bank_details'] : '';
                $instructions = isset($_POST['payment_instructions']) && is_string($_POST['payment_instructions']) ? $_POST['payment_instructions'] : '';
                try {
                    $result = PaymentSettings::save($bkash, $bank, $instructions, $admin);
                } catch (PDOException $error) {
                    error_log('Payment settings save failed: ' . $error->getMessage());
                    $result = ['ok' => false, 'message' => 'The payment collection details could not be saved. Try again.'];
                }
                if ($result['ok']) {
                    audit_log('settings.payment_collection', 'setting', null, [
                        'bkash' => trim($bkash) !== '',
                        'bank' => trim($bank) !== '',
                        'instructions' => trim($instructions) !== '',
                    ]);
                    flash('success', $result['message']);
                } else {
                    flash('error', $result['message']);
                }
                redirect('/admin/settings#payments');
            }

            if ($action !== 'save-booking') {
                flash('error', 'Unknown settings action.');
                redirect('/admin/settings#booking');
            }

            $url = isset($_POST['booking_calendar_url']) && is_string($_POST['booking_calendar_url'])
                ? $_POST['booking_calendar_url']
                : '';
            $submittedUrl = trim($url);
            $submittedEnabled = isset($_POST['booking_enabled']) && (string) $_POST['booking_enabled'] === '1';

            try {
                $result = BookingSettings::save($url, $submittedEnabled, $admin);
            } catch (PDOException $error) {
                error_log('Booking setting save failed: ' . $error->getMessage());
                $result = [
                    'ok' => false,
                    'message' => 'The booking settings could not be saved. Apply the latest database migration and try again.',
                ];
            }

            if ($result['ok']) {
                audit_log('settings.booking_link', 'setting', null, [
                    'enabled' => $submittedEnabled,
                    'url_set' => $submittedUrl !== '',
                ]);
                flash('success', $result['message']);
                redirect('/admin/settings#booking');
            }

            $formError = $result['message'];
            http_response_code(422);
        }

        $record = BookingSettings::savedRecord(BookingSettings::KEY_URL);
        $enabledRecord = BookingSettings::savedRecord(BookingSettings::KEY_ENABLED);
        $storedUrl = $record === null ? '' : trim((string) $record['setting_value']);
        $effectiveUrl = BookingSettings::effectiveUrl();
        $enabled = BookingSettings::isEnabled();
        $connected = $effectiveUrl !== '' && BookingSettings::isBookingUrl($effectiveUrl);
        $urlValid = $storedUrl === '' || BookingSettings::isBookingUrl($storedUrl);
        $status = !$enabled ? 'disabled' : ($connected ? 'enabled' : 'invalid');
        $enabledInput = $formError !== null ? $submittedEnabled : $enabled;
        $inputValue = $formError !== null ? $submittedUrl : $storedUrl;
        $source = BookingSettings::source();

        $timestamps = array_values(array_filter([
            $record['updated_at'] ?? null,
            $enabledRecord['updated_at'] ?? null,
        ], static fn ($value): bool => is_string($value) && $value !== ''));
        $lastUpdated = $timestamps === [] ? null : max($timestamps);

        $flashHtml = render_flash_alerts();
        $initials = initials_from_name((string) $admin['full_name']);
        $timezoneName = (string) config('timezone', 'Asia/Dhaka');
        $timezoneLabel = timezone_label($timezoneName);
        $paymentAvailability = PaymentSettings::availability();
        $paymentBkash = PaymentSettings::bkashNumber();
        $paymentBank = PaymentSettings::bankDetails();
        $paymentInstructions = PaymentSettings::instructions();

        $whatsappRecord = ContactSettings::savedRecord(ContactSettings::KEY_WHATSAPP);
        $whatsappSaved = ContactSettings::number();
        $whatsappEffective = ContactSettings::effectiveNumber();
        $whatsappInput = ContactSettings::display($whatsappSaved);
        $whatsappIsDefault = $whatsappSaved === '';
        $whatsappUpdated = $whatsappRecord !== null && trim((string) $whatsappRecord['setting_value']) !== ''
            ? (string) $whatsappRecord['updated_at']
            : null;

        View::render('admin/settings', compact(
            'admin',
            'storedUrl',
            'inputValue',
            'formError',
            'effectiveUrl',
            'connected',
            'enabled',
            'enabledInput',
            'urlValid',
            'status',
            'source',
            'lastUpdated',
            'flashHtml',
            'initials',
            'timezoneName',
            'timezoneLabel',
            'paymentAvailability',
            'paymentBkash',
            'paymentBank',
            'paymentInstructions',
            'whatsappInput',
            'whatsappEffective',
            'whatsappIsDefault',
            'whatsappUpdated'
        ));
    }
}
