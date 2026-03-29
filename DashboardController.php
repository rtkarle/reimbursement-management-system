<?php
require_once __DIR__ . '/BaseController.php';

use App\Models\ExpenseModel;
use App\Models\ApprovalModel;

class DashboardController extends BaseController {

    public function index(): void {
        $this->requireAuth();

        $user      = currentUser();
        $role      = $user['role'];
        $uid       = (int)$user['id'];
        $companyId = $_SESSION['company_id'] ?? 1;
        $db        = getDB();

        $expenseModel  = new ExpenseModel();
        $approvalModel = new ApprovalModel();

        // My personal stats
        $myStats = $expenseModel->getStats($uid);

        // Monthly trend
        $monthly = $expenseModel->getMonthlyTrend(6);

        // Global stats for admin/manager
        $globalStats = null;
        if (in_array($role, ['admin','manager','finance','director','cfo'])) {
            $globalStats = $expenseModel->getGlobalStats();
        }

        // Pending approvals count
        $myApprovalQueue = 0;
        if (in_array($role, ['manager','finance','director','cfo','admin'])) {
            $myApprovalQueue = $approvalModel->countPendingForApprover($uid);
        }

        // Recent expenses — role-based
        if ($role === 'employee') {
            $recent = $db->prepare("
                SELECT e.id, e.amount, COALESCE(e.currency,'USD') AS currency,
                       e.status, e.expense_date, e.submitted_at,
                       c.name AS category, u.name AS employee_name
                FROM expenses e
                JOIN categories c ON c.id = e.category_id
                JOIN users u ON u.id = e.employee_id
                WHERE e.employee_id = ?
                ORDER BY e.submitted_at DESC LIMIT 8
            ");
            $recent->execute([$uid]);
        } else {
            $recent = $db->prepare("
                SELECT e.id, e.amount, COALESCE(e.currency,'USD') AS currency,
                       e.status, e.expense_date, e.submitted_at,
                       c.name AS category, u.name AS employee_name
                FROM expenses e
                JOIN categories c ON c.id = e.category_id
                JOIN users u ON u.id = e.employee_id
                WHERE e.company_id = ?
                ORDER BY e.submitted_at DESC LIMIT 10
            ");
            $recent->execute([$companyId]);
        }
        $recent = $recent->fetchAll(PDO::FETCH_ASSOC);

        // Team size for admin
        $teamSize = 0;
        if ($role === 'admin') {
            $teamSize = (int)$db->prepare("SELECT COUNT(*) FROM users WHERE company_id = ? AND is_active = 1")
                                ->execute([$companyId]) ? $db->query("SELECT COUNT(*) FROM users WHERE company_id = {$companyId} AND is_active = 1")->fetchColumn() : 0;
        }

        $this->pageTitle = 'Dashboard';
        $this->render('dashboard', compact(
            'user','role','uid','myStats','monthly',
            'globalStats','myApprovalQueue','recent','teamSize'
        ));
    }
}
