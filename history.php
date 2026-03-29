<div class="page-header">
    <h1 class="page-title"><i class="bi bi-clock-history"></i>Approval History</h1>
    <?php if (!empty($history)): ?>
        <span class="badge bg-secondary" style="font-size:.8rem;padding:.4em .9em;">
            <?= count($history) ?> records
        </span>
    <?php endif; ?>
</div>

<div class="app-card">
    <div class="table-responsive">
        <table class="table app-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Employee</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Step</th>
                    <?php if (($role ?? '') === 'admin'): ?>
                    <th>Approver</th>
                    <?php endif; ?>
                    <th>Decision</th>
                    <th>Expense Status</th>
                    <th>Comments</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($history as $row): ?>
                <tr data-href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= (int)$row['expense_id'] ?>">
                    <td>
                        <a href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= (int)$row['expense_id'] ?>"
                           class="fw-600 text-decoration-none" onclick="event.stopPropagation()">
                            #<?= (int)$row['expense_id'] ?>
                        </a>
                    </td>
                    <td class="fw-600"><?= htmlspecialchars($row['employee_name']) ?></td>
                    <td><?= htmlspecialchars($row['category']) ?></td>
                    <td class="fw-600">
                        <?= htmlspecialchars($row['currency']) ?>
                        <?= number_format((float)$row['amount'], 2) ?>
                    </td>
                    <td>
                        <span class="badge bg-secondary" style="font-size:.7rem;">
                            Step <?= (int)$row['step_order'] ?> — <?= ucfirst(htmlspecialchars($row['approver_role'])) ?>
                        </span>
                    </td>
                    <?php if (($role ?? '') === 'admin'): ?>
                    <td style="font-size:.82rem;"><?= htmlspecialchars($row['approver_name'] ?? '—') ?></td>
                    <?php endif; ?>
                    <td>
                        <span class="status-badge status-<?= $row['action'] ?>">
                            <?= ucfirst($row['action']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="status-badge status-<?= $row['expense_status'] ?>" style="font-size:.68rem;">
                            <?= ucfirst(str_replace('_', ' ', $row['expense_status'])) ?>
                        </span>
                    </td>
                    <td class="text-muted" style="font-size:.82rem;max-width:180px;">
                        <?= htmlspecialchars($row['comments'] ?? '—') ?>
                    </td>
                    <td class="text-muted" style="font-size:.78rem;white-space:nowrap;">
                        <?= $row['acted_at'] ? date('M j, Y g:i a', strtotime($row['acted_at'])) : '—' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($history)): ?>
                <tr><td colspan="10">
                    <div class="empty-state">
                        <i class="bi bi-clock-history"></i>
                        <h5>No approval history yet</h5>
                        <p>Decisions will appear here once expenses are approved or rejected.</p>
                    </div>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
