<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class ServicePackage
{
    /**
     * @return array<int, array>
     */
    public static function forService(int $serviceId, bool $activeOnly = true): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM service_packages WHERE service_id = :id'
            . ($activeOnly ? " AND status = 'active'" : '')
            . ' ORDER BY sort_order, price, id'
        );
        $stmt->execute([':id' => $serviceId]);
        return $stmt->fetchAll();
    }

    /**
     * Every package the firm offers, joined to its service.
     *
     * @return array<int, array>
     */
    public static function forFirm(bool $activeOnly = false): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT sp.*, s.name AS service_name, s.slug AS service_slug
             FROM service_packages sp
             JOIN services s ON s.id = sp.service_id'
            . ($activeOnly ? " WHERE sp.status = 'active' AND s.status = 'active'" : '')
            . ' ORDER BY s.sort_order, s.name, sp.sort_order, sp.price, sp.id'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM service_packages WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function usableForService(int $id, int $serviceId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM service_packages WHERE id = :id AND service_id = :service AND status = 'active' LIMIT 1"
        );
        $stmt->execute([':id' => $id, ':service' => $serviceId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function save(?int $id, int $serviceId, array $data): int
    {
        if ($id !== null && $id > 0) {
            $stmt = Database::connection()->prepare(
                'UPDATE service_packages
                 SET name = :name, summary = :summary, price = :price, billing_cycle = :cycle,
                     features = :features, featured = :featured, status = :status, sort_order = :sort
                 WHERE id = :id AND service_id = :service'
            );
            $stmt->execute([
                ':name' => $data['name'],
                ':summary' => $data['summary'],
                ':price' => $data['price'],
                ':cycle' => $data['billing_cycle'],
                ':features' => $data['features'],
                ':featured' => !empty($data['featured']) ? 1 : 0,
                ':status' => $data['status'],
                ':sort' => $data['sort_order'],
                ':id' => $id,
                ':service' => $serviceId,
            ]);
            return $id;
        }

        $stmt = Database::connection()->prepare(
            'INSERT INTO service_packages
                (service_id, name, summary, price, billing_cycle, features, featured, status, sort_order)
             VALUES (:service, :name, :summary, :price, :cycle, :features, :featured, :status, :sort)'
        );
        $stmt->execute([
            ':service' => $serviceId,
            ':name' => $data['name'],
            ':summary' => $data['summary'],
            ':price' => $data['price'],
            ':cycle' => $data['billing_cycle'],
            ':features' => $data['features'],
            ':featured' => !empty($data['featured']) ? 1 : 0,
            ':status' => $data['status'],
            ':sort' => $data['sort_order'],
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function remove(int $id, int $serviceId): bool
    {
        $stmt = Database::connection()->prepare(
            'DELETE FROM service_packages WHERE id = :id AND service_id = :service'
        );
        $stmt->execute([':id' => $id, ':service' => $serviceId]);
        return $stmt->rowCount() > 0;
    }
}
