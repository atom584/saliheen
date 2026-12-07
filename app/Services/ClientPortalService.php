<?php
declare(strict_types=1);

namespace App\Services;

use App\Database\Database;
use App\Models\Invoice;

final class ClientPortalService
{
    /**
     * @return array<int, array>
     */
    public static function documents(int $companyId, int $limit = 100): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT d.*, sr.id AS request_id, s.name AS service_name, u.full_name AS uploader_name
             FROM service_request_documents d
             JOIN service_requests sr ON sr.id = d.request_id
             JOIN services s ON s.id = sr.service_id
             LEFT JOIN users u ON u.id = d.uploaded_by
             WHERE sr.company_id = :company
             ORDER BY d.created_at DESC, d.id DESC
             LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute([':company' => $companyId]);
        return $stmt->fetchAll();
    }

    public static function documentCount(int $companyId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM service_request_documents d
             JOIN service_requests sr ON sr.id = d.request_id
             WHERE sr.company_id = :company'
        );
        $stmt->execute([':company' => $companyId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<int, array>
     */
    public static function messageThreads(int $companyId, int $limit = 50): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT m.id, m.request_id, m.author_role, m.body, m.created_at,
                    s.name AS service_name, sr.status AS request_status, u.full_name AS author_name,
                    (SELECT COUNT(*) FROM service_request_messages c WHERE c.request_id = m.request_id) AS message_count
             FROM service_request_messages m
             JOIN service_requests sr ON sr.id = m.request_id
             JOIN services s ON s.id = sr.service_id
             LEFT JOIN users u ON u.id = m.author_id
             WHERE sr.company_id = :company
               AND m.id = (SELECT MAX(latest.id) FROM service_request_messages latest WHERE latest.request_id = m.request_id)
             ORDER BY m.created_at DESC, m.id DESC
             LIMIT ' . max(1, min(200, $limit))
        );
        $stmt->execute([':company' => $companyId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array>
     */
    public static function subscriptions(int $companyId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT cs.id, cs.status, cs.progress, cs.assigned_staff, cs.activation_date, cs.request_date,
                    s.slug, s.name AS service_name, s.icon,
                    sr.status AS request_status, sr.package_id,
                    sp.name AS package_name, sp.summary AS package_summary, sp.price, sp.billing_cycle
             FROM client_services cs
             JOIN services s ON s.id = cs.service_id
             LEFT JOIN service_requests sr ON sr.id = cs.request_id
             LEFT JOIN service_packages sp ON sp.id = sr.package_id
             WHERE cs.company_id = :company
             ORDER BY FIELD(cs.status, 'active', 'under_review', 'pending_approval', 'inactive'),
                      sr.reviewed_at IS NULL, sr.reviewed_at DESC, s.sort_order, s.name"
        );
        $stmt->execute([':company' => $companyId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array>
     */
    public static function openInvoices(int $companyId, int $limit = 5): array
    {
        $open = array_values(array_filter(
            Invoice::forCompany($companyId),
            static fn (array $invoice): bool => in_array((string) $invoice['status'], ['sent', 'awaiting_verification'], true)
        ));
        return array_slice($open, 0, max(1, $limit));
    }

    /**
     * Company activity feed used by the overview and notification pages.
     *
     * @return array<int, array{category:string,title:string,detail:string,at:string,ts:int,tone:string,icon:string,url:string,unread:bool}>
     */
    public static function unreadCount(int $companyId, ?string $seenAt): int
    {
        $count = 0;
        foreach (self::feed($companyId, $seenAt, 60) as $item) {
            if ($item['unread']) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * @return array<int, array{category:string,title:string,detail:string,at:string,ts:int,tone:string,icon:string,url:string,unread:bool}>
     */
    public static function feed(int $companyId, ?string $seenAt = null, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $items = [];
        $seenTs = $seenAt ? (int) strtotime($seenAt) : 0;
        if ($seenTs <= 0) {
            $seenTs = (int) strtotime('-30 days');
        }

        $push = static function (
            string $at,
            string $category,
            string $title,
            string $detail,
            string $tone,
            string $icon,
            string $url
        ) use (&$items, $seenTs): void {
            $ts = $at !== '' ? (int) strtotime($at) : 0;
            if ($ts <= 0) {
                return;
            }
            $items[] = [
                'category' => $category,
                'title' => $title,
                'detail' => $detail,
                'at' => $at,
                'ts' => $ts,
                'tone' => $tone,
                'icon' => $icon,
                'url' => $url,
                'unread' => $ts > $seenTs,
            ];
        };

        $pdo = Database::connection();

        $requests = $pdo->prepare(
            'SELECT sr.id, sr.status, sr.created_at, sr.reviewed_at, sr.info_requested_at, s.name AS service_name
             FROM service_requests sr
             JOIN services s ON s.id = sr.service_id
             WHERE sr.company_id = :company
             ORDER BY sr.created_at DESC, sr.id DESC
             LIMIT 30'
        );
        $requests->execute([':company' => $companyId]);
        foreach ($requests->fetchAll() as $request) {
            $requestId = (int) $request['id'];
            $serviceName = (string) $request['service_name'];
            $url = url('/client/requests/' . $requestId);
            $push((string) $request['created_at'], 'Service update', 'Request submitted', $serviceName, 'info', 'i-msg', $url);
            if (!empty($request['info_requested_at'])) {
                $push((string) $request['info_requested_at'], 'Service update', 'More information requested', $serviceName, 'med', 'i-msg', $url);
            }
            if (empty($request['reviewed_at'])) {
                continue;
            }
            $reviewedAt = (string) $request['reviewed_at'];
            if ($request['status'] === 'approved') {
                $push($reviewedAt, 'Service update', $serviceName . ' approved', 'The firm approved this service request.', 'ok', 'i-check', $url);
            } elseif ($request['status'] === 'rejected') {
                $push($reviewedAt, 'Service update', $serviceName . ' declined', 'The firm declined this service request.', 'high', 'i-close', $url);
            } elseif ($request['status'] === 'under_review') {
                $push($reviewedAt, 'Service update', $serviceName . ' under review', 'The firm is reviewing this request.', 'info', 'i-clock', $url);
            }
        }

        $services = $pdo->prepare(
            "SELECT cs.activation_date, s.slug, s.name
             FROM client_services cs
             JOIN services s ON s.id = cs.service_id
             WHERE cs.company_id = :company AND cs.status = 'active' AND cs.activation_date IS NOT NULL
             ORDER BY cs.activation_date DESC
             LIMIT 20"
        );
        $services->execute([':company' => $companyId]);
        foreach ($services->fetchAll() as $service) {
            if (strtotime((string) $service['activation_date']) > time()) {
                continue;
            }
            $push(
                (string) $service['activation_date'],
                'Service update',
                (string) $service['name'] . ' activated',
                'Your service workspace is now open.',
                'ok',
                'i-scale',
                url('/client/services/' . $service['slug'])
            );
        }

        $invoices = $pdo->prepare(
            "SELECT i.id, i.description, i.amount, i.currency, i.status, i.issued_at, i.paid_at, i.updated_at, i.due_date
             FROM invoices i
             WHERE i.company_id = :company AND i.status <> 'void'
             ORDER BY i.issued_at DESC, i.id DESC
             LIMIT 30"
        );
        $invoices->execute([':company' => $companyId]);
        foreach ($invoices->fetchAll() as $invoice) {
            $reference = invoice_reference((int) $invoice['id']);
            $amount = money((string) $invoice['amount'], (string) $invoice['currency']);
            if ($invoice['status'] === 'sent') {
                $detail = $invoice['description'] . ' · ' . $amount;
                if (!empty($invoice['due_date'])) {
                    $detail .= ' · due ' . format_date((string) $invoice['due_date']);
                }
                $push((string) $invoice['issued_at'], 'Payment', 'Payment due · ' . $reference, $detail, 'med', 'i-card', url('/client/billing'));
            } elseif ($invoice['status'] === 'awaiting_verification') {
                $push((string) $invoice['updated_at'], 'Payment', 'Payment awaiting verification', $reference . ' · ' . $amount, 'info', 'i-clock', url('/client/billing'));
            } elseif ($invoice['status'] === 'paid') {
                $push((string) ($invoice['paid_at'] ?: $invoice['updated_at']), 'Payment', 'Invoice paid · ' . $reference, $invoice['description'] . ' · ' . $amount, 'ok', 'i-check', url('/client/billing'));
            }
        }

        $documents = $pdo->prepare(
            "SELECT d.original_name, d.request_id, d.created_at, s.name AS service_name
             FROM service_request_documents d
             JOIN service_requests sr ON sr.id = d.request_id
             JOIN services s ON s.id = sr.service_id
             WHERE sr.company_id = :company AND d.uploaded_by_role = 'admin'
             ORDER BY d.created_at DESC, d.id DESC
             LIMIT 20"
        );
        $documents->execute([':company' => $companyId]);
        foreach ($documents->fetchAll() as $document) {
            $push(
                (string) $document['created_at'],
                'Document',
                'Document shared by the firm',
                (string) $document['original_name'] . ' · ' . $document['service_name'],
                'info',
                'i-folder',
                url('/client/requests/' . (int) $document['request_id'] . '#documents')
            );
        }

        $messages = $pdo->prepare(
            "SELECT m.body, m.request_id, m.created_at, s.name AS service_name
             FROM service_request_messages m
             JOIN service_requests sr ON sr.id = m.request_id
             JOIN services s ON s.id = sr.service_id
             WHERE sr.company_id = :company AND m.author_role = 'admin'
             ORDER BY m.created_at DESC, m.id DESC
             LIMIT 20"
        );
        $messages->execute([':company' => $companyId]);
        foreach ($messages->fetchAll() as $message) {
            $excerpt = trim((string) $message['body']);
            if (mb_strlen($excerpt) > 120) {
                $excerpt = mb_substr($excerpt, 0, 117) . '…';
            }
            $push(
                (string) $message['created_at'],
                'Message',
                'New message from the firm',
                $message['service_name'] . ' · ' . $excerpt,
                'info',
                'i-msg',
                url('/client/requests/' . (int) $message['request_id'] . '#conversation')
            );
        }

        usort($items, static fn (array $a, array $b): int => $b['ts'] <=> $a['ts']);

        return array_slice($items, 0, $limit);
    }
}
