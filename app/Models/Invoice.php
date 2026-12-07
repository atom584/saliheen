<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class Invoice
{
    public static function create(
        int $companyId,
        ?int $requestId,
        ?int $packageId,
        string $kind,
        string $description,
        string $amount,
        ?string $dueDate,
        ?int $createdBy,
        string $status = 'sent'
    ): int {
        $stmt = Database::connection()->prepare(
            'INSERT INTO invoices
                (company_id, request_id, package_id, kind, description, amount, currency, status, due_date, created_by)
             VALUES (:company, :request, :package, :kind, :description, :amount, :currency, :status, :due, :creator)'
        );
        $stmt->execute([
            ':company' => $companyId,
            ':request' => $requestId,
            ':package' => $packageId,
            ':kind' => $kind,
            ':description' => $description,
            ':amount' => $amount,
            ':currency' => (string) config('payments.currency', 'BDT'),
            ':status' => $status,
            ':due' => $dueDate,
            ':creator' => $createdBy,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT i.*, c.name AS company_name, sr.request_description, s.name AS service_name,
                    p.name AS package_name, ps.name AS package_service_name
             FROM invoices i
             JOIN companies c ON c.id = i.company_id
             LEFT JOIN service_requests sr ON sr.id = i.request_id
             LEFT JOIN services s ON s.id = sr.service_id
             LEFT JOIN service_packages p ON p.id = i.package_id
             LEFT JOIN services ps ON ps.id = p.service_id
             WHERE i.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findForUpdate(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM invoices WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findForCompany(int $id, int $companyId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT i.*, s.name AS service_name,
                    p.name AS package_name, ps.name AS package_service_name
             FROM invoices i
             LEFT JOIN service_requests sr ON sr.id = i.request_id
             LEFT JOIN services s ON s.id = sr.service_id
             LEFT JOIN service_packages p ON p.id = i.package_id
             LEFT JOIN services ps ON ps.id = p.service_id
             WHERE i.id = :id AND i.company_id = :company LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':company' => $companyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<int, array>
     */
    public static function forRequest(int $requestId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT i.*,
                    p.name AS package_name, ps.name AS package_service_name,
                    (SELECT COUNT(*) FROM payments p2 WHERE p2.invoice_id = i.id
                        AND (p2.status = \'verified\' OR (p2.status = \'submitted\' AND p2.method IN (\'bkash\', \'bank\')))) AS payment_count
             FROM invoices i
             LEFT JOIN service_packages p ON p.id = i.package_id
             LEFT JOIN services ps ON ps.id = p.service_id
             WHERE i.request_id = :id AND i.status <> \'void\'
             ORDER BY i.created_at, i.id'
        );
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array>
     */
    public static function forCompany(int $companyId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT i.*, s.name AS service_name, sr.request_description,
                    p.name AS package_name, ps.name AS package_service_name
             FROM invoices i
             LEFT JOIN service_requests sr ON sr.id = i.request_id
             LEFT JOIN services s ON s.id = sr.service_id
             LEFT JOIN service_packages p ON p.id = i.package_id
             LEFT JOIN services ps ON ps.id = p.service_id
             WHERE i.company_id = :company AND i.status <> \'void\'
             ORDER BY FIELD(i.status, \'sent\', \'awaiting_verification\', \'paid\', \'draft\'), i.created_at DESC'
        );
        $stmt->execute([':company' => $companyId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array{status?:string,q?:string} $filters
     * @return array<int, array>
     */
    public static function adminList(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        [$where, $params] = self::adminFilters($filters);
        $sql = 'SELECT i.*, c.name AS company_name, s.name AS service_name,
                       p.name AS package_name, ps.name AS package_service_name,
                       (SELECT COUNT(*) FROM payments pay WHERE pay.invoice_id = i.id AND pay.status = \'submitted\' AND pay.method IN (\'bkash\', \'bank\')) AS pending_payments
                FROM invoices i
                JOIN companies c ON c.id = i.company_id
                LEFT JOIN service_requests sr ON sr.id = i.request_id
                LEFT JOIN services s ON s.id = sr.service_id
                LEFT JOIN service_packages p ON p.id = i.package_id
                LEFT JOIN services ps ON ps.id = p.service_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY FIELD(i.status, \'awaiting_verification\', \'sent\', \'draft\', \'paid\'), i.created_at DESC'
            . ' LIMIT ' . max(1, min(200, $limit)) . ' OFFSET ' . max(0, $offset);
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array{status?:string,q?:string} $filters
     */
    public static function adminCount(array $filters = []): int
    {
        [$where, $params] = self::adminFilters($filters);
        $sql = 'SELECT COUNT(*) FROM invoices i JOIN companies c ON c.id = i.company_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{status?:string,q?:string} $filters
     * @return array{0:array<int,string>,1:array<string,string>}
     */
    private static function adminFilters(array $filters): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['status']) && in_array($filters['status'], ['draft', 'sent', 'awaiting_verification', 'paid', 'void'], true)) {
            $where[] = 'i.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(c.name LIKE :q1 OR i.description LIKE :q2 OR CAST(i.id AS CHAR) = :q3)';
            $params[':q1'] = '%' . $filters['q'] . '%';
            $params[':q2'] = '%' . $filters['q'] . '%';
            $params[':q3'] = $filters['q'];
        }
        return [$where, $params];
    }

    public static function setStatus(int $id, string $status): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE invoices SET status = :status, paid_at = IF(:status2 = 'paid', COALESCE(paid_at, NOW()), paid_at) WHERE id = :id"
        );
        $stmt->execute([':status' => $status, ':status2' => $status, ':id' => $id]);
    }

    public static function markPaid(int $id): void
    {
        $stmt = Database::connection()->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    /**
     * @return array{outstanding:int, paid:int, pending_verification:int, due_total:string}
     */
    public static function companySummary(int $companyId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT
                SUM(status IN ('sent','awaiting_verification')) AS outstanding,
                SUM(status = 'paid') AS paid,
                SUM(status = 'awaiting_verification' AND EXISTS (
                    SELECT 1 FROM payments p WHERE p.invoice_id = invoices.id AND p.status = 'submitted' AND p.method IN ('bkash', 'bank')
                )) AS pending_verification,
                COALESCE(SUM(CASE WHEN status IN ('sent','awaiting_verification') THEN amount ELSE 0 END), 0) AS due_total
             FROM invoices WHERE company_id = :company"
        );
        $stmt->execute([':company' => $companyId]);
        $row = $stmt->fetch() ?: [];
        return [
            'outstanding' => (int) ($row['outstanding'] ?? 0),
            'paid' => (int) ($row['paid'] ?? 0),
            'pending_verification' => (int) ($row['pending_verification'] ?? 0),
            'due_total' => (string) ($row['due_total'] ?? '0'),
        ];
    }

    /**
     * @return array{invoiced:string, collected:string, awaiting:int}
     */
    public static function adminSummary(): array
    {
        $row = Database::connection()->query(
            "SELECT COALESCE(SUM(CASE WHEN status <> 'void' THEN amount ELSE 0 END), 0) AS invoiced,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS collected,
                    SUM(status = 'awaiting_verification' AND EXISTS (
                        SELECT 1 FROM payments p WHERE p.invoice_id = invoices.id AND p.status = 'submitted' AND p.method IN ('bkash', 'bank')
                    )) AS awaiting
             FROM invoices"
        )->fetch() ?: [];
        return [
            'invoiced' => (string) ($row['invoiced'] ?? '0'),
            'collected' => (string) ($row['collected'] ?? '0'),
            'awaiting' => (int) ($row['awaiting'] ?? 0),
        ];
    }
}
