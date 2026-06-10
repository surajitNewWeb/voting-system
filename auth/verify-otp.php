<?php
// auth/verify-otp.php
require_once '../config/config.php';

$error = '';
$success = '';

if (!isset($_SESSION['temp_email'])) {
    redirect('login.php');
}

$email = $_SESSION['temp_email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = sanitizeInput($_POST['otp'] ?? '');
    $action = $_POST['action'] ?? 'verify';
    
    if ($action === 'resend') {
        $otp = generateOTP($email, 'email_verification');
        if ($otp) {
            $user = getUserById($_SESSION['temp_user_id'] ?? 0);
            $name = $user['full_name'] ?? 'User';
            $emailBody = "<h2>Verification Code</h2><p>Dear $name,</p><p>Your new verification code is: <strong>$otp</strong></p><p>This code expires in 10 minutes.</p>";
            sendEmail($email, 'Verification Code - ' . SITE_NAME, $emailBody);
            $success = 'New verification code sent to your email.';
        } else {
            $error = 'Failed to resend verification code.';
        }
    } else {
        if (verifyOTP($email, $otp, 'email_verification')) {
            $db = (new Database())->getConnection();
            $updateQuery = "UPDATE users SET email_verified = 1, status = 'active' WHERE email = :email";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute([':email' => $email]);
            
            unset($_SESSION['temp_email']);
            unset($_SESSION['temp_user_id']);
            
            $success = 'Email verified successfully! Redirecting to login...';
            header('refresh:2;url=login.php');
        } else {
            $error = 'Invalid or expired verification code.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        .verify-card {
            background: white;
            border-radius: 30px;
            padding: 40px;
            max-width: 450px;
            width: 100%;
            text-align: center;
        }
        .otp-input {
            font-size: 32px;
            letter-spacing: 10px;
            text-align: center;
            font-weight: 600;
        }
        .btn-verify {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            color: white;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="verify-card">
        <i class="fas fa-envelope fa-3x" style="color: #667eea;"></i>
        <h2 class="mt-3">Verify Your Email</h2>
        <p class="text-muted">We've sent a verification code to<br><strong><?php echo htmlspecialchars($email); ?></strong></p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-4">
                <input type="text" name="otp" class="form-control otp-input" placeholder="000000" maxlength="6" autocomplete="off" required>
            </div>
            <button type="submit" class="btn btn-verify">Verify Email</button>
        </form>
        
        <div class="mt-3">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="resend">
                <button type="submit" class="btn btn-link">Resend Code</button>
            </form>
        </div>
    </div>
</body>
</html>