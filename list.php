<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-list-ul"></i>My Expenses</h1>
        <p class="page-subtitle">Track all your submitted expense claims</p>
    </div>
    <?php if (($_SESSION['role'] ?? '') === 'employee'): ?>
    <a href="<?= APP_URL ?>/pages/submit_expense.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Expense
    </a>
    <?php endif; ?>
</div>

<!-- Status filter pills -->
<div class="filter-pills">
    <?php
    $statusIcons = ['all'=>'grid','pending'=>'hourglass-split','in_review'=>'eye','approved'=>'check-circle','rejected'=>'x-circle'];
    foreach (['all','pending','in_review','approved','rejected'] as $s):
    ?>
        <a class="filter-pill <?= $filter === $s ? 'active' : '' ?>" href="?status=<?= $s ?>">
            <i class="bi bi-<?= $statusIcons[$s] ?>"></i>
            <?= ucfirst(str_replace('_',' ',$s)) ?>
            <?php if (isset($statusCounts[$s])): ?>
                <span class="count"><?= $statusCounts[$s] ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="app-card">
    <div class="table-responsive">
        <table class="table app-table">
            <thead>
                <tr>
                    <th>#</th><th>Category</th><th>Amount</th>
                    <th>Date</th><th>Description</th><th>Status</th><th>Submitted</th><th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($expenses as $exp): ?>
                <tr>
                    <td class="text-muted">#<?= $exp['id'] ?></td>
                    <td><?= htmlspecialchars($exp['category_name']) ?></td>
                    <td class="fw-600">
                        <?= htmlspecialchars($exp['currency'] ?? 'USD') ?>
                        <?= number_format((float)$exp['amount'], 2) ?>
                    </td>
                    <td><?= $exp['expense_date'] ?></td>
                    <td>
                        <span style="display:-webkit-box;-webkit-line-clamp:1;line-clamp:1;-webkit-box-orient:vertical;overflow:hidden;max-width:200px;">
                            <?= htmlspecialchars($exp['description']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="status-badge status-<?= $exp['status'] ?>">
                            <?= ucfirst(str_replace('_',' ',$exp['status'])) ?>
                        </span>
                    </td>
                    <td class="text-muted" style="font-size:.8rem;white-space:nowrap;">
                        <?= date('M j, Y', strtotime($exp['submitted_at'])) ?>
                    </td>
                    <td>
                        <a href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= $exp['id'] ?>"
                           class="btn btn-sm btn-outline-secondary py-0 px-2">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($expenses)): ?>
                <tr><td colspan="8">
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        No expenses found.
                        <?php if ($filter !== 'all'): ?>
                            <a href="?status=all">View all</a>
                        <?php endif; ?>
                    </div>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
