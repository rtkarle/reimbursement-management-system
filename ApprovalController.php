<?php
require_once __DIR__ . '/BaseController.php';

use App\Models\ApprovalModel;
use App\Services\ApprovalService;

class ApprovalController extends BaseController {

    private ApprovalModel   $model;
    private ApprovalService $service;

    public function __construct() {
        $this->model   = new ApprovalModel();
        $this->service = new ApprovalService();
    }

    /** GET/POST: pending approvals queue */
    public function queue(): void {
        $this->requireRoles('manager','finance','director','cfo','admin');

        if (!defined('BASE_CURRENCY')) define('BASE_CURRENCY', 'USD');

        $uid  = (int)$_SESSION['user_id'];
        $role = $_SESSION['role'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $expId    = (int)($_POST['expense_id'] ?? 0);
            $action   = trim($_POST['action'] ?? '');
            $comments = htmlspecialchars(trim($_POST['comments'] ?? ''), ENT_QUOTES, 'UTF-8');

            if (!in_array($action, ['approved','rejected'], true)) {
                flashError('Invalid action.');
            } elseif ($expId <= 0) {
                flashError('Invalid expense.');
            } else {
                $result = $this->service->process($expId, $uid, $action, $comments);
                if ($result['ok']) flashSuccess($result['msg']);
                else               flashError($result['msg']);
            }
            $this->redirect(APP_URL . '/pages/approve_expense.php');
        }

        $pendingApprovals = $this->model->getPendingForApprover($uid, $role);

        $this->pageTitle = 'Pending Approvals';
        $this->render('approvals/queue', compact('pendingApprovals','role','uid'));
    }

    /** GET: approval history for current approver */
    public function history(): void {
        $this->requireRoles('manager','finance','director','cfo','admin');
        $uid  = (int)$_SESSION['user_id'];
        $role = $_SESSION['role'];

        // Admin sees all history; others see only their own
        if ($role === 'admin') {
            $history = $this->model->getAllHistory();
        } else {
            $history = $this->model->getHistoryForApprover($uid);
        }

        $this->pageTitle = 'Approval History';
        $this->render('approvals/history', compact('history', 'role'));
    }
}
