<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'ReimburseApp') ?> — ReimburseApp</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/style.css" rel="stylesheet">
</head>
<body data-base-currency="<?= defined('BASE_CURRENCY') ? BASE_CURRENCY : 'USD' ?>">

<!-- Toast container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Sidebar overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<?php
// Company info
$_companyName = '';
$_companyCurrency = defined('BASE_CURRENCY') ? BASE_CURRENCY : 'USD';
try {
    $cid = $_SESSION['company_id'] ?? null;
    if ($cid) {
        $cStmt = getDB()->prepare("SELECT name, currency FROM companies WHERE id = ?");
        $cStmt->execute([$cid]);
        $cRow = $cStmt->fetch();
        if ($cRow) { $_companyName = $cRow['name']; $_companyCurrency = $cRow['currency']; }
    }
} catch (Throwable) {}

// Pending approvals for bell
$_navBadge = 0;
$_navRole  = $_SESSION['role'] ?? '';
if (in_array($_navRole, ['manager','finance','director','cfo','admin'])) {
    try {
        $bs = getDB()->prepare("SELECT COUNT(*) FROM approvals WHERE approver_id = ? AND action = 'pending'");
        $bs->execute([$_SESSION['user_id'] ?? 0]);
        $_navBadge = (int)$bs->fetchColumn();
    } catch (Throwable) {}
}
?>

<!-- Top Navbar -->
<nav class="app-navbar">
    <button class="nav-icon-btn d-md-none" id="sidebarToggler" style="margin-right:.5rem;">
        <i class="bi bi-list fs-5"></i>
    </button>

    <!-- Search -->
    <div class="navbar-search d-none d-md-block">
        <i class="bi bi-search si"></i>
        <input type="text" placeholder="Search expenses, users..." id="globalSearch" autocomplete="off">
    </div>

    <div class="navbar-right">
        <!-- Dark mode toggle -->
        <button class="theme-toggle" id="themeToggle" title="Toggle dark mode"></button>

        <div class="nav-divider"></div>

        <!-- Notifications -->
        <div class="dropdown">
            <button class="nav-icon-btn" data-bs-toggle="dropdown" title="Notifications">
                <i class="bi bi-bell"></i>
                <?php if ($_navBadge > 0): ?>
                    <span class="nav-badge"></span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end" style="width:300px;">
                <div class="px-3 py-2 border-bottom d-flex align-items-center justify-content-between">
                    <span class="fw-700" style="font-size:.85rem;">Notifications</span>
                    <?php if ($_navBadge > 0): ?>
                        <span class="badge bg-danger"><?= $_navBadge ?> pending</span>
                    <?php endif; ?>
                </div>
                <?php if ($_navBadge > 0): ?>
                <a class="dropdown-item py-3" href="<?= APP_URL ?>/pages/approve_expense.php">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:36px;height:36px;border-radius:10px;background:var(--warning-soft);color:var(--warning);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div>
                            <div class="fw-600" style="font-size:.82rem;"><?= $_navBadge ?> expense<?= $_navBadge > 1 ? 's' : '' ?> awaiting approval</div>
                            <div class="text-muted" style="font-size:.72rem;">Click to review</div>
                        </div>
                    </div>
                </a>
                <?php else: ?>
                <div class="px-3 py-4 text-center text-muted" style="font-size:.82rem;">
                    <i class="bi bi-check-all d-block mb-2" style="font-size:1.5rem;color:var(--success);"></i>
                    All caught up!
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Company badge -->
        <?php if ($_companyName): ?>
        <div class="company-pill d-none d-lg-flex">
            <i class="bi bi-building" style="font-size:.8rem;"></i>
            <?= htmlspecialchars($_companyName) ?>
        </div>
        <?php endif; ?>

        <div class="nav-divider"></div>

        <!-- User dropdown -->
        <div class="dropdown">
            <button class="nav-user-btn" data-bs-toggle="dropdown">
                <div class="nav-avatar"><?= strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)) ?></div>
                <div class="d-none d-sm-block text-start">
                    <div class="nav-user-name"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></div>
                    <div class="nav-user-role"><?= ucfirst($_SESSION['role'] ?? '') ?></div>
                </div>
                <i class="bi bi-chevron-down d-none d-sm-block" style="font-size:.65rem;color:var(--muted);"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="min-width:210px;">
                <li>
                    <div class="px-3 py-2 border-bottom mb-1">
                        <div class="fw-700" style="font-size:.85rem;"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></div>
                        <div class="text-muted" style="font-size:.73rem;"><?= htmlspecialchars($_SESSION['email'] ?? '') ?></div>
                    </div>
                </li>
                <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/profile.php"><i class="bi bi-person me-2 text-primary"></i>My Profile</a></li>
                <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/dashboard.php"><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</a></li>
                <?php if ($_navRole === 'admin'): ?>
                <li><a class="dropdown-item" href="<?= APP_URL ?>/pages/admin.php"><i class="bi bi-gear me-2 text-primary"></i>Settings</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
            </ul>
        </div>
    </div>
</nav>
