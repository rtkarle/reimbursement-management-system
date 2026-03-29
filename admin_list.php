<div class="page-header">
    <h1 class="page-title"><i class="bi bi-receipt"></i>All Expenses</h1>
    <span class="badge bg-primary" style="font-size:.8rem;padding:.4em .9em;">
        <?= $statusCounts['all'] ?? 0 ?> total
    </span>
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
    <div class="app-card-header">
        <span><i class="bi bi-table me-2"></i>Expense Records</span>
        <input type="text" id="expSearch" class="form-control form-control-sm"
               placeholder="Search employee, category..." style="max-width:220px;">
    </div>
    <div class="table-responsive">
        <table class="table app-table" id="expTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Employee</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Workflow</th>
                    <th>Approval Trail</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($expenses as $exp): ?>
                <tr data-search="<?= strtolower(htmlspecialchars($exp['employee_name'] . ' ' . $exp['category_name'])) ?>"
                    data-href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= $exp['id'] ?>">
                    <td class="text-muted" style="font-size:.8rem;">#<?= $exp['id'] ?></td>
                    <td>
                        <div class="fw-600" style="font-size:.875rem;"><?= htmlspecialchars($exp['employee_name']) ?></div>
                        <?php if ($exp['department']): ?>
                            <div class="text-muted" style="font-size:.72rem;"><?= htmlspecialchars($exp['department']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($exp['category_name']) ?></td>
                    <td class="fw-600">
                        <?= htmlspecialchars($exp['currency'] ?? 'USD') ?>
                        <?= number_format((float)$exp['amount'], 2) ?>
                        <?php if (!empty($exp['converted_amount']) && $exp['currency'] !== (defined('BASE_CURRENCY') ? BASE_CURRENCY : 'USD')): ?>
                            <div class="text-muted" style="font-size:.72rem;">
                                &asymp; <?= defined('BASE_CURRENCY') ? BASE_CURRENCY : 'USD' ?>
                                <?= number_format((float)$exp['converted_amount'], 2) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:.82rem;white-space:nowrap;"><?= htmlspecialchars($exp['expense_date']) ?></td>
                    <td style="font-size:.78rem;color:var(--muted);"><?= htmlspecialchars($exp['workflow_name'] ?? '—') ?></td>
                    <td style="font-size:.75rem;max-width:220px;">
                        <?php if (!empty($exp['approval_trail'])): ?>
                            <?php
                            // Color each decision
                            $trail = htmlspecialchars($exp['approval_trail']);
                            $trail = preg_replace('/\(approved\)/', '<span style="color:var(--success);font-weight:700;">(approved)</span>', $trail);
                            $trail = preg_replace('/\(rejected\)/', '<span style="color:var(--danger);font-weight:700;">(rejected)</span>', $trail);
                            echo $trail;
                            ?>
                        <?php else: ?>
                            <span class="text-muted">No decisions yet</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="status-badge status-<?= $exp['status'] ?>">
                            <?= ucfirst(str_replace('_',' ',$exp['status'])) ?>
                        </span>
                    </td>
                    <td class="text-muted" style="font-size:.78rem;white-space:nowrap;">
                        <?= date('M j, Y', strtotime($exp['submitted_at'])) ?>
                    </td>
                    <td>
                        <a href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= $exp['id'] ?>"
                           class="btn btn-sm btn-outline-secondary py-0 px-2"
                           onclick="event.stopPropagation()" title="View details">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($expenses)): ?>
                <tr><td colspan="10">
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h5>No expenses found</h5>
                        <p><?= $filter !== 'all' ? 'No ' . $filter . ' expenses.' : 'No expenses submitted yet.' ?></p>
                    </div>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.getElementById('expSearch')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#expTable tbody tr[data-search]').forEach(row => {
        row.style.display = row.dataset.search.includes(q) ? '' : 'none';
    });
});
</script>
