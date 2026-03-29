<?php
require_once __DIR__ . '/../bootstrap.php';
requireRole('admin');

$db = getDB();

// ── Summary ────────────────────────────────────────────────────
$summary = $db->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(amount), 0) AS total_amount,
        SUM(CASE WHEN status='approved'  THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status='rejected'  THEN 1 ELSE 0 END) AS rejected,
        SUM(CASE WHEN status IN ('pending','in_review') THEN 1 ELSE 0 END) AS pending,
        COALESCE(SUM(CASE WHEN status='approved' THEN amount ELSE 0 END), 0) AS approved_amount
    FROM expenses
")->fetch();

// ── By category ────────────────────────────────────────────────
$byCategory = $db->query("
    SELECT c.name, COUNT(e.id) AS cnt, COALESCE(SUM(e.amount),0) AS total,
           COALESCE(SUM(CASE WHEN e.status='approved' THEN e.amount ELSE 0 END),0) AS approved
    FROM expenses e JOIN categories c ON c.id = e.category_id
    GROUP BY c.id ORDER BY total DESC
")->fetchAll();

// ── By employee (top 10) ───────────────────────────────────────
$byEmployee = $db->query("
    SELECT u.name, u.role, COUNT(e.id) AS cnt,
           COALESCE(SUM(e.amount),0) AS total,
           COALESCE(SUM(CASE WHEN e.status='approved' THEN e.amount ELSE 0 END),0) AS approved
    FROM expenses e JOIN users u ON u.id = e.employee_id
    GROUP BY u.id ORDER BY total DESC LIMIT 10
")->fetchAll();

// ── Monthly (last 12 months) ───────────────────────────────────
$monthly = $db->query("
    SELECT DATE_FORMAT(expense_date,'%b %Y') AS month,
           DATE_FORMAT(expense_date,'%Y-%m') AS sort_key,
           COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS total
    FROM expenses
    GROUP BY sort_key ORDER BY sort_key DESC LIMIT 12
")->fetchAll();
$monthly = array_reverse($monthly);

$chartLabels  = json_encode(array_column($monthly, 'month'));
$chartAmounts = json_encode(array_map(fn($r) => round($r['total'], 2), $monthly));
$chartCounts  = json_encode(array_column($monthly, 'cnt'));

// Category chart data
$catLabels  = json_encode(array_column($byCategory, 'name'));
$catAmounts = json_encode(array_map(fn($r) => round($r['total'], 2), $byCategory));

$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-bar-chart"></i>Reports & Analytics</h1>
</div>

<!-- ── Summary cards ──────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-receipt"></i></div>
            <div>
                <div class="stat-label">Total Expenses</div>
                <div class="stat-value"><?= $summary['total'] ?></div>
                <div class="stat-sub">$<?= number_format($summary['total_amount'], 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div>
                <div class="stat-label">Approved</div>
                <div class="stat-value"><?= $summary['approved'] ?></div>
                <div class="stat-sub">$<?= number_format($summary['approved_amount'], 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon yellow"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-label">Pending</div>
                <div class="stat-value"><?= $summary['pending'] ?></div>
                <div class="stat-sub">awaiting review</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon red"><i class="bi bi-x-circle"></i></div>
            <div>
                <div class="stat-label">Rejected</div>
                <div class="stat-value"><?= $summary['rejected'] ?></div>
                <div class="stat-sub">
                    <?= $summary['total'] > 0 ? round($summary['rejected'] / $summary['total'] * 100, 1) : 0 ?>% rate
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Charts ─────────────────────────────────────────────── -->
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="app-card">
            <div class="app-card-header">
                <span><i class="bi bi-bar-chart me-2 text-primary"></i>Monthly Trend (Last 12 Months)</span>
            </div>
            <div class="p-3">
                <canvas id="monthlyChart" height="200"
                        data-labels='<?= $chartLabels ?>'
                        data-amounts='<?= $chartAmounts ?>'
                        data-counts='<?= $chartCounts ?>'>
                </canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="app-card">
            <div class="app-card-header">
                <span><i class="bi bi-pie-chart me-2 text-primary"></i>By Category</span>
            </div>
            <div class="p-3 d-flex align-items-center justify-content-center">
                <canvas id="categoryChart" height="220"
                        data-labels='<?= $catLabels ?>'
                        data-amounts='<?= $catAmounts ?>'>
                </canvas>
            </div>
        </div>
    </div>
</div>

<!-- ── Tables ─────────────────────────────────────────────── -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="app-card">
            <div class="app-card-header">
                <span><i class="bi bi-tags me-2 text-primary"></i>Breakdown by Category</span>
            </div>
            <div class="table-responsive">
                <table class="table app-table">
                    <thead><tr><th>Category</th><th>Count</th><th>Total</th><th>Approved</th></tr></thead>
                    <tbody>
                    <?php foreach ($byCategory as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= $row['cnt'] ?></td>
                            <td>$<?= number_format($row['total'], 2) ?></td>
                            <td class="text-success fw-600">$<?= number_format($row['approved'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="app-card">
            <div class="app-card-header">
                <span><i class="bi bi-people me-2 text-primary"></i>Top Employees by Spend</span>
            </div>
            <div class="table-responsive">
                <table class="table app-table">
                    <thead><tr><th>Employee</th><th>Role</th><th>Count</th><th>Total</th><th>Approved</th></tr></thead>
                    <tbody>
                    <?php foreach ($byEmployee as $row): ?>
                        <tr>
                            <td class="fw-600"><?= htmlspecialchars($row['name']) ?></td>
                            <td><span class="badge bg-secondary"><?= ucfirst($row['role']) ?></span></td>
                            <td><?= $row['cnt'] ?></td>
                            <td>$<?= number_format($row['total'], 2) ?></td>
                            <td class="text-success">$<?= number_format($row['approved'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Category doughnut chart
document.addEventListener('DOMContentLoaded', () => {
    const catCanvas = document.getElementById('categoryChart');
    if (catCanvas && typeof Chart !== 'undefined') {
        new Chart(catCanvas, {
            type: 'doughnut',
            data: {
                labels: JSON.parse(catCanvas.dataset.labels),
                datasets: [{
                    data: JSON.parse(catCanvas.dataset.amounts),
                    backgroundColor: ['#4361ee','#2ec4b6','#ff9f1c','#e63946','#7209b7','#3a0ca3'],
                    borderWidth: 2,
                    borderColor: '#fff',
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
