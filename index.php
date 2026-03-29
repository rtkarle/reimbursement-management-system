<?php
require_once __DIR__ . '/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_URL . '/pages/dashboard.php');
    exit;
}

$error   = '';
$timeout = isset($_GET['timeout']);
$dbReady = false;
try {
    getDB()->query("SELECT 1 FROM login_attempts LIMIT 1");
    $dbReady = true;
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbReady) {
    verifyCsrf();
    $email    = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '');
    $password = $_POST['password'] ?? '';
    $db       = getDB();
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $window   = date('Y-m-d H:i:s', time() - 900);
    $att      = $db->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address=? AND attempted_at>?");
    $att->execute([$ip, $window]);
    $attempts = (int)$att->fetchColumn();
    if ($attempts >= 10) {
        $error = 'Too many login attempts. Please wait 15 minutes.';
    } elseif ($email && $password) {
        $db->prepare("INSERT INTO login_attempts (ip_address,email) VALUES (?,?)")->execute([$ip,$email]);
        $stmt = $db->prepare("SELECT * FROM users WHERE email=? AND is_active=1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']       = $user['id'];
            $_SESSION['name']          = $user['name'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['company_id']    = $user['company_id'] ?? 1;
            $_SESSION['last_activity'] = time();
            try { $db->prepare("UPDATE users SET last_login=NOW() WHERE id=?")->execute([$user['id']]); } catch(Throwable $e){}
            $db->prepare("DELETE FROM login_attempts WHERE ip_address=?")->execute([$ip]);
            header('Location: ' . APP_URL . '/pages/dashboard.php');
            exit;
        }
        $error = 'Invalid email or password.';
    } else {
        $error = 'Please enter your email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In - ReimburseApp</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/style.css" rel="stylesheet">
<style>
.auth-split{min-height:100vh;display:flex}
.login-brand{flex:1;background:#0f172a;position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:center;padding:3rem}
.login-brand::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 80% 60% at 20% 40%,rgba(79,70,229,.5) 0%,transparent 60%),radial-gradient(ellipse 60% 80% at 80% 60%,rgba(99,102,241,.3) 0%,transparent 60%)}
.orb{position:absolute;border-radius:50%;filter:blur(60px);opacity:.2;animation:orbf 6s ease-in-out infinite}
.orb1{width:350px;height:350px;background:#4f46e5;top:-80px;right:-80px}
.orb2{width:250px;height:250px;background:#a78bfa;bottom:5%;left:-60px;animation-delay:2s}
.orb3{width:180px;height:180px;background:#10b981;bottom:30%;right:5%;animation-delay:4s}
@keyframes orbf{0%,100%{transform:translateY(0)}50%{transform:translateY(-25px)}}
.brand-inner{position:relative;z-index:1;color:#fff;animation:fadeInUp .6s ease both}
.auth-brand-logo{width:72px;height:72px;background:linear-gradient(135deg,rgba(255,255,255,.15),rgba(255,255,255,.05));border:1px solid rgba(255,255,255,.2);border-radius:20px;display:flex;align-items:center;justify-content:center;font-size:2rem;color:#fff;margin-bottom:2rem;backdrop-filter:blur(10px)}
.auth-brand-title{font-size:2.5rem;font-weight:800;letter-spacing:-.5px;line-height:1.15;margin-bottom:1rem}
.auth-brand-title span{background:linear-gradient(135deg,#a78bfa,#818cf8);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.brand-sub{font-size:1rem;color:rgba(255,255,255,.65);line-height:1.7;max-width:380px;margin-bottom:2.5rem}
.feat{display:flex;align-items:center;gap:.875rem;margin-bottom:.875rem;animation:slideInLeft .5s ease both}
.feat:nth-child(1){animation-delay:.2s}.feat:nth-child(2){animation-delay:.3s}.feat:nth-child(3){animation-delay:.4s}.feat:nth-child(4){animation-delay:.5s}
.feat-icon{width:40px;height:40px;border-radius:10px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.feat-text{font-size:.875rem;color:rgba(255,255,255,.8);font-weight:500}
.feat-text strong{color:#fff;display:block;font-size:.9rem}
.auth-form-panel{width:480px;flex-shrink:0;background:#f8fafc;display:flex;align-items:center;justify-content:center;padding:2.5rem 2rem}
.form-inner{width:100%;max-width:380px;animation:fadeInUp .5s ease .1s both}
.form-inner h2{font-size:1.75rem;font-weight:800;color:#0f172a;letter-spacing:-.4px;margin-bottom:.35rem}
.form-inner .sub{color:#64748b;font-size:.875rem;margin-bottom:2rem}
.flabel{font-size:.8rem;font-weight:700;color:#334155;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem;display:block}
.iw{position:relative}
.iw .ii{position:absolute;left:.875rem;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.95rem;pointer-events:none;z-index:2;transition:color .2s}
.iw .form-control{padding-left:2.75rem;height:48px;font-size:.9rem;border-radius:10px;border:1.5px solid #e2e8f0;background:#fff;transition:all .2s}
.iw .form-control:focus{border-color:#4f46e5;box-shadow:0 0 0 3px rgba(79,70,229,.1);outline:none}
.iw:focus-within .ii{color:#4f46e5}
.tpwd{position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;color:#94a3b8;cursor:pointer;padding:.25rem;font-size:1rem;z-index:2;transition:color .2s}
.tpwd:hover{color:#4f46e5}
.btn-si{width:100%;height:50px;font-size:.95rem;font-weight:700;border-radius:10px;background:linear-gradient(135deg,#4f46e5,#6366f1);border:none;color:#fff;cursor:pointer;transition:all .25s;box-shadow:0 4px 20px rgba(79,70,229,.35);display:flex;align-items:center;justify-content:center;gap:.5rem}
.btn-si:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(79,70,229,.45)}
.btn-si:active{transform:translateY(0)}
.btn-si:disabled{opacity:.7;transform:none;cursor:not-allowed}
.divt{text-align:center;position:relative;margin:1.5rem 0;color:#94a3b8;font-size:.8rem}
.divt::before,.divt::after{content:'';position:absolute;top:50%;width:40%;height:1px;background:#e2e8f0}
.divt::before{left:0}.divt::after{right:0}
.scta{text-align:center;font-size:.875rem;color:#64748b}
.scta a{color:#4f46e5;font-weight:700;text-decoration:none}
.scta a:hover{text-decoration:underline}
.demo-box{background:linear-gradient(135deg,#f0f4ff,#eef2ff);border:1px solid rgba(79,70,229,.15);border-radius:10px;padding:.875rem 1rem;margin-top:1.5rem;font-size:.78rem}
.demo-title{font-weight:700;color:#4f46e5;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;margin-bottom:.5rem;display:flex;align-items:center;gap:.35rem}
.setup-notice{background:#fff3cd;border:1px solid #ffc107;border-radius:10px;padding:1rem;margin-bottom:1.25rem;font-size:.83rem;color:#856404}
.setup-notice a{color:#856404;font-weight:700}
@media(max-width:900px){.login-brand{display:none}.auth-form-panel{width:100%;background:#0f172a}.form-inner{background:rgba(255,255,255,.97);border-radius:20px;padding:2.5rem 2rem;box-shadow:0 20px 60px rgba(0,0,0,.4);max-width:420px}}
@media(max-width:480px){.auth-form-panel{padding:1.5rem 1rem}.form-inner{padding:2rem 1.25rem}}
</style>
</head>
<body>
<div class="auth-split">
  <div class="login-brand">
    <div class="orb orb1"></div><div class="orb orb2"></div><div class="orb orb3"></div>
    <div class="brand-inner">
      <div class="auth-brand-logo"><i class="bi bi-receipt-cutoff"></i></div>
      <h1 class="auth-brand-title">Reimburse<span>App</span></h1>
      <p class="brand-sub">Streamline expense reimbursement with intelligent multi-level approvals, real-time currency conversion, and OCR receipt scanning.</p>
      <div class="feat"><div class="feat-icon"><i class="bi bi-diagram-3"></i></div><div class="feat-text"><strong>Multi-Level Approvals</strong>Sequential workflows with conditional rules</div></div>
      <div class="feat"><div class="feat-icon"><i class="bi bi-currency-exchange"></i></div><div class="feat-text"><strong>Live Currency Conversion</strong>Auto-convert to company currency</div></div>
      <div class="feat"><div class="feat-icon"><i class="bi bi-camera"></i></div><div class="feat-text"><strong>OCR Receipt Scanning</strong>Auto-fill expense details from receipts</div></div>
      <div class="feat"><div class="feat-icon"><i class="bi bi-shield-check"></i></div><div class="feat-text"><strong>Role-Based Access</strong>Admin, Manager, Finance, Director, CFO</div></div>
    </div>
  </div>
  <div class="auth-form-panel">
    <div class="form-inner">
      <h2>Welcome back</h2>
      <p class="sub">Sign in to your account to continue</p>

      <?php if (!$dbReady): ?>
      <div class="setup-notice">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Database not set up yet.</strong><br>
        Run <a href="<?= APP_URL ?>/setup.php">setup.php</a> first, then return here to login.
      </div>
      <?php endif; ?>

      <?php if ($timeout): ?>
      <div class="alert alert-warning alert-dismissible mb-3" role="alert">
        <i class="bi bi-clock me-2"></i>Session expired due to inactivity.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-danger alert-dismissible mb-3" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>

      <form method="POST" novalidate id="lf">
        <?= csrfField() ?>
        <div class="mb-3">
          <label class="flabel">Email Address</label>
          <div class="iw">
            <i class="bi bi-envelope ii"></i>
            <input type="email" name="email" class="form-control" placeholder="you@company.com"
                   required autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   <?= !$dbReady ? 'disabled' : '' ?>>
          </div>
        </div>
        <div class="mb-3">
          <label class="flabel">Password</label>
          <div class="iw">
            <i class="bi bi-lock ii"></i>
            <input type="password" name="password" class="form-control" placeholder="••••••••"
                   required autocomplete="current-password" id="pi" <?= !$dbReady ? 'disabled' : '' ?>>
            <button type="button" class="tpwd" id="tp"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <button type="submit" class="btn-si mt-1" id="sb" <?= !$dbReady ? 'disabled' : '' ?>>
          <i class="bi bi-box-arrow-in-right"></i>Sign In
        </button>
      </form>

      <div class="divt">or</div>
      <div class="scta">New here? <a href="<?= APP_URL ?>/auth/signup.php">Create your company account</a></div>

      <div class="demo-box">
        <div class="demo-title"><i class="bi bi-info-circle"></i>Default Credentials</div>
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:.25rem;color:#334155;">
          <span>Admin</span>
          <span><code style="background:rgba(79,70,229,.1);color:#4f46e5;padding:.1em .4em;border-radius:4px;">admin@company.com</code> / <code style="background:rgba(79,70,229,.1);color:#4f46e5;padding:.1em .4em;border-radius:4px;">admin123</code></span>
        </div>
        <div style="font-size:.7rem;color:#94a3b8;margin-top:.4rem;"><i class="bi bi-exclamation-triangle me-1" style="color:#f59e0b;"></i>Change after first login.</div>
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('tp')?.addEventListener('click',function(){
  var i=document.getElementById('pi');
  var ic=this.querySelector('i');
  i.type=i.type==='password'?'text':'password';
  ic.className=i.type==='password'?'bi bi-eye':'bi bi-eye-slash';
});
document.getElementById('lf')?.addEventListener('submit',function(){
  var b=document.getElementById('sb');
  b.innerHTML='<span class="spinner-border spinner-border-sm me-2"></span>Signing in...';
  b.disabled=true;
});
</script>
</body>
</html>