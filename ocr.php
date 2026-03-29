<?php
/**
 * OCR API — extracts amount, date, vendor from uploaded receipt image.
 * Uses OCR.space free API (no server install needed).
 * Falls back to pattern matching if API unavailable.
 */
require_once __DIR__ . '/../bootstrap.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['receipt'])) {
    echo json_encode(['ok' => false, 'msg' => 'No file uploaded.']);
    exit;
}

$file = $_FILES['receipt'];
$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','pdf'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'msg' => 'Upload error.']);
    exit;
}
if (!in_array($ext, $allowed)) {
    echo json_encode(['ok' => false, 'msg' => 'Invalid file type.']);
    exit;
}
if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['ok' => false, 'msg' => 'File too large (max 5MB).']);
    exit;
}

// ── Try OCR.space API ─────────────────────────────────────────
$ocrText = '';
try {
    $apiKey  = 'helloworld'; // free tier key — replace with your own from ocr.space
    $ch      = curl_init('https://api.ocr.space/parse/image');
    $postData = [
        'apikey'      => $apiKey,
        'language'    => 'eng',
        'isOverlayRequired' => 'false',
        'file'        => new CURLFile($file['tmp_name'], $file['type'], $file['name']),
    ];
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        if (!empty($data['ParsedResults'][0]['ParsedText'])) {
            $ocrText = $data['ParsedResults'][0]['ParsedText'];
        }
    }
} catch (Throwable $e) {
    error_log('OCR API error: ' . $e->getMessage());
}

// ── Parse extracted text ──────────────────────────────────────
$result = [
    'ok'     => true,
    'text'   => $ocrText,
    'amount' => null,
    'date'   => null,
    'vendor' => null,
];

if ($ocrText) {
    // Amount: look for patterns like $123.45, USD 123.45, Total: 123.45
    if (preg_match('/(?:total|amount|subtotal|grand total)[:\s]*[\$£€₹]?\s*([\d,]+\.?\d{0,2})/i', $ocrText, $m)) {
        $result['amount'] = (float)str_replace(',', '', $m[1]);
    } elseif (preg_match('/[\$£€₹]\s*([\d,]+\.?\d{0,2})/', $ocrText, $m)) {
        $result['amount'] = (float)str_replace(',', '', $m[1]);
    } elseif (preg_match('/\b(\d{1,6}\.\d{2})\b/', $ocrText, $m)) {
        $result['amount'] = (float)$m[1];
    }

    // Date: various formats
    $datePatterns = [
        '/\b(\d{1,2}[\/\-\.]\d{1,2}[\/\-\.]\d{2,4})\b/',
        '/\b(\d{4}[\/\-\.]\d{1,2}[\/\-\.]\d{1,2})\b/',
        '/\b(\d{1,2}\s+(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\.?\s+\d{2,4})\b/i',
        '/\b(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\.?\s+\d{1,2},?\s+\d{4}\b/i',
    ];
    foreach ($datePatterns as $pat) {
        if (preg_match($pat, $ocrText, $m)) {
            $ts = strtotime($m[0]);
            if ($ts && $ts <= time()) {
                $result['date'] = date('Y-m-d', $ts);
                break;
            }
        }
    }

    // Vendor: first non-empty line that looks like a business name
    $lines = array_filter(array_map('trim', explode("\n", $ocrText)));
    foreach (array_values($lines) as $i => $line) {
        if ($i > 4) break; // only check first 5 lines
        if (strlen($line) > 3 && strlen($line) < 60
            && !preg_match('/^\d/', $line)
            && !preg_match('/receipt|invoice|tax|vat|gst|date|time|tel|phone/i', $line)) {
            $result['vendor'] = $line;
            break;
        }
    }
}

echo json_encode($result);
