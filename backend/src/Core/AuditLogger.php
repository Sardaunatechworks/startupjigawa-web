<?php
declare(strict_types=1);

namespace App\Core;

final class AuditLogger
{
    public static function log(
        ?string $userId,
        ?string $userEmail,
        string $action,
        string $entityType,
        ?string $entityId = null,
        array $details = [],
        ?string $ip = null
    ): void {
        try {
            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'INSERT INTO audit_logs (user_id, user_email, action, entity_type, entity_id, details_json, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $userEmail,
                $action,
                $entityType,
                $entityId,
                $details !== [] ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                $ip,
            ]);
        } catch (\Throwable $e) {
            error_log('AuditLogger warning: ' . $e->getMessage());
        }
    }
}

