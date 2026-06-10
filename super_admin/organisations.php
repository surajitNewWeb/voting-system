<?php
// super_admin/organisations.php
require_once '../config/config.php';

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Handle organisation creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verifyCSRFToken($_POST['csrf_token'] ?? '');
    
    if ($_POST['action'] === 'create') {
        $org_id = generateUniqueId('ORG_');
        $name = sanitizeInput($_POST['name']);
        $slug = strtolower(str_replace(' ', '-', $name));
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $plan_type = sanitizeInput($_POST['plan_type']);
        $user_limit = (int)$_POST['user_limit'];
        
        // Create admin user first
        $admin_password = bin2hex(random_bytes(8));
        $hashed_password = password_hash($admin_password, PASSWORD_BCRYPT);
        $admin_id = generateUniqueId('ADM_');
        
        $adminQuery = "INSERT INTO users (user_id, email, password, full_name, role, status, email_verified) 
                       VALUES (:user_id, :email, :password, :full_name, 'org_admin', 'active', 1)";
        $adminStmt = $db->prepare($adminQuery);
        $adminStmt->execute([
            ':user_id' => $admin_id,
            ':email' => $email,
            ':password' => $hashed_password,
            ':full_name' => sanitizeInput($_POST['admin_name'])
        ]);
        
        $user_db_id = $db->lastInsertId();
        
        // Create organisation
        $query = "INSERT INTO organisations (org_id, name, slug, admin_id, email, phone, address, plan_type, user_limit) 
                  VALUES (:org_id, :name, :slug, :admin_id, :email, :phone, :address, :plan_type, :user_limit)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':org_id' => $org_id,
            ':name' => $name,
            ':slug' => $slug,
            ':admin_id' => $user_db_id,
            ':email' => $email,
            ':phone' => $phone,
            ':address' => $address,
            ':plan_type' => $plan_type,
            ':user_limit' => $user_limit
        ]);
        
        // Send credentials email
        $emailBody = "
            <h2>Welcome to " . SITE_NAME . "</h2>
            <p>Your organisation has been created successfully!</p>
            <p><strong>Organisation Code:</strong> $org_id</p>
            <p><strong>Admin Login Credentials:</strong></p>
            <p>Email: $email</p>
            <p>Password: $admin_password</p>
            <p>Please login and change your password immediately.</p>
            <p>Login URL: " . BASE_URL . "auth/login.php</p>
        ";
        sendEmail($email, 'Welcome to ' . SITE_NAME, $emailBody);
        
        logActivity($_SESSION['user_id'], 'create_organisation', 'organisation', $org_id);
        $_SESSION['success'] = 'Organisation created successfully';
        redirect('organisations.php');
    }
}

// Get all organisations with filters
$where = "1=1";
$params = [];

if (isset($_GET['plan']) && $_GET['plan'] != '') {
    $where .= " AND plan_type = :plan";
    $params[':plan'] = $_GET['plan'];
}

if (isset($_GET['status']) && $_GET['status'] != '') {
    $where .= " AND status = :status";
    $params[':status'] = $_GET['status'];
}

$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
if ($search) {
    $where .= " AND (name LIKE :search OR email LIKE :search OR org_id LIKE :search)";
    $params[':search'] = "%$search%";
}

$query = "SELECT o.*, u.full_name as admin_name, u.email as admin_email,
          (SELECT COUNT(*) FROM voters WHERE organisation_id = o.id) as total_voters,
          (SELECT COUNT(*) FROM elections WHERE organisation_id = o.id) as total_elections
          FROM organisations o 
          LEFT JOIN users u ON o.admin_id = u.id 
          WHERE $where 
          ORDER BY o.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$organisations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get subscription plans for dropdown
