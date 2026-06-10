<?php
// auth/logout.php
session_start();

// Log logout activity
if (isset($_SESSION['user_id'])) {
    require_once '../config/config.php';
    $db = (new Database())->getConnection();
    
    $query = "INSERT INTO audit_logs (user_id, action, ip_address) VALUES (:user_id, 'logout', :ip)";
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':ip' => $_SERVER['REMOTE_ADDR'] ?? ''
    ]);
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php');
exit();
?>