<div class="page-header">
    <div class="d-flex align-items-center gap-2">
        <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1 class="page-title mb-0">Expense #<?= (int)$expense['id'] ?></h1>
        <span class="status-badge status-<?= $expense['status'] ?>" style="font-size:.85rem;padding:.35em .9em;">
            <?= ucfirst(str_replace('_',' ',$expense['status'])) ?>
        </span>
    </div>
</div>

<div class="row g-3">

    <!-- Expense details -->
    <div class="col-lg-7">
        <div class="app-card">
            <div class="app-card-header">
                <span><i class="bi bi-file-earmark-text me-2"></i>Expense Details</span>
            </div>
            <div class="p-4">
                <dl class="row g-2 mb-0">
                    <dt class="col-sm-4 text-muted">Employee</dt>
                    <dd class="col-sm-8 fw-600"><?= htmlspecialchars($expense['employee_name']) ?></dd>

                    <dt class="col-sm-4 text-muted">Email</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($expense['employee_email']) ?></dd>

                    <dt class="col-sm-4 text-muted">Category</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($expense['category_name']) ?></dd>

                    <dt class="col-sm-4 text-muted">Amount</dt>
                    <dd class="col-sm-8">
                        <span class="fw-800 text-primary" style="font-size:1.2rem;">
                            <?= htmlspecialchars($expense['currency'] ?? 'USD') ?>
                            <?= number_format((float)$expense['amount'], 2) ?>
                        </span>
                        <?php if (!empty($expense['converted_amount']) && ($expense['currency'] ?? 'USD') !== BASE_CURRENCY): ?>
                            <span class="text-muted ms-2" style="font-size:.82rem;">
                                ≈ <?= BASE_CURRENCY ?> <?= number_format((float)$expense['converted_amount'], 2) ?>
                            </span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted">Expense Date</dt>
                    <dd class="col-sm-8"><?= $expense['expense_date'] ?></dd>

                    <dt class="col-sm-4 text-muted">Submitted</dt>
                    <dd class="col-sm-8"><?= $expense['submitted_at'] ?></dd>

                    <dt class="col-sm-4 text-muted">Workflow</dt>
                    <dd class="col-sm-8">
                        <?= htmlspecialchars($expense['workflow_name'] ?? 'N/A') ?>
                        <?php if (!empty($expense['auto_approve_threshold'])): ?>
                            <span class="text-muted" style="font-size:.78rem;">
                                (auto-approve at <?= $expense['auto_approve_threshold'] ?>%)
                            </span>
                        <?php endif; ?>
                    </dd>

                    <dt class="col-sm-4 text-muted">Description</dt>
                    <dd class="col-sm-8"><?= nl2br(htmlspecialchars($expense['description'])) ?></dd>

                    <?php if (!empty($expense['receipt_path'])): ?>
                    <dt class="col-sm-4 text-muted">Receipt</dt>
                    <dd class="col-sm-8">
                        <a href="<?= APP_URL ?>/api/receipt.php?id=<?= (int)$expense['id'] ?>"
                           target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-paperclip me-1"></i>View Receipt
                        </a>
                    </dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <!-- Approval timeline -->
    <div class="col-lg-5">
        <div class="app-card">
            <div class="app-card-header">
                <span><i class="bi bi-diagram-3 me-2"></i>Approval Timeline</span>
            </div>
            <div class="p-4">
                <?php if (empty($steps)): ?>
                    <p class="text-muted small">No approval steps found.</p>
                <?php else: ?>
                <div class="timeline">
                    <?php foreach ($steps as $step):
                        $cls = $step['action'];
                        if ($cls === 'waiting') {
                            $cls = 'waiting'; // future step not yet activated
                        } elseif ($cls === 'pending') {
                            $cls = 'pending'; // currently active, awaiting decision
                        }
                    ?>
                    <div class="timeline-item <?= $cls ?>">
                        <div class="timeline-dot">
                            <?php if ($step['action'] === 'approved'): ?>
                                <i class="bi bi-check-lg" style="font-size:.55rem;color:#fff;"></i>
                            <?php elseif ($step['action'] === 'rejected'): ?>
                                <i class="bi bi-x-lg" style="font-size:.55rem;color:#fff;"></i>
                            <?php endif; ?>
                        </div>
                        <div class="timeline-content">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-600" style="font-size:.85rem;">
                                        Step <?= (int)$step['step_order'] ?> —
                                        <?= ucfirst(htmlspecialchars($step['approver_role'])) ?>
                                        <?php if (!empty($step['is_auto_approve_trigger'])): ?>
                                            <span class="badge bg-warning text-dark ms-1" style="font-size:.65rem;">Override</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-muted" style="font-size:.78rem;">
                                        <?= htmlspecialchars($step['approver_name']) ?>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <?php if ($step['action'] === 'approved'): ?>
                                        <span class="status-badge status-approved">Approved ✓</span>
                                    <?php elseif ($step['action'] === 'rejected'): ?>
                                        <span class="status-badge status-rejected">Rejected ✗</span>
                                    <?php elseif ($step['action'] === 'pending'): ?>
                                        <span class="status-badge status-pending">Pending ⏳</span>
                                    <?php else: ?>
                                        <span class="status-badge" style="background:var(--surface-2);color:var(--muted);border:1px solid var(--border);">Waiting</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($step['comments'])): ?>
                                <div class="mt-2 p-2 rounded fst-italic text-muted"
                                     style="font-size:.8rem;background:rgba(255,255,255,.7);border-left:3px solid currentColor;">
                                    "<?= htmlspecialchars($step['comments']) ?>"
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($step['acted_at'])): ?>
                                <div class="text-muted mt-1" style="font-size:.7rem;">
                                    <i class="bi bi-clock me-1"></i><?= $step['acted_at'] ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>
