<?php
// auth/reset-password.php
require_once __DIR__ . '/../config/config.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$valid_token = false;
$email = '';

if (empty($token)) {
    redirect('forgot-password.php');
}

// Validate token
$database = new Database();
$db = $database->getConnection();

$query = "SELECT * FROM password_resets WHERE token = :token AND is_used = 0 AND expires_at > NOW()";
$stmt = $db->prepare($query);
$stmt->execute([':token' => $token]);
$reset_data = $stmt->fetch();

if ($reset_data) {
    $valid_token = true;
    $email = $reset_data['email'];
} else {
    $error = "Invalid or expired reset link. Please request a new one.";
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password)) {
        $error = "Please enter a new password";
    } elseif (!validatePassword($password)) {
        $error = "Password must be at least 8 characters with uppercase, lowercase and number";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Update password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $updateQuery = "UPDATE users SET password = :password WHERE email = :email";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([
            ':password' => $hashed_password,
            ':email' => $email
        ]);
        
        // Mark token as used
        $updateTokenQuery = "UPDATE password_resets SET is_used = 1 WHERE token = :token";
        $updateTokenStmt = $db->prepare($updateTokenQuery);
        $updateTokenStmt->execute([':token' => $token]);
        
        $success = "Password reset successful! You can now login with your new password.";
        
        // Send confirmation email
        $subject = "Password Changed Successfully - " . SITE_NAME;
        $body = "<h2>Password Changed</h2><p>Your password has been successfully changed. If you didn't do this, please contact support immediately.</p>";
        sendEmail($email, $subject, $body);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .reset-container {
            max-width: 450px;
            margin: 80px auto;
            animation: fadeIn 0.5s ease;
        }
        .card {
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            border: none;
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="reset-container">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-lock-open"></i> Reset Password</h3>
                    <p class="mb-0">Create a new password</p>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                        <div class="text-center mt-3">
                            <a href="login.php" class="btn btn-primary">Login Now</a>
                        </div>
                    <?php elseif ($valid_token): ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="password" required 
                                       placeholder="Enter new password">
                                <small class="text-muted">Minimum 8 characters with uppercase, lowercase and number</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" name="confirm_password" required 
                                       placeholder="Confirm new password">
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Reset Password
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                        <div class="text-center">
                            <a href="forgot-password.php" class="btn btn-primary">Request New Reset Link</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>