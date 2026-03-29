<?php
/**
 * Secure receipt file server.
 * Validates access before serving the file — prevents direct URL access to uploads/.
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireLogin();
require_once __DIR__ . '/../config/db.php';

$id  = sanitizeInt($_GET['id'] ?? 0);
$uid = $_SESSION['user_id'];
$db  = getDB();

// Load expense
$stmt = $db->prepare("SELECT employee_id, receipt_path FROM expenses WHERE id = ?");
$stmt->execute([$id]);
$expense = $stmt->fetch();

if (!$expense || !$expense['receipt_path']) {
    http_response_code(404);
    die('Receipt not found.');
}

// Access check: owner, admin, or assigned approver
$isOwner = (int)$expense['employee_id'] === $uid;
$isAdmin = $_SESSION['role'] === 'admin';

if (!$isOwner && !$isAdmin) {
    $chk = $db->prepare("SELECT id FROM approvals WHERE expense_id = ? AND approver_id = ?");
    $chk->execute([$id, $uid]);
    if (!$chk->fetch()) {
        http_response_code(403);
        die('Access denied.');
    }
}

$filePath = dirname(__DIR__) . '/' . $expense['receipt_path'];

if (!file_exists($filePath)) {
    http_response_code(404);
    die('File not found.');
}

// Serve file with correct MIME type
$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $filePath);
finfo_close($finfo);

header('Content-Type: ' . $mimeType);
header('Content-Disposition: inline; filename="receipt_' . $id . '.' . pathinfo($filePath, PATHINFO_EXTENSION) . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
