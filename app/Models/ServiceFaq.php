<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class ServiceFaq
{
    /**
     * @return array<int, array>
     */
    public static function forService(int $serviceId, bool $activeOnly = true): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM service_faqs WHERE service_id = :id'
            . ($activeOnly ? " AND status = 'active'" : '')
            . ' ORDER BY sort_order, id'
        );
        $stmt->execute([':id' => $serviceId]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM service_faqs WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function save(?int $id, int $serviceId, string $question, string $answer, int $sort, string $status): int
    {
        if ($id !== null && $id > 0) {
            $stmt = Database::connection()->prepare(
                'UPDATE service_faqs
                 SET question = :question, answer = :answer, sort_order = :sort, status = :status
                 WHERE id = :id AND service_id = :service'
            );
            $stmt->execute([
                ':question' => $question,
                ':answer' => $answer,
                ':sort' => $sort,
                ':status' => $status,
                ':id' => $id,
                ':service' => $serviceId,
            ]);
            return $id;
        }

        $stmt = Database::connection()->prepare(
            'INSERT INTO service_faqs (service_id, question, answer, sort_order, status)
             VALUES (:service, :question, :answer, :sort, :status)'
        );
        $stmt->execute([
            ':service' => $serviceId,
            ':question' => $question,
            ':answer' => $answer,
            ':sort' => $sort,
            ':status' => $status,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function remove(int $id, int $serviceId): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM service_faqs WHERE id = :id AND service_id = :service');
        $stmt->execute([':id' => $id, ':service' => $serviceId]);
    }
}
