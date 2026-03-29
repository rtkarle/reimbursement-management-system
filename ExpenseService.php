<?php
namespace App\Services;

use App\Models\ExpenseModel;
use App\Models\ApprovalModel;

/**
 * ExpenseService — handles submission, validation, and file upload.
 */
class ExpenseService {

    private ExpenseModel  $expenses;
    private ApprovalModel $approvals;
    private AuditService  $audit;

    public function __construct() {
        $this->expenses  = new ExpenseModel();
        $this->approvals = new ApprovalModel();
        $this->audit     = new AuditService();
    }

    /**
     * Validate and submit a new expense.
     * Returns ['ok' => bool, 'errors' => [], 'expense_id' => int]
     */
    public function submit(array $data, array $files, int $submitterId): array {
        $errors = $this->validate($data);

        // Receipt upload
        $receiptPath = null;
        if (!empty($files['receipt']['name'])) {
            $upload = $this->handleUpload($files['receipt']);
            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            } else {
                $receiptPath = $upload['path'];
            }
        }

        if ($errors) return ['ok' => false, 'errors' => $errors, 'expense_id' => 0];

        // Currency conversion
        $convertedAmount = null;
        if (function_exists('convertAmount')) {
            $convertedAmount = convertAmount((float)$data['amount'], $data['currency'], BASE_CURRENCY);
        }

        $expenseId = $this->expenses->create([
            'employee_id'      => $submitterId,
            'category_id'      => (int)$data['category_id'],
            'amount'           => (float)$data['amount'],
            'currency'         => strtoupper($data['currency']),
            'converted_amount' => $convertedAmount,
            'description'      => trim($data['description']),
            'expense_date'     => $data['expense_date'],
            'receipt_path'     => $receiptPath,
            'workflow_id'      => (int)$data['workflow_id'],
        ]);

        // Create approval records
        $this->approvals->createForWorkflow($expenseId, (int)$data['workflow_id'], $submitterId);

        $this->audit->log($submitterId, 'expense_submitted', 'expense', $expenseId,
            "Amount: {$data['currency']} {$data['amount']}");

        return ['ok' => true, 'errors' => [], 'expense_id' => $expenseId];
    }

    private function validate(array $data): array {
        $errors = [];
        if (empty($data['category_id']) || (int)$data['category_id'] <= 0)
            $errors[] = 'Please select a category.';
        if (empty($data['amount']) || (float)$data['amount'] <= 0)
            $errors[] = 'Amount must be greater than zero.';
        if (empty($data['currency']) || !preg_match('/^[A-Z]{3}$/', strtoupper($data['currency'])))
            $errors[] = 'Invalid currency selected.';
        if (empty($data['description']) || strlen(trim($data['description'])) < 5)
            $errors[] = 'Description must be at least 5 characters.';
        if (empty($data['expense_date']) || $data['expense_date'] > date('Y-m-d'))
            $errors[] = 'Expense date must be today or in the past.';
        if (empty($data['workflow_id']) || (int)$data['workflow_id'] <= 0)
            $errors[] = 'Please select an approval workflow.';

        // Category max amount check
        if (!empty($data['category_id']) && !empty($data['amount'])) {
            $db  = \getDB();
            $max = $db->prepare("SELECT max_amount FROM categories WHERE id = ?");
            $max->execute([(int)$data['category_id']]);
            $maxAmt = $max->fetchColumn();
            if ($maxAmt && (float)$data['amount'] > (float)$maxAmt) {
                $errors[] = "Amount exceeds the maximum for this category ($" . number_format($maxAmt, 2) . ").";
            }
        }
        return $errors;
    }

    private function handleUpload(array $file): array {
        $ext          = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExts  = ['jpg', 'jpeg', 'png', 'pdf'];
        $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
        $maxSize      = 5 * 1024 * 1024;

        if ($file['error'] !== UPLOAD_ERR_OK)
            return ['ok' => false, 'error' => 'File upload failed.'];
        if (!in_array($ext, $allowedExts))
            return ['ok' => false, 'error' => 'Receipt must be JPG, PNG, or PDF.'];
        if ($file['size'] > $maxSize)
            return ['ok' => false, 'error' => 'Receipt must not exceed 5MB.'];

        // MIME validation
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mimeType, $allowedMimes))
            return ['ok' => false, 'error' => 'Invalid file type detected.'];

        $uploadDir = dirname(__DIR__, 2) . '/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $filename = uniqid('rcpt_', true) . '.' . $ext;
        move_uploaded_file($file['tmp_name'], $uploadDir . $filename);

        return ['ok' => true, 'path' => 'uploads/' . $filename];
    }
}
