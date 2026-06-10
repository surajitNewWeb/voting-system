<?php
// auth/login.php - Premium Dark Theme Matching Dashboard
require_once __DIR__ . '/../config/config.php';

if (isLoggedIn()) {
    if (isSuperAdmin()) redirect('super_admin/dashboard.php');
    elseif (isOrgAdmin()) redirect('org_admin/dashboard.php');
    elseif (isVoter()) redirect('voter/dashboard.php');
}

$error = '';
$success = '';

if (isset($_SESSION['flash_message'])) {
    $success = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter email and password";
    } else {
        $database = new Database();
        $db       = $database->getConnection();

        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['email_verified'] == 0) {
                $error = "Please verify your email first";
            } elseif ($user['status'] !== 'active') {
                $error = "Your account is " . $user['status'];
            } else {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name']  = $user['full_name'];
                $_SESSION['role']       = $user['role'];

                $upd = $db->prepare("UPDATE users SET last_login = NOW(), last_ip = :ip WHERE id = :id");
                $upd->execute([':ip' => $_SERVER['REMOTE_ADDR'], ':id' => $user['id']]);

                // Audit log
                $log = $db->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address, user_agent) VALUES (:uid, 'login_success', 'user', :eid, :ip, :ua)");
                $log->execute([':uid' => $user['id'], ':eid' => $user['id'], ':ip' => $_SERVER['REMOTE_ADDR'], ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? '']);

                if ($user['role'] === 'super_admin')  redirect('super_admin/dashboard.php');
                elseif ($user['role'] === 'org_admin') redirect('org_admin/dashboard.php');
                else redirect('voter/dashboard.php');
            }
        } else {
            // Log failed attempt
            $log = $db->prepare("INSERT INTO audit_logs (action, new_data, ip_address, user_agent) VALUES ('login_failed', :data, :ip, :ua)");
            $log->execute([':data' => json_encode(['email' => $email, 'ip' => $_SERVER['REMOTE_ADDR']]), ':ip' => $_SERVER['REMOTE_ADDR'], ':ua' => $_SERVER['HTTP_USER_AGENT'] ?? '']);
            $error = "Invalid email or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — <?php echo SITE_NAME; ?></title>

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        /* ===== RESET & BASE ===== */
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            /* Brand colours — match dashboard */
            --navy:        #0f1535;
            --navy-light:  #1a2252;
            --navy-card:   #111c44;
            --purple:      #7551ff;
            --purple-2:    #422afb;
            --purple-glow: rgba(117, 81, 255, 0.35);
            --cyan:        #39b8ff;
            --text-white:  #ffffff;
            --text-muted:  #a0aec0;
            --text-dim:    #718096;
            --border:      rgba(255,255,255,0.10);
            --border-focus:rgba(117,81,255,0.70);
            --success:     #01b574;
            --danger:      #ee5d50;
            --input-bg:    rgba(255,255,255,0.05);
        }

        html, body {
            height: 100%;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--navy);
            color: var(--text-white);
            overflow-x: hidden;
        }

        /* ===== ANIMATED BACKGROUND ===== */
        .bg-wrap {
            position: fixed; inset: 0; z-index: 0;
            background: linear-gradient(135deg, #0f1535 0%, #1a1060 50%, #0f1535 100%);
            overflow: hidden;
        }
        .bg-wrap::before {
            content: '';
            position: absolute;
            width: 700px; height: 700px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(117,81,255,0.18) 0%, transparent 70%);
            top: -200px; left: -150px;
            animation: pulse1 8s ease-in-out infinite;
        }
        .bg-wrap::after {
            content: '';
            position: absolute;
            width: 600px; height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(57,184,255,0.12) 0%, transparent 70%);
            bottom: -150px; right: -100px;
            animation: pulse2 10s ease-in-out infinite;
        }
        .bg-dots {
            position: absolute; inset: 0;
            background-image: radial-gradient(rgba(255,255,255,0.06) 1px, transparent 1px);
            background-size: 30px 30px;
        }
        @keyframes pulse1 { 0%,100%{transform:scale(1) translate(0,0);} 50%{transform:scale(1.15) translate(30px,20px);} }
        @keyframes pulse2 { 0%,100%{transform:scale(1) translate(0,0);} 50%{transform:scale(1.1) translate(-20px,-30px);} }

        /* ===== PAGE LAYOUT ===== */
        .page {
            position: relative; z-index: 1;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        /* ===== LEFT PANEL — BRANDING ===== */
        .brand-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px 70px;
            position: relative;
        }
        .brand-badge {
            display: inline-flex; align-items: center; gap: 10px;
            background: rgba(117,81,255,0.15);
            border: 1px solid rgba(117,81,255,0.30);
            border-radius: 50px;
            padding: 8px 20px;
            font-size: 13px; font-weight: 600; color: #b794f4;
            width: fit-content; margin-bottom: 36px;
        }
        .brand-badge i { font-size: 14px; color: var(--purple); }
        .brand-logo {
            display: flex; align-items: center; gap: 14px;
            margin-bottom: 28px;
        }
        .logo-icon {
            width: 56px; height: 56px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--purple-2), var(--purple));
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: #fff;
            box-shadow: 0 8px 24px var(--purple-glow);
        }
        .logo-text h1 { font-size: 24px; font-weight: 800; color: #fff; line-height: 1.1; }
        .logo-text span { font-size: 13px; color: var(--text-muted); font-weight: 500; }
        .brand-headline {
            font-size: 46px; font-weight: 800; line-height: 1.15;
            color: #fff; margin-bottom: 20px;
        }
        .brand-headline .grad {
            background: linear-gradient(90deg, var(--purple), var(--cyan));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .brand-desc {
            font-size: 16px; color: var(--text-muted); line-height: 1.7;
            max-width: 420px; margin-bottom: 48px;
        }
        .feature-list { display: flex; flex-direction: column; gap: 16px; }
        .feature-item {
            display: flex; align-items: center; gap: 14px;
        }
        .feature-icon {
            width: 40px; height: 40px; border-radius: 12px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px;
        }
        .fi-purple { background: rgba(117,81,255,0.20); color: #b794f4; }
        .fi-cyan   { background: rgba(57,184,255,0.15); color: var(--cyan); }
        .fi-green  { background: rgba(1,181,116,0.15);  color: var(--success); }
        .feature-item p { font-size: 14px; color: var(--text-muted); line-height: 1.4; }
        .feature-item p strong { color: #fff; font-weight: 600; display: block; margin-bottom: 2px; }

        /* ===== RIGHT PANEL — FORM ===== */
        .form-panel {
            display: flex; align-items: center; justify-content: center;
            padding: 40px 60px;
        }
        .login-box {
            width: 100%; max-width: 440px;
        }

        /* top label */
        .form-top-label {
            text-align: center; margin-bottom: 36px;
        }
        .form-top-label .step-pill {
            display: inline-block;
            background: rgba(117,81,255,0.15);
            border: 1px solid rgba(117,81,255,0.30);
            border-radius: 50px; padding: 5px 16px;
            font-size: 11px; font-weight: 700; color: #b794f4;
            letter-spacing: 1.5px; text-transform: uppercase;
            margin-bottom: 14px;
        }
        .form-top-label h2 { font-size: 28px; font-weight: 800; color: #fff; margin-bottom: 8px; }
        .form-top-label p  { font-size: 14px; color: var(--text-muted); }

        /* card */
        .form-card {
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 36px 32px;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }

        /* alerts */
        .alert {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 13px 16px;
            border-radius: 12px;
            font-size: 13.5px; font-weight: 500;
            margin-bottom: 22px;
        }
        .alert i { font-size: 15px; margin-top: 1px; flex-shrink: 0; }
        .alert-danger  { background: rgba(238,93,80,0.12); border: 1px solid rgba(238,93,80,0.30); color: #fc8181; }
        .alert-success { background: rgba(1,181,116,0.12); border: 1px solid rgba(1,181,116,0.30); color: #68d391; }

        /* form fields */
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block; font-size: 13px; font-weight: 600;
            color: var(--text-muted); margin-bottom: 8px; letter-spacing: 0.3px;
        }
        .input-wrap { position: relative; }
        .input-wrap .icon-left {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: var(--text-dim); font-size: 14px; pointer-events: none;
            transition: color .2s;
        }
        .input-wrap input {
            width: 100%;
            padding: 13px 44px 13px 42px;
            background: var(--input-bg);
            border: 1.5px solid var(--border);
            border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px; font-weight: 500;
            color: var(--text-white);
            outline: none;
            transition: border-color .25s, background .25s, box-shadow .25s;
        }
        .input-wrap input::placeholder { color: var(--text-dim); font-weight: 400; }
        .input-wrap input:focus {
            border-color: var(--border-focus);
            background: rgba(117,81,255,0.08);
            box-shadow: 0 0 0 4px rgba(117,81,255,0.12);
        }
        .input-wrap input:focus + .icon-right { color: var(--purple); }
        .input-wrap input:focus ~ .icon-left { color: var(--purple); }
        .input-wrap:focus-within .icon-left { color: var(--purple); }

        .icon-right {
            position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
            color: var(--text-dim); font-size: 14px;
            cursor: pointer; transition: color .2s;
            background: none; border: none; padding: 4px;
        }
        .icon-right:hover { color: var(--text-muted); }

        /* options row */
        .form-options {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 24px;
        }
        .check-label {
            display: flex; align-items: center; gap: 9px;
            cursor: pointer; user-select: none;
        }
        .check-label input[type="checkbox"] { display: none; }
        .check-box {
            width: 18px; height: 18px; border-radius: 5px;
            border: 1.5px solid rgba(255,255,255,0.20);
            background: var(--input-bg);
            display: flex; align-items: center; justify-content: center;
            transition: all .2s; flex-shrink: 0;
        }
        .check-label input:checked ~ .check-box {
            background: var(--purple);
            border-color: var(--purple);
        }
        .check-box i { font-size: 10px; color: #fff; display: none; }
        .check-label input:checked ~ .check-box i { display: block; }
        .check-label span { font-size: 13px; color: var(--text-muted); font-weight: 500; }

        .forgot-link {
            font-size: 13px; color: #b794f4;
            text-decoration: none; font-weight: 600;
            transition: color .2s;
        }
        .forgot-link:hover { color: var(--purple); }

        /* submit btn */
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--purple-2), var(--purple));
            border: none; border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px; font-weight: 700; color: #fff;
            cursor: pointer; position: relative; overflow: hidden;
            transition: transform .2s, box-shadow .2s;
            display: flex; align-items: center; justify-content: center; gap: 9px;
            box-shadow: 0 8px 24px rgba(66,42,251,0.40);
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(66,42,251,0.55);
        }
        .btn-submit:active { transform: translateY(0); }
        .btn-submit .btn-shine {
            position: absolute; top: 0; left: -100%;
            width: 60%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transform: skewX(-20deg);
            animation: shine 3s infinite 1.5s;
        }
        @keyframes shine { 0%{left:-100%} 100%{left:200%} }

        /* divider */
        .divider {
            display: flex; align-items: center; gap: 12px;
            margin: 24px 0;
        }
        .divider::before, .divider::after {
            content: ''; flex: 1; height: 1px;
            background: var(--border);
        }
        .divider span { font-size: 12px; color: var(--text-dim); white-space: nowrap; }

        /* social btns */
        .social-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 24px; }
        .btn-social {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px;
            background: var(--input-bg);
            border: 1.5px solid var(--border);
            border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px; font-weight: 600; color: var(--text-muted);
            cursor: pointer; transition: all .2s; text-decoration: none;
        }
        .btn-social:hover { border-color: rgba(255,255,255,0.20); color: #fff; background: rgba(255,255,255,0.07); }
        .btn-social i { font-size: 15px; }
        .google-i { color: #ea4335; }
        .ms-i { color: #00a4ef; }

        /* bottom link */
        .register-prompt {
            text-align: center; margin-top: 24px;
            font-size: 13.5px; color: var(--text-muted);
        }
        .register-prompt a {
            color: #b794f4; font-weight: 700; text-decoration: none;
            transition: color .2s;
        }
        .register-prompt a:hover { color: var(--purple); }

        /* demo credentials */
        .demo-box {
            margin-top: 20px;
            padding: 14px 16px;
            background: rgba(57,184,255,0.06);
            border: 1px solid rgba(57,184,255,0.18);
            border-radius: 12px;
        }
        .demo-box p { font-size: 12px; color: var(--text-dim); margin-bottom: 6px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.6px; }
        .demo-cred {
            display: flex; align-items: center; justify-content: space-between;
            font-size: 12.5px; color: #9ae6fc; font-weight: 500;
            padding: 3px 0;
        }
        .demo-cred span { color: var(--text-dim); }

        /* page enter animation */
        .form-panel > .login-box {
            animation: slideUp .55s cubic-bezier(0.22,1,0.36,1) both;
        }
        .brand-panel > * {
            animation: slideUp .55s cubic-bezier(0.22,1,0.36,1) both;
        }
        @keyframes slideUp { from{opacity:0;transform:translateY(28px);} to{opacity:1;transform:translateY(0);} }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 900px) {
            .page { grid-template-columns: 1fr; }
            .brand-panel { display: none; }
            .form-panel { padding: 30px 24px; }
        }
    </style>
</head>
<body>

<div class="bg-wrap"><div class="bg-dots"></div></div>

<div class="page">

    <!-- ====== LEFT: BRAND PANEL ====== -->
    <div class="brand-panel">
        <div class="brand-badge">
            <i class="fas fa-shield-halved"></i>
            Enterprise Voting Platform
        </div>

        <div class="brand-logo">
            <div class="logo-icon"><i class="fas fa-vote-yea"></i></div>
            <div class="logo-text">
                <h1><?php echo SITE_NAME; ?></h1>
                <span>Secure · Transparent · Trusted</span>
            </div>
        </div>

        <h2 class="brand-headline">
            Democracy<br>Powered by<br><span class="grad">Technology</span>
        </h2>
        <p class="brand-desc">
            Run secure, transparent elections for organisations of every size. Real-time results, face verification, and enterprise-grade security — all in one platform.
        </p>

        <div class="feature-list">
            <div class="feature-item">
                <div class="feature-icon fi-purple"><i class="fas fa-fingerprint"></i></div>
                <p><strong>Face Authentication</strong>One person, one vote — verified by AI-powered biometrics</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon fi-cyan"><i class="fas fa-chart-line"></i></div>
                <p><strong>Real-Time Analytics</strong>Live vote counting, charts, and exportable reports</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon fi-green"><i class="fas fa-lock"></i></div>
                <p><strong>Bank-Grade Security</strong>End-to-end encryption, audit logs, and CSRF protection</p>
            </div>
        </div>
    </div>

    <!-- ====== RIGHT: FORM PANEL ====== -->
    <div class="form-panel">
        <div class="login-box">

            <div class="form-top-label">
                <div class="step-pill">Secure Login</div>
                <h2>Welcome Back 👋</h2>
                <p>Sign in to your <?php echo SITE_NAME; ?> account</p>
            </div>

            <div class="form-card">

                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <?php endif; ?>

                <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-circle-check"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm" autocomplete="off">

                    <div class="form-group">
                        <label>Email Address</label>
                        <div class="input-wrap">
                            <i class="fas fa-envelope icon-left"></i>
                            <input
                                type="email" name="email"
                                placeholder="you@example.com"
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                required autocomplete="email">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock icon-left"></i>
                            <input
                                type="password" name="password" id="pwdField"
                                placeholder="Enter your password"
                                required autocomplete="current-password">
                            <button type="button" class="icon-right" id="togglePwd" aria-label="Toggle password">
                                <i class="fas fa-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="check-label">
                            <input type="checkbox" name="remember_me">
                            <div class="check-box"><i class="fas fa-check"></i></div>
                            <span>Remember me</span>
                        </label>
                        <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
                    </div>

                    <button type="submit" class="btn-submit">
                        <div class="btn-shine"></div>
                        <i class="fas fa-arrow-right-to-bracket"></i>
                        Sign In
                    </button>
                </form>

                <div class="divider"><span>or continue with</span></div>

                <div class="social-row">
                    <a href="#" class="btn-social">
                        <i class="fab fa-google google-i"></i> Google
                    </a>
                    <a href="#" class="btn-social">
                        <i class="fab fa-microsoft ms-i"></i> Microsoft
                    </a>
                </div>

                <!-- Demo credentials hint -->
                <div class="demo-box">
                    <p>Demo Credentials</p>
                    <div class="demo-cred"><span>Super Admin:</span> admin@votingsystem.com / password</div>
                    <div class="demo-cred"><span>Password:</span> password</div>
                </div>

            </div><!-- /form-card -->

            <p class="register-prompt">
                Don't have an account? <a href="register.php">Create Account →</a>
            </p>

        </div><!-- /login-box -->
    </div><!-- /form-panel -->

</div><!-- /page -->

<script>
    // Password visibility toggle
    const togglePwd = document.getElementById('togglePwd');
    const pwdField  = document.getElementById('pwdField');
    const eyeIcon   = document.getElementById('eyeIcon');

    togglePwd.addEventListener('click', () => {
        const isText = pwdField.type === 'text';
        pwdField.type = isText ? 'password' : 'text';
        eyeIcon.className = isText ? 'fas fa-eye' : 'fas fa-eye-slash';
    });

    // Checkbox visual
    document.querySelectorAll('.check-label').forEach(label => {
        const inp = label.querySelector('input[type="checkbox"]');
        inp.addEventListener('change', () => label.querySelector('.check-box').style.background = inp.checked ? '' : '');
    });

    // Submit loading state
    document.getElementById('loginForm').addEventListener('submit', function () {
        const btn = this.querySelector('.btn-submit');
        btn.innerHTML = '<div class="btn-shine"></div><i class="fas fa-spinner fa-spin"></i> Signing In…';
        btn.disabled = true;
    });
</script>
</body>
</html>