<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLog;
use App\Models\ServiceRequest;
use App\Services\ClientPortalService;
use App\Services\ServiceDocumentService;

final class DocumentsController
{
    public static function index(): void
    {
        $user = AuthMiddleware::requireClient();
        $companyId = (int) $user['company_id'];
        $documents = ClientPortalService::documents($companyId);
        $requests = ServiceRequest::forCompany($companyId, 100, 0);

        self::render('client/documents', [
            'title' => 'Documents & Reports',
            'sidebarActive' => 'documents',
            'crumbLabel' => 'Documents & Reports',
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'documents' => $documents,
            'requests' => $requests,
            'counts' => [
                'total' => count($documents),
                'client' => count(array_filter($documents, static fn (array $d): bool => $d['uploaded_by_role'] === 'client')),
                'firm' => count(array_filter($documents, static fn (array $d): bool => $d['uploaded_by_role'] === 'admin')),
            ],
        ]);
    }

    public static function upload(): void
    {
        $user = AuthMiddleware::requireClient();
        $requestId = isset($_POST['request_id']) ? (int) $_POST['request_id'] : 0;
        $request = ServiceRequest::findForCompany($requestId, (int) $user['company_id']);
        if (!$request) {
            flash('error', 'Choose a matter before uploading documents.');
            redirect('/client/documents');
        }

        $result = ServiceDocumentService::store($requestId, (int) $user['id'], 'client', $_FILES['documents'] ?? []);
        if ($result['saved'] > 0) {
            AuditLog::record('service_request.documents_uploaded', 'service_request', $requestId, [
                'company_id' => (int) $user['company_id'],
                'count' => $result['saved'],
            ]);
            flash('success', $result['saved'] . ' document' . ($result['saved'] === 1 ? '' : 's') . ' uploaded to '
                . (string) $request['service_name'] . '.');
        }
        if ($result['errors'] !== []) {
            flash('error', implode(' ', $result['errors']));
        }
        if ($result['saved'] === 0 && $result['errors'] === []) {
            flash('error', 'Choose at least one document to upload.');
        }

        redirect('/client/documents');
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function render(string $template, array $data): void
    {
        View::page($template, $data, 'portal');
    }
}
