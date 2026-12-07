<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Auth;

use App\Core\View;

final class AdminLoginController
{
    public static function handle(): void
    {
        $devCredentials = [];
        if (config('env') === 'development') {
            $configured = config('dev_login', []);
            if (is_array($configured) && !empty($configured['email']) && !empty($configured['password'])) {
                $devCredentials = [
                    'email' => (string) $configured['email'],
                    'password' => (string) $configured['password'],
                ];
            }
        }

        View::render('auth/admin-login', compact('devCredentials'));
    }
}
