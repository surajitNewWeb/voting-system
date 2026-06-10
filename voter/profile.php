<?php
// voter/profile.php
require_once '../config/config.php';

if (!isLoggedIn() || !isVoter()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Get voter details
$query = "SELECT v.*, o.name as organisation_name 
          FROM voters v 
          JOIN organisations o ON v.organisation_id = o.id 
          WHERE v.user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$voter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$voter) {
    redirect('auth/logout.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitizeInput($_POST['full_name']);
    $phone = sanitizeInput($_POST['phone']);
    
    $updateQuery = "UPDATE voters SET full_name = :full_name, phone = :phone WHERE id = :id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->execute([
        ':full_name' => $full_name,
        ':phone' => $phone,
        ':id' => $voter['id']
    ]);
    
    // Also update users table
    $userQuery = "UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id";
    $userStmt = $db->prepare($userQuery);
    $userStmt->execute([
        ':full_name' => $full_name,
        ':phone' => $phone,
        ':id' => $_SESSION['user_id']
    ]);
    
    $_SESSION['user_name'] = $full_name;
    $success = 'Profile updated successfully!';
    $voter['full_name'] = $full_name;
    $voter['phone'] = $phone;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Voter Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <div class="logo-icon">V</div>
                <div class="logo-text">VoteSaaS</div>
            </div>
        </div>
        <div class="sidebar-nav">
            <div class="nav-section">
                <div class="nav-section-title">Main</div>
                <a href="dashboard.php" class="sidebar-link">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="profile.php" class="sidebar-link active">
                    <i class="fas fa-user"></i>
                    <span>My Profile</span>
                </a>
                <a href="elections.php" class="sidebar-link">
                    <i class="fas fa-vote-yea"></i>
                    <span>Active Elections</span>
                </a>
                <a href="history.php" class="sidebar-link">
                    <i class="fas fa-history"></i>
                    <span>Vote History</span>
                </a>
            </div>
            <div class="nav-section">
                <div class="nav-section-title">Account</div>
                <a href="../auth/logout.php" class="sidebar-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
    
    <div class="main-content">
        <div class="navbar">
            <div class="navbar-left">
                <button class="menu-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">My Profile</h1>
            </div>
            <div class="navbar-right">
                <button class="theme-toggle" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </div>
        
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <div class="user-avatar mx-auto mb-3" style="width: 100px; height: 100px; font-size: 40px; line-height: 100px;">
                                <?php echo strtoupper(substr($voter['full_name'], 0, 2)); ?>
                            </div>
                            <h4><?php echo htmlspecialchars($voter['full_name']); ?></h4>
                            <p class="text-muted">
                                <i class="fas fa-id-card"></i> <?php echo htmlspecialchars($voter['voter_id']); ?>
                            </p>
                            <hr>
                            <div class="text-start">
                                <p><strong><i class="fas fa-building"></i> Organisation:</strong> <?php echo htmlspecialchars($voter['organisation_name']); ?></p>
                                <p><strong><i class="fas fa-envelope"></i> Email:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
                                <p><strong><i class="fas fa-phone"></i> Phone:</strong> <?php echo htmlspecialchars($voter['phone']); ?></p>
                                <p><strong><i class="fas fa-qrcode"></i> QR Code:</strong></p>
                                <img src="<?php echo BASE_URL . $voter['qr_code']; ?>" alt="QR Code" class="img-fluid" style="max-width: 150px;">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Edit Profile</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($voter['full_name']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($_SESSION['email']); ?>" disabled>
                                    <small class="text-muted">Email cannot be changed</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($voter['phone']); ?>">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">Face Verification Status</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($voter['face_verified']): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i> Your face has been verified successfully!
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i> Face verification pending.
                                </div>
                                <a href="face-verification.php" class="btn btn-primary">Verify Face Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>