<?php
declare(strict_types=1);

namespace App\Controllers\Pages\Admin;

use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\AuditLog;
use App\Models\Service;
use App\Models\ServiceContent;
use App\Models\ServiceFaq;
use App\Models\ServicePackage;

final class CatalogueController
{
    public static function handle(): void
    {
        $admin = AuthMiddleware::requireAdmin();

        $slug = isset($_GET['service']) && is_string($_GET['service']) ? strtolower(trim($_GET['service'])) : '';
        $services = Service::all(false);
        $service = null;
        if ($slug !== '') {
            $service = Service::bySlug($slug, false);
        }
        if (!$service && $services !== []) {
            $service = $services[0];
        }
        if (!$service) {
            flash('error', 'No services exist in the catalogue yet.');
            redirect('/admin/services');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            self::submit($admin, $service);
        }

        $serviceId = (int) $service['id'];
        View::page('admin/catalogue', [
            'title' => 'Service Content & Packages',
            'sidebarActive' => 'catalogue',
            'crumbLabel' => 'Service Content',
            'crumbChip' => $service['name'],
            'admin' => $admin,
            'initials' => initials_from_name((string) $admin['full_name']),
            'services' => $services,
            'service' => $service,
            'content' => ServiceContent::forService($serviceId),
            'packages' => ServicePackage::forService($serviceId, false),
            'faqs' => ServiceFaq::forService($serviceId, false),
        ], 'admin');
    }

