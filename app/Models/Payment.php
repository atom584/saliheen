<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class Payment
{
    public static function create(
        int $invoiceId,
        int $companyId,
        ?int $userId,
        string $method,
        string $amount,
        ?string $payerReference,
        ?string $transactionRef,
        ?string $note,
        string $status = 'submitted',
        ?string $gatewayTranId = null,
        ?string $currency = null
    ): int {
        $stmt = Database::connection()->prepare(
            'INSERT INTO payments
                (invoice_id, company_id, user_id, method, amount, currency, payer_reference, transaction_ref, note, status, gateway_tran_id)
             VALUES (:invoice, :company, :user, :method, :amount, :currency, :payer, :transaction, :note, :status, :gateway)'
        );
        $stmt->execute([
            ':invoice' => $invoiceId,
            ':company' => $companyId,
            ':user' => $userId,
            ':method' => $method,
            ':amount' => $amount,
            ':currency' => $currency ?? (string) config('payments.currency', 'BDT'),
            ':payer' => $payerReference,
            ':transaction' => $transactionRef,
            ':note' => $note,
            ':status' => $status,
            ':gateway' => $gatewayTranId,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @return array<int, array>
     */
    public static function forInvoice(int $invoiceId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.*, u.full_name AS submitted_by, v.full_name AS verifier_name
             FROM payments p
             LEFT JOIN users u ON u.id = p.user_id
             LEFT JOIN users v ON v.id = p.verified_by
             WHERE p.invoice_id = :id
             ORDER BY p.created_at DESC, p.id DESC'
        );
        $stmt->execute([':id' => $invoiceId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array>
     */
    public static function pendingForAdmin(): array
    {
        return Database::connection()->query(
            "SELECT p.*, i.description AS invoice_description, i.amount AS invoice_amount, c.name AS company_name,
                    u.full_name AS submitted_by
             FROM payments p
             JOIN invoices i ON i.id = p.invoice_id
             JOIN companies c ON c.id = p.company_id
             LEFT JOIN users u ON u.id = p.user_id
             WHERE p.status = 'submitted' AND p.method IN ('bkash', 'bank')
             ORDER BY p.created_at, p.id"
        )->fetchAll();
    }

    /**
     * @param array{status?: string, method?: string, q?: string} $filters
     * @return array{0: array<int, string>, 1: array<string, string>}
     */
    private static function historyFilter(?int $companyId, array $filters): array
    {
        $clauses = [];
        $params = [];
        if ($companyId !== null) {
            $clauses[] = 'p.company_id = :company';
            $params[':company'] = (string) $companyId;
        }
        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $clauses[] = 'p.status = :status';
            $params[':status'] = $status;
            if ($status === 'submitted') {
                $clauses[] = "p.method IN ('bkash', 'bank')";
            }
        }
        $method = trim((string) ($filters['method'] ?? ''));
        if ($method !== '') {
            $clauses[] = 'p.method = :method';
            $params[':method'] = $method;
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $clauses[] = '(c.name LIKE :q1 OR i.description LIKE :q2 OR p.payer_reference LIKE :q3
                           OR p.transaction_ref LIKE :q4 OR p.gateway_tran_id LIKE :q5)';
            $like = '%' . $q . '%';
            for ($i = 1; $i <= 5; $i++) {
                $params[':q' . $i] = $like;
            }
        }
        return [$clauses, $params];
    }

    /**
     * @param array{status?: string, method?: string, q?: string} $filters
     */
    public static function historyCount(?int $companyId, array $filters = []): int
    {
        [$clauses, $params] = self::historyFilter($companyId, $filters);
        $sql = 'SELECT COUNT(*) FROM payments p
                JOIN invoices i ON i.id = p.invoice_id
                JOIN companies c ON c.id = p.company_id'
            . ($clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '');
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array{status?: string, method?: string, q?: string} $filters
     * @return array<int, array>
     */
    public static function history(?int $companyId, array $filters = [], int $limit = 20, int $offset = 0): array
    {
        [$clauses, $params] = self::historyFilter($companyId, $filters);
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $sql = 'SELECT p.*, i.description AS invoice_description, i.request_id, i.kind AS invoice_kind,
                       c.name AS company_name, s.name AS service_name, u.full_name AS submitted_by
                FROM payments p
                JOIN invoices i ON i.id = p.invoice_id
                JOIN companies c ON c.id = p.company_id
                LEFT JOIN service_requests sr ON sr.id = i.request_id
                LEFT JOIN services s ON s.id = sr.service_id
                LEFT JOIN users u ON u.id = p.user_id'
            . ($clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '')
            . ' ORDER BY p.created_at DESC, p.id DESC
                LIMIT ' . $limit . ' OFFSET ' . $offset;
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array{total: int, verified_amount: float, awaiting_amount: float, failed_amount: float}
     */
    public static function historyTotals(?int $companyId): array
    {
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(CASE WHEN p.status = 'verified' THEN p.amount ELSE 0 END), 0) AS verified_amount,
                       COALESCE(SUM(CASE WHEN p.status = 'submitted' AND p.method IN ('bkash', 'bank') THEN p.amount ELSE 0 END), 0) AS awaiting_amount,
                       COALESCE(SUM(CASE WHEN p.status IN ('rejected', 'failed') THEN p.amount ELSE 0 END), 0) AS failed_amount
                FROM payments p"
            . ($companyId !== null ? ' WHERE p.company_id = :company' : '');
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($companyId !== null ? [':company' => $companyId] : []);
        $row = $stmt->fetch() ?: [];
        return [
            'total' => (int) ($row['total'] ?? 0),
            'verified_amount' => (float) ($row['verified_amount'] ?? 0),
            'awaiting_amount' => (float) ($row['awaiting_amount'] ?? 0),
            'failed_amount' => (float) ($row['failed_amount'] ?? 0),
        ];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.*, i.status AS invoice_status, i.amount AS invoice_amount, i.description AS invoice_description,
                    i.company_id AS invoice_company, c.name AS company_name, u.full_name AS submitted_by, u.email AS submitted_email
             FROM payments p
             JOIN invoices i ON i.id = p.invoice_id
             JOIN companies c ON c.id = p.company_id
             LEFT JOIN users u ON u.id = p.user_id
             WHERE p.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findForUpdate(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM payments WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByGatewayTran(string $tranId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM payments WHERE gateway_tran_id = :tran LIMIT 1'
        );
        $stmt->execute([':tran' => $tranId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function setStatus(int $id, string $status, ?int $verifiedBy = null, ?string $payload = null): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE payments
             SET status = :status,
                 verified_by = CASE WHEN :check = \'verified\' THEN :verified ELSE verified_by END,
                 verified_at = CASE WHEN :check2 = \'verified\' THEN NOW() ELSE verified_at END,
                 gateway_payload = COALESCE(:payload, gateway_payload)
             WHERE id = :id'
        );
        $stmt->execute([
            ':status' => $status,
            ':check' => $status,
            ':check2' => $status,
            ':verified' => $verifiedBy,
            ':payload' => $payload,
            ':id' => $id,
        ]);
    }

    public static function updateGateway(int $id, ?string $valId, ?string $payload): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE payments SET gateway_val_id = :val, gateway_payload = COALESCE(:payload, gateway_payload) WHERE id = :id'
        );
        $stmt->execute([':val' => $valId, ':payload' => $payload, ':id' => $id]);
    }
}
