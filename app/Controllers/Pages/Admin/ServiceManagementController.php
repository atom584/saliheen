<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Admin;

use App\Core\Paginator;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\AuditLog;
use App\Models\ClientService;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestDocument;
use App\Models\ServiceRequestMessage;
use App\Models\User;
use App\Services\AdminService;
use App\Services\PaymentSettings;
use App\Services\PortalDataService;
use App\Services\ServiceDocumentService;

final class ServiceManagementController
{
    public static function handle(): void
    {
        $admin = AuthMiddleware::requireAdmin();

        $filters = [
            'service' => isset($_GET['service']) && is_string($_GET['service']) ? trim($_GET['service']) : '',
            'status' => isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '',
            'q' => isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
            'from' => isset($_GET['from']) && is_string($_GET['from']) ? trim($_GET['from']) : '',
            'to' => isset($_GET['to']) && is_string($_GET['to']) ? trim($_GET['to']) : '',
        ];
        foreach (['from', 'to'] as $dateKey) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$dateKey])) {
                $filters[$dateKey] = '';
            }
        }
        $filterQuery = array_filter($filters, static fn (string $value): bool => $value !== '');

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            CsrfMiddleware::require();
            $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
            if (in_array($action, ['review', 'approve', 'reject', 'activate', 'deactivate', 'update'], true)) {
                $result = AdminService::action($action, $_POST, $admin);
                flash($result['ok'] ? 'success' : 'error', $result['message']);
            } else {
                flash('error', 'Unknown service action.');
            }
            $target = '/admin/services';
            if ($filterQuery) {
                $target .= '?' . http_build_query($filterQuery);
            }
            $target .= '#service-requests';
            redirect($target);
        }

        $allServices = Service::all(false);
        $paginator = Paginator::fromRequest(
            ServiceRequest::adminCount($filters),
            20,
            '/admin/services',
            'service-requests'
        );
        $requests = PortalDataService::adminServiceRequests($filters, $paginator->perPage(), $paginator->offset());
        $assignments = PortalDataService::adminServiceAssignments();
        $analytics = PortalDataService::adminServiceAnalytics();
        $stats = PortalDataService::adminPortalStats();
        $flashHtml = render_flash_alerts();
        $maxTrend = 1;
        foreach ($analytics['trend'] as $month) {
            $maxTrend = max($maxTrend, (int) $month['registrations'], (int) $month['requests']);
        }
        $initials = initials_from_name((string) $admin['full_name']);

        View::render('admin/services', compact(
            'admin',
            'filters',
            'filterQuery',
            'allServices',
            'requests',
            'paginator',
            'assignments',
            'analytics',
            'stats',
            'flashHtml',
            'maxTrend',
            'initials'
        ));
    }

    public static function workspace(string $id = ''): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $assignment = ClientService::findForAdmin((int) $id);
        if (!$assignment) {
            flash('error', 'That service assignment could not be found.');
            redirect('/admin/services#assignments');
        }

        $assignmentId = (int) $assignment['id'];
        $request = self::requestForAssignment($assignment);
        $messages = [];
        $documents = [];
        $invoices = [];
        $invoicePayments = [];
        $availability = PaymentSettings::availability();
        $bkashNumber = PaymentSettings::bkashNumber();
        $bankDetails = PaymentSettings::bankDetails();
        $instructions = PaymentSettings::instructions();
        if ($request !== null) {
            $messages = ServiceRequestMessage::forRequest((int) $request['id']);
            $documents = ServiceRequestDocument::forRequest((int) $request['id']);
            $invoices = Invoice::forRequest((int) $request['id']);
            foreach ($invoices as $invoice) {
                $invoicePayments[(int) $invoice['id']] = Payment::forInvoice((int) $invoice['id']);
            }
        }

        $dashboard = [
            'viewer' => 'admin',
            'service' => $assignment,
            'request' => $request,
            'company' => Company::find((int) $assignment['company_id']),
            'contact' => User::find((int) $assignment['user_id']),
            'messages' => $messages,
            'documents' => $documents,
            'invoices' => $invoices,
            'invoicePayments' => $invoicePayments,
            'availability' => $availability,
            'bkashNumber' => $bkashNumber,
            'bankDetails' => $bankDetails,
            'instructions' => $instructions,
            'canCompose' => $request !== null,
            'baseUrl' => url('/admin/services/' . $assignmentId),
            'requestUrl' => $request !== null ? url('/admin/requests/' . (int) $request['id']) : '',
            'billingUrl' => url('/admin/billing'),
            'dashboardUrl' => url('/admin/services'),
            'messageAction' => url('/admin/services/' . $assignmentId),
            'uploadAction' => url('/admin/services/' . $assignmentId),
            'downloadBase' => $request !== null ? url('/admin/requests/' . (int) $request['id'] . '/documents/') : '',
        ];

        View::page('admin/service-workspace', [
            'title' => $assignment['name'] . ' service',
            'sidebarActive' => 'services',
            'crumbLabel' => $assignment['name'],
            'crumbChip' => service_status_label((string) $assignment['status']),
            'crumbChipTone' => service_status_tone((string) $assignment['status']),
            'admin' => $admin,
            'initials' => initials_from_name((string) $admin['full_name']),
            'dashboard' => $dashboard,
        ], 'admin');
    }

    public static function workspaceAction(string $id = ''): void
    {
        $admin = AuthMiddleware::requireAdmin();
        $assignment = ClientService::findForAdmin((int) $id);
        if (!$assignment) {
            flash('error', 'That service assignment could not be found.');
            redirect('/admin/services#assignments');
        }

        $assignmentId = (int) $assignment['id'];
        $back = '/admin/services/' . $assignmentId;
        $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

        if (in_array($action, ['message', 'upload'], true)) {
            $request = self::requestForAssignment($assignment);
            if ($request === null) {
                flash('error', 'This service has no linked request thread yet.');
                redirect($back);
            }
            $requestId = (int) $request['id'];
            if ($action === 'message') {
                $body = is_string($_POST['message'] ?? null) ? trim((string) $_POST['message']) : '';
                if (mb_strlen($body) < 2) {
                    flash('error', 'Write a message before sending.');
                    redirect($back . '#conversation');
                }
                ServiceRequestMessage::create($requestId, (int) $admin['id'], 'admin', mb_substr($body, 0, 4000));
                AuditLog::record('service_request.admin_message', 'service_request', $requestId, [
                    'company_id' => (int) $assignment['company_id'],
                    'source' => 'service_dashboard',
                ]);
                flash('success', 'Message added to the service conversation.');
                redirect($back . '#conversation');
            }

            $result = ServiceDocumentService::store($requestId, (int) $admin['id'], 'admin', $_FILES['documents'] ?? []);
            if ($result['saved'] > 0) {
                AuditLog::record('service_request.documents_uploaded', 'service_request', $requestId, [
                    'company_id' => (int) $assignment['company_id'],
                    'role' => 'admin',
                    'count' => $result['saved'],
                ]);
                flash('success', $result['saved'] . ' document' . ($result['saved'] === 1 ? '' : 's') . ' uploaded.');
            }
            if ($result['errors'] !== []) {
                flash('error', implode(' ', $result['errors']));
            }
            if ($result['saved'] === 0 && $result['errors'] === []) {
                flash('error', 'Choose at least one document to upload.');
            }
            redirect($back . '#documents');
        }

        if (in_array($action, ['update', 'activate', 'deactivate'], true)) {
            $result = AdminService::action($action, array_merge($_POST, ['assignment_id' => $assignmentId]), $admin);
            flash($result['ok'] ? 'success' : 'error', $result['message']);
            redirect($back . '#admin-controls');
        }

        flash('error', 'Unknown service dashboard action.');
        redirect($back);
    }

    /**
     * @param array<string, mixed> $assignment
     * @return array<string, mixed>|null
     */
    private static function requestForAssignment(array $assignment): ?array
    {
        if (empty($assignment['request_id'])) {
            return null;
        }
        $request = ServiceRequest::findForAdmin((int) $assignment['request_id']);
        if (!$request
            || (int) $request['company_id'] !== (int) $assignment['company_id']
            || (int) $request['service_id'] !== (int) $assignment['service_id']
        ) {
            return null;
        }
        return $request;
    }
}