    /**
     * @param array<string, mixed> $admin
     * @param array<string, mixed> $service
     */
    private static function submit(array $admin, array $service): never
    {
        $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
        $serviceId = (int) $service['id'];
        $back = '/admin/catalogue?service=' . rawurlencode((string) $service['slug']);

        switch ($action) {
            case 'save-content':
                $data = [
                    'public_title' => self::text($_POST['public_title'] ?? '', 160),
                    'tagline' => self::text($_POST['tagline'] ?? '', 300),
                    'overview' => self::text($_POST['overview'] ?? '', 6000),
                    'scope' => self::text($_POST['scope'] ?? '', 8000),
                    'deliverables' => self::text($_POST['deliverables'] ?? '', 8000),
                    'benefits' => self::text($_POST['benefits'] ?? '', 8000),
                    'process' => self::text($_POST['process'] ?? '', 8000),
                    'consultation_fee' => self::amount($_POST['consultation_fee'] ?? ''),
                    'fee_note' => self::text($_POST['fee_note'] ?? '', 1000),
                    'published' => isset($_POST['published']) && (string) $_POST['published'] === '1',
                ];
                if (mb_strlen($data['public_title']) < 2) {
                    flash('error', 'Enter a public title of at least 2 characters.');
                    redirect($back . '#content');
                }
                $feeRaw = trim((string) ($_POST['consultation_fee'] ?? ''));
                if ($feeRaw !== '' && $data['consultation_fee'] === null) {
                    flash('error', 'Enter a valid consultation fee, or leave the field empty for "On request".');
                    redirect($back . '#content');
                }
                ServiceContent::save($serviceId, $data, (int) $admin['id']);
                AuditLog::record('service_content.saved', 'service', $serviceId, [
                    'published' => $data['published'],
                    'title' => $data['public_title'],
                ]);
                flash('success', 'Service content saved for ' . $service['name'] . '.');
                redirect($back . '#content');

            case 'toggle-publish':
                $published = isset($_POST['published']) && (string) $_POST['published'] === '1';
                ServiceContent::setPublished($serviceId, $published, (int) $admin['id']);
                AuditLog::record('service_content.published', 'service', $serviceId, ['published' => $published]);
                flash('success', $published
                    ? 'Service content published on the public service page.'
                    : 'Service content unpublished. The public page falls back to the catalogue description.');
                redirect($back . '#content');

            case 'save-package':
                $packageId = isset($_POST['package_id']) ? (int) $_POST['package_id'] : 0;
                $name = self::text($_POST['name'] ?? '', 120);
                if (mb_strlen($name) < 2) {
                    flash('error', 'Enter a package name of at least 2 characters.');
                    redirect($back . '#packages');
                }
                $priceRaw = trim((string) ($_POST['price'] ?? ''));
                $price = self::amount($priceRaw);
                if ($priceRaw !== '' && $price === null) {
                    flash('error', 'Enter a valid package price, or leave it empty for a tailored quotation.');
                    redirect($back . '#packages');
                }
                $cycle = (string) ($_POST['billing_cycle'] ?? 'one_time');
                if (!in_array($cycle, ['one_time', 'monthly', 'custom'], true)) {
                    $cycle = 'one_time';
                }
                $status = (string) ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
                $data = [
                    'name' => $name,
                    'summary' => self::text($_POST['summary'] ?? '', 255),
                    'price' => $price,
                    'billing_cycle' => $cycle,
                    'features' => self::text($_POST['features'] ?? '', 4000),
                    'featured' => isset($_POST['featured']) && (string) $_POST['featured'] === '1',
                    'status' => $status,
                    'sort_order' => max(0, min(9999, (int) ($_POST['sort_order'] ?? 0))),
                ];
                $savedId = ServicePackage::save($packageId > 0 ? $packageId : null, $serviceId, $data);
                AuditLog::record('service_package.saved', 'service', $serviceId, [
                    'package_id' => $savedId,
                    'name' => $name,
                    'price' => $price,
                    'billing_cycle' => $cycle,
                    'status' => $status,
                ]);
                flash('success', 'Package "' . $name . '" saved.');
                redirect($back . '#packages');

            case 'remove-package':
                $packageId = isset($_POST['package_id']) ? (int) $_POST['package_id'] : 0;
                $package = ServicePackage::find($packageId);
                if (!$package || (int) $package['service_id'] !== $serviceId) {
                    flash('error', 'That package could not be found.');
                    redirect($back . '#packages');
                }
                ServicePackage::remove($packageId, $serviceId);
                AuditLog::record('service_package.removed', 'service', $serviceId, ['package_id' => $packageId, 'name' => $package['name']]);
                flash('success', 'Package removed from ' . $service['name'] . '.');
                redirect($back . '#packages');

            case 'save-faq':
                $faqId = isset($_POST['faq_id']) ? (int) $_POST['faq_id'] : 0;
                $question = self::text($_POST['question'] ?? '', 255);
                $answer = self::text($_POST['answer'] ?? '', 4000);
                if (mb_strlen($question) < 5 || mb_strlen($answer) < 5) {
                    flash('error', 'Enter a question and answer of at least 5 characters each.');
                    redirect($back . '#faqs');
                }
                $savedId = ServiceFaq::save(
                    $faqId > 0 ? $faqId : null,
                    $serviceId,
                    $question,
                    $answer,
                    max(0, min(999, (int) ($_POST['sort_order'] ?? 0))),
                    (string) ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active'
                );
                AuditLog::record('service_faq.saved', 'service', $serviceId, ['faq_id' => $savedId]);
                flash('success', 'FAQ saved.');
                redirect($back . '#faqs');

            case 'remove-faq':
                $faqId = isset($_POST['faq_id']) ? (int) $_POST['faq_id'] : 0;
                $faq = ServiceFaq::find($faqId);
                if (!$faq || (int) $faq['service_id'] !== $serviceId) {
                    flash('error', 'That FAQ could not be found.');
                    redirect($back . '#faqs');
                }
                ServiceFaq::remove($faqId, $serviceId);
                AuditLog::record('service_faq.removed', 'service', $serviceId, ['faq_id' => $faqId]);
                flash('success', 'FAQ removed.');
                redirect($back . '#faqs');
        }

        flash('error', 'Unknown catalogue action.');
        redirect($back);
    }

    private static function text(mixed $value, int $max): string
    {
        $text = is_string($value) ? trim($value) : '';
        return mb_substr($text, 0, $max);
    }

    private static function amount(mixed $value): ?string
    {
        $raw = is_string($value) ? str_replace([',', ' '], '', trim($value)) : '';
        if ($raw === '') {
            return null;
        }
        if (!is_numeric($raw)) {
            return null;
        }
        $amount = (float) $raw;
        if ($amount < 0 || $amount > 9999999.99) {
            return null;
        }
        return number_format($amount, 2, '.', '');
    }
}
