<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Admin;

use App\Core\Paginator;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\BillingService;
use App\Services\PaymentSettings;

final class BillingController
{
    public static function index(): void
    {
        $admin = AuthMiddleware::requireAdmin();

        $filters = [
            'status' => isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '',
            'q' => isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
        ];

        $txFilters = [
            'status' => isset($_GET['tx_status']) && is_string($_GET['tx_status']) ? trim($_GET['tx_status']) : '',
            'method' => isset($_GET['tx_method']) && is_string($_GET['tx_method']) ? trim($_GET['tx_method']) : '',
            'q' => isset($_GET['tx_q']) && is_string($_GET['tx_q']) ? trim($_GET['tx_q']) : '',
        ];

        $paginator = Paginator::fromRequest(
            Invoice::adminCount($filters),
            20,
            '/admin/billing',
            'invoices'
        );
        $invoices = Invoice::adminList($filters, $paginator->perPage(), $paginator->offset());
        $pending = Payment::pendingForAdmin();
        $txPaginator = Paginator::fromRequest(
            Payment::historyCount(null, $txFilters),
            15,
            '/admin/billing',
            'history',
            'txpage'
        );
        $transactions = Payment::history(null, $txFilters, $txPaginator->perPage(), $txPaginator->offset());

        View::page('admin/billing', [
            'title' => 'Billing & Payments',
            'sidebarActive' => 'billing',
            'crumbLabel' => 'Billing & Payments',
            'crumbChip' => 'Awaiting ' . count($pending),
            'crumbChipTone' => $pending !== [] ? 'med' : 'ok',
            'admin' => $admin,
            'initials' => initials_from_name((string) $admin['full_name']),
            'filters' => $filters,
            'invoices' => $invoices,
            'paginator' => $paginator,
            'summary' => Invoice::adminSummary(),
            'pending' => $pending,
            'txFilters' => $txFilters,
            'txPaginator' => $txPaginator,
            'transactions' => $transactions,
            'txTotals' => Payment::historyTotals(null),
            'availability' => PaymentSettings::availability(),
            'bkashNumber' => PaymentSettings::bkashNumber(),
            'bankDetails' => PaymentSettings::bankDetails(),
            'instructions' => PaymentSettings::instructions(),
        ], 'admin');
    }

    public static function handle(): void
    {
        $admin = AuthMiddleware::requireAdmin();
        CsrfMiddleware::require();

        $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
        $paymentId = isset($_POST['payment_id']) ? (int) $_POST['payment_id'] : 0;
        $back = '/admin/billing#pending';

        if ($action === 'verify-payment') {
            $result = BillingService::verifyPayment($paymentId, $admin);
        } elseif ($action === 'reject-payment') {
            $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
            $result = BillingService::rejectPayment($paymentId, $admin, mb_substr($reason, 0, 500));
        } else {
            flash('error', 'Unknown billing action.');
            redirect($back);
        }

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect($back);
    }
}
