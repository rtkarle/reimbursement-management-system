<?php
require_once __DIR__ . '/../bootstrap.php';

$uid  = (int)$_SESSION['user_id'];
$db   = getDB();
$user = $db->prepare("SELECT * FROM users WHERE id = ?")->execute([$uid]) ? null : null;
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

if (!$user) { header('Location: ' . APP_URL . '/auth/logout.php'); exit; }

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $dept = htmlspecialchars(trim($_POST['department'] ?? ''), ENT_QUOTES, 'UTF-8');
        if (!$name) { $errors[] = 'Name is required.'; }
        else {
            $db->prepare("UPDATE users SET name=?, department=?, updated_at=NOW() WHERE id=?")
               ->execute([$name, $dept ?: null, $uid]);
            $_SESSION['name'] = $name;
            $success = 'Profile updated successfully.';
            $stmt->execute([$uid]);
            $user = $stmt->fetch();
        }
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        } else {
            $db->prepare("UPDATE users SET password=?, updated_at=NOW() WHERE id=?")
               ->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            $success = 'Password changed successfully.';
        }
    }
}

$pageTitle = 'My Profile';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-person-circle"></i>My Profile</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible mb-3">
        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger alert-dismissible mb-3">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <?php foreach ($errors as $e): ?><?= htmlspecialchars($e) ?><br><?php endforeach; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Profile info -->
    <div class="col-lg-5">
        <div class="app-card">
            <div class="app-card-header"><span><i class="bi bi-person me-2"></i>Profile Information</span></div>
            <div class="p-4">
                <!-- Avatar -->
                <div class="text-center mb-4">
                    <div style="width:80px;height:80px;border-radius:20px;background:linear-gradient(135deg,var(--primary),var(--primary-light));color:#fff;font-size:2rem;font-weight:800;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:0 8px 24px rgba(79,70,229,.3);">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <div class="fw-700" style="font-size:1.1rem;"><?= htmlspecialchars($user['name']) ?></div>
                    <span class="role-chip <?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
                </div>

                <form method="POST" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required
                               value="<?= htmlspecialchars($user['name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                        <div class="form-text">Email cannot be changed.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Department</label>
                        <input type="text" name="department" class="form-control"
                               value="<?= htmlspecialchars($user['department'] ?? '') ?>"
                               placeholder="e.g. Engineering">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Change password -->
    <div class="col-lg-4">
        <div class="app-card">
            <div class="app-card-header"><span><i class="bi bi-lock me-2"></i>Change Password</span></div>
            <div class="p-4">
                <form method="POST" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required
                               id="newPwd" minlength="8">
                        <div class="password-strength mt-1"><div class="password-strength-bar" id="pwdBar"></div></div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-shield-lock me-1"></i>Change Password
                    </button>
                </form>
            </div>
        </div>

        <!-- Account info -->
        <div class="app-card mt-3">
            <div class="app-card-header"><span><i class="bi bi-info-circle me-2"></i>Account Info</span></div>
            <div class="p-3">
                <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.85rem;">
                    <span class="text-muted">Role</span>
                    <span class="role-chip <?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.85rem;">
                    <span class="text-muted">Member since</span>
                    <span><?= date('M j, Y', strtotime($user['created_at'])) ?></span>
                </div>
                <div class="d-flex justify-content-between py-2" style="font-size:.85rem;">
                    <span class="text-muted">Last login</span>
                    <span><?= $user['last_login'] ? date('M j, Y g:i a', strtotime($user['last_login'])) : 'N/A' ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('newPwd')?.addEventListener('input', function() {
    const v = this.value, bar = document.getElementById('pwdBar');
    let s = 0;
    if (v.length >= 8) s++;
    if (/[A-Z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    const colors = ['','#ef4444','#f59e0b','#3b82f6','#10b981'];
    const pcts   = [0, 25, 50, 75, 100];
    bar.style.width = pcts[s] + '%';
    bar.style.background = colors[s] || '#e2e8f0';
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
