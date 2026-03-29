<?php
/**
 * approval_engine.php — backward-compatible shim.
 * Old pages that require this file directly still work.
 * New code uses App\Services\ApprovalService directly.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/autoload.php';

if (!defined('DEFAULT_APPROVAL_THRESHOLD')) define('DEFAULT_APPROVAL_THRESHOLD', 60.0);
if (!defined('BASE_CURRENCY'))              define('BASE_CURRENCY', 'USD');

function processApproval(int $expenseId, int $approverId, string $action, string $comments = ''): array {
    $service = new \App\Services\ApprovalService();
    return $service->process($expenseId, $approverId, $action, $comments);
}

function auditLog(?int $userId, string $action, string $entity, ?int $entityId, string $detail = ''): void {
    safeAuditLog($userId, $action, $entity, $entityId, $detail);
}

function safeAuditLog(?int $userId, string $action, string $entity, ?int $entityId, string $detail = ''): void {
    (new \App\Services\AuditService())->log($userId, $action, $entity, $entityId, $detail);
}
