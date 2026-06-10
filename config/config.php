<?php
// config/config.php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Error Reporting (conditional for production)
if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Create logs directory if not exists
if (!file_exists(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0755, true);
}

// ==================== DATABASE CONFIGURATION ====================
define('DB_HOST', 'localhost');
define('DB_NAME', 'voting_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// ==================== APPLICATION CONFIGURATION ====================
define('BASE_URL', 'http://localhost/voting-system/');
define('SITE_NAME', 'Enterprise Voting Management System');
define('SITE_EMAIL', 'noreply@votingsystem.com');
define('ENVIRONMENT', 'development');

// ==================== SECURITY KEYS ====================
define('SECRET_KEY', 'your-secret-key-here-change-this-to-random-string-2024');
define('JWT_SECRET', 'your-jwt-secret-key-here-change-this-to-random-string');
define('CSRF_KEY', 'csrf_token');

// ==================== UPLOAD PATHS ====================
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('PHOTO_PATH', UPLOAD_PATH . 'photos/');
define('QR_PATH', UPLOAD_PATH . 'qrcodes/');

// Create upload directories
$directories = [UPLOAD_PATH, PHOTO_PATH, QR_PATH, UPLOAD_PATH . 'temp/'];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// ==================== EMAIL CONFIGURATION ====================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'surajitsamantakultha@gmail.com');      // UPDATE THIS
define('SMTP_PASS', 'hmur puaa rcwb eahr');          // UPDATE THIS
define('SMTP_ENCRYPTION', 'tls');

// ==================== FACE RECOGNITION API ====================
define('FACE_API_URL', 'http://localhost:5000');

// ==================== PAYMENT GATEWAY ====================
define('STRIPE_PUBLIC_KEY', 'pk_test_...');
define('STRIPE_SECRET_KEY', 'sk_test_...');

// ==================== RATE LIMITING ====================
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900);

// ==================== PAGINATION ====================
define('ITEMS_PER_PAGE', 20);

// ==================== FILE UPLOAD LIMITS ====================
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', 'jpg,jpeg,png,gif,pdf');

// ==================== LOAD DEPENDENCIES ====================
require_once __DIR__ . '/database.php';

// Load Composer autoloader if exists
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

require_once __DIR__ . '/functions.php';
?>