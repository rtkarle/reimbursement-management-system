<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-plus-circle"></i>Submit Expense</h1>
        <p class="page-subtitle">Fill in the details below or scan your receipt to auto-fill</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger alert-dismissible mb-3">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <div><strong>Please fix:</strong><ul class="mb-0 mt-1"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4" style="max-width:960px;">

    <!-- OCR Card -->
    <div class="col-12">
        <div class="app-card" style="border:2px dashed rgba(99,102,241,.3);background:linear-gradient(135deg,#f8f9ff,var(--primary-soft));">
            <div class="p-4">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div style="width:52px;height:52px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:#fff;flex-shrink:0;box-shadow:0 4px 16px var(--primary-glow);">
                        <i class="bi bi-camera-fill"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-700" style="font-size:.95rem;color:var(--dark);">OCR Receipt Scanner</div>
                        <div class="text-muted" style="font-size:.82rem;">Upload a receipt to auto-fill amount, date &amp; vendor</div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <input type="file" id="ocrFile" accept=".jpg,.jpeg,.png,.pdf" style="display:none;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('ocrFile').click()" data-no-loading="1">
                            <i class="bi bi-upload me-1"></i>Scan Receipt
                        </button>
                        <div id="ocrStatus" class="text-muted" style="font-size:.8rem;"></div>
                    </div>
                </div>
                <div id="ocrResult" class="mt-3" style="display:none;">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <span class="badge bg-success"><i class="bi bi-check me-1"></i>OCR Complete</span>
                        <span id="ocrVendorBadge" class="badge bg-secondary" style="display:none;"></span>
                        <span id="ocrAmountBadge" class="badge bg-primary" style="display:none;"></span>
                        <span id="ocrDateBadge" class="badge bg-info" style="display:none;"></span>
                        <button type="button" class="btn btn-sm btn-outline-primary ms-auto" id="applyOcr" data-no-loading="1">
                            <i class="bi bi-magic me-1"></i>Apply to Form
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="col-lg-8">
        <div class="app-card">
            <div class="app-card-header"><span><i class="bi bi-file-earmark-text me-2"></i>Expense Details</span></div>
            <div class="p-4">
                <form method="POST" enctype="multipart/form-data" novalidate id="expenseForm">
                    <?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select category...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id']??'')==$cat['id'])?'selected':'' ?>>
                                        <?= htmlspecialchars($cat['name']) ?><?= $cat['max_amount']?' (max '.number_format($cat['max_amount'],2).')':'' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" name="expense_date" id="expenseDate" class="form-control" required max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($_POST['expense_date']??date('Y-m-d')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Currency <span class="text-danger">*</span></label>
                            <select name="currency" id="currency" class="form-select">
                                <?php $sel=$_POST['currency']??BASE_CURRENCY;
                                if(!empty($currencyOptions)):foreach($currencyOptions as $code=>$label): ?>
                                    <option value="<?= htmlspecialchars($code) ?>" <?= $sel===$code?'selected':'' ?>><?= htmlspecialchars($code.' — '.$label) ?></option>
                                <?php endforeach;else:foreach(['USD','EUR','GBP','JPY','CAD','AUD','INR'] as $c): ?>
                                    <option value="<?= $c ?>" <?= $sel===$c?'selected':'' ?>><?= $c ?></option>
                                <?php endforeach;endif; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
                                <input type="number" name="amount" id="amount" class="form-control" step="0.01" min="0.01" required placeholder="0.00" value="<?= htmlspecialchars($_POST['amount']??'') ?>">
                            </div>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="w-100 px-2 py-2 rounded" style="background:var(--surface-2);border:1.5px solid var(--border);min-height:42px;font-size:.82rem;">
                                <span id="convertedAmount" class="text-muted">Enter amount to convert</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Approval Workflow <span class="text-danger">*</span></label>
                            <select name="workflow_id" class="form-select" required>
                                <option value="">Select workflow...</option>
                                <?php foreach($workflows as $wf): ?>
                                    <option value="<?= $wf['id'] ?>" <?= (($_POST['workflow_id']??'')==$wf['id'])?'selected':'' ?>>
                                        <?= htmlspecialchars($wf['name']) ?> (auto-approve at <?= $wf['auto_approve_threshold'] ?>%)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Business Purpose <span class="text-danger">*</span></label>
                            <textarea name="description" id="expenseDesc" class="form-control" rows="3" required minlength="5" placeholder="Describe the business purpose..."><?= htmlspecialchars($_POST['description']??'') ?></textarea>
                        </div>
                        <div class="col-12 pt-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-send me-2"></i>Submit for Approval</button>
                            <a href="<?= APP_URL ?>/pages/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Receipt Upload -->
    <div class="col-lg-4">
        <div class="app-card">
            <div class="app-card-header"><span><i class="bi bi-paperclip me-2"></i>Receipt</span></div>
            <div class="p-4">
                <div class="upload-zone" id="uploadZone">
                    <input type="file" name="receipt" id="receiptFile" accept=".jpg,.jpeg,.png,.pdf">
                    <div class="upload-zone-icon"><i class="bi bi-cloud-upload"></i></div>
                    <div class="fw-600" style="font-size:.875rem;color:var(--dark-3);">Drag &amp; drop or click</div>
                    <div class="text-muted upload-zone-text" style="font-size:.78rem;margin-top:.3rem;">JPG, PNG, PDF — max 5MB</div>
                </div>
                <div class="upload-preview" id="receiptPreview"></div>
            </div>
        </div>
    </div>

</div>

<script>
let ocrData = {};
document.getElementById('ocrFile')?.addEventListener('change', async function() {
    const file = this.files[0]; if (!file) return;
    const status = document.getElementById('ocrStatus');
    const result = document.getElementById('ocrResult');
    result.style.display = 'none';
    status.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Scanning...';
    const fd = new FormData(); fd.append('receipt', file);
    try {
        const res = await fetch('<?= APP_URL ?>/api/ocr.php', {method:'POST',body:fd});
        const data = await res.json();
        if (data.ok) {
            ocrData = data; status.innerHTML = ''; result.style.display = 'block';
            const vb=document.getElementById('ocrVendorBadge'), ab=document.getElementById('ocrAmountBadge'), db=document.getElementById('ocrDateBadge');
            if(data.vendor){vb.textContent='🏪 '+data.vendor;vb.style.display='';}
            if(data.amount){ab.textContent='💰 '+data.amount;ab.style.display='';}
            if(data.date){db.textContent='📅 '+data.date;db.style.display='';}
            const dt=new DataTransfer(); dt.items.add(file);
            document.getElementById('receiptFile').files=dt.files;
            document.getElementById('receiptFile').dispatchEvent(new Event('change'));
        } else { status.innerHTML='<span class="text-danger">'+(data.msg||'OCR failed')+'</span>'; }
    } catch(e) { status.innerHTML='<span class="text-muted">OCR unavailable</span>'; }
});
document.getElementById('applyOcr')?.addEventListener('click', function() {
    if(ocrData.amount) document.getElementById('amount').value=ocrData.amount;
    if(ocrData.date)   document.getElementById('expenseDate').value=ocrData.date;
    if(ocrData.vendor && !document.getElementById('expenseDesc').value)
        document.getElementById('expenseDesc').value='Business expense at '+ocrData.vendor;
    document.getElementById('amount').dispatchEvent(new Event('input'));
    if(window.showToast) showToast('Fields auto-filled from receipt!','success');
});
</script>