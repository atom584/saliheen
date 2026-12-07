<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Admin;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Services\AuthService;
use App\Services\PortalDataService;

final class ClientController
{
    public static function handle(): void
    {
        $admin = AuthMiddleware::requireAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            CsrfMiddleware::require();
            $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

            if ($action === 'verify-email') {
                $user = AuthService::verifyEmailByAdmin(
                    (int) ($_POST['user_id'] ?? 0),
                    (int) $admin['id']
                );
                flash(
                    $user ? 'success' : 'error',
                    $user
                        ? 'The client email address is verified. They can now sign in.'
                        : 'That client account could not be verified.'
                );
            } else {
                flash('error', 'Unknown client action.');
            }

            redirect('/admin/clients');
        }

        $companies = PortalDataService::adminCompanies();
        $stats = PortalDataService::adminPortalStats();

        $activeCompanies = 0;
        $pendingCompanies = 0;
        foreach ($companies as $company) {
            if ((int) $company['active_services'] > 0) {
                $activeCompanies++;
            }
            if ((int) $company['pending_services'] > 0) {
                $pendingCompanies++;
            }
        }

        View::page('admin/clients', [
            'title' => 'Client Management',
            'sidebarActive' => 'clients',
            'crumbLabel' => 'Client Management',
            'crumbChip' => $stats['clients'] . ' clients',
            'admin' => $admin,
            'initials' => initials_from_name((string) $admin['full_name']),
            'companies' => $companies,
            'stats' => $stats,
            'activeCompanies' => $activeCompanies,
            'pendingCompanies' => $pendingCompanies,
        ], 'admin');
    }
}
