<?php
// org_admin/add-voter.php
require_once '../config/config.php';

if (!isLoggedIn() || !isOrgAdmin()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Get organisation
$orgQuery = "SELECT * FROM organisations WHERE admin_id = :admin_id";
$orgStmt = $db->prepare($orgQuery);
$orgStmt->execute([':admin_id' => $_SESSION['user_id']]);
$organisation = $orgStmt->fetch(PDO::FETCH_ASSOC);

if (!$organisation) {
    redirect('auth/logout.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $department = sanitizeInput($_POST['department']);
    
    // Check voter limit
    $countQuery = "SELECT COUNT(*) as total FROM voters WHERE organisation_id = :org_id";
    $countStmt = $db->prepare($countQuery);
    $countStmt->execute([':org_id' => $organisation['id']]);
    $currentVoters = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    if ($currentVoters >= $organisation['user_limit']) {
        $error = "You have reached the maximum voter limit for your plan (Limit: {$organisation['user_limit']})";
    } else {
        $voter_id = generateUniqueId('VTR_');
        $qr_data = json_encode(['voter_id' => $voter_id, 'organisation_id' => $organisation['id']]);
        $qr_file = generateQRCode($qr_data, $voter_id);
        
        $query = "INSERT INTO voters (voter_id, organisation_id, full_name, email, phone, department, qr_code) 
                  VALUES (:voter_id, :org_id, :full_name, :email, :phone, :department, :qr_code)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':voter_id' => $voter_id,
            ':org_id' => $organisation['id'],
            ':full_name' => $full_name,
            ':email' => $email,
            ':phone' => $phone,
            ':department' => $department,
            ':qr_code' => $qr_file
        ]);
        
        // Send welcome email
        $emailBody = "
            <h2>Welcome to " . SITE_NAME . "</h2>
            <p>Dear $full_name,</p>
            <p>You have been registered as a voter for <strong>{$organisation['name']}</strong>.</p>
            <p><strong>Your Voter ID:</strong> $voter_id</p>
            <p>Please use this Voter ID to register on our platform.</p>
            <p>Registration URL: " . BASE_URL . "auth/register.php</p>
        ";
        sendEmail($email, 'Welcome to ' . SITE_NAME, $emailBody);
        
        logActivity($_SESSION['user_id'], 'add_voter', 'voter', $db->lastInsertId());
        $success = 'Voter added successfully!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Voter - Organisation Admin</title>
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
                <a href="elections.php" class="sidebar-link">
                    <i class="fas fa-vote-yea"></i>
                    <span>Elections</span>
                </a>
                <a href="voters.php" class="sidebar-link active">
                    <i class="fas fa-users"></i>
                    <span>Voters</span>
                </a>
                <a href="candidates.php" class="sidebar-link">
                    <i class="fas fa-user-tie"></i>
                    <span>Candidates</span>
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
                <h1 class="page-title">Add New Voter</h1>
            </div>
        </div>
        
        <div class="container">
            <div class="row">
                <div class="col-md-8 mx-auto">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Voter Registration Form</h5>
                            <small>User Limit: <?php echo number_format($organisation['user_limit']); ?> | 
                                   Current Voters: <?php echo number_format($currentVoters); ?></small>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="full_name" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" name="phone" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Department</label>
                                    <input type="text" name="department" class="form-control">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-user-plus me-2"></i> Add Voter
                                </button>
                                <a href="voters.php" class="btn btn-secondary">Cancel</a>
                            </form>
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