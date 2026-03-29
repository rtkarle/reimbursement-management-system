<?php
/**
 * setup.php — one-time database setup & seed script.
 * Run once at: http://localhost/reimbursement/setup.php
 * DELETE or restrict this file after setup is complete.
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';

$db      = getDB();
$results = [];
$errors  = [];

// ── Step 1: Run schema ────────────────────────────────────────
$schemaFile = __DIR__ . '/schema.sql';
if (file_exists($schemaFile)) {
    $sql = file_get_contents($schemaFile);
    // Split on semicolons, skip comments and migration block
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        fn($s) => strlen($s) > 10 && !str_starts_with(ltrim($s), '--')
    );
    foreach ($statements as $stmt) {
        try {
            $db->exec($stmt);
        } catch (PDOException $e) {
            // Ignore "already exists" errors (1050, 1060, 1061, 1062)
            if (!in_array($e->errorInfo[1], [1050, 1060, 1061, 1062])) {
                $errors[] = "SQL Error: " . $e->getMessage();
            }
        }
    }
    $results[] = ['ok' => true, 'label' => 'Schema', 'detail' => 'Tables created/verified'];
}

// ── Step 2: Safe column migrations ───────────────────────────
$migrations = [
    "ALTER TABLE users      ADD COLUMN company_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id",
    "ALTER TABLE expenses   ADD COLUMN company_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id",
    "ALTER TABLE expenses   ADD COLUMN currency VARCHAR(10) NOT NULL DEFAULT 'USD' AFTER amount",
    "ALTER TABLE expenses   ADD COLUMN converted_amount DECIMAL(12,2) NULL AFTER currency",
    "ALTER TABLE expenses   ADD COLUMN is_duplicate TINYINT(1) NOT NULL DEFAULT 0 AFTER receipt_path",
    "ALTER TABLE users      ADD COLUMN department VARCHAR(100) NULL AFTER manager_id",
    "ALTER TABLE users      ADD COLUMN last_login TIMESTAMP NULL AFTER is_active",
    "ALTER TABLE workflows  ADD COLUMN company_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id",
    "ALTER TABLE workflows  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER auto_approve_threshold",
    "ALTER TABLE categories ADD COLUMN company_id INT UNSIGNED NULL AFTER id",
    "ALTER TABLE categories ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER max_amount",
];
foreach ($migrations as $m) {
    try { $db->exec($m); } catch (PDOException) { /* column already exists — ignore */ }
}
$results[] = ['ok' => true, 'label' => 'Migrations', 'detail' => 'Column upgrades applied'];

// ── Step 3: Rename audit_log → audit_logs if needed ──────────
try {
    $db->exec("RENAME TABLE audit_log TO audit_logs");
    $results[] = ['ok' => true, 'label' => 'Rename', 'detail' => 'audit_log → audit_logs'];
} catch (PDOException) { /* already renamed or doesn't exist */ }

// ── Step 4: Seed users ────────────────────────────────────────
$users = [
    [
        'name'       => 'System Admin',
        'email'      => 'admin@company.com',
        'password'   => 'admin123',
        'role'       => 'admin',
        'company_id' => 1,
        'manager_id' => null,
    ],
    // Add more seed users here:
    // ['name'=>'Jane Manager','email'=>'manager@company.com','password'=>'pass123','role'=>'manager','company_id'=>1,'manager_id'=>null],
    // ['name'=>'Bob Finance', 'email'=>'finance@company.com','password'=>'pass123','role'=>'finance', 'company_id'=>1,'manager_id'=>null],
    // ['name'=>'Sara Director','email'=>'director@company.com','password'=>'pass123','role'=>'director','company_id'=>1,'manager_id'=>null],
    // ['name'=>'Tom Employee','email'=>'employee@company.com','password'=>'pass123','role'=>'employee','company_id'=>1,'manager_id'=>null],
];

