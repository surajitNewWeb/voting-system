<?php
// super_admin/plans.php
require_once '../config/config.php';

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Handle plan operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken($_POST['csrf_token'] ?? '');
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = sanitizeInput($_POST['name']);
        $slug = sanitizeInput($_POST['slug']);
        $type = sanitizeInput($_POST['type']);
        $user_limit = (int)$_POST['user_limit'];
        $price_monthly = (float)$_POST['price_monthly'];
        $price_yearly = (float)$_POST['price_yearly'];
        $features = json_encode([
            'basic_features' => isset($_POST['basic_features']),
            'create_election' => isset($_POST['create_election']),
            'basic_reports' => isset($_POST['basic_reports']),
            'email_support' => isset($_POST['email_support']),
            'advanced_reports' => isset($_POST['advanced_reports']),
            'priority_support' => isset($_POST['priority_support']),
            'api_access' => isset($_POST['api_access']),
            'custom_reports' => isset($_POST['custom_reports']),
            'analytics' => isset($_POST['analytics']),
            'unlimited_users' => isset($_POST['unlimited_users']),
            'dedicated_manager' => isset($_POST['dedicated_manager'])
        ]);
        
        $query = "INSERT INTO subscription_plans (name, slug, type, user_limit, price_monthly, price_yearly, features) 
                  VALUES (:name, :slug, :type, :user_limit, :price_monthly, :price_yearly, :features)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':name' => $name,
            ':slug' => $slug,
            ':type' => $type,
            ':user_limit' => $user_limit,
            ':price_monthly' => $price_monthly,
            ':price_yearly' => $price_yearly,
            ':features' => $features
        ]);
        
        logActivity($_SESSION['user_id'], 'create_plan', 'plan', $db->lastInsertId());
        $_SESSION['success'] = 'Plan created successfully';
        redirect('plans.php');
    } elseif ($action === 'update' && isset($_POST['plan_id'])) {
        $plan_id = (int)$_POST['plan_id'];
        $name = sanitizeInput($_POST['name']);
        $type = sanitizeInput($_POST['type']);
        $user_limit = (int)$_POST['user_limit'];
        $price_monthly = (float)$_POST['price_monthly'];
        $price_yearly = (float)$_POST['price_yearly'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $features = json_encode([
            'basic_features' => isset($_POST['basic_features']),
            'create_election' => isset($_POST['create_election']),
            'basic_reports' => isset($_POST['basic_reports']),
            'email_support' => isset($_POST['email_support']),
            'advanced_reports' => isset($_POST['advanced_reports']),
            'priority_support' => isset($_POST['priority_support']),
            'api_access' => isset($_POST['api_access']),
            'custom_reports' => isset($_POST['custom_reports']),
            'analytics' => isset($_POST['analytics']),
            'unlimited_users' => isset($_POST['unlimited_users']),
            'dedicated_manager' => isset($_POST['dedicated_manager'])
        ]);
        
        $query = "UPDATE subscription_plans SET name = :name, type = :type, user_limit = :user_limit, 
                  price_monthly = :price_monthly, price_yearly = :price_yearly, features = :features, 
                  is_active = :is_active WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->execute([
            ':name' => $name,
            ':type' => $type,
            ':user_limit' => $user_limit,
            ':price_monthly' => $price_monthly,
            ':price_yearly' => $price_yearly,
            ':features' => $features,
            ':is_active' => $is_active,
            ':id' => $plan_id
        ]);
        
        logActivity($_SESSION['user_id'], 'update_plan', 'plan', $plan_id);
        $_SESSION['success'] = 'Plan updated successfully';
        redirect('plans.php');
    }
}

