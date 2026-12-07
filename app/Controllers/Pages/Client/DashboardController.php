<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\ServiceRequest;
use App\Services\ClientPortalService;

final class DashboardController
{
    public static function handle(): void
    {
        $user = AuthMiddleware::requireClient();
        $companyId = (int) $user['company_id'];

        $services = ClientPortalService::subscriptions($companyId);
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

        $statusCounts = ServiceRequest::statusCountsForCompany($companyId);
        $seenAt = $user['notifications_seen_at'] ?? null;
        $feed = ClientPortalService::feed($companyId, $seenAt !== null ? (string) $seenAt : null, 8);

        $documents = ClientPortalService::documents($companyId, 4);
        $summary = Invoice::companySummary($companyId);
        $openInvoices = ClientPortalService::openInvoices($companyId, 4);

        View::page('client/dashboard', [
            'title' => 'Dashboard Overview',
            'sidebarActive' => 'dashboard',
            'crumbLabel' => 'Overview',
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'company' => Company::find($companyId),
            'services' => $services,
            'counts' => $counts,
            'requests' => ServiceRequest::forCompany($companyId, 4, 0),
            'pendingRequests' => (int) $statusCounts['pending'] + (int) $statusCounts['under_review'],
            'totalRequests' => ServiceRequest::countForCompany($companyId),
            'openInvoices' => $openInvoices,
            'summary' => $summary,
            'documents' => $documents,
            'documentCount' => ClientPortalService::documentCount($companyId),
            'feed' => $feed,
        ], 'portal');
    }
}
