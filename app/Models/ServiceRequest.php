<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class ServiceRequest
{
    public static function create(int $userId, int $companyId, int $serviceId, string $description, ?int $packageId = null): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO service_requests (user_id, company_id, service_id, package_id, request_description, status)
             VALUES (:user, :company, :service, :package, :description, 'pending')"
        );
        $stmt->execute([
            ':user' => $userId,
            ':company' => $companyId,
            ':service' => $serviceId,
            ':package' => $packageId,
            ':description' => $description !== '' ? $description : null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @return array<int, array>
     */
    public static function forCompany(int $companyId, int $limit = 20, int $offset = 0): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $stmt = Database::connection()->prepare(
            'SELECT sr.*, s.name AS service_name, s.slug AS service_slug, s.icon AS service_icon,
                    p.name AS package_name,
                    (SELECT COUNT(*) FROM service_request_documents d WHERE d.request_id = sr.id) AS document_count,
                    (SELECT COUNT(*) FROM invoices i WHERE i.request_id = sr.id AND i.status <> \'void\') AS invoice_count,
                    (SELECT COUNT(*) FROM invoices i WHERE i.request_id = sr.id AND i.status = \'paid\') AS paid_count
             FROM service_requests sr
             JOIN services s ON s.id = sr.service_id
             LEFT JOIN service_packages p ON p.id = sr.package_id
             WHERE sr.company_id = :company
             ORDER BY sr.created_at DESC, sr.id DESC
             LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $stmt->execute([':company' => $companyId]);
        return $stmt->fetchAll();
    }

    public static function findForCompany(int $id, int $companyId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT sr.*, s.name AS service_name, s.slug AS service_slug, s.icon AS service_icon, s.description AS service_description,
                    p.name AS package_name, p.summary AS package_summary, p.price AS package_price, p.billing_cycle AS package_cycle,
                    cs.assigned_staff AS workspace_staff, cs.status AS workspace_status
             FROM service_requests sr
             JOIN services s ON s.id = sr.service_id
             LEFT JOIN service_packages p ON p.id = sr.package_id
             LEFT JOIN client_services cs ON cs.company_id = sr.company_id AND cs.service_id = sr.service_id
             WHERE sr.id = :id AND sr.company_id = :company
             LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':company' => $companyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findForAdmin(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT sr.*, s.name AS service_name, s.slug AS service_slug, s.icon AS service_icon,
                    p.name AS package_name, p.price AS package_price, p.billing_cycle AS package_cycle,
                    u.full_name AS client_name, u.email AS client_email, u.phone AS client_phone,
                    c.name AS company_name, c.business_type, c.country AS company_country, c.contact_email, c.contact_phone,
                    cs.id AS assignment_id, cs.assigned_staff, cs.status AS assignment_status, cs.progress, cs.activation_date
             FROM service_requests sr
             JOIN services s ON s.id = sr.service_id
             LEFT JOIN service_packages p ON p.id = sr.package_id
             JOIN users u ON u.id = sr.user_id
             JOIN companies c ON c.id = sr.company_id
             LEFT JOIN client_services cs ON cs.company_id = sr.company_id AND cs.service_id = sr.service_id
             WHERE sr.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function countForCompany(int $companyId): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM service_requests WHERE company_id = :company');
        $stmt->execute([':company' => $companyId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, int>
     */
    public static function statusCountsForCompany(int $companyId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT status, COUNT(*) AS total FROM service_requests WHERE company_id = :company GROUP BY status'
        );
        $stmt->execute([':company' => $companyId]);
        $counts = ['pending' => 0, 'under_review' => 0, 'approved' => 0, 'rejected' => 0, 'cancelled' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    public static function recent(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        $sql = 'SELECT sr.*, s.name AS service_name, s.slug AS service_slug,
                       u.full_name AS client_name, u.email AS client_email,
                       c.name AS company_name, cs.assigned_staff, cs.status AS assignment_status
                FROM service_requests sr
                JOIN services s ON s.id = sr.service_id
                JOIN users u ON u.id = sr.user_id
                JOIN companies c ON c.id = sr.company_id
                LEFT JOIN client_services cs ON cs.id = (
                    SELECT id FROM client_services
                    WHERE company_id = sr.company_id AND service_id = sr.service_id
                    ORDER BY id DESC LIMIT 1
                )
                ORDER BY sr.created_at DESC, sr.id DESC
                LIMIT ' . $limit;
        return Database::connection()->query($sql)->fetchAll();
    }

    /**
     * @param array{service?:string,status?:string,q?:string,from?:string,to?:string} $filters
     * @return array<int, array>
     */
    public static function adminList(array $filters = [], int $limit = 200, int $offset = 0): array
    {
        [$where, $params] = self::adminFilters($filters);

        $sql = 'SELECT sr.*, s.name AS service_name, s.slug AS service_slug,
                       u.full_name AS client_name, u.email AS client_email,
                       c.name AS company_name, c.business_type, c.country AS company_country,
                       p.name AS package_name,
                       cs.id AS assignment_id, cs.assigned_staff, cs.activation_date,
                       cs.progress, cs.admin_notes, cs.status AS assignment_status
                FROM service_requests sr
                JOIN services s ON s.id = sr.service_id
                LEFT JOIN service_packages p ON p.id = sr.package_id
                JOIN users u ON u.id = sr.user_id
                JOIN companies c ON c.id = sr.company_id
                LEFT JOIN client_services cs ON cs.id = (
                    SELECT id FROM client_services
                    WHERE company_id = sr.company_id AND service_id = sr.service_id
                    ORDER BY id DESC LIMIT 1
                )'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY sr.created_at DESC, sr.id DESC LIMIT ' . max(1, min(200, $limit))
            . ' OFFSET ' . max(0, $offset);

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array{service?:string,status?:string,q?:string,from?:string,to?:string} $filters
     */
    public static function adminCount(array $filters = []): int
    {
        [$where, $params] = self::adminFilters($filters);

        $sql = 'SELECT COUNT(*)
                FROM service_requests sr
                JOIN services s ON s.id = sr.service_id
                JOIN users u ON u.id = sr.user_id
                JOIN companies c ON c.id = sr.company_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{service?:string,status?:string,q?:string,from?:string,to?:string} $filters
     * @return array{0: array<int, string>, 1: array<string, string>}
     */
    private static function adminFilters(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['service'])) {
            $where[] = 's.slug = :service';
            $params[':service'] = $filters['service'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'under_review', 'approved', 'rejected', 'cancelled'], true)) {
            $where[] = 'sr.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(u.full_name LIKE :q1 OR u.email LIKE :q2 OR c.name LIKE :q3 OR u.phone LIKE :q4 OR c.contact_phone LIKE :q5)';
            $params[':q1'] = '%' . $filters['q'] . '%';
            $params[':q2'] = '%' . $filters['q'] . '%';
            $params[':q3'] = '%' . $filters['q'] . '%';
            $params[':q4'] = '%' . $filters['q'] . '%';
            $params[':q5'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['from'])) {
            $where[] = 'sr.created_at >= :from';
            $params[':from'] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $where[] = 'sr.created_at <= :to';
            $params[':to'] = $filters['to'] . ' 23:59:59';
        }

        return [$where, $params];
    }

    public static function findForUpdate(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT sr.*, s.name AS service_name, s.slug AS service_slug, c.name AS company_name,
                    u.full_name AS client_name, u.email AS client_email
             FROM service_requests sr
             JOIN services s ON s.id = sr.service_id
             JOIN companies c ON c.id = sr.company_id
             JOIN users u ON u.id = sr.user_id
             WHERE sr.id = :id FOR UPDATE'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function markReviewed(int $id, string $status, int $adminId, ?string $notes, ?string $assignedTo = null): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE service_requests
             SET status = :status, reviewed_by = :admin, reviewed_at = NOW(),
                 admin_notes = COALESCE(:notes, admin_notes),
                 assigned_to = COALESCE(:assigned, assigned_to)
             WHERE id = :id'
        );
        $stmt->execute([
            ':status' => $status,
            ':admin' => $adminId,
            ':notes' => $notes,
            ':assigned' => $assignedTo,
            ':id' => $id,
        ]);
    }

    public static function markInfoRequested(int $id, int $adminId, ?string $notes, ?string $assignedTo): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE service_requests
             SET status = 'under_review', reviewed_by = :admin, reviewed_at = NOW(),
                 info_requested_at = NOW(),
                 admin_notes = COALESCE(:notes, admin_notes),
                 assigned_to = COALESCE(:assigned, assigned_to)
             WHERE id = :id"
        );
        $stmt->execute([
            ':admin' => $adminId,
            ':notes' => $notes,
            ':assigned' => $assignedTo,
            ':id' => $id,
        ]);
    }

    public static function assignStaff(int $id, ?string $staff): void
    {
        $stmt = Database::connection()->prepare('UPDATE service_requests SET assigned_to = :staff WHERE id = :id');
        $stmt->execute([':staff' => $staff, ':id' => $id]);
    }
}
