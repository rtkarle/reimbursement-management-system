<?php
namespace App\Models;

class ExpenseModel extends BaseModel {

    /** Get a single expense with all joined data */
    public function findById(int $id): array|false {
        return $this->queryOne("
            SELECT e.*,
                   c.name AS category_name, c.max_amount AS category_max,
                   u.name AS employee_name, u.email AS employee_email, u.department,
                   w.name AS workflow_name, w.auto_approve_threshold
            FROM expenses e
            JOIN categories c ON c.id = e.category_id
            JOIN users u      ON u.id = e.employee_id
            LEFT JOIN workflows w ON w.id = e.workflow_id
            WHERE e.id = ?
        ", [$id]);
    }

    /** Get expenses for a specific employee with optional status filter */
    public function getByEmployee(int $employeeId, string $status = 'all'): array {
        $sql    = "SELECT e.*, c.name AS category_name
                   FROM expenses e JOIN categories c ON c.id = e.category_id
                   WHERE e.employee_id = ?";
        $params = [$employeeId];
        if ($status !== 'all') { $sql .= " AND e.status = ?"; $params[] = $status; }
        $sql .= " ORDER BY e.submitted_at DESC";
        return $this->query($sql, $params);
    }

    /** Get all expenses (admin/manager view) with optional filters */
    public function getAll(array $filters = []): array {
        $where  = ['1=1'];
        $params = [];
        if (!empty($filters['status']))      { $where[] = 'e.status = ?';      $params[] = $filters['status']; }
        if (!empty($filters['employee_id'])) { $where[] = 'e.employee_id = ?'; $params[] = $filters['employee_id']; }
        if (!empty($filters['category_id'])) { $where[] = 'e.category_id = ?'; $params[] = $filters['category_id']; }
        if (!empty($filters['date_from']))   { $where[] = 'e.expense_date >= ?'; $params[] = $filters['date_from']; }
        if (!empty($filters['date_to']))     { $where[] = 'e.expense_date <= ?'; $params[] = $filters['date_to']; }

        return $this->query("
            SELECT e.*, c.name AS category_name, u.name AS employee_name
            FROM expenses e
            JOIN categories c ON c.id = e.category_id
            JOIN users u      ON u.id = e.employee_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.submitted_at DESC
            LIMIT 200
        ", $params);
    }

    /** Create a new expense, return its ID */
    public function create(array $data): int {
        $companyId = $data['company_id'] ?? ($_SESSION['company_id'] ?? 1);
        return $this->insert("
            INSERT INTO expenses
                (company_id, employee_id, category_id, amount, currency, converted_amount,
                 description, expense_date, receipt_path, status, workflow_id, current_step)
            VALUES (?,?,?,?,?,?,?,?,?,'in_review',?,1)
        ", [
            $companyId,
            $data['employee_id'], $data['category_id'], $data['amount'],
            $data['currency'],    $data['converted_amount'] ?? null,
            $data['description'], $data['expense_date'],
            $data['receipt_path'] ?? null, $data['workflow_id'],
        ]);
    }

    /** Update expense status */
    public function updateStatus(int $id, string $status): void {
        $this->execute("UPDATE expenses SET status = ?, updated_at = NOW() WHERE id = ?", [$status, $id]);
    }

    /** Advance current_step */
    public function advanceStep(int $id, int $step): void {
        $this->execute("UPDATE expenses SET current_step = ?, updated_at = NOW() WHERE id = ?", [$step, $id]);
    }

    /** Stats for dashboard */
    public function getStats(int $employeeId): array {
        return $this->queryOne("
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(amount), 0) AS total_amount,
                SUM(CASE WHEN status IN ('pending','in_review') THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
                COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END), 0) AS approved_amount,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
            FROM expenses WHERE employee_id = ?
        ", [$employeeId]);
    }

    /** Global stats for admin */
    public function getGlobalStats(): array {
        return $this->queryOne("
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(amount), 0) AS total_amount,
                SUM(CASE WHEN status IN ('pending','in_review') THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
                COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END), 0) AS approved_amount,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
            FROM expenses
        ");
    }

    /** Monthly trend for charts */
    public function getMonthlyTrend(int $months = 6): array {
        $rows = $this->query("
            SELECT DATE_FORMAT(expense_date,'%b %Y') AS month,
                   DATE_FORMAT(expense_date,'%Y-%m') AS sort_key,
                   COUNT(*) AS cnt,
                   COALESCE(SUM(amount), 0) AS total
            FROM expenses
            GROUP BY sort_key
            ORDER BY sort_key DESC
            LIMIT ?
        ", [$months]);
        return array_reverse($rows);
    }

    /** Count per status for a given employee */
    public function getStatusCounts(int $employeeId): array {
        $rows = $this->query("
            SELECT status, COUNT(*) AS cnt FROM expenses
            WHERE employee_id = ? GROUP BY status
        ", [$employeeId]);
        $map = [];
        foreach ($rows as $r) $map[$r['status']] = (int)$r['cnt'];
        return $map;
    }
}
