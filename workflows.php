<?php
require_once __DIR__ . '/../bootstrap.php';
requireRole('admin');

$db  = getDB();
$companyId = $_SESSION['company_id'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['form_action'] ?? '';

    if ($action === 'create_workflow') {
        $name      = trim($_POST['name'] ?? '');
        $desc      = trim($_POST['description'] ?? '');
        $threshold = (float)($_POST['threshold'] ?? 60);
        $roles     = $_POST['step_roles'] ?? [];

        if (!$name || empty(array_filter($roles))) {
            flashError('Workflow name and at least one step are required.');
        } else {
            try {
                $db->beginTransaction();

                $db->prepare("INSERT INTO workflows (company_id, name, description, auto_approve_threshold, created_by) VALUES (?,?,?,?,?)")
                   ->execute([$companyId, $name, $desc, $threshold, $_SESSION['user_id']]);
                $wfId = (int)$db->lastInsertId();

                foreach ($roles as $order => $role) {
                    if (!$role) continue;
                    $isTrigger    = isset($_POST['is_trigger'][$order]) ? 1 : 0;
                    $specificUser = (int)($_POST['specific_user'][$order] ?? 0) ?: null;
                    $db->prepare("INSERT INTO workflow_steps (workflow_id, step_order, approver_role, approver_user_id, is_auto_approve_trigger) VALUES (?,?,?,?,?)")
                       ->execute([$wfId, $order + 1, $role, $specificUser, $isTrigger]);
                }

                $db->commit();
                flashSuccess("Workflow '{$name}' created successfully.");
            } catch (Throwable $e) {
                $db->rollBack();
                flashError('Error creating workflow: ' . $e->getMessage());
            }
        }
        header('Location: ' . APP_URL . '/pages/workflows.php');
        exit;
    }

    if ($action === 'delete_workflow') {
        $wfId = (int)($_POST['workflow_id'] ?? 0);
        if ($wfId > 0) {
            try {
                $db->prepare("DELETE FROM workflows WHERE id = ? AND company_id = ?")->execute([$wfId, $companyId]);
                flashSuccess('Workflow deleted.');
            } catch (Throwable $e) {
                flashError('Cannot delete — workflow may be in use by expenses.');
            }
        }
        header('Location: ' . APP_URL . '/pages/workflows.php');
        exit;
    }
}

