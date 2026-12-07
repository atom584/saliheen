<?php
declare(strict_types=1);

namespace App\Services;

use App\Database\Database;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ServicePackage;
use App\Models\ServiceRequestMessage;
use App\Models\User;
use DateTime;
use Throwable;

final class BillingService
{
    private const KINDS = ['consultation', 'package', 'advance', 'custom_quote', 'recurring'];

    /**
     * @return array{ok: bool, message: string, invoice_id?: int}
     */
    public static function createInvoice(array $request, array $input, array $admin): array
    {
        $kind = is_string($input['kind'] ?? null) ? $input['kind'] : 'package';
        if (!in_array($kind, self::KINDS, true)) {
            return ['ok' => false, 'message' => 'Choose a valid invoice type.'];
        }

        $amount = self::amount($input['amount'] ?? null);
        if ($amount === null) {
            return ['ok' => false, 'message' => 'Enter an amount greater than zero, up to BDT 9,999,999.'];
        }

        $description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
        $serviceName = trim((string) ($request['service_name'] ?? ''));
        if ($description === '') {
            $description = $serviceName;
        }
        if ($serviceName !== '' && $description !== '' && mb_stripos($description, $serviceName) === false) {
            $description = $serviceName . ' — ' . $description;
        }
        if (mb_strlen($description) < 3) {
            return ['ok' => false, 'message' => 'Add a short description for the invoice.'];
        }
        $description = mb_substr($description, 0, 255);

        $dueDate = self::date($input['due_date'] ?? null);
        $packageId = (int) ($input['package_id'] ?? 0);
        $packageId = $packageId > 0 ? $packageId : null;
        if ($packageId !== null && ServicePackage::find($packageId) === null) {
            return ['ok' => false, 'message' => 'Choose a valid linked package.'];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $invoiceId = Invoice::create(
                (int) $request['company_id'],
                (int) $request['id'],
                $packageId,
                $kind,
                $description,
                $amount,
                $dueDate,
                (int) $admin['id']
            );
            ServiceRequestMessage::create(
                (int) $request['id'],
                (int) $admin['id'],
                'admin',
                'Invoice ' . invoice_reference($invoiceId) . ' issued: ' . $description . ' — ' . money($amount) . '.'
            );
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Invoice creation failed: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'The invoice could not be created. Apply the latest database migration and try again.'];
        }

        AuditLog::record('invoice.issued', 'invoice', $invoiceId, [
            'request_id' => (int) $request['id'],
            'company_id' => (int) $request['company_id'],
            'amount' => $amount,
            'kind' => $kind,
        ]);

        $user = User::find((int) $request['user_id']);
        if ($user) {
            MailService::invoiceIssued($user, [
                'reference' => invoice_reference($invoiceId),
                'description' => $description,
                'amount' => $amount,
                'currency' => (string) config('payments.currency', 'BDT'),
            ], (int) $request['id']);
        }

