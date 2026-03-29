<?php
namespace App\Models;

/**
 * WorkflowModel — approval workflow definitions and steps.
 */
class WorkflowModel extends BaseModel {

    /** Get all active workflows (optionally filtered by company) */
    public function getAll(?int $companyId = null): array {
        if ($companyId) {
            return $this->query("
                SELECT w.*, COUNT(ws.id) AS step_count
                FROM workflows w
                LEFT JOIN workflow_steps ws ON ws.workflow_id = w.id
                WHERE w.company_id = ? AND w.is_active = 1
                GROUP BY w.id ORDER BY w.name
            ", [$companyId]);
        }
        return $this->query("
            SELECT w.*, COUNT(ws.id) AS step_count
            FROM workflows w
            LEFT JOIN workflow_steps ws ON ws.workflow_id = w.id
            WHERE w.is_active = 1
            GROUP BY w.id ORDER BY w.name
        ");
    }

    /** Get a single workflow with its steps */
    public function findById(int $id): array|false {
        return $this->queryOne("SELECT * FROM workflows WHERE id = ?", [$id]);
    }

    /** Get ordered steps for a workflow */
    public function getSteps(int $workflowId): array {
        return $this->query("
            SELECT ws.*, u.name AS assigned_user_name
            FROM workflow_steps ws
            LEFT JOIN users u ON u.id = ws.approver_user_id
            WHERE ws.workflow_id = ?
            ORDER BY ws.step_order ASC
        ", [$workflowId]);
    }

    /** Create a workflow and its steps in a transaction */
    public function create(array $data, array $steps): int {
        $this->beginTransaction();
        try {
            $wfId = $this->insert("
                INSERT INTO workflows (company_id, name, description, auto_approve_threshold, created_by)
                VALUES (?,?,?,?,?)
            ", [
                $data['company_id'] ?? 1,
                $data['name'],
                $data['description'] ?? null,
                $data['threshold']   ?? 60.0,
                $data['created_by'],
            ]);

            foreach ($steps as $order => $step) {
                if (empty($step['role'])) continue;
                $this->insert("
                    INSERT INTO workflow_steps
                        (workflow_id, step_order, approver_role, approver_user_id, is_auto_approve_trigger)
                    VALUES (?,?,?,?,?)
                ", [
                    $wfId,
                    $order + 1,
                    $step['role'],
                    !empty($step['user_id']) ? (int)$step['user_id'] : null,
                    !empty($step['is_trigger']) ? 1 : 0,
                ]);
            }

            $this->commit();
            return $wfId;
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    /** Get approval rules for a workflow (or company-wide) */
    public function getRules(int $companyId, ?int $workflowId = null): array {
        $table = 'approval_rules';
        try {
            getDB()->query("SELECT 1 FROM approval_rules LIMIT 1");
        } catch (\Throwable) {
            return [];
        }

        if ($workflowId) {
            return $this->query("
                SELECT ar.*, u.name AS trigger_user_name
                FROM approval_rules ar
                LEFT JOIN users u ON u.id = ar.trigger_user_id
                WHERE ar.company_id = ?
                  AND (ar.workflow_id = ? OR ar.workflow_id IS NULL)
                  AND ar.is_active = 1
            ", [$companyId, $workflowId]);
        }

        return $this->query("
            SELECT ar.*, u.name AS trigger_user_name
            FROM approval_rules ar
            LEFT JOIN users u ON u.id = ar.trigger_user_id
            WHERE ar.company_id = ? AND ar.is_active = 1
        ", [$companyId]);
    }
}
