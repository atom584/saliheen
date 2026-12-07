<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\Paginator;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Services\BillingService;
use App\Services\ClientPortalService;
use App\Services\PaymentService;
use App\Services\PaymentSettings;

final class BillingController
{
    public static function index(): void
    {
        $user = AuthMiddleware::requireClient();
        $companyId = (int) $user['company_id'];

        $txFilters = [
            'status' => isset($_GET['tx_status']) && is_string($_GET['tx_status']) ? trim($_GET['tx_status']) : '',
            'q' => isset($_GET['tx_q']) && is_string($_GET['tx_q']) ? trim($_GET['tx_q']) : '',
        ];
        $txPaginator = Paginator::fromRequest(
            Payment::historyCount($companyId, $txFilters),
            10,
            '/client/billing',
            'transactions',
            'txpage'
        );

        self::render('client/billing', [
            'title' => 'Subscription & Billing',
            'sidebarActive' => 'billing',
            'crumbLabel' => 'Subscription & Billing',
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'invoices' => Invoice::forCompany($companyId),
            'transactions' => Payment::history($companyId, $txFilters, $txPaginator->perPage(), $txPaginator->offset()),
            'txFilters' => $txFilters,
            'txPaginator' => $txPaginator,
            'txTotals' => Payment::historyTotals($companyId),
            'summary' => Invoice::companySummary($companyId),
            'subscriptions' => ClientPortalService::subscriptions($companyId),
            'availability' => PaymentSettings::availability(),
            'bkashNumber' => PaymentSettings::bkashNumber(),
            'bankDetails' => PaymentSettings::bankDetails(),
            'instructions' => PaymentSettings::instructions(),
        ]);
    }

    public static function submitManual(string $id = '', string $invoiceId = ''): void
    {
        $user = AuthMiddleware::requireClient();
        $request = ServiceRequest::findForCompany((int) $id, (int) $user['company_id']);
        $invoice = Invoice::findForCompany((int) $invoiceId, (int) $user['company_id']);
        if (!$request || !$invoice || (int) ($invoice['request_id'] ?? 0) !== (int) $request['id']) {
            flash('error', 'That invoice could not be found.');
            redirect('/client/billing');
        }

        $method = is_string($_POST['method'] ?? null) ? (string) $_POST['method'] : '';
        $reference = is_string($_POST['reference'] ?? null) ? (string) $_POST['reference'] : '';
        $note = is_string($_POST['note'] ?? null) ? (string) $_POST['note'] : '';

        $result = BillingService::submitManualPayment($invoice, $user, $method, $reference, $note);
        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/client/requests/' . (int) $request['id'] . '#invoices');
    }

    public static function checkout(string $id = '', string $invoiceId = ''): void
    {
        $user = AuthMiddleware::requireClient();
        $request = ServiceRequest::findForCompany((int) $id, (int) $user['company_id']);
        $invoice = Invoice::findForCompany((int) $invoiceId, (int) $user['company_id']);
        if (!$request || !$invoice || (int) ($invoice['request_id'] ?? 0) !== (int) $request['id']) {
            flash('error', 'That invoice could not be found.');
            redirect('/client/billing');
        }

        $result = PaymentService::startSslcommerz($invoice, $user, (string) $request['service_name']);
        if (!$result['ok']) {
            flash('error', $result['error'] ?? 'The online checkout could not be started.');
            redirect('/client/requests/' . (int) $request['id'] . '#invoices');
        }

        redirect((string) $result['redirect']);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function render(string $template, array $data): void
    {
        View::page($template, $data, 'portal');
    }
}
