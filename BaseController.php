<?php
/**
 * BaseController
 * All page controllers extend this for shared render/redirect helpers.
 */
class BaseController {

    protected string $pageTitle = APP_NAME;

    /** Render a view file from views/ */
    protected function render(string $view, array $data = []): void {
        extract($data, EXTR_SKIP);
        $pageTitle = $this->pageTitle;
        include __DIR__ . '/../includes/header.php';
        include __DIR__ . '/../includes/sidebar.php';
        include __DIR__ . "/../views/{$view}.php";
        include __DIR__ . '/../includes/footer.php';
    }

    /** Redirect to a URL */
    protected function redirect(string $url): never {
        header("Location: {$url}");
        exit;
    }

    /** Redirect with a flash message */
    protected function redirectWith(string $url, string $type, string $msg): never {
        if ($type === 'success') flashSuccess($msg);
        else                     flashError($msg);
        $this->redirect($url);
    }

    /** Return JSON (for AJAX endpoints) */
    protected function json(mixed $data, int $status = 200): never {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /** Get POST value safely */
    protected function post(string $key, mixed $default = ''): mixed {
        return $_POST[$key] ?? $default;
    }

    /** Get GET value safely */
    protected function get(string $key, mixed $default = ''): mixed {
        return $_GET[$key] ?? $default;
    }

    /** Require login — redirect if not authenticated */
    protected function requireAuth(): void {
        requireLogin();
    }

    /** Require specific roles */
    protected function requireRoles(string ...$roles): void {
        requireRole(...$roles);
    }
}