foreach ($users as $u) {
    $hash = password_hash($u['password'], PASSWORD_DEFAULT);
    try {
        // Check if company_id column exists
        $cols = $db->query("SHOW COLUMNS FROM users LIKE 'company_id'")->fetchAll();
        if ($cols) {
            $db->prepare("
                INSERT INTO users (company_id, name, email, password, role, manager_id)
                VALUES (?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE
                    password   = VALUES(password),
                    role       = VALUES(role),
                    manager_id = VALUES(manager_id)
            ")->execute([$u['company_id'], $u['name'], $u['email'], $hash, $u['role'], $u['manager_id']]);
        } else {
            $db->prepare("
                INSERT INTO users (name, email, password, role, manager_id)
                VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE
                    password   = VALUES(password),
                    role       = VALUES(role)
            ")->execute([$u['name'], $u['email'], $hash, $u['role'], $u['manager_id']]);
        }
        $results[] = ['ok' => true, 'label' => 'User', 'detail' => "{$u['email']} ({$u['role']}) seeded"];
    } catch (PDOException $e) {
        $errors[] = "User {$u['email']}: " . $e->getMessage();
    }
}

// ── Step 5: Seed default workflow ─────────────────────────────
try {
    $adminId = $db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn();
    $wfCount = $db->query("SELECT COUNT(*) FROM workflows")->fetchColumn();

    if ($wfCount == 0 && $adminId) {
        // Check if company_id column exists on workflows
        $cols = $db->query("SHOW COLUMNS FROM workflows LIKE 'company_id'")->fetchAll();
        if ($cols) {
            $db->prepare("INSERT INTO workflows (company_id, name, description, auto_approve_threshold, created_by)
                          VALUES (1,?,?,?,?)")
               ->execute(['Standard Approval','Manager → Finance → Director sequential approval', 60.00, $adminId]);
        } else {
            $db->prepare("INSERT INTO workflows (name, description, auto_approve_threshold, created_by) VALUES (?,?,?,?)")
               ->execute(['Standard Approval','Manager → Finance → Director sequential approval', 60.00, $adminId]);
        }
        $wfId = $db->lastInsertId();

        foreach ([[1,'manager',0],[2,'finance',0],[3,'director',0]] as [$order,$role,$trigger]) {
            $db->prepare("INSERT INTO workflow_steps (workflow_id, step_order, approver_role, is_auto_approve_trigger)
                          VALUES (?,?,?,?)")
               ->execute([$wfId, $order, $role, $trigger]);
        }
        $results[] = ['ok' => true, 'label' => 'Workflow', 'detail' => 'Standard Approval workflow seeded'];
    }
} catch (PDOException $e) {
    $errors[] = "Workflow seed: " . $e->getMessage();
}

// ── Step 6: Seed default approval rule ───────────────────────
try {
    $ruleTable = $db->query("SHOW TABLES LIKE 'approval_rules'")->fetchColumn();
    if ($ruleTable) {
        $ruleCount = $db->query("SELECT COUNT(*) FROM approval_rules")->fetchColumn();
        if ($ruleCount == 0) {
            $db->prepare("INSERT INTO approval_rules (company_id, rule_type, threshold_pct, description)
                          VALUES (1,'percentage',60,'Auto-approve when 60% of approvers approve')")
               ->execute();
            $results[] = ['ok' => true, 'label' => 'Rule', 'detail' => '60% threshold rule seeded'];
        }
    }
} catch (PDOException) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ReimburseApp Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #0f172a; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .setup-card { background: #fff; border-radius: 16px; padding: 2.5rem; max-width: 560px; width: 100%; box-shadow: 0 24px 64px rgba(0,0,0,.4); }
        .step-row { display: flex; align-items: center; gap: .75rem; padding: .5rem 0; border-bottom: 1px solid #f1f5f9; font-size: .875rem; }
        .step-row:last-child { border-bottom: none; }
    </style>
</head>
<body>
<div class="setup-card">
    <div class="text-center mb-4">
        <div style="width:60px;height:60px;background:linear-gradient(135deg,#4f46e5,#6366f1);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.6rem;color:#fff;margin:0 auto 1rem;">
            <i class="bi bi-database-check"></i>
        </div>
        <h4 class="fw-800 mb-1">ReimburseApp Setup</h4>
        <p class="text-muted small">Database initialization complete</p>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger mb-3">
            <strong>Errors:</strong>
            <ul class="mb-0 mt-1">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="mb-4">
        <?php foreach ($results as $r): ?>
            <div class="step-row">
                <i class="bi bi-<?= $r['ok'] ? 'check-circle-fill text-success' : 'x-circle-fill text-danger' ?>"></i>
                <span class="fw-600"><?= htmlspecialchars($r['label']) ?></span>
                <span class="text-muted ms-auto"><?= htmlspecialchars($r['detail']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="alert alert-info mb-3" style="font-size:.82rem;">
        <i class="bi bi-info-circle me-2"></i>
        Default login: <strong>admin@company.com</strong> / <strong>admin123</strong>
    </div>

    <a href="/reimbursement/index.php" class="btn btn-primary w-100 fw-700">
        <i class="bi bi-box-arrow-in-right me-2"></i>Go to Login
    </a>

    <p class="text-center text-danger mt-3 mb-0" style="font-size:.78rem;">
        <i class="bi bi-shield-exclamation me-1"></i>
        Delete or restrict <code>setup.php</code> after setup is complete.
    </p>
</div>
</body>
</html>
