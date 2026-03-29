<?php
if (function_exists('opcache_invalidate')) opcache_invalidate(__FILE__, true);
require_once __DIR__ . '/../bootstrap.php';
requireRole('manager','finance','director','cfo','admin');
require_once __DIR__ . '/../api/approval_engine.php';

if (!defined('BASE_CURRENCY')) define('BASE_CURRENCY', 'USD');

$db   = getDB();
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

// POST: approve or reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try { verifyCsrf(); } catch (Throwable $e) {
        flashError('Security token mismatch.');
        header('Location: ' . APP_URL . '/pages/approve_expense.php'); exit;
    }
    $expId     = (int)($_POST['expense_id'] ?? 0);
    $action    = trim($_POST['action'] ?? '');
    $comments  = htmlspecialchars(trim($_POST['comments'] ?? ''), ENT_QUOTES, 'UTF-8');
    $actingUid = ($role === 'admin' && !empty($_POST['acting_as']))
                 ? (int)$_POST['acting_as'] : $uid;

    if (!in_array($action, ['approved','rejected'], true)) {
        flashError('Invalid action.');
    } elseif ($expId <= 0) {
        flashError('Invalid expense ID.');
    } else {
        $result = processApproval($expId, $actingUid, $action, $comments);
        $result['ok'] ? flashSuccess($result['msg']) : flashError($result['msg']);
    }
    header('Location: ' . APP_URL . '/pages/approve_expense.php'); exit;
}

// Always an array — never anything else
$pendingApprovals = [];

