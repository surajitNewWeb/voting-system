<?php
// super_admin/dashboard.php
require_once '../config/config.php';

// Check authentication
if (!isLoggedIn() || !isSuperAdmin()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Get statistics
$stats = [];

// Total organisations
$orgQuery = "SELECT COUNT(*) as total FROM organisations";
$orgStmt = $db->query($orgQuery);
$stats['total_organisations'] = $orgStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total users
$userQuery = "SELECT COUNT(*) as total FROM users WHERE role != 'super_admin'";
$userStmt = $db->query($userQuery);
$stats['total_users'] = $userStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Active elections
$electionQuery = "SELECT COUNT(*) as total FROM elections WHERE status = 'ongoing'";
$electionStmt = $db->query($electionQuery);
$stats['active_elections'] = $electionStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total votes
$voteQuery = "SELECT COUNT(*) as total FROM votes";
$voteStmt = $db->query($voteQuery);
$stats['total_votes'] = $voteStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Monthly growth
$growthQuery = "SELECT COUNT(*) as count, MONTH(created_at) as month 
                FROM organisations 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY MONTH(created_at)";
$growthStmt = $db->query($growthQuery);
$monthlyGrowth = [];
while ($row = $growthStmt->fetch(PDO::FETCH_ASSOC)) {
    $monthlyGrowth[$row['month']] = $row['count'];
}

// Recent organisations
$recentOrgsQuery = "SELECT o.*, u.full_name as admin_name 
                    FROM organisations o 
                    LEFT JOIN users u ON o.admin_id = u.id 
                    ORDER BY o.created_at DESC LIMIT 10";
$recentOrgs = $db->query($recentOrgsQuery)->fetchAll(PDO::FETCH_ASSOC);

// Revenue stats
$revenueQuery = "SELECT SUM(amount) as total_revenue, 
                        COUNT(*) as total_subscriptions 
                 FROM subscriptions WHERE status = 'active'";
$revenueStmt = $db->query($revenueQuery);
$revenue = $revenueStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <meta name="csrf-token" content="<?php echo generateCSRFToken(); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            padding: 24px;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 48px;
            opacity: 0.3;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: 700;
        }
        
        .trend-badge {
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 12px;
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
                <a href="dashboard.php" class="sidebar-link active">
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
                <a href="reports.php" class="sidebar-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Reports</span>
                </a>
            </div>
            <div class="nav-section">
                <div class="nav-section-title">System</div>
                <a href="settings.php" class="sidebar-link">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="audit-logs.php" class="sidebar-link">
                    <i class="fas fa-history"></i>
                    <span>Audit Logs</span>
                </a>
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
                <h1 class="page-title">Dashboard</h1>
            </div>
            <div class="navbar-right">
                <button class="theme-toggle" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <button class="notification-btn">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </button>
                <div class="user-menu">
                    <div class="user-avatar">SA</div>
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                        <div class="user-role">Super Admin</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="container">
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="stat-value"><?php echo number_format($stats['total_organisations']); ?></div>
                            <div>Total Organisations</div>
                            <div class="mt-2">
                                <span class="trend-badge">
                                    <i class="fas fa-arrow-up"></i> +12 This Month
                                </span>
                            </div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                            <div>Total Users</div>
                            <div class="mt-2">
                                <span class="trend-badge">
                                    <i class="fas fa-arrow-up"></i> +856 This Month
                                </span>
                            </div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="stat-value"><?php echo number_format($stats['active_elections']); ?></div>
                            <div>Active Elections</div>
                            <div class="mt-2">
                                <span class="trend-badge">
                                    <i class="fas fa-arrow-up"></i> +5 This Month
                                </span>
                            </div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-vote-yea"></i>
                        </div>
                    </div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <div class="d-flex justify-content-between">
                        <div>
                            <div class="stat-value"><?php echo number_format($stats['total_votes']); ?></div>
                            <div>Total Votes Cast</div>
                            <div class="mt-2">
                                <span class="trend-badge">
                                    <i class="fas fa-arrow-up"></i> +18% This Month
                                </span>
                            </div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">User Growth (This Year)</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="userGrowthChart" height="300"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Revenue Overview</h5>
                        </div>
                        <div class="card-body text-center">
                            <div class="stat-value text-primary">$<?php echo number_format($revenue['total_revenue'] ?? 0); ?></div>
                            <div>Total Revenue</div>
                            <hr>
                            <div class="stat-value text-success"><?php echo number_format($revenue['total_subscriptions'] ?? 0); ?></div>
                            <div>Active Subscriptions</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Organisations Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Organisations</h5>
                    <a href="organisations.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Organisation Name</th>
                                <th>Admin Name</th>
                                <th>Users</th>
                                <th>Plan</th>
                                <th>Status</th>
                                <th>Joined On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrgs as $org): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($org['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($org['admin_name'] ?? 'N/A'); ?></td>
                                <td><?php echo number_format($org['user_limit'] ?? 0); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $org['plan_type'] == 'enterprise' ? 'success' : 
                                             ($org['plan_type'] == 'premium' ? 'info' : 
                                              ($org['plan_type'] == 'basic' ? 'warning' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst($org['plan_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-success">Active</span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($org['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Additional Stats -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-chart-bar fa-2x text-primary mb-2"></i>
                            <h3>89,456</h3>
                            <p class="text-muted">Total Votes</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                            <h3>342</h3>
                            <p class="text-muted">Pending Verifications</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-user-tie fa-2x text-success mb-2"></i>
                            <h3>78</h3>
                            <p class="text-muted">Active Administrators</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-calendar fa-2x text-info mb-2"></i>
                            <h3>24</h3>
                            <p class="text-muted">Elections This Month</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // User Growth Chart
        const ctx = document.getElementById('userGrowthChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'New Users',
                    data: [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>
</html>