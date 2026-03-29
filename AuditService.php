<?php
namespace App\Services;

/**
 * AuditService — structured audit logging.
 * Never throws — audit failures must not break the main flow.
 */
class AuditService {

    public function log(?int $userId, string $action, string $entity, ?int $entityId, string $detail = ''): void {
        try {
            $db = \getDB();
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
            // Support both table names during migration
            $table = 'audit_logs';
            try {
                $db->query("SELECT 1 FROM audit_logs LIMIT 1");
            } catch (\Throwable) {
                $table = 'audit_log';
            }
            $db->prepare("
                INSERT INTO {$table} (user_id, action, entity, entity_id, detail, ip_address)
                VALUES (?,?,?,?,?,?)
            ")->execute([$userId, $action, $entity, $entityId, $detail, $ip]);
        } catch (\Throwable) {
            // Silently fail — never crash the main flow
        }
    }

    public function getPaginated(int $page = 1, int $perPage = 50): array {
        $db     = \getDB();
        $offset = ($page - 1) * $perPage;
        // Support both table names
        $table = 'audit_logs';
        try { $db->query("SELECT 1 FROM audit_logs LIMIT 1"); }
        catch (\Throwable) { $table = 'audit_log'; }

        $total = (int)$db->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        $rows  = $db->prepare("
            SELECT al.*, u.name AS user_name, u.role AS user_role
            FROM {$table} al LEFT JOIN users u ON u.id = al.user_id
            ORDER BY al.created_at DESC LIMIT {$perPage} OFFSET {$offset}
        ");
        $rows->execute();
        return [
            'rows'  => $rows->fetchAll(\PDO::FETCH_ASSOC),
            'total' => $total,
            'pages' => (int)ceil($total / $perPage),
        ];
    }
}
