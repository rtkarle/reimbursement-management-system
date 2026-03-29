<?php
$chartLabels  = json_encode(array_column($monthly, 'month'));
$chartAmounts = json_encode(array_map(fn($r) => round((float)$r['total'], 2), $monthly));
$chartCounts  = json_encode(array_column($monthly, 'cnt'));
$isWelcome    = isset($_GET['welcome']);
$cur          = defined('BASE_CURRENCY') ? BASE_CURRENCY : 'USD';
?>

<?php if ($isWelcome): ?>
<div class="welcome-banner">
    <div class="welcome-banner-icon">🎉</div>
    <div>
        <h5>Welcome to ReimburseApp, <?= htmlspecialchars($user['name']) ?>!</h5>
        <p>Your company is ready. Start by creating employees and managers, then set up approval workflows.</p>
    </div>
    <a href="<?= APP_URL ?>/pages/admin.php" class="btn btn-sm ms-auto flex-shrink-0"
       style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3);">
        <i class="bi bi-people me-1"></i>Add Users
    </a>
</div>
<?php endif; ?>

<div class="page-header">
    <h1 class="page-title">
        <i class="bi bi-speedometer2"></i>
        <?= $isWelcome ? 'Dashboard' : 'Welcome, ' . htmlspecialchars($user['name']) ?>
    </h1>
    <?php if ($role === 'employee'): ?>
    <a href="<?= APP_URL ?>/pages/submit_expense.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Expense
    </a>
    <?php elseif (in_array($role, ['admin','manager'])): ?>
    <a href="<?= APP_URL ?>/pages/all_expenses.php" class="btn btn-outline-primary">
        <i class="bi bi-receipt me-1"></i>All Expenses
    </a>
    <?php endif; ?>
</div>

