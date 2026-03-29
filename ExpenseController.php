<?php
require_once __DIR__ . '/BaseController.php';

use App\Models\ExpenseModel;
use App\Services\ExpenseService;

class ExpenseController extends BaseController {

    private ExpenseModel   $model;
    private ExpenseService $service;

    public function __construct() {
        $this->model   = new ExpenseModel();
        $this->service = new ExpenseService();
    }

    /** GET/POST: submit a new expense */
    public function submit(): void {
        $this->requireRoles('employee');
        $uid    = (int)$_SESSION['user_id'];
        $errors = [];
        $db     = getDB();

        $categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        $workflows  = $db->query("SELECT * FROM workflows ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

        // Currency options (cached)
        $currencyOptions = [];
        if (function_exists('getCurrencyOptions')) {
            try { $currencyOptions = getCurrencyOptions(); } catch (Throwable) {}
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $result = $this->service->submit($_POST, $_FILES, $uid);
            if ($result['ok']) {
                $this->redirectWith(APP_URL . '/pages/my_expenses.php', 'success',
                    'Expense submitted and sent for approval.');
            }
            $errors = $result['errors'];
        }

        $this->pageTitle = 'Submit Expense';
        $this->render('expenses/submit', compact('categories','workflows','currencyOptions','errors'));
    }

    /** GET: list my expenses */
    public function myList(): void {
        $this->requireAuth();
        $uid    = (int)$_SESSION['user_id'];
        $filter = $_GET['status'] ?? 'all';

        $expenses     = $this->model->getByEmployee($uid, $filter);
        $statusCounts = $this->model->getStatusCounts($uid);
        $statusCounts['all'] = array_sum($statusCounts);

        $this->pageTitle = 'My Expenses';
        $this->render('expenses/list', compact('expenses','filter','statusCounts'));
    }

    /** GET: all expenses for admin — with approval decisions */
    public function adminList(): void {
        $this->requireRoles('admin','manager','finance','director','cfo');
        $db         = getDB();
        $filter     = $_GET['status'] ?? 'all';
        $companyId  = $_SESSION['company_id'] ?? 1;

        $where  = ['e.company_id = ?'];
        $params = [$companyId];
        if ($filter !== 'all') { $where[] = 'e.status = ?'; $params[] = $filter; }

        $expenses = $db->prepare("
            SELECT e.id, e.amount, e.currency, e.converted_amount,
                   e.description, e.expense_date, e.status, e.submitted_at,
                   c.name AS category_name,
                   u.name AS employee_name, u.department,
                   w.name AS workflow_name,
                   (
                       SELECT GROUP_CONCAT(
                           CONCAT(au.name,' (',a2.action,')')
                           ORDER BY ws2.step_order SEPARATOR ' → '
                       )
                       FROM approvals a2
                       JOIN users au ON au.id = a2.approver_id
                       JOIN workflow_steps ws2 ON ws2.id = a2.workflow_step_id
                       WHERE a2.expense_id = e.id AND a2.action != 'pending'
                   ) AS approval_trail
            FROM expenses e
            JOIN categories c  ON c.id = e.category_id
            JOIN users u       ON u.id = e.employee_id
            LEFT JOIN workflows w ON w.id = e.workflow_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.submitted_at DESC
            LIMIT 300
        ");
        $expenses->execute($params);
        $expenses = $expenses->fetchAll(PDO::FETCH_ASSOC);

        // Status counts
        $counts = $db->prepare("
            SELECT status, COUNT(*) AS cnt FROM expenses
            WHERE company_id = ? GROUP BY status
        ");
        $counts->execute([$companyId]);
        $statusCounts = ['all' => 0];
        foreach ($counts->fetchAll() as $r) {
            $statusCounts[$r['status']] = (int)$r['cnt'];
            $statusCounts['all'] += (int)$r['cnt'];
        }

        $this->pageTitle = 'All Expenses';
        $this->render('expenses/admin_list', compact('expenses','filter','statusCounts'));
    }

    /** GET: expense detail */
    public function detail(): void {
        $this->requireAuth();
        $id  = (int)($_GET['id'] ?? 0);
        $uid = (int)$_SESSION['user_id'];

        $expense = $this->model->findById($id);
        if (!$expense) {
            $this->redirectWith(APP_URL . '/pages/dashboard.php', 'error', 'Expense not found.');
        }

        // Access control
        $isOwner    = (int)$expense['employee_id'] === $uid;
        $isAdmin    = $_SESSION['role'] === 'admin';
        $isApprover = false;
        if (!$isOwner && !$isAdmin) {
            $db  = getDB();
            $chk = $db->prepare("SELECT id FROM approvals WHERE expense_id = ? AND approver_id = ?");
            $chk->execute([$id, $uid]);
            $isApprover = (bool)$chk->fetch();
            if (!$isApprover) {
                $this->redirectWith(APP_URL . '/pages/dashboard.php', 'error', 'Access denied.');
            }
        }

        // Timeline
        $db       = getDB();
        $timeline = $db->prepare("
            SELECT a.action, a.comments, a.acted_at,
                   ws.step_order, ws.approver_role, ws.is_auto_approve_trigger,
                   u.name AS approver_name
            FROM approvals a
            JOIN workflow_steps ws ON ws.id = a.workflow_step_id
            JOIN users u ON u.id = a.approver_id
            WHERE a.expense_id = ?
            ORDER BY ws.step_order ASC
        ");
        $timeline->execute([$id]);
        $steps = $timeline->fetchAll(PDO::FETCH_ASSOC);

        $this->pageTitle = 'Expense #' . $id;
        $this->render('expenses/detail', compact('expense','steps','isOwner','isAdmin'));
    }
}
