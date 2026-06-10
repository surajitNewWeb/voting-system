<?php
// config/functions.php - ALL FUNCTIONS HERE ONLY

function db() {
    return Database::getInstance();
}
// Session management
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
}

function isOrgAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'org_admin';
}

function isVoter() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'voter';
}

function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

function redirectBack() {
    if (isset($_SERVER['HTTP_REFERER'])) {
        header("Location: " . $_SERVER['HTTP_REFERER']);
    } else {
        redirect('dashboard.php');
    }
    exit();
}

function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_KEY])) {
        $_SESSION[CSRF_KEY] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_KEY];
}

function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_KEY]) && hash_equals($_SESSION[CSRF_KEY], $token);
}

function sanitizeInput($data) {
    if ($data === null) return null;
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function generateUniqueId($prefix = '') {
    return $prefix . uniqid() . '_' . bin2hex(random_bytes(8));
}

function logActivity($user_id, $action, $entity_type = null, $entity_id = null, $old_data = null, $new_data = null) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return false;
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $query = "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_data, new_data, ip_address, user_agent) 
                  VALUES (:user_id, :action, :entity_type, :entity_id, :old_data, :new_data, :ip_address, :user_agent)";
        
        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':entity_type' => $entity_type,
            ':entity_id' => $entity_id,
            ':old_data' => $old_data ? json_encode($old_data) : null,
            ':new_data' => $new_data ? json_encode($new_data) : null,
            ':ip_address' => $ip,
            ':user_agent' => $user_agent
        ]);
        return $result;
    } catch (Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
        return false;
    }
}

function sendEmail($to, $subject, $body, $isHTML = true) {
    try {
        $autoloadPath = __DIR__ . '/../vendor/autoload.php';
        if (!file_exists($autoloadPath)) {
            error_log("PHPMailer not installed. Run: composer require phpmailer/phpmailer");
            $headers = $isHTML ? "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\n" : "";
            $headers .= "From: " . SITE_EMAIL . "\r\n";
            return mail($to, $subject, $body, $headers);
        }
        
        require_once $autoloadPath;
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = SMTP_PORT;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->setFrom(SITE_EMAIL, SITE_NAME);
        $mail->addAddress($to);
        
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        if (!$isHTML) {
            $mail->AltBody = strip_tags($body);
        }
        
        return $mail->send();
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}

function generateQRCode($data, $filename) {
    try {
        $path = QR_PATH;
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }
        
        $filePath = $path . $filename . '.png';
        
        $autoloadPath = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($autoloadPath)) {
            require_once $autoloadPath;
            if (class_exists('\chillerlan\QRCode\QRCode')) {
                $options = new \chillerlan\QRCode\QROptions([
                    'version' => 5,
                    'output' => \chillerlan\QRCode\Output\QRImage::class,
                    'eccLevel' => \chillerlan\QRCode\QRCode::ECC_L,
                    'scale' => 10,
                    'imageBase64' => false,
                ]);
                
                $qrcode = new \chillerlan\QRCode\QRCode($options);
                $qrcode->render($data, $filePath);
                return 'assets/uploads/qrcodes/' . $filename . '.png';
            }
        }
        
        if (function_exists('imagecreate')) {
            $size = 200;
            $img = imagecreate($size, $size);
            $white = imagecolorallocate($img, 255, 255, 255);
            $black = imagecolorallocate($img, 0, 0, 0);
            imagefill($img, 0, 0, $white);
            imagerectangle($img, 5, 5, $size-5, $size-5, $black);
            
            imagefilledrectangle($img, 10, 10, 40, 40, $black);
            imagefilledrectangle($img, 15, 15, 35, 35, $white);
            imagefilledrectangle($img, $size-40, 10, $size-10, 40, $black);
            imagefilledrectangle($img, $size-35, 15, $size-15, 35, $white);
            imagefilledrectangle($img, 10, $size-40, 40, $size-10, $black);
            imagefilledrectangle($img, 15, $size-35, 35, $size-15, $white);
            
            $shortData = strlen($data) > 30 ? substr($data, 0, 27) . '...' : $data;
            imagestring($img, 3, 50, $size/2 - 10, "Voter QR", $black);
            imagestring($img, 2, 30, $size/2 + 10, $shortData, $black);
            
            imagepng($img, $filePath);
            imagedestroy($img);
            return 'assets/uploads/qrcodes/' . $filename . '.png';
        }
        
        return '';
    } catch (Exception $e) {
        error_log("QR Code generation failed: " . $e->getMessage());
        return '';
    }
}

