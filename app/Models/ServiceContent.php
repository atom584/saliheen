<?php
declare(strict_types=1);

namespace App\Models;

use App\Database\Database;

final class ServiceContent
{
    public static function forService(int $serviceId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM service_contents WHERE service_id = :id LIMIT 1');
        $stmt->execute([':id' => $serviceId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function published(int $serviceId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM service_contents WHERE service_id = :id AND published = 1 LIMIT 1'
        );
        $stmt->execute([':id' => $serviceId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function save(int $serviceId, array $data, ?int $adminId): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO service_contents
                (service_id, public_title, tagline, overview, scope, deliverables, benefits, process, consultation_fee, fee_note, published, updated_by)
             VALUES
                (:service, :title, :tagline, :overview, :scope, :deliverables, :benefits, :process, :fee, :note, :published, :admin)
             ON DUPLICATE KEY UPDATE
                public_title = VALUES(public_title),
                tagline = VALUES(tagline),
                overview = VALUES(overview),
                scope = VALUES(scope),
                deliverables = VALUES(deliverables),
                benefits = VALUES(benefits),
                process = VALUES(process),
                consultation_fee = VALUES(consultation_fee),
                fee_note = VALUES(fee_note),
                published = VALUES(published),
                updated_by = VALUES(updated_by)'
        );
        $stmt->execute([
            ':service' => $serviceId,
            ':title' => $data['public_title'],
            ':tagline' => $data['tagline'],
            ':overview' => $data['overview'],
            ':scope' => $data['scope'],
            ':deliverables' => $data['deliverables'],
            ':benefits' => $data['benefits'],
            ':process' => $data['process'],
            ':fee' => $data['consultation_fee'],
            ':note' => $data['fee_note'],
            ':published' => !empty($data['published']) ? 1 : 0,
            ':admin' => $adminId,
        ]);
    }

    public static function setPublished(int $serviceId, bool $published, ?int $adminId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE service_contents SET published = :published, updated_by = :admin WHERE service_id = :id'
        );
        $stmt->execute([':published' => $published ? 1 : 0, ':admin' => $adminId, ':id' => $serviceId]);
    }
}
