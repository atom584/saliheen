<?php
declare(strict_types=1);

namespace App\Services;

use App\Database\Database;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ServiceRequestMessage;
use Throwable;

final class PaymentService
{
    /**
     * Creates a payment record and obtains a hosted checkout URL from the real
     * SSLCommerz gateway. Without merchant credentials the caller must show an
     * unavailable state; no payment is simulated.
     *
     * @return array{ok: bool, redirect?: string, error?: string}
     */
    public static function startSslcommerz(array $invoice, array $user, string $productName): array
    {
        if (!PaymentSettings::sslcommerzConfigured()) {
            return ['ok' => false, 'error' => 'SSLCommerz online checkout is not configured for this deployment yet. Use bKash or bank transfer, or contact the firm.'];
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $invoice = Invoice::findForUpdate((int) $invoice['id']);
            if (!$invoice || $invoice['status'] !== 'sent') {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'This invoice is not open for online payment.'];
            }
            $currency = (string) $invoice['currency'];
            $tranId = 'SA' . (int) $invoice['id'] . strtoupper(bin2hex(random_bytes(8)));
            $paymentId = Payment::create(
                (int) $invoice['id'],
                (int) $invoice['company_id'],
                (int) $user['id'],
                'sslcommerz',
                (string) $invoice['amount'],
                null,
                null,
                null,
                'initiated',
                $tranId,
                $currency
            );
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('SSLCommerz start persistence failed: ' . $error->getMessage());
            return ['ok' => false, 'error' => 'The online checkout could not be recorded. Please try again.'];
        }

        $fields = [
            'store_id' => (string) config('payments.sslcommerz.store_id', ''),
            'store_passwd' => (string) config('payments.sslcommerz.store_password', ''),
            'total_amount' => number_format((float) $invoice['amount'], 2, '.', ''),
            'currency' => $currency,
            'tran_id' => $tranId,
            'success_url' => absolute_url('/payment/sslcommerz/callback'),
            'fail_url' => absolute_url('/payment/sslcommerz/callback'),
            'cancel_url' => absolute_url('/payment/sslcommerz/callback'),
            'ipn_url' => absolute_url('/payment/sslcommerz/callback'),
            'cus_name' => (string) ($user['full_name'] ?? 'Client'),
            'cus_email' => (string) ($user['email'] ?? ''),
            'cus_add1' => 'Dhaka',
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
            'cus_phone' => (string) ($user['phone'] ?? ''),
            'shipping_method' => 'NO',
            'num_of_item' => 1,
            'product_name' => mb_substr($productName, 0, 120),
            'product_category' => 'Legal services',
            'product_profile' => 'general',
        ];

        $response = self::post(self::gatewayBase() . '/gwprocess/v4/api.php', $fields);
        $payload = is_array($response['json'] ?? null) ? $response['json'] : [];
        $gatewayUrl = is_string($payload['GatewayPageURL'] ?? null) ? $payload['GatewayPageURL'] : '';

        if (!empty($response['error']) || ($payload['status'] ?? '') !== 'SUCCESS' || !self::isGatewayUrl($gatewayUrl)) {
            AuditLog::record('payment.gateway_failed', 'payment', $paymentId, [
                'invoice_id' => (int) $invoice['id'],
                'error' => is_string($payload['failedreason'] ?? null) ? $payload['failedreason'] : ($response['error'] ?? 'unknown'),
            ]);
            return ['ok' => false, 'error' => 'SSLCommerz could not start the checkout. ' . (is_string($payload['failedreason'] ?? null) ? $payload['failedreason'] : 'Please try again or use another payment method.')];
        }

        try {
            $stmt = $pdo->prepare("UPDATE payments SET transaction_ref = :ref WHERE id = :id AND status = 'initiated'");
            $stmt->execute([':ref' => (string) ($payload['sessionkey'] ?? $tranId), ':id' => $paymentId]);
        } catch (Throwable $error) {
            error_log('SSLCommerz session persistence failed: ' . $error->getMessage());
            return ['ok' => false, 'error' => 'The online checkout could not be recorded. Please try again.'];
        }

