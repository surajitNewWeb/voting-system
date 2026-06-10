<?php
// auth/forgot-password.php
require_once __DIR__ . '/../config/config.php';

$error = '';
$success = '';
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$temp_email = $_SESSION['reset_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Request password reset
    if ($action === 'request_reset') {
        $email = sanitizeInput($_POST['email'] ?? '');
        
        if (empty($email)) {
            $error = "Please enter your email address";
        } else {
            $database = new Database();
            $db = $database->getConnection();
            
            $query = "SELECT id, email, full_name FROM users WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
            
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store reset token
                $insertQuery = "INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, :expires)";
                $insertStmt = $db->prepare($insertQuery);
                $insertStmt->execute([
                    ':email' => $email,
                    ':token' => $token,
                    ':expires' => $expires
                ]);
                
                // Send reset email
                $reset_link = BASE_URL . "auth/reset-password.php?token=" . $token;
                $subject = "Password Reset Request - " . SITE_NAME;
                $body = "
                    <html>
                    <head><style>body{font-family:Arial}</style></head>
                    <body>
                        <h2>Password Reset Request</h2>
                        <p>Hello <strong>" . htmlspecialchars($user['full_name']) . "</strong>,</p>
                        <p>We received a request to reset your password. Click the link below to reset it:</p>
                        <p><a href='" . $reset_link . "' style='background:#4F46E5;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Reset Password</a></p>
                        <p>This link will expire in 1 hour.</p>
                        <p>If you didn't request this, please ignore this email.</p>
                    </body>
                    </html>
                ";
                
                if (sendEmail($email, $subject, $body)) {
                    $success = "Password reset link sent to your email!";
                    $step = 2;
                } else {
                    $error = "Failed to send reset email. Please try again.";
                }
            } else {
                $error = "No account found with this email address.";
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
    <title>Forgot Password - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .forgot-container {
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
        .btn-reset {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="forgot-container">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-key"></i> Forgot Password</h3>
                    <p class="mb-0">We'll send you a reset link</p>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                        <div class="text-center mt-3">
                            <a href="login.php" class="btn btn-primary">Back to Login</a>
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="request_reset">
                            
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" required 
                                       placeholder="Enter your registered email">
                            </div>
                            
                            <button type="submit" class="btn btn-reset btn-primary w-100">
                                <i class="fas fa-paper-plane"></i> Send Reset Link
                            </button>
                            
                            <hr>
                            <div class="text-center">
                                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>