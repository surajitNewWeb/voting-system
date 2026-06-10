<?php
// super_admin/admins.php
require_once '../config/config.php';

if (!isLoggedIn() || !isSuperAdmin()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Get all organisation admins
$query = "SELECT u.*, o.name as organisation_name, o.org_id as organisation_code 
          FROM users u 
          LEFT JOIN organisations o ON u.id = o.admin_id 
          WHERE u.role = 'org_admin' 
          ORDER BY u.created_at DESC";
$admins = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organisation Admins - Super Admin</title>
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
                <a href="organisations.php" class="sidebar-link">
                    <i class="fas fa-building"></i>
                    <span>Organisations</span>
                </a>
                <a href="admins.php" class="sidebar-link active">
                    <i class="fas fa-user-shield"></i>
                    <span>Organisation Admins</span>
                </a>
                <a href="plans.php" class="sidebar-link">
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
                <h1 class="page-title">Organisation Admins</h1>
            </div>
            <div class="navbar-right">
                <button class="theme-toggle" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </div>
        
        <div class="container">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">All Organisation Administrators</h5>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Admin Name</th>
                                <th>Email</th>
                                <th>Organisation</th>
                                <th>Organisation Code</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $admin): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($admin['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                <td><?php echo htmlspecialchars($admin['organisation_name'] ?? 'Not Assigned'); ?></td>
                                <td><code><?php echo htmlspecialchars($admin['organisation_code'] ?? 'N/A'); ?></code></td>
                                <td>
                                    <span class="badge badge-<?php echo $admin['status'] == 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($admin['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $admin['last_login'] ? date('d M Y', strtotime($admin['last_login'])) : 'Never'; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="resetPassword(<?php echo $admin['id']; ?>)">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-<?php echo $admin['status'] == 'active' ? 'danger' : 'success'; ?>" 
                                            onclick="toggleStatus(<?php echo $admin['id']; ?>, '<?php echo $admin['status']; ?>')">
                                        <i class="fas fa-<?php echo $admin['status'] == 'active' ? 'ban' : 'check'; ?>"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        function resetPassword(id) {
            if (confirm('Reset password for this admin? A new password will be sent to their email.')) {
                window.location.href = 'reset-admin-password.php?id=' + id;
            }
        }
        
        function toggleStatus(id, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
            if (confirm('Are you sure you want to ' + newStatus + ' this admin?')) {
                window.location.href = 'toggle-admin-status.php?id=' + id + '&status=' + newStatus;
            }
        }
    </script>
</body>
</html>