        AuditLog::record('payment.gateway_started', 'payment', $paymentId, [
            'invoice_id' => (int) $invoice['id'],
            'gateway_tran_id' => $tranId,
        ]);

        return ['ok' => true, 'redirect' => $gatewayUrl];
    }

    /**
     * Validates the gateway callback with SSLCommerz before marking an invoice paid.
     *
     * @return array{ok: bool, message: string, request_id?: int, invoice_id?: int}
     */
    public static function handleCallback(array $input): array
    {
        $tranId = is_string($input['tran_id'] ?? null) ? trim($input['tran_id']) : '';
        $valId = is_string($input['val_id'] ?? null) ? trim($input['val_id']) : '';

        if ($tranId === '') {
            return ['ok' => false, 'message' => 'The payment reference is missing.'];
        }
        $payment = Payment::findByGatewayTran($tranId);
        if (!$payment || $payment['method'] !== 'sslcommerz') {
            return ['ok' => false, 'message' => 'That payment reference is not recognised.'];
        }
        if ($valId === '' || !PaymentSettings::sslcommerzConfigured()) {
            return ['ok' => false, 'message' => 'The payment could not be validated. No payment state has been changed.'];
        }

        // Public callback fields are only lookup hints, including failure/cancellation statuses.
        $validation = self::validate($valId);
        $payload = is_array($validation['json'] ?? null) ? $validation['json'] : [];
        if (!empty($validation['error']) || $payload === []) {
            return ['ok' => false, 'message' => 'Payment validation is unavailable. Please retry confirmation later or contact the firm with your transaction reference.'];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $invoice = Invoice::findForUpdate((int) $payment['invoice_id']);
            $payment = Payment::findForUpdate((int) $payment['id']);
            if (!$invoice || !$payment || (int) $payment['invoice_id'] !== (int) $invoice['id']
                || $payment['method'] !== 'sslcommerz' || $payment['gateway_tran_id'] !== $tranId) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'The related payment or invoice could not be found.'];
            }

            $amount = self::minorAmount($payload['amount'] ?? null);
            $currency = is_string($payload['currency'] ?? null) ? strtoupper($payload['currency']) : '';
            if (!in_array($payload['status'] ?? null, ['VALID', 'VALIDATED'], true)
                || ($payload['tran_id'] ?? null) !== $tranId
                || $amount === null || $amount <= 0
                || $amount !== self::minorAmount($invoice['amount'])
                || $amount !== self::minorAmount($payment['amount'])
                || $currency === '' || $currency !== strtoupper((string) $invoice['currency'])
                || $currency !== strtoupper((string) $payment['currency'])) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'SSLCommerz could not validate this payment. No payment state has been changed.'];
            }
            if ($payment['status'] === 'verified') {
                $pdo->rollBack();
                return ['ok' => true, 'message' => 'This payment is already verified.', 'invoice_id' => (int) $invoice['id']];
            }
            if (!in_array($payment['status'], ['initiated', 'submitted', 'failed'], true)
                || !in_array($invoice['status'], ['sent', 'awaiting_verification'], true)) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'This invoice is no longer open for payment. Contact the firm with your transaction reference for reconciliation.'];
            }

            Payment::setStatus((int) $payment['id'], 'verified', null, is_string($validation['body'] ?? null) ? mb_substr($validation['body'], 0, 20000) : null);
            Payment::updateGateway((int) $payment['id'], $valId, is_string($validation['body'] ?? null) ? mb_substr($validation['body'], 0, 20000) : null);
            Invoice::markPaid((int) $invoice['id']);
            if (!empty($invoice['request_id'])) {
                ServiceRequestMessage::create(
                    (int) $invoice['request_id'],
                    null,
                    'system',
                    'SSLCommerz payment validated for ' . invoice_reference((int) $invoice['id']) . '. The invoice is marked paid.'
                );
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('SSLCommerz callback persistence failed: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'The payment was validated but could not be recorded. Contact the firm with your transaction reference.'];
        }

        AuditLog::record('payment.gateway_verified', 'payment', (int) $payment['id'], [
            'invoice_id' => (int) $invoice['id'],
            'gateway_tran_id' => $tranId,
        ]);
        $verified = Payment::find((int) $payment['id']);
        if ($verified && !empty($verified['submitted_email'])) {
            MailService::paymentVerified($verified, $invoice);
        }

        return [
            'ok' => true,
            'message' => 'Payment validated. Invoice ' . invoice_reference((int) $invoice['id']) . ' is marked paid.',
            'invoice_id' => (int) $invoice['id'],
            'request_id' => !empty($invoice['request_id']) ? (int) $invoice['request_id'] : 0,
        ];
    }

    private static function minorAmount(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        if (!preg_match('/^(\d{1,12})(?:\.(\d{1,2})0*)?$/D', (string) $value, $matches)) {
            return null;
        }
        return (int) $matches[1] * 100 + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    /**
     * @return array{json: array|null, body: string|null, error?: string}
     */
    private static function validate(string $valId): array
    {
        $query = http_build_query([
            'val_id' => $valId,
            'store_id' => (string) config('payments.sslcommerz.store_id', ''),
            'store_passwd' => (string) config('payments.sslcommerz.store_password', ''),
            'format' => 'json',
        ]);
        return self::request(self::gatewayBase() . '/validator/api/validationserverAPI.php?' . $query);
    }

    /**
     * @param array<string, string> $fields
     * @return array{json: array|null, body: string|null, error?: string}
     */
    private static function post(string $url, array $fields): array
    {
        return self::request($url, $fields);
    }

    /**
     * @param array<string, string>|null $fields
     * @return array{json: array|null, body: string|null, error?: string}
     */
    private static function request(string $url, ?array $fields = null): array
    {
        $timeout = 25;
        if (function_exists('curl_init')) {
            $handle = curl_init($url);
            if ($handle === false) {
                return ['json' => null, 'body' => null, 'error' => 'Could not initialise the gateway request.'];
            }
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'SaliheenPortal/1.0',
            ]);
            if ($fields !== null) {
                curl_setopt($handle, CURLOPT_POST, true);
                curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($fields));
            }
            $body = curl_exec($handle);
            $error = curl_error($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            curl_close($handle);
            if ($body === false || $status < 200 || $status >= 300) {
                return ['json' => null, 'body' => null, 'error' => $error !== '' ? $error : 'Gateway request failed.'];
            }
            $json = json_decode((string) $body, true);
            return ['json' => is_array($json) ? $json : null, 'body' => (string) $body];
        }

        $context = stream_context_create([
            'http' => [
                'method' => $fields === null ? 'GET' : 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: SaliheenPortal/1.0\r\n",
                'content' => $fields === null ? '' : http_build_query($fields),
                'timeout' => $timeout,
                'ignore_errors' => true,
                'follow_location' => 0,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = @file_get_contents($url, false, $context);
        if ($body === false || !preg_match('/^HTTP\/\S+ 2\d\d\b/', $http_response_header[0] ?? '')) {
            return ['json' => null, 'body' => null, 'error' => 'Gateway request failed.'];
        }
        $json = json_decode($body, true);
        return ['json' => is_array($json) ? $json : null, 'body' => $body];
    }

    private static function gatewayBase(): string
    {
        $sandbox = (bool) config('payments.sslcommerz.sandbox', true);
        $key = $sandbox ? 'payments.sslcommerz.sandbox_url' : 'payments.sslcommerz.live_url';
        return rtrim((string) config($key, $sandbox ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com'), '/');
    }

    private static function isGatewayUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        return $host === 'sslcommerz.com' || str_ends_with($host, '.sslcommerz.com');
    }
}
