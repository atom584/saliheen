<?php
declare(strict_types=1);

namespace App\Controllers\Pages\PublicSite;

use App\Models\AuditLog;
use App\Models\Service;
use App\Services\AuthService;
use App\Services\ServiceCatalogService;

final class ServiceEntryController
{
    public static function handle(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            redirect('/services');
        }

        $serviceId = isset($_POST['service_id']) && is_scalar($_POST['service_id']) ? (int) $_POST['service_id'] : 0;
        $intent = isset($_POST['intent']) && $_POST['intent'] === 'login' ? 'login' : 'register';
        $service = Service::byId($serviceId);
        if (!$service || $service['status'] !== 'active') {
            flash('error', 'That legal service is not currently available.');
            redirect('/services');
        }

        $user = AuthService::currentUser();
        if ($user !== null && $user['role'] === 'admin') {
            flash('error', 'Administrator accounts cannot request client services. Manage them from Service Management.');
            redirect('/admin/services');
        }

        if ($user !== null && $user['role'] === 'client') {
            redirect('/client/requests/new?service=' . urlencode((string) $service['slug']));
        }

        $token = ServiceCatalogService::createToken((int) $service['id']);
        ServiceCatalogService::rememberCookie($token);
        AuditLog::record('service.selected', 'service', (int) $service['id'], [
            'intent' => $intent,
            'source' => 'service_detail',
        ]);

        $target = $intent === 'login' ? '/login' : '/register';
        redirect($target . '?sel=' . urlencode($token));
    }
}
