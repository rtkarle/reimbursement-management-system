<?php
/**
 * AJAX endpoint: convert currency
 * GET /api/convert.php?amount=100&from=EUR&to=USD
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/currency.php';

$amount = (float)($_GET['amount'] ?? 0);
$from   = strtoupper(trim($_GET['from'] ?? 'USD'));
$to     = strtoupper(trim($_GET['to']   ?? 'USD'));

if ($amount <= 0 || !preg_match('/^[A-Z]{3}$/', $from) || !preg_match('/^[A-Z]{3}$/', $to)) {
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

$converted = convertAmount($amount, $from, $to);

if ($converted === null) {
    echo json_encode(['error' => 'Conversion unavailable']);
    exit;
}

echo json_encode(['converted' => $converted, 'from' => $from, 'to' => $to, 'rate' => round($converted / $amount, 6)]);
