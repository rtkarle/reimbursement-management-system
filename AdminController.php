<?php
require_once __DIR__ . '/BaseController.php';

use App\Models\UserModel;
use App\Services\AuditService;

class AdminController extends BaseController {

    private UserModel    $users;
    private AuditService $audit;

    public function __construct() {
        $this->users = new UserModel();
        $this->audit = new AuditService();
    }

    /** Manage users */
    public function users(): void {
        $this->requireRoles('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $action = $_POST['form_action'] ?? '';

            if ($action === 'create_user') {
                $this->createUser();
            } elseif ($action === 'toggle_user') {
                $userId = (int)($_POST['user_id'] ?? 0);
                if ($userId === (int)$_SESSION['user_id']) {
                    flashError('You cannot deactivate your own account.');
                } else {
                    $this->users->toggleActive($userId);
                    $this->audit->log($_SESSION['user_id'], 'user_toggled', 'user', $userId);
                    flashSuccess('User status updated.');
                }
            }
            $this->redirect(APP_URL . '/pages/admin.php');
        }

        $allUsers = $this->users->getAll();
        $managers = $this->users->getByRole('manager', 'admin');

        $this->pageTitle = 'Manage Users';
        $this->render('admin/users', compact('allUsers','managers'));
    }

    private function createUser(): void {
        $name      = htmlspecialchars(trim($_POST['name']     ?? ''), ENT_QUOTES, 'UTF-8');
        $email     = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
        $password  = $_POST['password'] ?? '';
        $role      = $_POST['role']     ?? 'employee';
        $managerId = (int)($_POST['manager_id'] ?? 0) ?: null;
        $dept      = htmlspecialchars(trim($_POST['department'] ?? ''), ENT_QUOTES, 'UTF-8');

        $validRoles = ['admin','manager','finance','director','cfo','employee'];

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            flashError('Name, valid email, and password (min 6 chars) are required.');
            return;
        }
        if (!in_array($role, $validRoles, true)) {
            flashError('Invalid role.');
            return;
        }

        try {
            $id = $this->users->create([
                'name'       => $name,
                'email'      => $email,
                'password'   => $password,
                'role'       => $role,
                'manager_id' => $managerId,
                'department' => $dept ?: null,
            ]);
            $this->audit->log($_SESSION['user_id'], 'user_created', 'user', $id, "{$email} ({$role})");
            flashSuccess("User '{$name}' created successfully.");
        } catch (\PDOException) {
            flashError('Email already exists.');
        }
    }
}
