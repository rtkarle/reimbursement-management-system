<div class="page-header">
    <h1 class="page-title"><i class="bi bi-people"></i>Manage Users</h1>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary" style="font-size:.8rem;padding:.4em .9em;">
            <i class="bi bi-people me-1"></i><?= count($allUsers) ?> users
        </span>
    </div>
</div>

<!-- Role summary chips -->
<?php
$roleCounts = array_count_values(array_column($allUsers, 'role'));
$roleIcons  = ['admin'=>'shield-fill','manager'=>'person-badge','finance'=>'cash-stack','director'=>'star-fill','cfo'=>'briefcase-fill','employee'=>'person-fill'];
?>
<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($roleIcons as $r => $icon): if (!isset($roleCounts[$r])) continue; ?>
        <div class="role-chip <?= $r ?>">
            <i class="bi bi-<?= $icon ?>"></i>
            <?= ucfirst($r) ?>: <?= $roleCounts[$r] ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">

    <!-- ── Create user form ──────────────────────────────── -->
    <div class="col-lg-4">
        <div class="app-card" style="position:sticky;top:calc(var(--nav-h) + 1.5rem);">
            <div class="app-card-header">
                <span><i class="bi bi-person-plus me-2"></i>Create New User</span>
            </div>
            <div class="p-4">
                <form method="POST" novalidate id="createUserForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="form_action" value="create_user">

                    <div class="form-section-title"><i class="bi bi-person"></i>Personal Info</div>

                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="name" class="form-control" required placeholder="John Smith">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control" required placeholder="john@company.com">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min 6 characters" id="newUserPwd">
                            <button type="button" class="btn btn-outline-secondary" onclick="const i=document.getElementById('newUserPwd');i.type=i.type==='password'?'text':'password'">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text">Minimum 6 characters. User can change after login.</div>
                    </div>

                    <div class="form-section-title"><i class="bi bi-building"></i>Role & Assignment</div>

                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" id="roleSelect" onchange="updateRoleHint(this.value)">
                            <?php foreach (['employee','manager','finance','director','cfo','admin'] as $r): ?>
                                <option value="<?= $r ?>"><?= ucfirst($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="roleHint">Can submit expenses and view their own history.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-building"></i></span>
                            <input type="text" name="department" class="form-control" placeholder="e.g. Engineering">
                        </div>
                    </div>
                    <div class="mb-4" id="managerField">
                        <label class="form-label">Assign Manager</label>
                        <select name="manager_id" class="form-select">
                            <option value="">— None —</option>
                            <?php foreach ($managers as $m): ?>
                                <option value="<?= $m['id'] ?>">
                                    <?= htmlspecialchars($m['name']) ?> (<?= ucfirst($m['role']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">The manager who approves this user's expenses.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" id="createBtn">
                        <i class="bi bi-plus-lg me-1"></i>Create User
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- ── Users table ───────────────────────────────────── -->
    <div class="col-lg-8">
        <div class="app-card">
            <div class="app-card-header">
                <span><i class="bi bi-table me-2"></i>All Users</span>
                <input type="text" id="userSearch" class="form-control form-control-sm"
                       placeholder="Search users..." style="max-width:200px;">
            </div>
            <div class="table-responsive">
                <table class="table app-table" id="usersTable">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Department</th>
                            <th>Manager</th>
                            <th>Last Login</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($allUsers as $u): ?>
                        <tr data-name="<?= strtolower(htmlspecialchars($u['name'])) ?>"
                            data-email="<?= strtolower(htmlspecialchars($u['email'])) ?>">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="sidebar-avatar" style="width:34px;height:34px;font-size:.8rem;border-radius:8px;">
                                        <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-600" style="font-size:.875rem;"><?= htmlspecialchars($u['name']) ?></div>
                                        <div class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="role-chip <?= $u['role'] ?>">
                                    <?= ucfirst($u['role']) ?>
                                </span>
                            </td>
                            <td style="font-size:.82rem;color:var(--muted);">
                                <?= htmlspecialchars($u['department'] ?? '—') ?>
                            </td>
                            <td style="font-size:.82rem;color:var(--muted);">
                                <?= htmlspecialchars($u['manager_name'] ?? '—') ?>
                            </td>
                            <td style="font-size:.75rem;color:var(--muted);">
                                <?= $u['last_login'] ? date('M j, Y', strtotime($u['last_login'])) : 'Never' ?>
                            </td>
                            <td>
                                <?php if ($u['is_active']): ?>
                                    <span class="status-badge status-approved">Active</span>
                                <?php else: ?>
                                    <span class="status-badge status-rejected">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                <form method="POST" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="form_action" value="toggle_user">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-<?= $u['is_active'] ? 'warning' : 'success' ?>"
                                            data-confirm="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?> <?= htmlspecialchars(addslashes($u['name'])) ?>?"
                                            title="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?> user">
                                        <i class="bi bi-<?= $u['is_active'] ? 'pause-circle' : 'play-circle' ?>"></i>
                                    </button>
                                </form>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:.75rem;">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
// Role hints
const roleHints = {
    employee:  'Can submit expenses and view their own history.',
    manager:   'Can approve/reject expenses and view team expenses.',
    finance:   'Finance approver in multi-step workflows.',
    director:  'Director-level approver in multi-step workflows.',
    cfo:       'CFO — can be set as auto-approve trigger.',
    admin:     'Full system access: users, workflows, reports, overrides.'
};
function updateRoleHint(role) {
    document.getElementById('roleHint').textContent = roleHints[role] || '';
}

// Live user search
document.getElementById('userSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#usersTable tbody tr').forEach(row => {
        const name  = row.dataset.name  || '';
        const email = row.dataset.email || '';
        row.style.display = (name.includes(q) || email.includes(q)) ? '' : 'none';
    });
});

// Submit loading
document.getElementById('createUserForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('createBtn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';
    btn.disabled = true;
});
</script>
