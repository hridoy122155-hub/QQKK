<?php
declare(strict_types=1);

/**
 * Immutable Audit Log Service
 */

if (!defined('QQKK_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

final class AuditService
{
    public static function log(
        string $actorRole,
        ?int $actorId,
        string $actorLabel,
        string $action,
        string $targetType,
        string $targetId = '',
        array $details = []
    ): void {
        DataService::store()->transaction(static function (StorageInterface $store) use (
            $actorRole,
            $actorId,
            $actorLabel,
            $action,
            $targetType,
            $targetId,
            $details
        ): void {
            $logs = $store->read('audit_logs');
            $logs[] = [
                'id' => $store->nextId($logs),
                'actor_role' => $actorRole,
                'actor_id' => $actorId,
                'actor_label' => substr($actorLabel, 0, 120),
                'action' => substr($action, 0, 80),
                'target_type' => substr($targetType, 0, 48),
                'target_id' => substr($targetId, 0, 128),
                'details' => $details,
                'ip_address' => client_ip(),
                'created_at' => now_iso(),
            ];
            if (count($logs) > 2000) {
                $logs = array_slice($logs, -2000);
            }
            $store->write('audit_logs', $logs);
        });
    }

    public static function list(int $limit = 100, string $search = ''): array
    {
        $logs = array_reverse(DataService::read('audit_logs'));
        if ($search !== '') {
            $q = strtolower($search);
            $logs = array_values(array_filter($logs, static fn(array $l): bool =>
                str_contains(strtolower((string) ($l['action'] ?? '')), $q)
                || str_contains(strtolower((string) ($l['actor_label'] ?? '')), $q)
                || str_contains(strtolower((string) ($l['target_type'] ?? '')), $q)
                || str_contains(strtolower((string) ($l['target_id'] ?? '')), $q)
            ));
        }
        return array_slice($logs, 0, max(1, min(500, $limit)));
    }
}