try {
    if ($role === 'admin') {
        $q = $db->prepare("
            SELECT a.id AS approval_id, a.expense_id, a.approver_id,
                   e.amount, e.status, e.description, e.expense_date,
                   COALESCE(e.currency,'USD') AS currency,
                   e.converted_amount,
                   c.name AS category,
                   u.name AS employee_name,
                   COALESCE(u.department,'') AS department,
                   ws.approver_role, ws.step_order,
                   COALESCE(w.name,'Standard') AS workflow_name,
                   COALESCE(w.auto_approve_threshold,60) AS auto_approve_threshold,
                   (SELECT COUNT(*) FROM workflow_steps WHERE workflow_id = ws.workflow_id) AS total_steps,
                   approver_u.name AS approver_name
            FROM approvals a
            JOIN expenses e        ON e.id = a.expense_id
            JOIN categories c      ON c.id = e.category_id
            JOIN users u           ON u.id = e.employee_id
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            LEFT JOIN workflows w  ON w.id = ws.workflow_id
            JOIN users approver_u  ON approver_u.id = a.approver_id
            WHERE a.action = 'pending'
              AND e.status IN ('pending','in_review')
            ORDER BY e.submitted_at ASC
        ");
        $q->execute();
    } else {
        $q = $db->prepare("
            SELECT a.id AS approval_id, a.expense_id, a.approver_id,
                   e.amount, e.status, e.description, e.expense_date,
                   COALESCE(e.currency,'USD') AS currency,
                   e.converted_amount,
                   c.name AS category,
                   u.name AS employee_name,
                   COALESCE(u.department,'') AS department,
                   ws.approver_role, ws.step_order,
                   COALESCE(w.name,'Standard') AS workflow_name,
                   COALESCE(w.auto_approve_threshold,60) AS auto_approve_threshold,
                   (SELECT COUNT(*) FROM workflow_steps WHERE workflow_id = ws.workflow_id) AS total_steps,
                   '' AS approver_name
            FROM approvals a
            JOIN expenses e        ON e.id = a.expense_id
            JOIN categories c      ON c.id = e.category_id
            JOIN users u           ON u.id = e.employee_id
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            LEFT JOIN workflows w  ON w.id = ws.workflow_id
            WHERE a.approver_id = ?
              AND a.action = 'pending'
              AND e.status IN ('pending','in_review')
            ORDER BY e.submitted_at ASC
        ");
        $q->execute([$uid]);
    }
    $rows = $q->fetchAll(PDO::FETCH_ASSOC);
    if (is_array($rows)) $pendingApprovals = $rows;
} catch (Throwable $e) {
    error_log('approve_expense.php error: ' . $e->getMessage());
}

$pageTitle = 'Pending Approvals';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-check2-circle"></i>Pending Approvals</h1>
        <p class="page-subtitle">Review and action expense claims assigned to you</p>
    </div>
    <?php if (count($pendingApprovals) > 0): ?>
        <span class="badge bg-danger" style="font-size:.85rem;padding:.45em 1em;">
            <i class="bi bi-hourglass-split me-1"></i><?= count($pendingApprovals) ?> awaiting
        </span>
    <?php endif; ?>
</div>

<?php if (count($pendingApprovals) === 0): ?>
    <div class="app-card">
        <div class="empty-state">
            <i class="bi bi-check-all" style="color:var(--success);opacity:1;font-size:4rem;"></i>
            <h5>All caught up!</h5>
            <p>No expenses are waiting for your approval right now.</p>
            <a href="<?= APP_URL ?>/pages/approval_history.php" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-clock-history me-1"></i>View Approval History
            </a>
        </div>
    </div>

<?php else: ?>
    <div class="row g-3">
    <?php foreach ($pendingApprovals as $ap):
        $actingAs = ($role === 'admin') ? (int)$ap['approver_id'] : $uid;
    ?>
        <div class="col-lg-6">
            <div class="app-card h-100" style="transition:transform .2s,box-shadow .2s;">

                <!-- Card Header -->
                <div class="app-card-header">
                    <div style="min-width:0;display:flex;align-items:center;gap:.75rem;">
                        <div style="width:38px;height:38px;border-radius:10px;background:var(--primary-soft);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1rem;font-weight:800;flex-shrink:0;">
                            <?= strtoupper(substr($ap['employee_name'],0,1)) ?>
                        </div>
                        <div style="min-width:0;">
                            <div class="fw-700" style="font-size:.875rem;"><?= htmlspecialchars($ap['employee_name']) ?></div>
                            <div class="text-muted" style="font-size:.72rem;">
                                <?= htmlspecialchars($ap['department'] ?: 'No department') ?>
                                <?php if ($role === 'admin' && !empty($ap['approver_name'])): ?>
                                    &middot; Assigned to <?= htmlspecialchars($ap['approver_name']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <span class="badge bg-warning text-dark" style="font-size:.7rem;">
                            Step <?= (int)$ap['step_order'] ?>/<?= (int)$ap['total_steps'] ?>
                        </span>
                        <span class="role-chip <?= $ap['approver_role'] ?>"><?= ucfirst($ap['approver_role']) ?></span>
                    </div>
                </div>

                <div class="p-3">
                    <!-- Amount highlight -->
                    <div class="d-flex align-items-center justify-content-between mb-3 p-3 rounded-3" style="background:var(--primary-soft);">
                        <div>
                            <div class="text-muted" style="font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em;">Amount</div>
                            <div class="fw-800" style="font-size:1.6rem;color:var(--primary);letter-spacing:-.5px;">
                                <?= htmlspecialchars($ap['currency']) ?> <?= number_format((float)$ap['amount'], 2) ?>
                            </div>
                            <?php if (!empty($ap['converted_amount']) && $ap['currency'] !== BASE_CURRENCY): ?>
                                <div class="text-muted" style="font-size:.72rem;">&asymp; <?= BASE_CURRENCY ?> <?= number_format((float)$ap['converted_amount'], 2) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <div class="text-muted" style="font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.06em;">Workflow</div>
                            <div style="font-size:.8rem;font-weight:600;color:var(--dark-3);"><?= htmlspecialchars($ap['workflow_name']) ?></div>
                        </div>
                    </div>

                    <!-- Details grid -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="text-muted" style="font-size:.68rem;font-weight:600;text-transform:uppercase;">Category</div>
                            <div style="font-size:.845rem;font-weight:500;"><?= htmlspecialchars($ap['category']) ?></div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted" style="font-size:.68rem;font-weight:600;text-transform:uppercase;">Date</div>
                            <div style="font-size:.845rem;font-weight:500;"><?= htmlspecialchars($ap['expense_date']) ?></div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted" style="font-size:.68rem;font-weight:600;text-transform:uppercase;">Description</div>
                            <div style="font-size:.845rem;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;color:var(--dark-3);">
                                <?= htmlspecialchars($ap['description']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Action form -->
                    <form method="POST" action="<?= APP_URL ?>/pages/approve_expense.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="expense_id" value="<?= (int)$ap['expense_id'] ?>">
                        <input type="hidden" name="acting_as"  value="<?= $actingAs ?>">
                        <textarea name="comments" class="form-control mb-2" rows="2"
                                  style="font-size:.82rem;resize:none;border-radius:var(--radius-sm);"
                                  placeholder="Add a comment (optional)..."></textarea>
                        <div class="d-flex gap-2">
                            <button type="submit" name="action" value="approved"
                                    class="btn btn-success btn-sm flex-fill fw-700">
                                <i class="bi bi-check-lg me-1"></i>Approve
                            </button>
                            <button type="submit" name="action" value="rejected"
                                    class="btn btn-danger btn-sm flex-fill fw-700"
                                    data-confirm="Reject this expense? This cannot be undone.">
                                <i class="bi bi-x-lg me-1"></i>Reject
                            </button>
                            <a href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= (int)$ap['expense_id'] ?>"
                               class="btn btn-outline-secondary btn-sm btn-icon" title="View full details">
                                <i class="bi bi-eye"></i>
                            </a>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>