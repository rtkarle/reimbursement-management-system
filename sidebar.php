<?php
$role    = $_SESSION['role'] ?? '';
$uid     = (int)($_SESSION['user_id'] ?? 0);
$current = basename($_SERVER['PHP_SELF']);

$_sidebarBadge = 0;
if (in_array($role, ['manager','finance','director','cfo','admin'])) {
    try {
        $s = getDB()->prepare("SELECT COUNT(*) FROM approvals WHERE approver_id = ? AND action = 'pending'");
        $s->execute([$uid]);
        $_sidebarBadge = (int)$s->fetchColumn();
    } catch (Throwable) {}
}

function navLink(string $href, string $icon, string $label, string $current, int $badge = 0): string {
    $file   = basename($href);
    $active = ($current === $file) ? 'active' : '';
    $bdg    = $badge > 0 ? "<span class='sidebar-badge'>{$badge}</span>" : '';
    return "<a href='/reimbursement/{$href}' class='nav-link {$active}'>"
         . "<i class='bi bi-{$icon}'></i><span class='nav-label'>{$label}</span>{$bdg}</a>";
}
?>
<aside class="app-sidebar" id="appSidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon"><i class="bi bi-receipt-cutoff"></i></div>
        <div class="sidebar-logo-text">Reimburse<span>App</span></div>
    </div>

    <div class="sidebar-body">
        <div class="sidebar-section">Overview</div>
        <?= navLink('pages/dashboard.php', 'speedometer2', 'Dashboard', $current) ?>

        <?php if (in_array($role, ['employee','manager','finance','director','cfo','admin'])): ?>
        <div class="sidebar-section">Expenses</div>
        <?php if ($role === 'employee'): ?>
            <?= navLink('pages/submit_expense.php', 'plus-circle', 'Submit Expense', $current) ?>
        <?php endif; ?>
        <?= navLink('pages/my_expenses.php', 'list-ul', 'My Expenses', $current) ?>
        <?php if (in_array($role, ['admin','manager','finance','director','cfo'])): ?>
            <?= navLink('pages/all_expenses.php', 'receipt', 'All Expenses', $current) ?>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (in_array($role, ['manager','finance','director','cfo','admin'])): ?>
        <div class="sidebar-section">Approvals</div>
        <?= navLink('pages/approve_expense.php',  'check2-circle', 'Pending Approvals', $current, $_sidebarBadge) ?>
        <?= navLink('pages/approval_history.php', 'clock-history', 'History',           $current) ?>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
        <div class="sidebar-section">Administration</div>
        <?= navLink('pages/admin.php',     'people',       'Manage Users', $current) ?>
        <?= navLink('pages/workflows.php', 'diagram-3',    'Workflows',    $current) ?>
        <?= navLink('pages/reports.php',   'bar-chart',    'Reports',      $current) ?>
        <?= navLink('pages/audit_log.php', 'shield-check', 'Audit Log',    $current) ?>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <div class="sidebar-footer">
        <a href="/reimbursement/pages/profile.php" class="sidebar-footer-avatar" style="text-decoration:none;" title="My Profile">
            <?= strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)) ?>
        </a>
        <div class="sidebar-footer-info">
            <div class="sidebar-footer-name"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></div>
            <div class="sidebar-footer-role"><?= ucfirst($role) ?></div>
        </div>
        <a href="/reimbursement/auth/logout.php" class="sidebar-footer-btn" title="Sign out">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>

</aside>

<main class="app-main">
<?= renderFlash() ?>