$workflows = $db->prepare("
    SELECT w.*, COUNT(ws.id) AS step_count,
           u.name AS created_by_name
    FROM workflows w
    LEFT JOIN workflow_steps ws ON ws.workflow_id = w.id
    LEFT JOIN users u ON u.id = w.created_by
    WHERE w.company_id = ?
    GROUP BY w.id
    ORDER BY w.created_at DESC
");
$workflows->execute([$companyId]);
$workflows = $workflows->fetchAll();

$approverUsers = $db->prepare("SELECT id, name, role FROM users WHERE role IN ('manager','finance','director','cfo') AND is_active = 1 AND company_id = ? ORDER BY name");
$approverUsers->execute([$companyId]);
$approverUsers = $approverUsers->fetchAll();

$pageTitle = 'Workflows';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-diagram-3"></i>Approval Workflows</h1>
    <span class="badge bg-primary" style="font-size:.8rem;padding:.4em .9em;">
        <?= count($workflows) ?> workflow<?= count($workflows) !== 1 ? 's' : '' ?>
    </span>
</div>

<div class="row g-4">

    <!-- ── Create Workflow ──────────────────────────────── -->
    <div class="col-lg-5">
        <div class="app-card" style="position:sticky;top:calc(var(--nav-h) + 1.5rem);">
            <div class="app-card-header">
                <span><i class="bi bi-plus-circle me-2"></i>Create Workflow</span>
            </div>
            <div class="p-4">
                <form method="POST" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="form_action" value="create_workflow">

                    <div class="mb-3">
                        <label class="form-label">Workflow Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g. Standard Approval">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control" placeholder="Optional description">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">
                            Auto-Approve Threshold
                            <span class="text-muted fw-400" style="font-size:.78rem;">— % of approvers needed</span>
                        </label>
                        <div class="input-group">
                            <input type="number" name="threshold" class="form-control" value="60" min="1" max="100">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>

                    <div class="form-section-title"><i class="bi bi-list-ol"></i>Approval Steps</div>

                    <div id="steps-container">
                        <?php foreach (['manager','finance','director'] as $i => $defaultRole): ?>
                        <div class="border rounded p-3 mb-2" style="background:#f8fafc;" id="step-<?= $i ?>">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-primary">Step <?= $i+1 ?></span>
                                <select name="step_roles[]" class="form-select form-select-sm">
                                    <option value="">— Skip this step —</option>
                                    <?php foreach (['manager','finance','director','cfo'] as $r): ?>
                                        <option value="<?= $r ?>" <?= $r === $defaultRole ? 'selected' : '' ?>>
                                            <?= ucfirst($r) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <select name="specific_user[<?= $i ?>]" class="form-select form-select-sm">
                                    <option value="">Any user with that role</option>
                                    <?php foreach ($approverUsers as $au): ?>
                                        <option value="<?= $au['id'] ?>">
                                            <?= htmlspecialchars($au['name']) ?> (<?= ucfirst($au['role']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_trigger[<?= $i ?>]" id="trig<?= $i ?>">
                                <label class="form-check-label" for="trig<?= $i ?>" style="font-size:.8rem;">
                                    <i class="bi bi-lightning-charge text-warning me-1"></i>Auto-approve trigger (e.g. CFO override)
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mt-2">
                        <i class="bi bi-plus-lg me-1"></i>Create Workflow
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- ── Existing Workflows ───────────────────────────── -->
    <div class="col-lg-7">
        <?php if (empty($workflows)): ?>
            <div class="app-card">
                <div class="empty-state">
                    <i class="bi bi-diagram-3"></i>
                    <h5>No workflows yet</h5>
                    <p>Create your first approval workflow to get started.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($workflows as $wf):
            $steps = $db->prepare("SELECT ws.*, u.name AS user_name FROM workflow_steps ws LEFT JOIN users u ON u.id = ws.approver_user_id WHERE ws.workflow_id = ? ORDER BY ws.step_order");
            $steps->execute([$wf['id']]);
            $wfSteps = $steps->fetchAll();
        ?>
        <div class="app-card mb-3">
            <div class="app-card-header">
                <div>
                    <span class="fw-700"><?= htmlspecialchars($wf['name']) ?></span>
                    <?php if ($wf['description']): ?>
                        <div class="text-muted" style="font-size:.75rem;margin-top:2px;"><?= htmlspecialchars($wf['description']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-secondary" style="font-size:.72rem;">
                        <?= $wf['auto_approve_threshold'] ?>% threshold
                    </span>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="form_action" value="delete_workflow">
                        <input type="hidden" name="workflow_id" value="<?= $wf['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"
                                data-confirm="Delete workflow '<?= htmlspecialchars(addslashes($wf['name'])) ?>'? This cannot be undone."
                                title="Delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
            <div class="p-3">
                <?php if (empty($wfSteps)): ?>
                    <span class="text-muted" style="font-size:.82rem;">No steps defined.</span>
                <?php else: ?>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php foreach ($wfSteps as $idx => $s): ?>
                        <div class="d-flex align-items-center gap-1">
                            <div style="background:#eef2ff;border:1px solid rgba(79,70,229,.2);border-radius:8px;padding:.35rem .75rem;font-size:.8rem;">
                                <span class="badge bg-primary me-1" style="font-size:.65rem;">Step <?= $s['step_order'] ?></span>
                                <span class="fw-600"><?= ucfirst($s['approver_role']) ?></span>
                                <?php if ($s['user_name']): ?>
                                    <span class="text-muted"> · <?= htmlspecialchars($s['user_name']) ?></span>
                                <?php endif; ?>
                                <?php if ($s['is_auto_approve_trigger']): ?>
                                    <span class="badge bg-warning text-dark ms-1" style="font-size:.6rem;">
                                        <i class="bi bi-lightning-charge"></i> Trigger
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if ($idx < count($wfSteps) - 1): ?>
                                <i class="bi bi-arrow-right text-muted"></i>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="d-flex gap-3 mt-2" style="font-size:.75rem;color:var(--muted);">
                    <span><i class="bi bi-person me-1"></i>Created by <?= htmlspecialchars($wf['created_by_name'] ?? 'System') ?></span>
                    <span><i class="bi bi-calendar me-1"></i><?= date('M j, Y', strtotime($wf['created_at'])) ?></span>
                    <span><i class="bi bi-list-ol me-1"></i><?= $wf['step_count'] ?> step<?= $wf['step_count'] != 1 ? 's' : '' ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