<!-- ── Stat Cards ──────────────────────────────────────────── -->
<div class="row g-3 mb-4">

    <?php if ($role === 'employee'): ?>
    <!-- Employee stats -->
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-receipt"></i></div>
            <div>
                <div class="stat-label">My Submissions</div>
                <div class="stat-value"><?= (int)$myStats['total'] ?></div>
                <div class="stat-sub"><?= $cur ?> <?= number_format((float)$myStats['total_amount'], 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-label">Pending</div>
                <div class="stat-value"><?= (int)$myStats['pending'] ?></div>
                <div class="stat-sub">awaiting review</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div>
                <div class="stat-label">Approved</div>
                <div class="stat-value"><?= (int)$myStats['approved'] ?></div>
                <div class="stat-sub"><?= $cur ?> <?= number_format((float)$myStats['approved_amount'], 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon red"><i class="bi bi-x-circle"></i></div>
            <div>
                <div class="stat-label">Rejected</div>
                <div class="stat-value"><?= (int)$myStats['rejected'] ?></div>
                <div class="stat-sub">total rejected</div>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- Admin / Manager stats -->
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-receipt"></i></div>
            <div>
                <div class="stat-label">Total Expenses</div>
                <div class="stat-value"><?= (int)($globalStats['total'] ?? 0) ?></div>
                <div class="stat-sub"><?= $cur ?> <?= number_format((float)($globalStats['total_amount'] ?? 0), 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <?php if ($myApprovalQueue > 0): ?>
        <a href="<?= APP_URL ?>/pages/approve_expense.php" style="text-decoration:none;">
            <div class="stat-card" style="border:2px solid var(--danger);">
                <div class="stat-icon red"><i class="bi bi-bell-fill"></i></div>
                <div>
                    <div class="stat-label" style="color:var(--danger);">Needs Action</div>
                    <div class="stat-value" style="color:var(--danger);"><?= $myApprovalQueue ?></div>
                    <div class="stat-sub">pending approvals</div>
                </div>
            </div>
        </a>
        <?php else: ?>
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-label">Pending</div>
                <div class="stat-value"><?= (int)($globalStats['pending'] ?? 0) ?></div>
                <div class="stat-sub">awaiting review</div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div>
                <div class="stat-label">Approved</div>
                <div class="stat-value"><?= (int)($globalStats['approved'] ?? 0) ?></div>
                <div class="stat-sub"><?= $cur ?> <?= number_format((float)($globalStats['approved_amount'] ?? 0), 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon red"><i class="bi bi-x-circle"></i></div>
            <div>
                <div class="stat-label">Rejected</div>
                <div class="stat-value"><?= (int)($globalStats['rejected'] ?? 0) ?></div>
                <div class="stat-sub">total rejected</div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ── Charts + Overview ───────────────────────────────────── -->
<div class="row g-3 mb-3">
    <div class="col-lg-<?= $globalStats ? '7' : '12' ?>">
        <div class="app-card">
            <div class="app-card-header">
                <span><i class="bi bi-bar-chart me-2"></i>Monthly Expense Trend</span>
                <span class="text-muted" style="font-size:.75rem;">Last 6 months</span>
            </div>
            <div class="p-3">
                <canvas id="monthlyChart" height="220"
                        data-labels='<?= $chartLabels ?>'
                        data-amounts='<?= $chartAmounts ?>'
                        data-counts='<?= $chartCounts ?>'>
                </canvas>
            </div>
        </div>
    </div>

    <?php if ($globalStats): ?>
    <div class="col-lg-5">
        <div class="app-card h-100">
            <div class="app-card-header">
                <span><i class="bi bi-pie-chart me-2"></i>System Overview</span>
            </div>
            <div class="p-3">
                <?php
                $total = max((int)$globalStats['total'], 1);
                $bars  = [
                    ['Approved', (int)$globalStats['approved'], 'success', (float)$globalStats['approved_amount']],
                    ['Pending',  (int)$globalStats['pending'],  'warning', null],
                    ['Rejected', (int)$globalStats['rejected'], 'danger',  null],
                ];
                foreach ($bars as [$label, $count, $color, $amt]):
                    $pct = round($count / $total * 100);
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-600"><?= $label ?></span>
                        <span class="text-muted"><?= $count ?> (<?= $pct ?>%)
                            <?= $amt !== null ? '— ' . $cur . ' ' . number_format($amt, 2) : '' ?>
                        </span>
                    </div>
                    <div class="progress" style="height:8px;">
                        <div class="progress-bar bg-<?= $color ?>" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if ($role === 'admin'): ?>
                <hr>
                <div class="d-flex gap-2 mt-2">
                    <a href="<?= APP_URL ?>/pages/admin.php" class="btn btn-sm btn-outline-primary flex-fill">
                        <i class="bi bi-people me-1"></i>Users
                    </a>
                    <a href="<?= APP_URL ?>/pages/workflows.php" class="btn btn-sm btn-outline-primary flex-fill">
                        <i class="bi bi-diagram-3 me-1"></i>Workflows
                    </a>
                    <a href="<?= APP_URL ?>/pages/reports.php" class="btn btn-sm btn-outline-primary flex-fill">
                        <i class="bi bi-bar-chart me-1"></i>Reports
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ── Recent Expenses ─────────────────────────────────────── -->
<div class="app-card">
    <div class="app-card-header">
        <span><i class="bi bi-clock-history me-2"></i>
            <?= $role === 'employee' ? 'My Recent Expenses' : 'Recent Expenses' ?>
        </span>
        <a href="<?= APP_URL ?>/pages/<?= $role === 'employee' ? 'my_expenses' : 'all_expenses' ?>.php"
           class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table app-table">
            <thead>
                <tr>
                    <th>#</th>
                    <?php if ($role !== 'employee'): ?><th>Employee</th><?php endif; ?>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recent as $exp): ?>
                <tr data-href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= $exp['id'] ?>">
                    <td class="text-muted" style="font-size:.8rem;">#<?= $exp['id'] ?></td>
                    <?php if ($role !== 'employee'): ?>
                    <td class="fw-600"><?= htmlspecialchars($exp['employee_name']) ?></td>
                    <?php endif; ?>
                    <td><?= htmlspecialchars($exp['category']) ?></td>
                    <td class="fw-600"><?= htmlspecialchars($exp['currency']) ?> <?= number_format((float)$exp['amount'], 2) ?></td>
                    <td style="font-size:.82rem;color:var(--muted);"><?= $exp['expense_date'] ?></td>
                    <td><span class="status-badge status-<?= $exp['status'] ?>"><?= ucfirst(str_replace('_',' ',$exp['status'])) ?></span></td>
                    <td>
                        <a href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= $exp['id'] ?>"
                           class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="event.stopPropagation()">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($recent)): ?>
                <tr><td colspan="7">
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h5>No expenses yet</h5>
                        <?php if ($role === 'employee'): ?>
                        <p>Submit your first expense claim to get started.</p>
                        <a href="<?= APP_URL ?>/pages/submit_expense.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-lg me-1"></i>Submit Expense
                        </a>
                        <?php else: ?>
                        <p>No expenses have been submitted yet.</p>
                        <?php endif; ?>
                    </div>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