function validatePassword($password) {
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    return true;
}

function generateOTP($email, $type = 'email_verification') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return false;
        
        $otp = rand(100000, 999999);
        $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        $updateQuery = "UPDATE otp_verifications SET is_used = 1 WHERE email = :email AND type = :type AND is_used = 0";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([':email' => $email, ':type' => $type]);
        
        $query = "INSERT INTO otp_verifications (email, otp, type, expires_at) VALUES (:email, :otp, :type, :expires)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':email' => $email,
            ':otp' => $otp,
            ':type' => $type,
            ':expires' => $expires
        ]);
        
        return $otp;
    } catch (Exception $e) {
        error_log("OTP generation failed: " . $e->getMessage());
        return false;
    }
}

function verifyOTP($email, $otp, $type = 'email_verification') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return false;
        
        $query = "SELECT * FROM otp_verifications 
                  WHERE email = :email AND otp = :otp AND type = :type 
                  AND is_used = 0 AND expires_at > NOW()";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':email' => $email,
            ':otp' => $otp,
            ':type' => $type
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $updateQuery = "UPDATE otp_verifications SET is_used = 1 WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute([':id' => $result['id']]);
            return true;
        }
        return false;
    } catch (Exception $e) {
        error_log("OTP verification failed: " . $e->getMessage());
        return false;
    }
}

function getUserById($user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return null;
        
        $query = "SELECT * FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([':id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }
}

function getVoterByUserId($user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return null;
        
        $query = "SELECT v.*, o.name as organisation_name 
                  FROM voters v 
                  JOIN organisations o ON v.organisation_id = o.id 
                  WHERE v.user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }
}

function checkRateLimit($ip, $action = 'login') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return true;
        
        $query = "SELECT COUNT(*) as attempts FROM audit_logs 
                  WHERE action = :action AND ip_address = :ip 
                  AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)";
        $stmt = $db->prepare($query);
        $stmt->execute([':action' => $action . '_failed', ':ip' => $ip]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['attempts'] < MAX_LOGIN_ATTEMPTS;
    } catch (Exception $e) {
        return true;
    }
}

function getOrganizationByAdminId($admin_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return null;
        
        $query = "SELECT * FROM organisations WHERE admin_id = :admin_id";
        $stmt = $db->prepare($query);
        $stmt->execute([':admin_id' => $admin_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }
}

function getNotificationCount($user_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return 0;
        
        $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND is_read = 0";
        $stmt = $db->prepare($query);
        $stmt->execute([':user_id' => $user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

function addNotification($user_id, $title, $message, $type = 'info') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        if (!$db) return false;
        
        $query = "INSERT INTO notifications (user_id, title, message, type) VALUES (:user_id, :title, :message, :type)";
        $stmt = $db->prepare($query);
        return $stmt->execute([
            ':user_id' => $user_id,
            ':title' => $title,
            ':message' => $message,
            ':type' => $type
        ]);
    } catch (Exception $e) {
        return false;
    }
}

function formatDate($date, $format = 'd M Y') {
    if (!$date) return 'N/A';
    return date($format, strtotime($date));
}

function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return $diff . ' seconds ago';
    if ($diff < 3600) return floor($diff/60) . ' minutes ago';
    if ($diff < 86400) return floor($diff/3600) . ' hours ago';
    if ($diff < 2592000) return floor($diff/86400) . ' days ago';
    return date('M d, Y', $timestamp);
}

function debug($data, $die = false) {
    echo '<pre style="background: #f0f0f0; padding: 15px; border-radius: 5px; margin: 10px; font-size: 12px;">';
    print_r($data);
    echo '</pre>';
    if ($die) die();
}

function setFlash($key, $message, $type = 'success') {
    $_SESSION['flash'][$key] = [
        'message' => $message,
        'type' => $type
    ];
}

function getFlash($key) {
    if (isset($_SESSION['flash'][$key])) {
        $flash = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $flash;
    }
    return null;
}

function displayFlash($key) {
    $flash = getFlash($key);
    if ($flash) {
        echo '<div class="alert alert-' . $flash['type'] . ' alert-dismissible fade show" role="alert">
                ' . $flash['message'] . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>';
    }
}
?>