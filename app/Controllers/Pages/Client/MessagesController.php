<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\ServiceRequest;
use App\Services\ClientPortalService;

final class MessagesController
{
    public static function index(): void
    {
        $user = AuthMiddleware::requireClient();
        $companyId = (int) $user['company_id'];
        $threads = ClientPortalService::messageThreads($companyId);
        $requests = ServiceRequest::forCompany($companyId, 100, 0);

        $open = array_values(array_filter($requests, static fn (array $request): bool => in_array(
            (string) $request['status'],
            ['pending', 'under_review', 'approved'],
            true
        )));

        $threadByRequest = [];
        foreach ($threads as $thread) {
            $threadByRequest[(int) $thread['request_id']] = $thread;
        }

        self::render('client/messages', [
            'title' => 'Messages & Support',
            'sidebarActive' => 'messages',
            'crumbLabel' => 'Messages & Support',
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'threads' => $threads,
            'threadByRequest' => $threadByRequest,
            'openRequests' => $open,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function render(string $template, array $data): void
    {
        View::page($template, $data, 'portal');
    }
}
