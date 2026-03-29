<?php
namespace App\Services;

use App\Models\ApprovalModel;
use App\Models\ExpenseModel;

/**
 * ApprovalService — core approval engine.
 *
 * Decision tree:
 *  1. Validate expense is actionable
 *  2. Find approver's pending record (admin can act on any)
 *  3. Record decision
 *  4. If REJECTED → close expense immediately
 *  5. If TRIGGER approver (CFO) → auto-approve immediately
 *  6. Check percentage threshold (≥60% approved → auto-approve)
 *  7. If all acted → finalize
 *  8. Otherwise → advance to next step
 */
class ApprovalService {

    private ApprovalModel $approvals;
    private ExpenseModel  $expenses;
    private AuditService  $audit;

    public function __construct() {
        $this->approvals = new ApprovalModel();
        $this->expenses  = new ExpenseModel();
        $this->audit     = new AuditService();
    }

    /**
     * Process an approve/reject decision.
     * @return array{ok: bool, msg: string}
     */
    public function process(int $expenseId, int $actorId, string $action, string $comments = ''): array {
        // ── 1. Load expense ───────────────────────────────────
        $expense = $this->expenses->findById($expenseId);
        if (!$expense) {
            return ['ok' => false, 'msg' => 'Expense not found.'];
        }
        if (!in_array($expense['status'], ['pending','in_review'], true)) {
            return ['ok' => false, 'msg' => "Expense is already {$expense['status']}."];
        }

        // ── 2. Find approval record ───────────────────────────
        $approval = $this->approvals->getPendingRecord($expenseId, $actorId);

        // Admin fallback — can act on any pending step
        if (!$approval) {
            $actorRole = \getDB()->prepare("SELECT role FROM users WHERE id = ?");
            $actorRole->execute([$actorId]);
            if ($actorRole->fetchColumn() === 'admin') {
                $approval = $this->approvals->getAnyPendingRecord($expenseId);
            }
        }

        if (!$approval) {
            return ['ok' => false, 'msg' => 'No pending approval found for you on this expense.'];
        }

        // ── 3. Record the decision ────────────────────────────
        $this->approvals->recordDecision($approval['id'], $action, $comments);
        $this->audit->log($actorId, "expense_{$action}", 'expense', $expenseId,
            "Step {$approval['step_order']} ({$approval['approver_role']}): {$action}. {$comments}");

        // ── 4. Rejection → immediately reject ────────────────
        if ($action === 'rejected') {
            $this->expenses->updateStatus($expenseId, 'rejected');
            return ['ok' => true, 'msg' => "Expense #{$expenseId} has been rejected."];
        }

        // ── 5. Trigger approver (CFO/override) → instant approve
        if (!empty($approval['is_auto_approve_trigger'])) {
            $this->expenses->updateStatus($expenseId, 'approved');
            $this->audit->log(null, 'expense_auto_approved', 'expense', $expenseId,
                'Auto-approved by trigger approver.');
            return ['ok' => true, 'msg' => 'Expense auto-approved by override approver.'];
        }

        // ── 6. Reload all ACTIVE (non-waiting) records ────────
        $allRecords = $this->approvals->getAllForExpense($expenseId);
        $total      = count($allRecords);
        $approved   = count(array_filter($allRecords, fn($r) => $r['action'] === 'approved'));
        $rejected   = count(array_filter($allRecords, fn($r) => $r['action'] === 'rejected'));
        $acted      = $approved + $rejected;

        // ── 7. Percentage threshold ────────────────────────────
        $threshold   = (float)($expense['auto_approve_threshold'] ?? DEFAULT_APPROVAL_THRESHOLD);
        $approvalPct = $total > 0 ? round(($approved / $total) * 100, 1) : 0;

        if ($approvalPct >= $threshold) {
            $this->expenses->updateStatus($expenseId, 'approved');
            $this->audit->log(null, 'expense_auto_approved', 'expense', $expenseId,
                "Auto-approved: {$approvalPct}% ≥ {$threshold}% threshold.");
            return ['ok' => true, 'msg' => "Auto-approved — {$approvalPct}% approval rate met the {$threshold}% threshold."];
        }

        // ── 8. All active approvers acted → try next step ─────
        if ($acted === $total) {
            // Try to activate the next sequential step
            $hasNext = $this->approvals->activateNextStep($expenseId, (int)$approval['step_order']);

            if ($hasNext) {
                // Advance current_step counter on expense
                $this->expenses->advanceStep($expenseId, (int)$approval['step_order'] + 1);
                $nextRole = $this->getNextStepRole($expenseId, (int)$approval['step_order'] + 1);
                return ['ok' => true, 'msg' => "Step {$approval['step_order']} approved. Now awaiting {$nextRole} approval."];
            }

            // No more steps — finalize
            $final = ($rejected === 0) ? 'approved' : 'rejected';
            $this->expenses->updateStatus($expenseId, $final);
            $this->audit->log(null, "expense_{$final}", 'expense', $expenseId, 'All steps completed.');
            return ['ok' => true, 'msg' => "Expense {$final} — all approval steps completed."];
        }

        // ── 9. Current step has parallel approvers still pending ─
        return ['ok' => true, 'msg' => "Approval recorded for step {$approval['step_order']}."];
    }

    /** Get the role name for a given step number on an expense */
    private function getNextStepRole(int $expenseId, int $stepOrder): string {
        $stmt = \getDB()->prepare("
            SELECT ws.approver_role FROM approvals a
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            WHERE a.expense_id = ? AND ws.step_order = ?
            LIMIT 1
        ");
        $stmt->execute([$expenseId, $stepOrder]);
        return ucfirst((string)($stmt->fetchColumn() ?: 'next approver'));
    }
}
