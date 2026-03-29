<div class="page-header">
    <h1 class="page-title">
        <i class="bi bi-check2-circle"></i>Pending Approvals
    </h1>
    <?php if (!empty($pendingApprovals)): ?>
        <span class="badge bg-danger" style="font-size:.85rem;padding:.4em .9em;">
            <?= count($pendingApprovals) ?> awaiting
        </span>
    <?php endif; ?>
</div>

<?php if (empty($pendingApprovals)): ?>
    <div class="app-card">
        <div class="empty-state">
            <i class="bi bi-check-all" style="color:var(--success);"></i>
            <h5>All caught up!</h5>
            <p>No expenses are waiting for your approval right now.</p>
            <a href="<?= APP_URL ?>/pages/approval_history.php" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-clock-history me-1"></i>View Approval History
            </a>
        </div>
    </div>

<?php else: ?>
<div class="row g-3">
<?php foreach ($pendingApprovals as $ap): ?>
    <div class="col-lg-6">
        <div class="app-card h-100">

            <div class="app-card-header">
                <div style="min-width:0;">
                    <span class="text-muted" style="font-size:.75rem;">Expense #<?= (int)$ap['expense_id'] ?></span>
                    <span class="fw-700 ms-2"><?= htmlspecialchars($ap['employee_name']) ?></span>
                    <?php if (!empty($ap['department'])): ?>
                        <span class="text-muted" style="font-size:.75rem;"> · <?= htmlspecialchars($ap['department']) ?></span>
                    <?php endif; ?>
                    <?php if ($role === 'admin' && !empty($ap['approver_name'])): ?>
                        <div style="font-size:.72rem;color:var(--muted);margin-top:2px;">
                            <i class="bi bi-person me-1"></i>Assigned to: <?= htmlspecialchars($ap['approver_name']) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <span class="badge bg-warning text-dark" style="white-space:nowrap;flex-shrink:0;">
                    Step <?= (int)$ap['step_order'] ?>/<?= (int)$ap['total_steps'] ?>
                    — <?= ucfirst(htmlspecialchars($ap['approver_role'])) ?>
                </span>
            </div>

            <div class="p-3">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="text-muted" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Amount</div>
                        <div class="fw-800" style="font-size:1.35rem;color:var(--primary);">
                            <?= htmlspecialchars($ap['currency']) ?>
                            <?= number_format((float)$ap['amount'], 2) ?>
                        </div>
                        <?php if (!empty($ap['converted_amount']) && $ap['currency'] !== BASE_CURRENCY): ?>
                            <div class="text-muted" style="font-size:.75rem;">
                                ≈ <?= BASE_CURRENCY ?> <?= number_format((float)$ap['converted_amount'], 2) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Category</div>
                        <div><?= htmlspecialchars($ap['category']) ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Date</div>
                        <div><?= htmlspecialchars($ap['expense_date']) ?></div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Workflow</div>
                        <div style="font-size:.82rem;"><?= htmlspecialchars($ap['workflow_name']) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted" style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Description</div>
                        <div style="font-size:.875rem;display:-webkit-box;-webkit-line-clamp:2;line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                            <?= htmlspecialchars($ap['description']) ?>
                        </div>
                    </div>
                </div>

                <form method="POST" action="<?= APP_URL ?>/pages/approve_expense.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="expense_id" value="<?= (int)$ap['expense_id'] ?>">
                    <div class="mb-2">
                        <textarea name="comments" class="form-control" rows="2"
                                  style="font-size:.85rem;resize:none;"
                                  placeholder="Add a comment (optional)..."></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" name="action" value="approved"
                                class="btn btn-success btn-sm flex-fill fw-700">
                            <i class="bi bi-check-lg me-1"></i>Approve
                        </button>
                        <button type="submit" name="action" value="rejected"
                                class="btn btn-danger btn-sm flex-fill fw-700"
                                onclick="return confirm('Reject this expense? This cannot be undone.')">
                            <i class="bi bi-x-lg me-1"></i>Reject
                        </button>
                        <a href="<?= APP_URL ?>/pages/expense_detail.php?id=<?= (int)$ap['expense_id'] ?>"
                           class="btn btn-outline-secondary btn-sm" title="View details">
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
