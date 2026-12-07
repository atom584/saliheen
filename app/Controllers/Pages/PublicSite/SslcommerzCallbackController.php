<?php
declare(strict_types=1);

namespace App\Controllers\Pages\PublicSite;

use App\Services\AuthService;
use App\Services\PaymentService;

final class SslcommerzCallbackController
{
    public static function handle(): void
    {
        $input = array_merge($_GET, $_POST);
        $result = PaymentService::handleCallback($input);
        flash($result['ok'] ? 'success' : 'error', $result['message']);

        $user = AuthService::currentUser();
        if ($user === null) {
            redirect('/login');
        }
        if ($user['role'] === 'admin') {
            redirect('/admin/billing');
        }
        if (!empty($result['request_id'])) {
            redirect('/client/requests/' . (int) $result['request_id']);
        }
        redirect('/client/billing');
    }
}
