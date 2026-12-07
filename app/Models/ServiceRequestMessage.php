<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class ServiceRequestMessage
{
    /**
     * @return array<int, array>
     */
    public static function forRequest(int $requestId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT m.*, u.full_name AS author_name
             FROM service_request_messages m
             LEFT JOIN users u ON u.id = m.author_id
             WHERE m.request_id = :id
             ORDER BY m.created_at, m.id'
        );
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetchAll();
    }

    public static function create(int $requestId, ?int $authorId, string $role, string $body): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO service_request_messages (request_id, author_id, author_role, body)
             VALUES (:request, :author, :role, :body)'
        );
        $stmt->execute([
            ':request' => $requestId,
            ':author' => $authorId,
            ':role' => $role,
            ':body' => $body,
        ]);
        return (int) Database::connection()->lastInsertId();
    }
}