// Get all plans
$plansQuery = "SELECT * FROM subscription_plans ORDER BY price_monthly ASC";
$plans = $db->query($plansQuery)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plans & Pricing - Super Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .plan-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s;
            height: 100%;
            border: 1px solid #e2e8f0;
        }
        
        .plan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .plan-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 24px;
            text-align: center;
        }
        
        .plan-price {
            font-size: 36px;
            font-weight: 800;
        }
        
        .plan-features {
            padding: 24px;
        }
        
        .plan-features ul {
            list-style: none;
            padding: 0;
        }
        
        .plan-features li {
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .plan-features i {
            color: #10b981;
            margin-right: 10px;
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
                <a href="organisations.php" class="sidebar-link">
                    <i class="fas fa-building"></i>
                    <span>Organisations</span>
                </a>
                <a href="admins.php" class="sidebar-link">
                    <i class="fas fa-user-shield"></i>
                    <span>Organisation Admins</span>
                </a>
                <a href="plans.php" class="sidebar-link active">
                    <i class="fas fa-tag"></i>
                    <span>Plans & Pricing</span>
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
                <h1 class="page-title">Plans & Pricing</h1>
            </div>
            <div class="navbar-right">
                <button class="theme-toggle" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createPlanModal">
                    <i class="fas fa-plus me-2"></i> Create Plan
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
            
            <div class="row g-4">
                <?php foreach ($plans as $plan): 
                    $features = json_decode($plan['features'], true);
                ?>
                <div class="col-md-6 col-lg-3">
                    <div class="plan-card">
                        <div class="plan-header">
                            <h3><?php echo htmlspecialchars($plan['name']); ?></h3>
                            <div class="plan-price">
                                $<?php echo $plan['price_monthly'] == 0 ? '0' : number_format($plan['price_monthly'], 0); ?>
                                <small>/month</small>
                            </div>
                            <small><?php echo $plan['user_limit'] >= 999999 ? 'Unlimited' : 'Up to ' . number_format($plan['user_limit']) . ' users'; ?></small>
                        </div>
                        <div class="plan-features">
                            <ul>
                                <?php if ($features['basic_features'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Basic Features</li>
                                <?php endif; ?>
                                <?php if ($features['create_election'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Create Election</li>
                                <?php endif; ?>
                                <?php if ($features['basic_reports'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Basic Reports</li>
                                <?php endif; ?>
                                <?php if ($features['email_support'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Email Support</li>
                                <?php endif; ?>
                                <?php if ($features['advanced_reports'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Advanced Reports</li>
                                <?php endif; ?>
                                <?php if ($features['priority_support'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Priority Support</li>
                                <?php endif; ?>
                                <?php if ($features['api_access'] ?? false): ?>
                                <li><i class="fas fa-check"></i> API Access</li>
                                <?php endif; ?>
                                <?php if ($features['custom_reports'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Custom Reports</li>
                                <?php endif; ?>
                                <?php if ($features['analytics'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Analytics</li>
                                <?php endif; ?>
                                <?php if ($features['unlimited_users'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Unlimited Users</li>
                                <?php endif; ?>
                                <?php if ($features['dedicated_manager'] ?? false): ?>
                                <li><i class="fas fa-check"></i> Dedicated Manager</li>
                                <?php endif; ?>
                            </ul>
                            <div class="mt-3 d-flex gap-2">
                                <button class="btn btn-sm btn-outline-primary w-100" onclick="editPlan(<?php echo $plan['id']; ?>, '<?php echo htmlspecialchars(json_encode($plan)); ?>')">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn btn-sm btn-outline-<?php echo $plan['is_active'] ? 'danger' : 'success'; ?>" 
                                        onclick="togglePlanStatus(<?php echo $plan['id']; ?>, <?php echo $plan['is_active']; ?>)">
                                    <i class="fas fa-<?php echo $plan['is_active'] ? 'ban' : 'check'; ?>"></i>
                                    <?php echo $plan['is_active'] ? 'Disable' : 'Enable'; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Create Plan Modal -->
    <div class="modal fade" id="createPlanModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create Subscription Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="create">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Plan Name *</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Slug *</label>
                                <input type="text" name="slug" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Type *</label>
                                <select name="type" class="form-select" required>
                                    <option value="free">Free</option>
                                    <option value="basic">Basic</option>
                                    <option value="premium">Premium</option>
                                    <option value="enterprise">Enterprise</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">User Limit</label>
                                <input type="number" name="user_limit" class="form-control" value="100">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Monthly Price ($)</label>
                                <input type="number" step="0.01" name="price_monthly" class="form-control" value="0">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Yearly Price ($)</label>
                                <input type="number" step="0.01" name="price_yearly" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <label class="form-label">Features</label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input type="checkbox" name="basic_features" class="form-check-input">
                                            <label>Basic Features</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="create_election" class="form-check-input">
                                            <label>Create Election</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="basic_reports" class="form-check-input">
                                            <label>Basic Reports</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input type="checkbox" name="email_support" class="form-check-input">
                                            <label>Email Support</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="advanced_reports" class="form-check-input">
                                            <label>Advanced Reports</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="priority_support" class="form-check-input">
                                            <label>Priority Support</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input type="checkbox" name="api_access" class="form-check-input">
                                            <label>API Access</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="custom_reports" class="form-check-input">
                                            <label>Custom Reports</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="analytics" class="form-check-input">
                                            <label>Analytics</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="unlimited_users" class="form-check-input">
                                            <label>Unlimited Users</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Plan Modal -->
    <div class="modal fade" id="editPlanModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Subscription Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editPlanForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="plan_id" id="edit_plan_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Plan Name *</label>
                                <input type="text" name="name" id="edit_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Type *</label>
                                <select name="type" id="edit_type" class="form-select" required>
                                    <option value="free">Free</option>
                                    <option value="basic">Basic</option>
                                    <option value="premium">Premium</option>
                                    <option value="enterprise">Enterprise</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">User Limit</label>
                                <input type="number" name="user_limit" id="edit_user_limit" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Monthly Price ($)</label>
                                <input type="number" step="0.01" name="price_monthly" id="edit_price_monthly" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-check mt-4">
                                    <input type="checkbox" name="is_active" id="edit_is_active" class="form-check-input">
                                    <label class="form-check-label">Active</label>
                                </label>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <label class="form-label">Features</label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input type="checkbox" name="basic_features" id="edit_basic_features" class="form-check-input">
                                            <label>Basic Features</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="create_election" id="edit_create_election" class="form-check-input">
                                            <label>Create Election</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="basic_reports" id="edit_basic_reports" class="form-check-input">
                                            <label>Basic Reports</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input type="checkbox" name="email_support" id="edit_email_support" class="form-check-input">
                                            <label>Email Support</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="advanced_reports" id="edit_advanced_reports" class="form-check-input">
                                            <label>Advanced Reports</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="priority_support" id="edit_priority_support" class="form-check-input">
                                            <label>Priority Support</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input type="checkbox" name="api_access" id="edit_api_access" class="form-check-input">
                                            <label>API Access</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="custom_reports" id="edit_custom_reports" class="form-check-input">
                                            <label>Custom Reports</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="analytics" id="edit_analytics" class="form-check-input">
                                            <label>Analytics</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" name="unlimited_users" id="edit_unlimited_users" class="form-check-input">
                                            <label>Unlimited Users</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        function editPlan(id, planData) {
            const plan = JSON.parse(planData);
            const features = plan.features ? JSON.parse(plan.features) : {};
            
            document.getElementById('edit_plan_id').value = plan.id;
            document.getElementById('edit_name').value = plan.name;
            document.getElementById('edit_type').value = plan.type;
            document.getElementById('edit_user_limit').value = plan.user_limit;
            document.getElementById('edit_price_monthly').value = plan.price_monthly;
            document.getElementById('edit_is_active').checked = plan.is_active == 1;
            
            // Set features
            document.getElementById('edit_basic_features').checked = features.basic_features || false;
            document.getElementById('edit_create_election').checked = features.create_election || false;
            document.getElementById('edit_basic_reports').checked = features.basic_reports || false;
            document.getElementById('edit_email_support').checked = features.email_support || false;
            document.getElementById('edit_advanced_reports').checked = features.advanced_reports || false;
            document.getElementById('edit_priority_support').checked = features.priority_support || false;
            document.getElementById('edit_api_access').checked = features.api_access || false;
            document.getElementById('edit_custom_reports').checked = features.custom_reports || false;
            document.getElementById('edit_analytics').checked = features.analytics || false;
            document.getElementById('edit_unlimited_users').checked = features.unlimited_users || false;
            
            new bootstrap.Modal(document.getElementById('editPlanModal')).show();
        }
        
        function togglePlanStatus(id, currentStatus) {
            if (confirm('Are you sure you want to ' + (currentStatus ? 'disable' : 'enable') + ' this plan?')) {
                window.location.href = 'toggle-plan.php?id=' + id + '&status=' + (currentStatus ? 0 : 1);
            }
        }
    </script>
</body>
</html>