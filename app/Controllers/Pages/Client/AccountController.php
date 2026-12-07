<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuthService;

final class AccountController
{
    public static function index(): void
    {
        $user = AuthMiddleware::requireClient();
        $editMode = isset($_GET['edit'])
            && is_string($_GET['edit'])
            && $_GET['edit'] === '1';

        self::render('client/settings', [
            'title' => 'Account Settings',
            'sidebarActive' => 'settings',
            'crumbLabel' => 'Account Settings',
            'user' => $user,
            'editMode' => $editMode,
            'lastSignIn' => AuditLog::latestForUser((int) $user['id'], 'auth.login'),
            'passwordEnabled' => ($user['auth_provider'] ?? 'email') === 'email' && !empty($user['password_hash']),
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
        ]);
    }

    public static function update(): void
    {
        $user = AuthMiddleware::requireClient();
        $data = [
            'full_name' => mb_substr(trim((string) ($_POST['full_name'] ?? '')), 0, 160),
            'designation' => mb_substr(trim((string) ($_POST['designation'] ?? '')), 0, 120),
            'country' => mb_substr(trim((string) ($_POST['country'] ?? '')), 0, 100),
            'phone' => mb_substr(trim((string) ($_POST['phone'] ?? '')), 0, 40),
            'whatsapp' => mb_substr(trim((string) ($_POST['whatsapp'] ?? '')), 0, 40),
        ];

        $errors = [];
        if (mb_strlen($data['full_name']) < 2) {
            $errors[] = 'Enter your full name.';
        }
        if ($data['phone'] !== '' && !preg_match('/^[+0-9][0-9+()\-\s]{5,39}$/', $data['phone'])) {
            $errors[] = 'Enter a valid phone number.';
        }
        if ($data['whatsapp'] !== '' && !preg_match('/^[+0-9][0-9+()\-\s]{5,39}$/', $data['whatsapp'])) {
            $errors[] = 'Enter a valid WhatsApp number or leave it blank.';
        }

        if ($errors !== []) {
            flash('error', implode(' ', $errors));
            redirect('/client/settings?edit=1#personal');
        }

        User::updateProfile((int) $user['id'], $data);
        AuditLog::record('account.profile_updated', 'user', (int) $user['id']);
        flash('success', 'Account details updated.');
        redirect('/client/settings#personal');
    }

    public static function password(): void
    {
        $user = AuthMiddleware::requireClient();
        if (($user['auth_provider'] ?? 'email') !== 'email' || empty($user['password_hash'])) {
            flash('error', 'Password sign-in is not enabled for this account.');
            redirect('/client/settings');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        if (!password_verify($current, (string) $user['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        }
        if (strlen($new) < 8 || strlen($new) > 72) {
            $errors[] = 'Use a new password between 8 and 72 characters.';
        } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $errors[] = 'Include at least one letter and one number in the new password.';
        }
        if ($new !== $confirm) {
            $errors[] = 'The new passwords do not match.';
        }

        if ($errors !== []) {
            flash('error', implode(' ', $errors));
            redirect('/client/settings#password');
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        User::updatePasswordHashById((int) $user['id'], $hash);
        $user['password_hash'] = $hash;
        AuthService::login($user);
        AuditLog::record('account.password_changed', 'user', (int) $user['id']);
        flash('success', 'Password updated.');
        redirect('/client/settings#password');
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function render(string $template, array $data): void
    {
        View::page($template, $data, 'portal');
    }
}
