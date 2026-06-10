<?php
// auth/register.php - Matching Dashboard Style
require_once __DIR__ . '/../config/config.php';

if (isLoggedIn()) {
    if (isSuperAdmin()) redirect('super_admin/dashboard.php');
    elseif (isOrgAdmin()) redirect('org_admin/dashboard.php');
    elseif (isVoter()) redirect('voter/dashboard.php');
}

$error = '';
$success = '';
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'send_otp') {
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $role = sanitizeInput($_POST['role'] ?? 'voter');
        $org_code = sanitizeInput($_POST['org_code'] ?? '');
        
        if (empty($full_name) || empty($email) || empty($password)) {
            $error = "All fields are required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match";
        } else {
            $database = new Database();
            $db = $database->getConnection();
            
            $checkStmt = $db->prepare("SELECT id FROM users WHERE email = :email");
            $checkStmt->execute([':email' => $email]);
            
            if ($checkStmt->fetch()) {
                $error = "Email already registered";
            } else {
                $_SESSION['temp_reg_data'] = [
                    'full_name' => $full_name,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => $role,
                    'org_code' => $org_code
                ];
                $_SESSION['temp_reg_email'] = $email;
                
                $otp = rand(100000, 999999);
                $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                
                $otpStmt = $db->prepare("INSERT INTO otp_verifications (email, otp, type, expires_at) VALUES (:email, :otp, 'email_verification', :expires)");
                $otpStmt->execute([':email' => $email, ':otp' => $otp, ':expires' => $expires]);
                
                $subject = "Verify Your Email - " . SITE_NAME;
                $body = "<h2>Email Verification</h2><p>Your OTP is: <strong>$otp</strong></p><p>Valid for 10 minutes.</p>";
                sendEmail($email, $subject, $body);
                
                $success = "OTP sent to your email!";
                $step = 2;
            }
        }
    }
    
    elseif ($action === 'verify_otp') {
        $otp = sanitizeInput($_POST['otp'] ?? '');
        $email = $_SESSION['temp_reg_email'] ?? '';
        
        if (verifyOTP($email, $otp, 'email_verification')) {
            $data = $_SESSION['temp_reg_data'];
            $database = new Database();
            $db = $database->getConnection();
            
            try {
                $db->beginTransaction();
                
                $unique_id = 'USER_' . time() . '_' . rand(1000, 9999);
                $userStmt = $db->prepare("INSERT INTO users (user_id, email, password, full_name, role, status, email_verified, created_at) 
                                        VALUES (:user_id, :email, :password, :full_name, :role, 'active', 1, NOW())");
                $userStmt->execute([
                    ':user_id' => $unique_id,
                    ':email' => $data['email'],
                    ':password' => $data['password'],
                    ':full_name' => $data['full_name'],
                    ':role' => $data['role']
                ]);
                $user_id = $db->lastInsertId();
                
                if ($data['role'] === 'voter') {
                    $orgStmt = $db->prepare("SELECT id FROM organisations WHERE org_id = :org_code OR slug = :org_code LIMIT 1");
                    $orgStmt->execute([':org_code' => $data['org_code']]);
                    $org = $orgStmt->fetch();
                    $org_id = $org['id'] ?? 1;
                    
                    $voter_id = 'VOTER_' . time() . '_' . rand(1000, 9999);
                    $voterStmt = $db->prepare("INSERT INTO voters (voter_id, organisation_id, user_id, full_name, email, is_active, created_at) 
                                              VALUES (:voter_id, :org_id, :user_id, :name, :email, 1, NOW())");
                    $voterStmt->execute([
                        ':voter_id' => $voter_id,
                        ':org_id' => $org_id,
                        ':user_id' => $user_id,
                        ':name' => $data['full_name'],
                        ':email' => $data['email']
                    ]);
                }
                
                $db->commit();
                
                unset($_SESSION['temp_reg_data']);
                unset($_SESSION['temp_reg_email']);
                
                $_SESSION['flash_message'] = "Registration successful! Please login.";
                redirect('auth/login.php');
                
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Registration failed";
            }
        } else {
            $error = "Invalid OTP";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo SITE_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-container {
            width: 100%;
            max-width: 520px;
        }

        .register-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px;
            text-align: center;
            color: white;
        }

        .register-header h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .register-header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .register-body {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-group label i {
            margin-right: 8px;
            color: #667eea;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
            outline: none;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .register-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-top: 10px;
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .login-link {
            text-align: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #e5e7eb;
        }

        .login-link p {
            font-size: 14px;
            color: #6b7280;
        }

        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }

        .alert-success {
            background: #d1fae5;
            color: #059669;
            border-left: 4px solid #059669;
        }

        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            position: relative;
            z-index: 1;
        }

        .step.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .step.completed {
            background: #10b981;
            color: white;
        }

        .step-line {
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e5e7eb;
            z-index: 0;
        }

        .step-label {
            font-size: 12px;
            margin-top: 8px;
            text-align: center;
            color: #6b7280;
        }

        .step.active + .step-label {
            color: #667eea;
            font-weight: 500;
        }

        .otp-input {
            text-align: center;
            font-size: 32px;
            letter-spacing: 10px;
            font-weight: bold;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .register-card {
            animation: fadeIn 0.5s ease;
        }

        .resend-btn {
            background: none;
            border: none;
            color: #667eea;
            font-weight: 600;
            cursor: pointer;
            margin-top: 15px;
        }

        .resend-btn:disabled {
            color: #9ca3af;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h2>Create Account 🚀</h2>
                <p>Join the future of voting</p>
            </div>
            <div class="register-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($step == 1): ?>
                <!-- Step 1: Registration Form -->
                <div class="step-indicator">
                    <div class="step-line"></div>
                    <div class="step active">1</div>
                    <div class="step">2</div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 30px;">
                    <div class="step-label">Account Details</div>
                    <div class="step-label">Verify Email</div>
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="send_otp">
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="full_name" placeholder="Enter your full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" placeholder="you@example.com" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" placeholder="Min 6 characters" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Confirm Password</label>
                        <input type="password" name="confirm_password" placeholder="Confirm your password" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user-tag"></i> Register As</label>
                        <select name="role" id="role">
                            <option value="voter">Voter</option>
                            <option value="org_admin">Organisation Admin</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="orgCodeDiv">
                        <label><i class="fas fa-qrcode"></i> Organisation Code</label>
                        <input type="text" name="org_code" placeholder="Enter organisation code">
                        <small style="color: #6b7280; font-size: 12px;">For testing use: DEMO123</small>
                    </div>
                    
                    <div class="form-group" id="orgNameDiv" style="display: none;">
                        <label><i class="fas fa-building"></i> Organisation Name</label>
                        <input type="text" name="organisation_name" placeholder="Enter organisation name">
                    </div>
                    
                    <button type="submit" class="register-btn">
                        <i class="fas fa-paper-plane"></i> Register & Send OTP
                    </button>
                </form>
                
                <?php else: ?>
                <!-- Step 2: OTP Verification -->
                <div class="step-indicator">
                    <div class="step-line"></div>
                    <div class="step completed">✓</div>
                    <div class="step active">2</div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 30px;">
                    <div class="step-label">Account Details</div>
                    <div class="step-label">Verify Email</div>
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="verify_otp">
                    
                    <div class="text-center" style="margin-bottom: 30px;">
                        <i class="fas fa-envelope-open-text" style="font-size: 60px; color: #667eea;"></i>
                        <h4 style="margin-top: 15px;">Verify Your Email</h4>
                        <p style="color: #6b7280; font-size: 14px;">Enter the 6-digit code sent to your email</p>
                    </div>
                    
                    <div class="form-group">
                        <input type="text" name="otp" class="otp-input" maxlength="6" placeholder="------" required>
                    </div>
                    
                    <button type="submit" class="register-btn">
                        <i class="fas fa-check-circle"></i> Verify & Complete
                    </button>
                    
                    <div style="text-align: center; margin-top: 20px;">
                        <button type="button" class="resend-btn" id="resendBtn">
                            <i class="fas fa-redo"></i> Resend OTP
                        </button>
                    </div>
                </form>
                
                <form method="POST" id="resendForm" style="display: none;">
                    <input type="hidden" name="action" value="resend_otp">
                </form>
                <?php endif; ?>
                
                <div class="login-link">
                    <p>Already have an account? <a href="login.php">Sign In</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.getElementById('role')?.addEventListener('change', function() {
            const orgCodeDiv = document.getElementById('orgCodeDiv');
            const orgNameDiv = document.getElementById('orgNameDiv');
            
            if (this.value === 'org_admin') {
                orgCodeDiv.style.display = 'none';
                orgNameDiv.style.display = 'block';
            } else {
                orgCodeDiv.style.display = 'block';
                orgNameDiv.style.display = 'none';
            }
        });
        
        document.getElementById('resendBtn')?.addEventListener('click', function() {
            document.getElementById('resendForm').submit();
        });
        
        // Auto-disable resend button for 60 seconds
        <?php if ($step == 2): ?>
        let timeLeft = 60;
        const resendBtn = document.getElementById('resendBtn');
        const timer = setInterval(function() {
            if (timeLeft <= 0) {
                resendBtn.disabled = false;
                resendBtn.innerHTML = '<i class="fas fa-redo"></i> Resend OTP';
                clearInterval(timer);
            } else {
                resendBtn.disabled = true;
                resendBtn.innerHTML = `<i class="fas fa-clock"></i> Resend OTP (${timeLeft}s)`;
                timeLeft--;
            }
        }, 1000);
        <?php endif; ?>
    </script>
</body>
</html>