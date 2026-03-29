<?php
/**
 * Auth middleware — session guards, CSRF, and role helpers.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ── Session timeout (30 min inactivity) ──────────────────────────────────────
if (!empty($_SESSION['user_id'])) {
    $timeout = 1800;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        session_unset();
        session_destroy();
        header('Location: /reimbursement/index.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();

    // Ensure company_id is always in session (backfill for old sessions)
    if (empty($_SESSION['company_id'])) {
        try {
            $row = getDB()->prepare("SELECT company_id FROM users WHERE id = ?");
            $row->execute([$_SESSION['user_id']]);
            $cid = $row->fetchColumn();
            $_SESSION['company_id'] = $cid ?: 1;
        } catch (Throwable) {
            $_SESSION['company_id'] = 1;
        }
    }
}

// ── CSRF helpers ─────────────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('Invalid CSRF token. Please go back and try again.');
    }
}

// ── Access guards ─────────────────────────────────────────────────────────────
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: /reimbursement/index.php');
        exit;
    }
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles, true)) {
        $_SESSION['flash_error'] = 'You do not have permission to access that page.';
        header('Location: /reimbursement/pages/dashboard.php');
        exit;
    }
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function currentUser(): array {
    return [
        'id'   => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['name']    ?? '',
        'role' => $_SESSION['role']    ?? '',
    ];
}

function isRole(string ...$roles): bool {
    return in_array($_SESSION['role'] ?? '', $roles, true);
}

// ── Flash messages ────────────────────────────────────────────────────────────
function flashSuccess(string $msg): void { $_SESSION['flash_success'] = $msg; }
function flashError(string $msg): void   { $_SESSION['flash_error']   = $msg; }

function renderFlash(): string {
    $html = '';
    foreach (['success' => 'success', 'error' => 'danger'] as $key => $type) {
        $k = "flash_{$key}";
        if (!empty($_SESSION[$k])) {
            $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
                   . '<i class="bi bi-' . ($type === 'success' ? 'check-circle' : 'exclamation-triangle') . ' me-2"></i>'
                   . htmlspecialchars($_SESSION[$k])
                   . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            unset($_SESSION[$k]);
        }
    }
    return $html;
}

// ── Input sanitization helpers ────────────────────────────────────────────────
function sanitizeString(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

function sanitizeInt(mixed $val): int {
    return (int) filter_var($val, FILTER_SANITIZE_NUMBER_INT);
}

function sanitizeFloat(mixed $val): float {
    return (float) filter_var($val, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
}
