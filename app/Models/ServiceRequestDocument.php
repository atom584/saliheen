<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class ServiceRequestDocument
{
    /**
     * @return array<int, array>
     */
    public static function forRequest(int $requestId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT d.*, u.full_name AS uploader_name
             FROM service_request_documents d
             LEFT JOIN users u ON u.id = d.uploaded_by
             WHERE d.request_id = :id
             ORDER BY d.created_at, d.id'
        );
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetchAll();
    }

    public static function create(
        int $requestId,
        int $uploadedBy,
        string $role,
        string $originalName,
        string $storedName,
        string $mimeType,
        int $size
    ): int {
        $stmt = Database::connection()->prepare(
            'INSERT INTO service_request_documents
                (request_id, uploaded_by, uploaded_by_role, original_name, stored_name, mime_type, size_bytes)
             VALUES (:request, :user, :role, :name, :stored, :mime, :size)'
        );
        $stmt->execute([
            ':request' => $requestId,
            ':user' => $uploadedBy,
            ':role' => $role,
            ':name' => $originalName,
            ':stored' => $storedName,
            ':mime' => $mimeType,
            ':size' => $size,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT d.*, sr.company_id, sr.user_id AS request_owner
             FROM service_request_documents d
             JOIN service_requests sr ON sr.id = d.request_id
             WHERE d.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
