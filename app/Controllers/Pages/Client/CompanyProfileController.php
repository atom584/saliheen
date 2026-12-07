<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLog;
use App\Models\Company;

final class CompanyProfileController
{
    public static function index(): void
    {
        $user = AuthMiddleware::requireClient();
        $companyId = (int) $user['company_id'];
        $isCompanyAdmin = ($user['company_role'] ?? 'member') === 'admin';
        $editMode = $isCompanyAdmin
            && isset($_GET['edit'])
            && is_string($_GET['edit'])
            && $_GET['edit'] === '1';

        self::render('client/profile', [
            'title' => 'Company Profile',
            'sidebarActive' => 'profile',
            'crumbLabel' => 'Company Profile',
            'user' => $user,
            'company' => Company::find($companyId),
            'isCompanyAdmin' => $isCompanyAdmin,
            'editMode' => $editMode,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
        ]);
    }

    public static function update(): void
    {
        $user = AuthMiddleware::requireClient();
        if (($user['company_role'] ?? 'member') !== 'admin') {
            flash('error', 'Only the company administrator can update company details.');
            redirect('/client/profile');
        }

        $companyId = (int) $user['company_id'];
        $company = Company::find($companyId);
        if (!$company) {
            flash('error', 'Your company profile could not be found.');
            redirect('/client/profile');
        }

        $data = [
            'company_name' => mb_substr(trim((string) ($_POST['company_name'] ?? '')), 0, 190),
            'business_type' => mb_substr(trim((string) ($_POST['business_type'] ?? '')), 0, 80),
            'country' => mb_substr(trim((string) ($_POST['country'] ?? '')), 0, 100),
            'email' => mb_substr(trim((string) ($_POST['contact_email'] ?? '')), 0, 190),
            'phone' => mb_substr(trim((string) ($_POST['contact_phone'] ?? '')), 0, 40),
        ];

        $errors = [];
        if (mb_strlen($data['company_name']) < 2) {
            $errors[] = 'Enter the registered company name.';
        } elseif (Company::nameExists($data['company_name'], $companyId)) {
            $errors[] = 'Another company is already registered with that name.';
        }
        if ($data['business_type'] === '') {
            $errors[] = 'Enter your business type.';
        }
        if ($data['country'] === '') {
            $errors[] = 'Enter your country of registration.';
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid company contact email address.';
        }
        if ($data['phone'] !== '' && !preg_match('/^[+0-9][0-9+()\-\s]{5,39}$/', $data['phone'])) {
            $errors[] = 'Enter a valid company phone number or leave it blank.';
        }

        if ($errors !== []) {
            flash('error', implode(' ', $errors));
            redirect('/client/profile?edit=1');
        }

        Company::updateProfile($companyId, $data);
        AuditLog::record('company.profile_updated', 'company', $companyId, [
            'fields' => array_keys(array_filter($data, static fn (string $value): bool => $value !== '')),
        ]);
        flash('success', 'Company profile updated.');
        redirect('/client/profile');
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function render(string $template, array $data): void
    {
        View::page($template, $data, 'portal');
    }
}