        return ['ok' => true, 'message' => 'Invoice ' . invoice_reference($invoiceId) . ' issued to ' . $request['company_name'] . '.', 'invoice_id' => $invoiceId];
    }

    /**
     * Client advice for a personal bKash payment or a bank transfer.
     *
     * @return array{ok: bool, message: string}
     */
    public static function submitManualPayment(array $invoice, array $user, string $method, string $reference, string $note): array
    {
        if (!in_array($method, ['bkash', 'bank'], true)) {
            return ['ok' => false, 'message' => 'Choose bKash or bank transfer.'];
        }
        $reference = trim($reference);
        if (mb_strlen($reference) < 4 || mb_strlen($reference) > 160) {
            return ['ok' => false, 'message' => 'Enter the bKash transaction ID or bank transfer reference.'];
        }
        $note = mb_substr(trim($note), 0, 500);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $invoice = Invoice::findForUpdate((int) $invoice['id']);
            if (!$invoice || $invoice['status'] !== 'sent') {
                $pdo->rollBack();
                $message = match ($invoice['status'] ?? '') {
                    'paid' => 'This invoice is already paid.',
                    'awaiting_verification' => 'A payment for this invoice is already awaiting verification.',
                    default => 'This invoice is not open for payment.',
                };
                return ['ok' => false, 'message' => $message];
            }
            $paymentId = Payment::create(
                (int) $invoice['id'],
                (int) $invoice['company_id'],
                (int) $user['id'],
                $method,
                (string) $invoice['amount'],
                $reference,
                null,
                $note !== '' ? $note : null,
                currency: (string) $invoice['currency']
            );
            Invoice::setStatus((int) $invoice['id'], 'awaiting_verification');
            if (!empty($invoice['request_id'])) {
                ServiceRequestMessage::create(
                    (int) $invoice['request_id'],
                    (int) $user['id'],
                    'client',
                    'Payment advice submitted for ' . invoice_reference((int) $invoice['id']) . ' by ' . payment_method_label($method) . ' (ref ' . $reference . '). Awaiting firm verification.'
                );
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Manual payment submission failed: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'The payment advice could not be saved. Please try again.'];
        }

        AuditLog::record('payment.submitted', 'payment', $paymentId, [
            'invoice_id' => (int) $invoice['id'],
            'company_id' => (int) $invoice['company_id'],
            'method' => $method,
        ]);

        return ['ok' => true, 'message' => 'Payment advice submitted. The firm will verify it before the invoice is marked paid.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public static function verifyPayment(int $paymentId, array $admin): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $payment = Payment::find($paymentId);
            if (!$payment) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'That payment record no longer exists.'];
            }
            $invoice = Invoice::findForUpdate((int) $payment['invoice_id']);
            $payment = Payment::findForUpdate($paymentId);
            if (!$invoice || !$payment || (int) $payment['invoice_id'] !== (int) $invoice['id']) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'The related payment or invoice no longer exists.'];
            }
            if ($payment['status'] === 'verified') {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'That payment is already verified.'];
            }
            if ($payment['status'] !== 'submitted' || !in_array($payment['method'], ['bkash', 'bank'], true)) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Only submitted bKash or bank payment advice can be manually verified.'];
            }
            if (!in_array($invoice['status'], ['sent', 'awaiting_verification'], true)) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'That invoice is not open for payment.'];
            }
            if ((string) $payment['amount'] !== (string) $invoice['amount']
                || (string) $payment['currency'] !== (string) $invoice['currency']) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'The payment amount does not match the invoice. Reject it and ask the client to confirm.'];
            }

            Payment::setStatus($paymentId, 'verified', (int) $admin['id']);
            Invoice::markPaid((int) $invoice['id']);
            if (!empty($invoice['request_id'])) {
                ServiceRequestMessage::create(
                    (int) $invoice['request_id'],
                    (int) $admin['id'],
                    'admin',
                    'Payment verified for ' . invoice_reference((int) $invoice['id']) . '. The invoice is now marked paid.'
                );
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Payment verification failed: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'The payment could not be verified. Please try again.'];
        }

        AuditLog::record('payment.verified', 'payment', $paymentId, [
            'invoice_id' => (int) $payment['invoice_id'],
            'company_id' => (int) $payment['company_id'],
        ]);
        $verified = Payment::find($paymentId);
        if ($verified && !empty($verified['submitted_email'])) {
            MailService::paymentVerified($verified, Invoice::find((int) $payment['invoice_id']) ?? []);
        }

        return ['ok' => true, 'message' => 'Payment verified and invoice ' . invoice_reference((int) $payment['invoice_id']) . ' marked paid.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public static function rejectPayment(int $paymentId, array $admin, string $reason): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $payment = Payment::find($paymentId);
            if (!$payment) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'That payment record no longer exists.'];
            }
            $invoice = Invoice::findForUpdate((int) $payment['invoice_id']);
            $payment = Payment::findForUpdate($paymentId);
            if (!$invoice || !$payment || (int) $payment['invoice_id'] !== (int) $invoice['id']) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'The related payment or invoice no longer exists.'];
            }
            if ($payment['status'] !== 'submitted' || !in_array($payment['method'], ['bkash', 'bank'], true)) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Only submitted bKash or bank payment advice can be rejected.'];
            }

            Payment::setStatus($paymentId, 'rejected', (int) $admin['id'], $reason !== '' ? json_encode(['rejection_reason' => $reason]) : null);
            $pendingStmt = $pdo->prepare("SELECT id FROM payments WHERE invoice_id = :id AND status = 'submitted' AND method IN ('bkash', 'bank') FOR UPDATE");
            $pendingStmt->execute([':id' => (int) $invoice['id']]);
            if ($pendingStmt->fetchAll() === [] && $invoice['status'] === 'awaiting_verification') {
                Invoice::setStatus((int) $invoice['id'], 'sent');
            }
            if (!empty($invoice['request_id'])) {
                ServiceRequestMessage::create(
                    (int) $invoice['request_id'],
                    (int) $admin['id'],
                    'admin',
                    'Payment advice for ' . invoice_reference((int) $invoice['id']) . ' could not be verified.' . ($reason !== '' ? ' ' . $reason : '')
                );
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Payment rejection failed: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'The payment could not be rejected. Please try again.'];
        }

        AuditLog::record('payment.rejected', 'payment', $paymentId, ['invoice_id' => (int) $payment['invoice_id']]);
        return ['ok' => true, 'message' => 'Payment rejected. The invoice is open again if no other advice is pending.'];
    }

    /**
     * Records a payment the firm has already received and confirmed offline.
     *
     * @return array{ok: bool, message: string}
     */
    public static function recordAdminReceipt(array $invoice, array $admin, string $method, string $reference, string $note): array
    {
        if (!in_array($method, ['bkash', 'bank'], true)) {
            return ['ok' => false, 'message' => 'Choose bKash or bank transfer.'];
        }
        $requestUserId = !empty($invoice['request_user_id']) ? (int) $invoice['request_user_id'] : null;
        $reference = trim($reference);
        if (mb_strlen($reference) < 4) {
            return ['ok' => false, 'message' => 'Enter the receipt or transfer reference.'];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $invoice = Invoice::findForUpdate((int) $invoice['id']);
            if (!$invoice || !in_array($invoice['status'], ['sent', 'awaiting_verification'], true)) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'This invoice is not open for payment.'];
            }
            $paymentId = Payment::create(
                (int) $invoice['id'],
                (int) $invoice['company_id'],
                $requestUserId,
                $method,
                (string) $invoice['amount'],
                $reference,
                null,
                $note !== '' ? $note : null,
                currency: (string) $invoice['currency']
            );
            Payment::setStatus($paymentId, 'verified', (int) $admin['id']);
            Invoice::markPaid((int) $invoice['id']);
            if (!empty($invoice['request_id'])) {
                ServiceRequestMessage::create(
                    (int) $invoice['request_id'],
                    (int) $admin['id'],
                    'admin',
                    'Payment received and verified for ' . invoice_reference((int) $invoice['id']) . '. The invoice is now marked paid.'
                );
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin receipt recording failed: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'The receipt could not be recorded. Please try again.'];
        }

        AuditLog::record('payment.recorded', 'payment', $paymentId, [
            'invoice_id' => (int) $invoice['id'],
            'company_id' => (int) $invoice['company_id'],
            'method' => $method,
        ]);
        return ['ok' => true, 'message' => 'Receipt recorded and invoice ' . invoice_reference((int) $invoice['id']) . ' marked paid.'];
    }

    public static function amount(mixed $value): ?string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        $normalized = str_replace([',', ' '], '', (string) $value);
        if (!is_numeric($normalized)) {
            return null;
        }
        $amount = (float) $normalized;
        if ($amount <= 0 || $amount > 9999999.99) {
            return null;
        }
        return number_format($amount, 2, '.', '');
    }

    public static function date(mixed $value): ?string
    {
        $date = is_string($value) ? trim($value) : '';
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date ? $date : null;
    }
}
