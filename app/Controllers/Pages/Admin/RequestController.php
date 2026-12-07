<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Admin;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ServicePackage;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestDocument;
use App\Models\ServiceRequestMessage;
use App\Services\AdminService;
use App\Services\BillingService;
use App\Services\PaymentSettings;
use App\Services\ServiceDocumentService;

final class RequestController
{
    public static function show(string $id = ''): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $request = ServiceRequest::findForAdmin((int) $id);
        if (!$request) {
            flash('error', 'That service request could not be found.');
            redirect('/admin/services#service-requests');
        }

        self::render($admin, $request);
    }

    public static function update(string $id = ''): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $request = ServiceRequest::findForAdmin((int) $id);
        if (!$request) {
            flash('error', 'That service request could not be found.');
            redirect('/admin/services#service-requests');
        }

        $requestId = (int) $request['id'];
        $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
        $back = '/admin/requests/' . $requestId;

        switch ($action) {
            case 'review':
            case 'approve':
            case 'reject':
            case 'request_info':
                $result = AdminService::action($action, array_merge($_POST, ['request_id' => $requestId]), $admin);
                flash($result['ok'] ? 'success' : 'error', $result['message']);
                redirect($back . ($action === 'request_info' ? '#conversation' : '#review'));

            case 'issue-invoice':
                $result = BillingService::createInvoice($request, $_POST, $admin);
                flash($result['ok'] ? 'success' : 'error', $result['message']);
                redirect($back . '#billing');

            case 'record-receipt':
                $invoice = self::invoiceForRequest($request, (int) ($_POST['invoice_id'] ?? 0));
                if (!$invoice) {
                    flash('error', 'That invoice does not belong to this request.');
                    redirect($back . '#billing');
                }
                $result = BillingService::recordAdminReceipt(
                    array_merge($invoice, ['request_user_id' => (int) $request['user_id']]),
                    $admin,
                    is_string($_POST['method'] ?? null) ? $_POST['method'] : '',
                    is_string($_POST['reference'] ?? null) ? $_POST['reference'] : '',
                    is_string($_POST['note'] ?? null) ? $_POST['note'] : ''
                );
                flash($result['ok'] ? 'success' : 'error', $result['message']);
                redirect($back . '#billing');

            case 'verify-payment':
            case 'reject-payment':
                $payment = self::paymentForRequest($request, (int) ($_POST['payment_id'] ?? 0));
                if (!$payment) {
                    flash('error', 'That payment does not belong to this request.');
                    redirect($back . '#billing');
                }
                if ($action === 'verify-payment') {
                    $result = BillingService::verifyPayment((int) $payment['id'], $admin);
                } else {
                    $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
                    $result = BillingService::rejectPayment((int) $payment['id'], $admin, mb_substr($reason, 0, 500));
                }
                flash($result['ok'] ? 'success' : 'error', $result['message']);
                redirect($back . '#billing');

            case 'message':
                $body = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
                if (mb_strlen($body) < 2) {
                    flash('error', 'Write a message before sending.');
                    redirect($back . '#conversation');
                }
                ServiceRequestMessage::create($requestId, (int) $admin['id'], 'admin', mb_substr($body, 0, 4000));
                AuditLog::record('service_request.admin_message', 'service_request', $requestId, [
                    'company_id' => (int) $request['company_id'],
                ]);
                flash('success', 'Message added to the request thread.');
                redirect($back . '#conversation');

            case 'upload':
                $result = ServiceDocumentService::store($requestId, (int) $admin['id'], 'admin', $_FILES['documents'] ?? []);
                if ($result['saved'] > 0) {
                    AuditLog::record('service_request.documents_uploaded', 'service_request', $requestId, [
                        'company_id' => (int) $request['company_id'],
                        'role' => 'admin',
                        'count' => $result['saved'],
                    ]);
                    flash('success', $result['saved'] . ' document' . ($result['saved'] === 1 ? '' : 's') . ' uploaded.');
                }
                if ($result['errors'] !== []) {
                    flash('error', implode(' ', $result['errors']));
                }
                redirect($back . '#documents');

            default:
                flash('error', 'Unknown request action.');
                redirect($back);
        }
    }

    public static function download(string $id = '', string $documentId = ''): void
    {
        AuthMiddleware::requireAdmin();
        $request = ServiceRequest::findForAdmin((int) $id);
        $document = ServiceRequestDocument::find((int) $documentId);
        if (!$request || !$document || (int) $document['request_id'] !== (int) $request['id']) {
            flash('error', 'That document could not be found.');
            redirect('/admin/services#service-requests');
        }

        $path = ServiceDocumentService::absolutePath((string) $document['stored_name']);
        if ($path === null) {
            flash('error', 'That document is no longer available.');
            redirect('/admin/requests/' . (int) $request['id'] . '#documents');
        }

        $name = (string) $document['original_name'];
        $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $name) ?: 'document';
        header('Content-Type: ' . (string) $document['mime_type']);
        header('Content-Length: ' . (string) filesize($path));
        header("Content-Disposition: attachment; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    /**
     * @param array<string, mixed> $request
     */
    private static function invoiceForRequest(array $request, int $invoiceId): ?array
    {
        $invoice = Invoice::find($invoiceId);
        if (!$invoice
            || (int) ($invoice['request_id'] ?? 0) !== (int) $request['id']
            || (int) $invoice['company_id'] !== (int) $request['company_id']
        ) {
            return null;
        }
        return $invoice;
    }

    /**
     * @param array<string, mixed> $request
     */
    private static function paymentForRequest(array $request, int $paymentId): ?array
    {
        $payment = Payment::find($paymentId);
        if (!$payment || (int) $payment['invoice_company'] !== (int) $request['company_id']) {
            return null;
        }
        $invoice = Invoice::find((int) $payment['invoice_id']);
        if (!$invoice || (int) ($invoice['request_id'] ?? 0) !== (int) $request['id']) {
            return null;
        }
        return $payment;
    }

    /**
     * @param array<string, mixed> $admin
     * @param array<string, mixed> $request
     */
    private static function render(array $admin, array $request): void
    {
        $invoices = Invoice::forRequest((int) $request['id']);
        $invoicePayments = [];
        foreach ($invoices as $invoice) {
            $invoicePayments[(int) $invoice['id']] = Payment::forInvoice((int) $invoice['id']);
        }

        View::page('admin/request-detail', [
            'title' => service_request_ref((int) $request['id']),
            'sidebarActive' => 'services',
            'crumbLabel' => service_request_ref((int) $request['id']),
            'crumbChip' => request_status_label((string) $request['status']),
            'crumbChipTone' => match ($request['status']) {
                'approved' => 'ok',
                'rejected' => 'high',
                'under_review' => 'info',
                default => 'med',
            },
            'admin' => $admin,
            'initials' => initials_from_name((string) $admin['full_name']),
            'request' => $request,
            'packages' => ServicePackage::forFirm(false),
            'invoices' => $invoices,
            'invoicePayments' => $invoicePayments,
            'messages' => ServiceRequestMessage::forRequest((int) $request['id']),
            'documents' => ServiceRequestDocument::forRequest((int) $request['id']),
            'availability' => PaymentSettings::availability(),
            'bkashNumber' => PaymentSettings::bkashNumber(),
            'bankDetails' => PaymentSettings::bankDetails(),
        ], 'admin');
    }
}
