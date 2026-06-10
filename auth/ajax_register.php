<?php
// auth/ajax_register.php - FAST AJAX HANDLER WITH WELCOME EMAIL
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Send OTP
    if ($action === 'send_otp') {
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = sanitizeInput($_POST['role'] ?? 'voter');
        $org_code = sanitizeInput($_POST['org_code'] ?? '');
        $organisation_name = sanitizeInput($_POST['organisation_name'] ?? '');
        
        $database = new Database();
        $db = $database->getConnection();
        
        // Check if email exists
        $checkStmt = $db->prepare("SELECT id FROM users WHERE email = :email");
        $checkStmt->execute([':email' => $email]);
        
        if ($checkStmt->fetch()) {
            $response = ['success' => false, 'message' => 'Email already registered'];
        } else {
            // For voter, validate organisation code
            if ($role === 'voter') {
                $orgStmt = $db->prepare("SELECT id, name FROM organisations WHERE org_id = :org_code OR slug = :org_code");
                $orgStmt->execute([':org_code' => $org_code]);
                $org = $orgStmt->fetch();
                
                if (!$org) {
                    $response = ['success' => false, 'message' => 'Invalid organisation code'];
                    echo json_encode($response);
                    exit;
                }
            }
            
            // Store temp data in session
            $_SESSION['temp_reg_data'] = [
                'full_name' => $full_name,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
                'org_code' => $org_code,
                'organisation_name' => $organisation_name
            ];
            $_SESSION['temp_reg_email'] = $email;
            
            // Generate and send OTP
            $otp = rand(100000, 999999);
            $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            
            // Store OTP in database
            $otpStmt = $db->prepare("INSERT INTO otp_verifications (email, otp, type, expires_at) VALUES (:email, :otp, 'email_verification', :expires)");
            $otpStmt->execute([
                ':email' => $email,
                ':otp' => $otp,
                ':expires' => $expires
            ]);
            
            // Send OTP email
            $subject = "Email Verification - " . SITE_NAME;
            $body = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        .container { padding: 20px; }
                        .otp-code { font-size: 32px; font-weight: bold; color: #4F46E5; padding: 10px; background: #F3F4F6; display: inline-block; letter-spacing: 5px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <h2>Email Verification</h2>
                        <p>Hello <strong>" . htmlspecialchars($full_name) . "</strong>,</p>
                        <p>Your OTP for email verification is:</p>
                        <div class='otp-code'>" . $otp . "</div>
                        <p>This OTP is valid for 10 minutes.</p>
                        <p>If you didn't request this, please ignore this email.</p>
                    </div>
                </body>
                </html>
            ";
            
            sendEmail($email, $subject, $body);
            
            $response = ['success' => true, 'message' => 'OTP sent successfully'];
        }
    }
    
    // Verify OTP
    elseif ($action === 'verify_otp') {
        $email = $_POST['email'] ?? '';
        $otp = sanitizeInput($_POST['otp'] ?? '');
        
        if (empty($email) || empty($otp)) {
            $response = ['success' => false, 'message' => 'Invalid request'];
        } else {
            $database = new Database();
            $db = $database->getConnection();
            
            // Verify OTP
            $verifyStmt = $db->prepare("SELECT * FROM otp_verifications WHERE email = :email AND otp = :otp AND type = 'email_verification' AND is_used = 0 AND expires_at > NOW()");
            $verifyStmt->execute([':email' => $email, ':otp' => $otp]);
            $otpData = $verifyStmt->fetch();
            
            if ($otpData) {
                // Mark OTP as used
                $updateStmt = $db->prepare("UPDATE otp_verifications SET is_used = 1 WHERE id = :id");
                $updateStmt->execute([':id' => $otpData['id']]);
                
                // Get data from session
                $data = $_SESSION['temp_reg_data'];
                
                try {
                    $db->beginTransaction();
                    
                    // Create user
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
                    
                    $org_id = null;
                    
                    // Create organisation for admin
                    if ($data['role'] === 'org_admin') {
                        $org_id_val = 'ORG_' . time() . '_' . rand(1000, 9999);
                        $slug = strtolower(preg_replace('/[^a-z0-9-]/', '-', $data['organisation_name']));
                        
                        $orgStmt = $db->prepare("INSERT INTO organisations (org_id, name, slug, admin_id, email, plan_type, status, created_at) 
                                                VALUES (:org_id, :name, :slug, :admin_id, :email, 'free', 'active', NOW())");
                        $orgStmt->execute([
                            ':org_id' => $org_id_val,
                            ':name' => $data['organisation_name'],
                            ':slug' => $slug,
                            ':admin_id' => $user_id,
                            ':email' => $data['email']
                        ]);
                        $org_id = $db->lastInsertId();
                    }
                    // Add to voters table
                    elseif ($data['role'] === 'voter') {
                        // Get organisation ID
                        $orgStmt = $db->prepare("SELECT id FROM organisations WHERE org_id = :org_code OR slug = :org_code LIMIT 1");
                        $orgStmt->execute([':org_code' => $data['org_code']]);
                        $org = $orgStmt->fetch();
                        $org_id = $org['id'];
                        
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
                    
                    // ========== SEND WELCOME EMAIL ==========
                    $org_name = $data['organisation_name'] ?? ($org_id ? "Your Organisation" : "Demo Organisation");
                    
                    $welcome_subject = "🎉 Welcome to " . SITE_NAME . "!";
                    $welcome_body = "
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <meta charset='UTF-8'>
                            <style>
                                body {
                                    font-family: 'Segoe UI', Arial, sans-serif;
                                    line-height: 1.6;
                                    color: #333;
                                }
                                .container {
                                    max-width: 600px;
                                    margin: 0 auto;
                                    padding: 20px;
                                }
                                .header {
                                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                                    color: white;
                                    padding: 30px;
                                    text-align: center;
                                    border-radius: 10px 10px 0 0;
                                }
                                .content {
                                    background: #f9f9f9;
                                    padding: 30px;
                                    border-radius: 0 0 10px 10px;
                                }
                                .btn {
                                    display: inline-block;
                                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                                    color: white;
                                    padding: 12px 30px;
                                    text-decoration: none;
                                    border-radius: 5px;
                                    margin-top: 20px;
                                }
                                .footer {
                                    margin-top: 20px;
                                    text-align: center;
                                    font-size: 12px;
                                    color: #999;
                                }
                                .role-badge {
                                    display: inline-block;
                                    background: #4F46E5;
                                    color: white;
                                    padding: 5px 15px;
                                    border-radius: 20px;
                                    font-size: 12px;
                                }
                            </style>
                        </head>
                        <body>
                            <div class='container'>
                                <div class='header'>
                                    <h2>Welcome to " . SITE_NAME . "!</h2>
                                </div>
                                <div class='content'>
                                    <h3>Hello <strong>" . htmlspecialchars($data['full_name']) . "</strong>! 👋</h3>
                                    
                                    <p>Thank you for joining " . SITE_NAME . ". Your account has been successfully created.</p>
                                    
                                    <div style='background: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                                        <p><strong>📧 Email:</strong> " . $data['email'] . "</p>
                                        <p><strong>👤 Role:</strong> <span class='role-badge'>" . ucfirst(str_replace('_', ' ', $data['role'])) . "</span></p>
                                        " . ($data['role'] === 'org_admin' ? "<p><strong>🏢 Organisation:</strong> " . htmlspecialchars($data['organisation_name']) . "</p>" : "") . "
                                        " . ($data['role'] === 'voter' ? "<p><strong>🏢 Organisation Code:</strong> " . htmlspecialchars($data['org_code']) . "</p>" : "") . "
                                    </div>
                                    
                                    <p>You can now login to your account and start using the voting system.</p>
                                    
                                    <div style='text-align: center;'>
                                        <a href='" . BASE_URL . "auth/login.php' class='btn'>🔐 Login to Your Account</a>
                                    </div>
                                    
                                    <hr style='margin: 20px 0;'>
                                    
                                    <h4>✨ What you can do next:</h4>
                                    <ul>
                                        " . ($data['role'] === 'org_admin' ? "
                                            <li>📊 Create and manage elections</li>
                                            <li>👥 Add voters to your organisation</li>
                                            <li>📈 View real-time voting analytics</li>
                                            <li>📧 Send notifications to voters</li>
                                        " : "
                                            <li>🗳️ Participate in active elections</li>
                                            <li>✅ Verify your identity with face recognition</li>
                                            <li>📱 Use QR code for quick access</li>
                                            <li>📊 View your voting history</li>
                                        ") . "
                                    </ul>
                                </div>
                                <div class='footer'>
                                    <p>&copy; " . date('Y') . " " . SITE_NAME . ". All rights reserved.</p>
                                    <p>This is an automated message, please do not reply.</p>
                                </div>
                            </div>
                        </body>
                        </html>
                    ";
                    
                    // Send welcome email
                    $email_sent = sendEmail($data['email'], $welcome_subject, $welcome_body);
                    
                    // Log email status for debugging
                    if ($email_sent) {
                        error_log("Welcome email sent to: " . $data['email']);
                    } else {
                        error_log("Failed to send welcome email to: " . $data['email']);
                    }
                    
                    // Add notification for user
                    addNotification($user_id, "Welcome to " . SITE_NAME . "! 🎉", 
                        "Your account has been created successfully. You can now login and start using the system.", 'success');
                    
                    // Clear session
                    unset($_SESSION['temp_reg_data']);
                    unset($_SESSION['temp_reg_email']);
                    
                    $response = ['success' => true, 'message' => 'Registration successful! Check your email for welcome message.'];
                } catch (Exception $e) {
                    $db->rollBack();
                    error_log("Registration error: " . $e->getMessage());
                    $response = ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
                }
            } else {
                $response = ['success' => false, 'message' => 'Invalid or expired OTP'];
            }
        }
    }
    
    // Resend OTP
    elseif ($action === 'resend_otp') {
        $email = $_POST['email'] ?? '';
        
        if (empty($email)) {
            $response = ['success' => false, 'message' => 'Invalid request'];
        } else {
            $database = new Database();
            $db = $database->getConnection();
            
            // Mark old OTPs as used
            $updateStmt = $db->prepare("UPDATE otp_verifications SET is_used = 1 WHERE email = :email AND type = 'email_verification' AND is_used = 0");
            $updateStmt->execute([':email' => $email]);
            
            // Generate new OTP
            $otp = rand(100000, 999999);
            $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            
            $insertStmt = $db->prepare("INSERT INTO otp_verifications (email, otp, type, expires_at) VALUES (:email, :otp, 'email_verification', :expires)");
            $insertStmt->execute([
                ':email' => $email,
                ':otp' => $otp,
                ':expires' => $expires
            ]);
            
            // Send OTP email
            $subject = "New OTP - " . SITE_NAME;
            $body = "
                <html>
                <body>
                    <h2>Your New OTP</h2>
                    <p style='font-size: 32px; font-weight: bold; color: #4F46E5;'>$otp</p>
                    <p>This OTP is valid for 10 minutes.</p>
                    <p>If you didn't request this, please ignore this email.</p>
                </body>
                </html>
            ";
            sendEmail($email, $subject, $body);
            
            $response = ['success' => true, 'message' => 'New OTP sent to your email'];
        }
    }
}

echo json_encode($response);
?>