$plansQuery = "SELECT * FROM subscription_plans WHERE is_active = 1";
$plans = $db->query($plansQuery)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organisations - Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .filter-bar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .organisation-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
        }
        
        .organisation-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
        }
        
        .org-logo {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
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
                <a href="organisations.php" class="sidebar-link active">
                    <i class="fas fa-building"></i>
                    <span>Organisations</span>
                </a>
                <a href="admins.php" class="sidebar-link">
                    <i class="fas fa-user-shield"></i>
                    <span>Organisation Admins</span>
                </a>
                <a href="plans.php" class="sidebar-link">
                    <i class="fas fa-tag"></i>
                    <span>Plans & Pricing</span>
                </a>
            </div>
            <div class="nav-section">
                <div class="nav-section-title">Management</div>
                <a href="elections.php" class="sidebar-link">
                    <i class="fas fa-vote-yea"></i>
                    <span>Elections</span>
                </a>
                <a href="users.php" class="sidebar-link">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
                <a href="subscriptions.php" class="sidebar-link">
                    <i class="fas fa-credit-card"></i>
                    <span>Subscriptions</span>
                </a>
            </div>
            <div class="nav-section">
                <div class="nav-section-title">System</div>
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
                <h1 class="page-title">Organisations</h1>
            </div>
            <div class="navbar-right">
                <button class="theme-toggle" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createOrgModal">
                    <i class="fas fa-plus me-2"></i> New Organisation
                </button>
            </div>
        </div>
        
        <div class="container">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Filter Bar -->
            <div class="filter-bar">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, email or code" 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="plan" class="form-select">
                            <option value="">All Plans</option>
                            <option value="free" <?php echo (isset($_GET['plan']) && $_GET['plan'] == 'free') ? 'selected' : ''; ?>>Free</option>
                            <option value="basic" <?php echo (isset($_GET['plan']) && $_GET['plan'] == 'basic') ? 'selected' : ''; ?>>Basic</option>
                            <option value="premium" <?php echo (isset($_GET['plan']) && $_GET['plan'] == 'premium') ? 'selected' : ''; ?>>Premium</option>
                            <option value="enterprise" <?php echo (isset($_GET['plan']) && $_GET['plan'] == 'enterprise') ? 'selected' : ''; ?>>Enterprise</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo (isset($_GET['status']) && $_GET['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Organisations List -->
            <?php foreach ($organisations as $org): ?>
            <div class="organisation-card">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <div class="org-logo">
                            <?php echo strtoupper(substr($org['name'], 0, 2)); ?>
                        </div>
                    </div>
                    <div class="col">
                        <h5 class="mb-1"><?php echo htmlspecialchars($org['name']); ?></h5>
                        <p class="text-muted small mb-0">
                            <i class="fas fa-code-branch me-1"></i> Code: <?php echo $org['org_id']; ?>
                            <i class="fas fa-envelope ms-3 me-1"></i> <?php echo htmlspecialchars($org['email']); ?>
                        </p>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center">
                            <div class="fw-bold"><?php echo number_format($org['total_voters']); ?></div>
                            <small class="text-muted">Voters</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-center">
                            <div class="fw-bold"><?php echo number_format($org['total_elections']); ?></div>
                            <small class="text-muted">Elections</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <span class="badge bg-<?php echo $org['plan_type'] == 'enterprise' ? 'danger' : ($org['plan_type'] == 'premium' ? 'info' : ($org['plan_type'] == 'basic' ? 'warning' : 'secondary')); ?>">
                            <?php echo ucfirst($org['plan_type']); ?>
                        </span>
                        <span class="badge bg-<?php echo $org['user_limit'] >= 1000 ? 'success' : 'secondary'; ?> ms-1">
                            <i class="fas fa-users"></i> <?php echo number_format($org['user_limit']); ?>
                        </span>
                    </div>
                    <div class="col-md-1">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="viewOrganisation(<?php echo $org['id']; ?>)">
                                    <i class="fas fa-eye me-2"></i> View Details
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="editOrganisation(<?php echo $org['id']; ?>)">
                                    <i class="fas fa-edit me-2"></i> Edit
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="manageSubscription(<?php echo $org['id']; ?>)">
                                    <i class="fas fa-credit-card me-2"></i> Subscription
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" onclick="deleteOrganisation(<?php echo $org['id']; ?>)">
                                    <i class="fas fa-trash me-2"></i> Delete
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($organisations)): ?>
            <div class="text-center py-5">
                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                <p class="text-muted">No organisations found</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Create Organisation Modal -->
    <div class="modal fade" id="createOrgModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Organisation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Organisation Name *</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Admin Name *</label>
                                <input type="text" name="admin_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Plan Type *</label>
                                <select name="plan_type" class="form-select" required>
                                    <option value="free">Free</option>
                                    <option value="basic">Basic</option>
                                    <option value="premium">Premium</option>
                                    <option value="enterprise">Enterprise</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">User Limit *</label>
                                <input type="number" name="user_limit" class="form-control" value="100" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Organisation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        function viewOrganisation(id) {
            window.location.href = 'view-organisation.php?id=' + id;
        }
        
        function editOrganisation(id) {
            window.location.href = 'edit-organisation.php?id=' + id;
        }
        
        function manageSubscription(id) {
            window.location.href = 'manage-subscription.php?org_id=' + id;
        }
        
        function deleteOrganisation(id) {
            if (confirm('Are you sure you want to delete this organisation? This action cannot be undone.')) {
                window.location.href = 'delete-organisation.php?id=' + id;
            }
        }
    </script>
</body>
</html>