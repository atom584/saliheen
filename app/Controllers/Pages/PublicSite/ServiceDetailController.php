<?php
declare(strict_types=1);

namespace App\Controllers\Pages\PublicSite;

use App\Core\View;
use App\Models\Service;
use App\Models\ServiceContent;
use App\Models\ServiceFaq;
use App\Models\ServicePackage;
use App\Services\AuthService;

final class ServiceDetailController
{
    public static function handle(string $slug = ''): void
    {
        $slug = strtolower(trim($slug));
        if (!preg_match('/^[a-z0-9-]{1,80}$/', $slug)) {
            self::notFound();
            return;
        }

        $service = Service::bySlug($slug, true);
        $content = $service ? ServiceContent::published((int) $service['id']) : null;
        if (!$service || !$content) {
            self::notFound();
            return;
        }

        $user = AuthService::currentUser();
        $isClient = $user !== null && $user['role'] === 'client';
        $isAdmin = $user !== null && $user['role'] === 'admin';
        $packages = ServicePackage::forService((int) $service['id']);
        $faqs = ServiceFaq::forService((int) $service['id']);
        $overview = array_values(array_filter(
            preg_split('/\R{2,}/', trim((string) $content['overview'])) ?: [],
            static fn (string $paragraph): bool => trim($paragraph) !== ''
        ));
        $title = ($content['public_title'] !== '' ? $content['public_title'] : $service['name']) . ' | Saliheen & Associates';
        $description = mb_substr((string) $content['tagline'] . ' ' . ($overview[0] ?? ''), 0, 180);
        $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

        View::page('public/service-detail', [
            'service' => $service,
            'content' => $content,
            'packages' => $packages,
            'faqs' => $faqs,
            'overview' => $overview,
            'user' => $user,
            'isClient' => $isClient,
            'isAdmin' => $isAdmin,
            'title' => $title,
            'description' => $description,
            'bodyClass' => 'service-detail-page',
            'canonical' => '/services/' . $service['slug'],
            'themeColor' => '#702632',
            'styles' => ['/css/styles.css', '/css/service-detail.css'],
            'scripts' => ['/js/site.js'],
            'footerVariant' => 'compact',
            'jsonFlags' => $jsonFlags,
        ], 'public');
    }

    private static function notFound(): void
    {
        http_response_code(404);
        View::page('public/404', [
            'title' => 'Service not found | Saliheen & Associates',
            'description' => 'The requested legal service page could not be found.',
            'bodyClass' => 'not-found-page',
            'scripts' => ['/js/site.js'],
            'footerVariant' => 'compact',
        ], 'public');
    }
}
