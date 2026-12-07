<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\Paginator;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLog;
use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ServiceContent;
use App\Models\ServicePackage;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestDocument;
use App\Models\ServiceRequestMessage;
use App\Services\PaymentSettings;
use App\Services\ServiceAssignmentService;
use App\Services\ServiceCatalogService;
use App\Services\ServiceDocumentService;

final class RequestController
{
    public static function index(): void
    {
        $user = AuthMiddleware::requireClient();
        $companyId = (int) $user['company_id'];
        $paginator = Paginator::fromRequest(
            ServiceRequest::countForCompany($companyId),
            12,
            '/client/requests'
        );
        $requests = ServiceRequest::forCompany($companyId, $paginator->perPage(), $paginator->offset());
        $counts = ServiceRequest::statusCountsForCompany($companyId);

        $activeServices = 0;
        foreach (ClientService::forCompany($companyId) as $assignment) {
            if ($assignment['status'] === 'active') {
                $activeServices++;
            }
        }

        self::render('client/requests', [
            'title' => 'Service Requests',
            'sidebarActive' => 'requests',
            'crumbLabel' => 'Service Requests',
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'requests' => $requests,
            'paginator' => $paginator,
            'counts' => $counts,
            'activeServices' => $activeServices,
        ]);
    }

    public static function create(): void
    {
        $user = AuthMiddleware::requireClient();
        $services = ServiceCatalogService::all();

        $slug = isset($_GET['service']) && is_string($_GET['service']) ? strtolower(trim($_GET['service'])) : '';
        $service = null;
        if ($slug !== '') {
            $service = ServiceCatalogService::bySlug($slug);
            if (!$service) {
                flash('error', 'That service is not available. Choose one from the service catalogue.');
                redirect('/client/requests/new');
            }
        }

        $packages = $service ? ServicePackage::forService((int) $service['id']) : [];
        $content = $service ? ServiceContent::published((int) $service['id']) : null;

        $draft = $_SESSION['request_draft'] ?? [];
        unset($_SESSION['request_draft']);
        if (!is_array($draft) || (int) ($draft['service_id'] ?? 0) !== (int) ($service['id'] ?? 0)) {
            $draft = [];
        }

        self::render('client/request-new', [
            'title' => 'Request a Service',
            'sidebarActive' => 'requests',
            'crumbLabel' => 'Request a Service',
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'services' => $services,
            'service' => $service,
            'packages' => $packages,
            'content' => $content,
            'draft' => $draft,
        ]);
    }

    public static function store(): void
    {
        $user = AuthMiddleware::requireClient();
        $serviceId = isset($_POST['service_id']) ? (int) $_POST['service_id'] : 0;
        $service = ServiceCatalogService::byId($serviceId);
        if (!$service || $service['status'] !== 'active') {
            flash('error', 'That service is not available.');
            redirect('/client/requests/new');
        }

        $description = is_string($_POST['requirements'] ?? null) ? trim((string) $_POST['requirements']) : '';
        $packageId = isset($_POST['package_id']) ? (int) $_POST['package_id'] : 0;

        $back = '/client/requests/new?service=' . rawurlencode((string) $service['slug']);
        if (mb_strlen($description) < 20) {
            $_SESSION['request_draft'] = [
                'service_id' => $serviceId,
                'requirements' => $description,
                'package_id' => $packageId,
            ];
            flash('error', 'Describe what you need in at least 20 characters.');
            redirect($back);
        }

        $result = ServiceAssignmentService::requestAdditional(
            $user,
            $serviceId,
            mb_substr($description, 0, 4000),
            $packageId > 0 ? $packageId : null
        );
        if (!$result['ok'] || empty($result['request_id'])) {
            $_SESSION['request_draft'] = [
                'service_id' => $serviceId,
                'requirements' => $description,
                'package_id' => $packageId,
            ];
            flash('error', $result['message']);
            redirect($back);
        }

        $requestId = (int) $result['request_id'];
        $upload = ServiceDocumentService::store($requestId, (int) $user['id'], 'client', $_FILES['documents'] ?? []);
        $errors = $upload['errors'];
        if ($upload['saved'] > 0) {
            AuditLog::record('service_request.documents_uploaded', 'service_request', $requestId, [
                'company_id' => (int) $user['company_id'],
                'count' => $upload['saved'],
            ]);
        }

        $message = $result['message'];
        if ($upload['saved'] > 0) {
            $message .= ' ' . $upload['saved'] . ' document' . ($upload['saved'] === 1 ? '' : 's') . ' attached.';
        }
        flash('success', $message);
        if ($errors !== []) {
            flash('error', implode(' ', $errors));
        }
        redirect('/client/requests/' . $requestId);
    }

