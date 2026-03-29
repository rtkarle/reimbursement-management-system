<?php
namespace App\Models;

/**
 * ApprovalModel — all DB operations for approvals table.
 */
class ApprovalModel extends BaseModel {

    /** Get all pending approvals for a given approver (or all if admin) */
    public function getPendingForApprover(int $uid, string $role): array {
        // Ensure columns exist before querying
        $this->ensureColumns();

        if ($role === 'admin') {
            return $this->query("
                SELECT a.id AS approval_id, a.expense_id, a.approver_id,
                       e.amount, e.status, e.description, e.expense_date,
                       COALESCE(e.currency,'USD') AS currency,
                       e.converted_amount,
                       c.name AS category,
                       u.name AS employee_name,
                       COALESCE(u.department,'') AS department,
                       ws.approver_role, ws.step_order,
                       w.name AS workflow_name,
                       w.auto_approve_threshold,
                       (SELECT COUNT(*) FROM workflow_steps WHERE workflow_id = w.id) AS total_steps,
                       approver_u.name AS approver_name
                FROM approvals a
                JOIN expenses e        ON e.id = a.expense_id
                JOIN categories c      ON c.id = e.category_id
                JOIN users u           ON u.id = e.employee_id
                JOIN workflow_steps ws ON ws.id = a.workflow_step_id
                JOIN workflows w       ON w.id = e.workflow_id
                JOIN users approver_u  ON approver_u.id = a.approver_id
                WHERE a.action = 'pending'
                  AND e.status IN ('pending','in_review')
                ORDER BY e.submitted_at ASC
            ");
        }

        return $this->query("
            SELECT a.id AS approval_id, a.expense_id, a.approver_id,
                   e.amount, e.status, e.description, e.expense_date,
                   COALESCE(e.currency,'USD') AS currency,
                   e.converted_amount,
                   c.name AS category,
                   u.name AS employee_name,
                   COALESCE(u.department,'') AS department,
                   ws.approver_role, ws.step_order,
                   w.name AS workflow_name,
                   w.auto_approve_threshold,
                   (SELECT COUNT(*) FROM workflow_steps WHERE workflow_id = w.id) AS total_steps,
                   '' AS approver_name
            FROM approvals a
            JOIN expenses e        ON e.id = a.expense_id
            JOIN categories c      ON c.id = e.category_id
            JOIN users u           ON u.id = e.employee_id
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            JOIN workflows w       ON w.id = e.workflow_id
            WHERE a.approver_id = ?
              AND a.action = 'pending'
              AND e.status IN ('pending','in_review')
            ORDER BY e.submitted_at ASC
        ", [$uid]);
    }

    /** Count pending approvals for badge display */
    public function countPendingForApprover(int $uid): int {
        return (int)$this->queryScalar(
            "SELECT COUNT(*) FROM approvals WHERE approver_id = ? AND action = 'pending'",
            [$uid]
        );
    }

    /** Get the pending approval record for a specific approver on an expense */
    public function getPendingRecord(int $expenseId, int $approverId): array|false {
        return $this->queryOne("
            SELECT a.id, a.expense_id, a.workflow_step_id, a.approver_id,
                   ws.step_order, ws.is_auto_approve_trigger, ws.approver_role
            FROM approvals a
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            WHERE a.expense_id = ? AND a.approver_id = ? AND a.action = 'pending'
            ORDER BY ws.step_order ASC
            LIMIT 1
        ", [$expenseId, $approverId]);
    }

    /** Get ANY pending approval record for an expense (admin override) */
    public function getAnyPendingRecord(int $expenseId): array|false {
        return $this->queryOne("
            SELECT a.id, a.expense_id, a.workflow_step_id, a.approver_id,
                   ws.step_order, ws.is_auto_approve_trigger, ws.approver_role
            FROM approvals a
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            WHERE a.expense_id = ? AND a.action = 'pending'
            ORDER BY ws.step_order ASC
            LIMIT 1
        ", [$expenseId]);
    }

    /** Record a decision on an approval record */
    public function recordDecision(int $approvalId, string $action, string $comments): void {
        $this->execute(
            "UPDATE approvals SET action = ?, comments = ?, acted_at = NOW() WHERE id = ?",
            [$action, $comments, $approvalId]
        );
    }

    /** Get all approval records for an expense (for threshold calculation — excludes waiting) */
    public function getAllForExpense(int $expenseId): array {
        return $this->query("
            SELECT a.action, ws.step_order
            FROM approvals a
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            WHERE a.expense_id = ?
              AND a.action != 'waiting'
            ORDER BY ws.step_order ASC
        ", [$expenseId]);
    }

    /** Create approval records for all steps in a workflow.
     *  Only step 1 is set to 'pending'. All others are 'waiting'.
     *  Each step is activated sequentially as the previous one is approved.
     */
    public function createForWorkflow(int $expenseId, int $workflowId, int $submitterId): void {
        $steps = $this->query(
            "SELECT * FROM workflow_steps WHERE workflow_id = ? ORDER BY step_order",
            [$workflowId]
        );

        foreach ($steps as $step) {
            $approverId = $this->resolveApprover($step, $submitterId);

            // Only fall back to admin if truly no one found
            if (!$approverId) {
                $approverId = (int)$this->queryScalar(
                    "SELECT id FROM users WHERE role = 'admin' AND is_active = 1 LIMIT 1"
                );
            }
            if (!$approverId) continue;

            // Avoid duplicates
            $exists = $this->queryScalar(
                "SELECT id FROM approvals WHERE expense_id = ? AND workflow_step_id = ?",
                [$expenseId, $step['id']]
            );
            if ($exists) continue;

            // Only step 1 starts as 'pending' — all others start as 'waiting'
            $initialAction = ((int)$step['step_order'] === 1) ? 'pending' : 'waiting';

            $this->insert(
                "INSERT INTO approvals (expense_id, workflow_step_id, approver_id, action) VALUES (?,?,?,?)",
                [$expenseId, $step['id'], $approverId, $initialAction]
            );
        }
    }

    /** Activate the next step — called after current step is approved */
    public function activateNextStep(int $expenseId, int $currentStepOrder): bool {
        $nextStepOrder = $currentStepOrder + 1;

        // Find the waiting approval record for the next step
        $next = $this->queryOne("
            SELECT a.id, a.approver_id, ws.step_order, ws.approver_role
            FROM approvals a
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            WHERE a.expense_id = ?
              AND ws.step_order = ?
              AND a.action = 'waiting'
            LIMIT 1
        ", [$expenseId, $nextStepOrder]);

        if (!$next) return false; // no more steps

        // Activate it
        $this->execute(
            "UPDATE approvals SET action = 'pending', acted_at = NULL WHERE id = ?",
            [$next['id']]
        );
        return true;
    }

    /** Resolve which user should approve a given workflow step */
    private function resolveApprover(array $step, int $submitterId): ?int {
        if (!empty($step['approver_user_id'])) {
            return (int)$step['approver_user_id'];
        }

        if ($step['approver_role'] === 'manager') {
            $mgr = $this->queryScalar(
                "SELECT manager_id FROM users WHERE id = ?", [$submitterId]
            );
            if ($mgr) return (int)$mgr;
            // No manager — find any manager
            $mgr = $this->queryScalar(
                "SELECT id FROM users WHERE role = 'manager' AND is_active = 1 AND id != ? LIMIT 1",
                [$submitterId]
            );
            return $mgr ? (int)$mgr : null;
        }

        $found = $this->queryScalar(
            "SELECT id FROM users WHERE role = ? AND is_active = 1 LIMIT 1",
            [$step['approver_role']]
        );
        return $found ? (int)$found : null;
    }

    /** Get approval history for an approver */
    public function getHistoryForApprover(int $uid): array {
        return $this->query("
            SELECT a.action, a.comments, a.acted_at,
                   a.approver_id,
                   e.id AS expense_id, e.amount,
                   COALESCE(e.currency,'USD') AS currency,
                   e.status AS expense_status,
                   c.name AS category,
                   u.name AS employee_name,
                   ws.step_order, ws.approver_role,
                   w.name AS workflow_name,
                   approver_u.name AS approver_name
            FROM approvals a
            JOIN expenses e        ON e.id = a.expense_id
            JOIN categories c      ON c.id = e.category_id
            JOIN users u           ON u.id = e.employee_id
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            JOIN workflows w       ON w.id = e.workflow_id
            JOIN users approver_u  ON approver_u.id = a.approver_id
            WHERE a.approver_id = ? AND a.action != 'pending'
            ORDER BY a.acted_at DESC
            LIMIT 100
        ", [$uid]);
    }

    /** Get ALL approval history (admin view) */
    public function getAllHistory(): array {
        return $this->query("
            SELECT a.action, a.comments, a.acted_at,
                   a.approver_id,
                   e.id AS expense_id, e.amount,
                   COALESCE(e.currency,'USD') AS currency,
                   e.status AS expense_status,
                   c.name AS category,
                   u.name AS employee_name,
                   ws.step_order, ws.approver_role,
                   w.name AS workflow_name,
                   approver_u.name AS approver_name
            FROM approvals a
            JOIN expenses e        ON e.id = a.expense_id
            JOIN categories c      ON c.id = e.category_id
            JOIN users u           ON u.id = e.employee_id
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            JOIN workflows w       ON w.id = e.workflow_id
            JOIN users approver_u  ON approver_u.id = a.approver_id
            WHERE a.action != 'pending'
            ORDER BY a.acted_at DESC
            LIMIT 200
        ");
    }

    /** Ensure v2 columns exist (safe migration) */
    private function ensureColumns(): void {
        static $done = false;
        if ($done) return;
        $done = true;
        foreach ([
            "ALTER TABLE expenses ADD COLUMN currency VARCHAR(10) NOT NULL DEFAULT 'USD'",
            "ALTER TABLE expenses ADD COLUMN converted_amount DECIMAL(10,2) NULL",
            "ALTER TABLE users ADD COLUMN department VARCHAR(100) NULL",
        ] as $sql) {
            try { $this->db->exec($sql); } catch (\Throwable) {}
        }
    }
}
