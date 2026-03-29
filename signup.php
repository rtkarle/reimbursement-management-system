<?php
/**
 * Signup page — creates a new Company + Admin user on first registration.
 * Employees/Managers are created by Admin, not via this page.
 */
require_once __DIR__ . '/../bootstrap.php';

// Already logged in → redirect
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_URL . '/pages/dashboard.php');
    exit;
}

$error   = '';
$success = '';
$step    = 'form'; // 'form' | 'done'

// Load countries for currency selection
$countries = [];
try {
    require_once __DIR__ . '/../api/currency.php';
    $countries = getCountriesWithCurrencies();
} catch (Throwable) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $companyName = htmlspecialchars(trim($_POST['company_name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $country     = htmlspecialchars(trim($_POST['country']      ?? ''), ENT_QUOTES, 'UTF-8');
    $currency    = strtoupper(trim($_POST['currency'] ?? 'USD'));
    $adminName   = htmlspecialchars(trim($_POST['admin_name']   ?? ''), ENT_QUOTES, 'UTF-8');
    $email       = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
    $password    = $_POST['password']         ?? '';
    $confirm     = $_POST['password_confirm'] ?? '';

    // Validate
    if (!$companyName || !$adminName || !$email || !$password) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one uppercase letter and one number.';
    } else {
        $db = getDB();

        // Check if email already exists globally
        $chk = $db->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            try {
                $db->beginTransaction();

                // Create company
                $db->prepare("INSERT INTO companies (name, country, currency) VALUES (?,?,?)")
                   ->execute([$companyName, $country, $currency]);
                $companyId = (int)$db->lastInsertId();

                // Create admin user
                $db->prepare("INSERT INTO users (company_id, name, email, password, role) VALUES (?,?,?,?,?)")
                   ->execute([$companyId, $adminName, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
                $userId = (int)$db->lastInsertId();

                // Seed default workflow for this company
                $db->prepare("INSERT INTO workflows (company_id, name, description, auto_approve_threshold, created_by) VALUES (?,?,?,?,?)")
                   ->execute([$companyId, 'Standard Approval', 'Default multi-level approval workflow', 60.00, $userId]);

                $db->commit();

                // Auto-login
                session_regenerate_id(true);
                $_SESSION['user_id']       = $userId;
                $_SESSION['name']          = $adminName;
                $_SESSION['role']          = 'admin';
                $_SESSION['company_id']    = $companyId;
                $_SESSION['last_activity'] = time();

                header('Location: ' . APP_URL . '/pages/dashboard.php?welcome=1');
                exit;

            } catch (Throwable $e) {
                $db->rollBack();
                $error = 'Registration failed. Please try again.';
                error_log('Signup error: ' . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — ReimburseApp</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/style.css" rel="stylesheet">
    <style>
        .signup-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            background: var(--dark);
            padding: 2rem 1rem;
        }
        .signup-page::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 20% 40%, rgba(79,70,229,.35) 0%, transparent 60%),
                radial-gradient(ellipse 60% 80% at 80% 60%, rgba(99,102,241,.25) 0%, transparent 60%),
                radial-gradient(ellipse 40% 40% at 50% 10%, rgba(167,139,250,.2) 0%, transparent 50%);
        }
        .floating-shapes {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
        }
        .shape {
            position: absolute;
            border-radius: 50%;
            opacity: .06;
            animation: floatShape 8s ease-in-out infinite;
        }
        .shape-1 { width:300px;height:300px;background:var(--primary);top:-80px;right:-80px;animation-delay:0s; }
        .shape-2 { width:200px;height:200px;background:#a78bfa;bottom:10%;left:-60px;animation-delay:2s; }
        .shape-3 { width:150px;height:150px;background:var(--success);bottom:30%;right:10%;animation-delay:4s; }
        @keyframes floatShape {
            0%,100% { transform: translateY(0) rotate(0deg); }
            50%      { transform: translateY(-20px) rotate(10deg); }
        }
        .signup-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 560px;
            background: rgba(255,255,255,.97);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg), 0 0 0 1px rgba(255,255,255,.1);
            padding: 2.5rem 2.5rem;
            animation: scaleIn .4s cubic-bezier(.34,1.56,.64,1);
            backdrop-filter: blur(20px);
        }
        .signup-logo {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: #fff;
            margin: 0 auto 1.25rem;
            box-shadow: 0 10px 30px rgba(79,70,229,.4);
            animation: scaleIn .5s cubic-bezier(.34,1.56,.64,1) .1s both;
        }
        .section-divider {
            display: flex;
            align-items: center;
            gap: .75rem;
            margin: 1.5rem 0 1rem;
        }
        .section-divider::before,
        .section-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }
        .section-divider span {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: var(--muted);
            white-space: nowrap;
        }
        .step-indicator {
            display: flex;
            gap: .5rem;
            justify-content: center;
            margin-bottom: 1.5rem;
        }
        .step-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #e2e8f0;
            transition: all .3s;
        }
        .step-dot.active {
            background: var(--primary);
            width: 24px;
            border-radius: 4px;
        }
        .password-strength {
            height: 4px;
            border-radius: 99px;
            background: #e2e8f0;
            margin-top: .5rem;
            overflow: hidden;
        }
        .password-strength-bar {
            height: 100%;
            border-radius: 99px;
            transition: width .4s, background .4s;
            width: 0%;
        }
        .strength-text {
            font-size: .72rem;
            margin-top: .25rem;
            font-weight: 600;
        }
        .feature-pill {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            background: #f0f4ff;
            color: var(--primary);
            border-radius: 99px;
            padding: .25rem .75rem;
            font-size: .72rem;
            font-weight: 600;
            border: 1px solid rgba(79,70,229,.15);
        }
        .login-link {
            text-align: center;
            margin-top: 1.25rem;
            font-size: .83rem;
            color: var(--muted);
        }
        .login-link a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }
        .login-link a:hover { text-decoration: underline; }
        @media (max-width: 600px) {
            .signup-card { padding: 2rem 1.25rem; }
        }
    </style>