    public static function show(string $id = ''): void
    {
        $user = AuthMiddleware::requireClient();
        $request = ServiceRequest::findForCompany((int) $id, (int) $user['company_id']);
        if (!$request) {
            flash('error', 'That service request could not be found.');
            redirect('/client/requests');
        }

        $assignment = null;
        foreach (ClientService::forCompany((int) $user['company_id']) as $row) {
            if ((int) $row['service_id'] === (int) $request['service_id']) {
                $assignment = $row;
                break;
            }
        }

        $invoices = Invoice::forRequest((int) $request['id']);
        $invoicePayments = [];
        foreach ($invoices as $invoice) {
            $invoicePayments[(int) $invoice['id']] = Payment::forInvoice((int) $invoice['id']);
        }

        $availability = PaymentSettings::availability();
        $requestStatus = (string) $request['status'];

        self::render('client/request-detail', [
            'title' => service_request_ref((int) $request['id']),
            'sidebarActive' => 'requests',
            'crumbLabel' => service_request_ref((int) $request['id']),
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'request' => $request,
            'assignment' => $assignment,
            'messages' => ServiceRequestMessage::forRequest((int) $request['id']),
            'documents' => ServiceRequestDocument::forRequest((int) $request['id']),
            'invoices' => $invoices,
            'invoicePayments' => $invoicePayments,
            'availability' => $availability,
            'bkashNumber' => PaymentSettings::bkashNumber(),
            'bankDetails' => PaymentSettings::bankDetails(),
            'instructions' => PaymentSettings::instructions(),
            'canReply' => in_array($requestStatus, ['pending', 'under_review', 'approved'], true),
        ]);
    }

    public static function message(string $id = ''): void
    {
        $user = AuthMiddleware::requireClient();
        $request = ServiceRequest::findForCompany((int) $id, (int) $user['company_id']);
        if (!$request) {
            flash('error', 'That service request could not be found.');
            redirect('/client/requests');
        }

        if (!in_array((string) $request['status'], ['pending', 'under_review', 'approved'], true)) {
            flash('error', 'This request is closed. Start a new request if you need further assistance.');
            redirect('/client/requests/' . (int) $request['id']);
        }

        $body = is_string($_POST['message'] ?? null) ? trim((string) $_POST['message']) : '';
        if (mb_strlen($body) < 2) {
            flash('error', 'Write a message before sending.');
            redirect('/client/requests/' . (int) $request['id'] . '#conversation');
        }

        $body = mb_substr($body, 0, 4000);
        ServiceRequestMessage::create((int) $request['id'], (int) $user['id'], 'client', $body);
        AuditLog::record('service_request.client_message', 'service_request', (int) $request['id'], [
            'company_id' => (int) $user['company_id'],
        ]);

        flash('success', 'Your message was added to the request thread.');
        redirect('/client/requests/' . (int) $request['id'] . '#conversation');
    }

    public static function upload(string $id = ''): void
    {
        $user = AuthMiddleware::requireClient();
        $request = ServiceRequest::findForCompany((int) $id, (int) $user['company_id']);
        if (!$request) {
            flash('error', 'That service request could not be found.');
            redirect('/client/requests');
        }

        $result = ServiceDocumentService::store((int) $request['id'], (int) $user['id'], 'client', $_FILES['documents'] ?? []);
        if ($result['saved'] > 0) {
            AuditLog::record('service_request.documents_uploaded', 'service_request', (int) $request['id'], [
                'company_id' => (int) $user['company_id'],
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

        redirect('/client/requests/' . (int) $request['id'] . '#documents');
    }

    public static function download(string $id = '', string $documentId = ''): void
    {
        $user = AuthMiddleware::requireClient();
        $request = ServiceRequest::findForCompany((int) $id, (int) $user['company_id']);
        if (!$request) {
            flash('error', 'That document could not be found.');
            redirect('/client/requests');
        }

        $document = ServiceRequestDocument::find((int) $documentId);
        if (!$document
            || (int) $document['request_id'] !== (int) $request['id']
            || (int) $document['company_id'] !== (int) $user['company_id']
        ) {
            flash('error', 'That document could not be found.');
            redirect('/client/requests/' . (int) $request['id'] . '#documents');
        }

        $path = ServiceDocumentService::absolutePath((string) $document['stored_name']);
        if ($path === null) {
            flash('error', 'That document is no longer available. Contact the firm.');
            redirect('/client/requests/' . (int) $request['id'] . '#documents');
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
     * @param array<string, mixed> $data
     */
    private static function render(string $template, array $data): void
    {
        View::page($template, $data, 'portal');
    }
}
