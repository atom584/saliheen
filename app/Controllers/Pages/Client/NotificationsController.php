<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Client;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\User;
use App\Services\ClientPortalService;

final class NotificationsController
{
    public static function index(): void
    {
        $user = AuthMiddleware::requireClient();
        $seenAt = $user['notifications_seen_at'] ?? null;
        $feed = ClientPortalService::feed((int) $user['company_id'], $seenAt !== null ? (string) $seenAt : null, 60);

        $unread = 0;
        foreach ($feed as $item) {
            if ($item['unread']) {
                $unread++;
            }
        }

        self::render('client/notifications', [
            'title' => 'Notifications',
            'sidebarActive' => 'notifications',
            'crumbLabel' => 'Notifications',
            'user' => $user,
            'initials' => initials_from_name((string) $user['full_name']),
            'avatarUrl' => avatar_url($user['avatar_path'] ?? null),
            'feed' => $feed,
            'unread' => $unread,
        ]);
    }

    public static function markRead(): void
    {
        $user = AuthMiddleware::requireClient();
        User::markNotificationsSeen((int) $user['id']);
        flash('success', 'All notifications marked as read.');
        redirect('/client/notifications');
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function render(string $template, array $data): void
    {
        View::page($template, $data, 'portal');
    }
}
