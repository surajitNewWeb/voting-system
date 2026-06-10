<?php
// auth/two-factor.php
require_once '../config/config.php';

if (!isset($_SESSION['temp_user_id'])) {
    redirect('login.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = sanitizeInput($_POST['code'] ?? '');
    
    $db = (new Database())->getConnection();
    
    $query = "SELECT * FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $_SESSION['temp_user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        require_once '../vendor/autoload.php';
        $ga = new PHPGangsta_GoogleAuthenticator();
        
        if ($ga->verifyCode($user['two_factor_secret'], $code, 2)) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            
            unset($_SESSION['temp_user_id']);
            
            // Redirect based on role
            switch($user['role']) {
                case 'super_admin':
                    redirect('super_admin/dashboard.php');
                    break;
                case 'org_admin':
                    redirect('org_admin/dashboard.php');
                    break;
                default:
                    redirect('voter/dashboard.php');
            }
        } else {
            $error = 'Invalid 2FA code.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication - <?php echo SITE_NAME; ?></title>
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
        .twofactor-card {
            background: white;
            border-radius: 30px;
            padding: 40px;
            max-width: 450px;
            width: 100%;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
            text-align: center;
        }
        .code-input {
            font-size: 24px;
            letter-spacing: 5px;
            text-align: center;
            font-weight: 600;
        }
        .btn-verify {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 15px;
            padding: 12px;
            font-weight: 600;
            color: white;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="twofactor-card">
        <i class="fas fa-shield-alt fa-3x" style="color: #667eea;"></i>
        <h2 class="mt-3">Two-Factor Authentication</h2>
        <p class="text-muted">Enter the 6-digit code from your authenticator app</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-4">
                <input type="text" name="code" class="form-control code-input" placeholder="000000" maxlength="6" autocomplete="off" required>
            </div>
            <button type="submit" class="btn btn-verify">Verify & Login</button>
        </form>
    </div>
</body>
</html>