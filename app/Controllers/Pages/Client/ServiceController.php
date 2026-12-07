<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\ClientService;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestDocument;
use App\Models\ServiceRequestMessage;
use App\Services\ClientPortalService;
use App\Services\PaymentSettings;

final class ServiceController
{
    public static function handle(string $slug = ''): void
    {
        $user = AuthMiddleware::requireClient();
        $slug = strtolower(trim($slug));
        if ($slug === '') {
            self::index();

            return;
        }
        if (!preg_match('/^[a-z0-9-]{1,80}$/', $slug)) {
            http_response_code(404);
            exit('Service not found.');
        }

        $service = ClientService::activeForCompany((int) $user['company_id'], $slug);
        $navServices = ClientService::forCompany((int) $user['company_id']);
        $assigned = null;
        foreach ($navServices as $row) {
            if ($row['slug'] === $slug) {
                $assigned = $row;
                break;
            }
        }

        $request = null;
        $messages = [];
        $documents = [];
        $invoices = [];
        $invoicePayments = [];
        $availability = ['bkash' => false, 'bank' => false, 'sslcommerz' => false];
        $bkashNumber = '';
        $bankDetails = '';
        $instructions = '';
        $canReply = false;
        if ($service !== null && !empty($service['request_id'])) {
            $request = ServiceRequest::findForCompany((int) $service['request_id'], (int) $user['company_id']);
        }
        if ($request !== null) {
            $messages = ServiceRequestMessage::forRequest((int) $request['id']);
            $documents = ServiceRequestDocument::forRequest((int) $request['id']);
            $invoices = Invoice::forRequest((int) $request['id']);
            foreach ($invoices as $invoice) {
                $invoicePayments[(int) $invoice['id']] = Payment::forInvoice((int) $invoice['id']);
            }
            $availability = PaymentSettings::availability();
            $bkashNumber = PaymentSettings::bkashNumber();
            $bankDetails = PaymentSettings::bankDetails();
            $instructions = PaymentSettings::instructions();
            $canReply = in_array((string) $request['status'], ['pending', 'under_review', 'approved'], true);
        }

        if ($service === null) {
            http_response_code(403);
            $blocked = $assigned;
            $statusLabel = $blocked ? service_status_label(client_service_status($blocked)) : 'Not assigned';
            $title = 'Service access restricted';
        } else {
            $blocked = null;
            $statusLabel = 'Active';
            $title = $service['name'];
        }

        $dashboard = [
            'viewer' => 'client',
            'service' => $service,
            'request' => $request,
            'company' => Company::find((int) $user['company_id']),
            'contact' => $user,
            'messages' => $messages,
            'documents' => $documents,
            'invoices' => $invoices,
            'invoicePayments' => $invoicePayments,
            'availability' => $availability,
            'bkashNumber' => $bkashNumber,
            'bankDetails' => $bankDetails,
            'instructions' => $instructions,
            'canCompose' => $canReply,
            'baseUrl' => url('/client/services/' . $slug),
            'requestUrl' => $request !== null ? url('/client/requests/' . (int) $request['id']) : '',
            'billingUrl' => url('/client/billing'),
            'dashboardUrl' => url('/client/dashboard'),
            'messageAction' => $request !== null ? url('/client/requests/' . (int) $request['id'] . '/messages') : '',
            'uploadAction' => $request !== null ? url('/client/requests/' . (int) $request['id'] . '/documents') : '',
            'downloadBase' => $request !== null ? url('/client/requests/' . (int) $request['id'] . '/documents/') : '',
        ];

        View::page('client/service', [
            'title' => $title,
            'sidebarActive' => 'services',
            'crumbLabel' => $title,
            'user' => $user,
            'slug' => $slug,
            'service' => $service,
            'blocked' => $blocked,
            'statusLabel' => $statusLabel,
            'request' => $request,
            'messages' => $messages,
            'documents' => $documents,
            'invoices' => $invoices,
            'invoicePayments' => $invoicePayments,
            'availability' => $availability,
            'bkashNumber' => $bkashNumber,
            'bankDetails' => $bankDetails,
            'instructions' => $instructions,
            'canReply' => $canReply,
            'dashboard' => $dashboard,
        ], 'portal');
    }

    public static function index(): void
    {
        $user = AuthMiddleware::requireClient();
        $companyId = (int) $user['company_id'];
        $services = ClientPortalService::subscriptions($companyId);
        $requests = ServiceRequest::forCompany($companyId, 8, 0);

        $counts = ['active' => 0, 'awaiting' => 0, 'rejected' => 0, 'inactive' => 0];
        foreach ($services as $service) {
            $status = client_service_status($service);
            if ($status === 'active') {
                $counts['active']++;
            } elseif ($status === 'rejected') {
                $counts['rejected']++;
            } elseif ($status === 'inactive') {
                $counts['inactive']++;
            } else {
                $counts['awaiting']++;
            }
        }

        View::page('client/services', [
            'title' => 'My Services',
            'sidebarActive' => 'services',
            'crumbLabel' => 'My Services',
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'services' => $services,
            'counts' => $counts,
            'requests' => $requests,
        ], 'portal');
    }
}