</head>
<body>
<div class="signup-page">
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>

    <div class="signup-card">
        <div class="signup-logo"><i class="bi bi-receipt-cutoff"></i></div>
        <h4 class="text-center fw-800 mb-1" style="font-size:1.4rem;letter-spacing:-.3px;">Create Your Account</h4>
        <p class="text-center text-muted mb-3" style="font-size:.83rem;">Set up your company's expense management system</p>

        <div class="d-flex flex-wrap gap-2 justify-content-center mb-3">
            <span class="feature-pill"><i class="bi bi-shield-check"></i> Secure</span>
            <span class="feature-pill"><i class="bi bi-lightning-charge"></i> Instant Setup</span>
            <span class="feature-pill"><i class="bi bi-people"></i> Multi-Role</span>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate id="signupForm">
            <?= csrfField() ?>

            <div class="section-divider"><span><i class="bi bi-building me-1"></i>Company Details</span></div>

            <div class="mb-3">
                <label class="form-label">Company Name <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-building"></i></span>
                    <input type="text" name="company_name" class="form-control" required
                           placeholder="Acme Corporation"
                           value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-7">
                    <label class="form-label">Country</label>
                    <select name="country" id="countrySelect" class="form-select">
                        <option value="">Select country...</option>
                        <?php
                        $seen = [];
                        foreach ($countries as $c):
                            if (in_array($c['country'], $seen)) continue;
                            $seen[] = $c['country'];
                        ?>
                            <option value="<?= htmlspecialchars($c['country']) ?>"
                                    data-currency="<?= htmlspecialchars($c['currency_code']) ?>"
                                    <?= (($_POST['country'] ?? '') === $c['country']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['country']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Base Currency <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-currency-exchange"></i></span>
                        <input type="text" name="currency" id="currencyInput" class="form-control"
                               placeholder="USD" maxlength="5" style="text-transform:uppercase"
                               value="<?= htmlspecialchars($_POST['currency'] ?? 'USD') ?>">
                    </div>
                </div>
            </div>

            <div class="section-divider"><span><i class="bi bi-person-gear me-1"></i>Admin Account</span></div>

            <div class="mb-3">
                <label class="form-label">Your Full Name <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="admin_name" class="form-control" required
                           placeholder="John Smith"
                           value="<?= htmlspecialchars($_POST['admin_name'] ?? '') ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control" required
                           placeholder="admin@company.com" autocomplete="email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Password <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" required
                           id="pwdInput" placeholder="Min 8 chars, 1 uppercase, 1 number"
                           autocomplete="new-password">
                    <button type="button" class="btn btn-outline-secondary" id="togglePwd">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <div class="password-strength mt-2">
                    <div class="password-strength-bar" id="strengthBar"></div>
                </div>
                <div class="strength-text text-muted" id="strengthText"></div>
            </div>

            <div class="mb-4">
                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="password_confirm" class="form-control" required
                           id="pwdConfirm" placeholder="Repeat password"
                           autocomplete="new-password">
                    <span class="input-group-text" id="matchIcon" style="background:#f8fafc;"></span>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 btn-lg" id="submitBtn">
                <i class="bi bi-rocket-takeoff me-2"></i>Create Company & Account
            </button>
        </form>

        <div class="login-link">
            Already have an account? <a href="<?= APP_URL ?>/index.php">Sign in here</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Country → currency auto-fill
document.getElementById('countrySelect')?.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const cur = opt.dataset.currency;
    if (cur) document.getElementById('currencyInput').value = cur.toUpperCase();
});

// Currency uppercase
document.getElementById('currencyInput')?.addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});

// Password toggle
document.getElementById('togglePwd')?.addEventListener('click', function() {
    const inp = document.getElementById('pwdInput');
    const icon = this.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        icon.className = 'bi bi-eye';
    }
});

// Password strength
document.getElementById('pwdInput')?.addEventListener('input', function() {
    const val = this.value;
    const bar = document.getElementById('strengthBar');
    const txt = document.getElementById('strengthText');
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    if (val.length >= 12) score++;

    const levels = [
        { pct: 0,   color: '#e2e8f0', label: '' },
        { pct: 20,  color: '#ef4444', label: 'Weak' },
        { pct: 40,  color: '#f59e0b', label: 'Fair' },
        { pct: 65,  color: '#3b82f6', label: 'Good' },
        { pct: 85,  color: '#10b981', label: 'Strong' },
        { pct: 100, color: '#059669', label: 'Very Strong' },
    ];
    const lvl = levels[Math.min(score, 5)];
    bar.style.width = lvl.pct + '%';
    bar.style.background = lvl.color;
    txt.textContent = lvl.label;
    txt.style.color = lvl.color;

    checkMatch();
});

// Password match
function checkMatch() {
    const pwd = document.getElementById('pwdInput').value;
    const cfm = document.getElementById('pwdConfirm').value;
    const icon = document.getElementById('matchIcon');
    if (!cfm) { icon.innerHTML = ''; return; }
    if (pwd === cfm) {
        icon.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
    } else {
        icon.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i>';
    }
}
document.getElementById('pwdConfirm')?.addEventListener('input', checkMatch);

// Submit loading state
document.getElementById('signupForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating account...';
    btn.disabled = true;
});
</script>
</body>
</html>
