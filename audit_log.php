<?php
require_once __DIR__ . '/../bootstrap.php';
requireRole('admin');

$db = getDB();

$page    = max(1, sanitizeInt($_GET['page'] ?? 1));
$perPage = 50;
$offset  = ($page - 1) * $perPage;

// Support both table names (audit_logs is the correct one)
$table = 'audit_logs';
try { $db->query("SELECT 1 FROM audit_logs LIMIT 1"); }
catch (Throwable) { $table = 'audit_log'; }

$total = (int)$db->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
$pages = (int)ceil($total / $perPage);

$logs = $db->prepare("
    SELECT al.*, u.name AS user_name, u.role AS user_role
    FROM {$table} al
    LEFT JOIN users u ON u.id = al.user_id
    ORDER BY al.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$logs->execute();
$entries = $logs->fetchAll();

$pageTitle = 'Audit Log';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-shield-check"></i>Audit Log</h1>
    <span class="text-muted small"><?= number_format($total) ?> total entries</span>
</div>

<div class="app-card">
    <div class="table-responsive">
        <table class="table app-table">
            <thead>
                <tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Detail</th><th>IP</th></tr>
            </thead>
            <tbody>
            <?php foreach ($entries as $log): ?>
                <tr>
                    <td class="text-muted small"><?= $log['created_at'] ?></td>
                    <td>
                        <?php if ($log['user_name']): ?>
                            <span class="fw-600"><?= htmlspecialchars($log['user_name']) ?></span>
                            <span class="badge bg-secondary ms-1"><?= $log['user_role'] ?></span>
                        <?php else: ?>
                            <span class="text-muted">System</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <code class="small"><?= htmlspecialchars($log['action']) ?></code>
                    </td>
                    <td>
                        <?= htmlspecialchars($log['entity']) ?>
                        <?php if ($log['entity_id']): ?>
                            <span class="text-muted">#<?= $log['entity_id'] ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted small"><?= htmlspecialchars($log['detail'] ?? '') ?></td>
                    <td class="text-muted small"><?= htmlspecialchars($log['ip_address'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($entries)): ?>
                <tr><td colspan="6">
                    <div class="empty-state"><i class="bi bi-shield-check"></i>No audit entries yet.</div>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
    <div class="p-3 border-top d-flex justify-content-center">
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
