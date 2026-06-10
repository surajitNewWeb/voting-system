<?php
// org_admin/dashboard.php
require_once '../config/config.php';

if (!isLoggedIn() || !isOrgAdmin()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Get organisation details
$orgQuery = "SELECT * FROM organisations WHERE admin_id = :admin_id";
$orgStmt = $db->prepare($orgQuery);
$orgStmt->execute([':admin_id' => $_SESSION['user_id']]);
$organisation = $orgStmt->fetch(PDO::FETCH_ASSOC);

if (!$organisation) {
    redirect('auth/logout.php');
}

// Statistics
$stats = [];

// Total voters
$voterQuery = "SELECT COUNT(*) as total FROM voters WHERE organisation_id = :org_id";
$voterStmt = $db->prepare($voterQuery);
$voterStmt->execute([':org_id' => $organisation['id']]);
$stats['total_voters'] = $voterStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total elections
$electionQuery = "SELECT COUNT(*) as total FROM elections WHERE organisation_id = :org_id";
$electionStmt = $db->prepare($electionQuery);
$electionStmt->execute([':org_id' => $organisation['id']]);
$stats['total_elections'] = $electionStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Completed elections
$completedQuery = "SELECT COUNT(*) as total FROM elections WHERE organisation_id = :org_id AND status = 'completed'";
$completedStmt = $db->prepare($completedQuery);
$completedStmt->execute([':org_id' => $organisation['id']]);
$stats['completed_elections'] = $completedStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total votes
$voteQuery = "SELECT COUNT(*) as total FROM votes v 
              JOIN elections e ON v.election_id = e.id 
              WHERE e.organisation_id = :org_id";
$voteStmt = $db->prepare($voteQuery);
$voteStmt->execute([':org_id' => $organisation['id']]);
$stats['total_votes'] = $voteStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Recent elections
$recentElectionsQuery = "SELECT * FROM elections 
                         WHERE organisation_id = :org_id 
                         ORDER BY created_at DESC LIMIT 5";
$recentElectionsStmt = $db->prepare($recentElectionsQuery);
$recentElectionsStmt->execute([':org_id' => $organisation['id']]);
$recentElections = $recentElectionsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organisation Dashboard - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .org-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 24px;
            color: white;
            margin-bottom: 24px;
        }
        
        .quick-action {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            border: 1px solid #e2e8f0;
        }
        
        .quick-action:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
        }
        
        .quick-action-icon {
            font-size: 32px;
            color: #667eea;
            margin-bottom: 12px;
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
                <a href="elections.php" class="sidebar-link">
                    <i class="fas fa-vote-yea"></i>
                    <span>Elections</span>
                </a>
                <a href="voters.php" class="sidebar-link">
                    <i class="fas fa-users"></i>
                    <span>Voters</span>
                </a>
                <a href="candidates.php" class="sidebar-link">
                    <i class="fas fa-user-tie"></i>
                    <span>Candidates</span>
                </a>
            </div>
            <div class="nav-section">
                <div class="nav-section-title">Management</div>
                <a href="departments.php" class="sidebar-link">
                    <i class="fas fa-building"></i>
                    <span>Departments</span>
                </a>
                <a href="reports.php" class="sidebar-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Reports</span>
                </a>
                <a href="notifications.php" class="sidebar-link">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
                <a href="settings.php" class="sidebar-link">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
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
                <h1 class="page-title">Dashboard</h1>
            </div>
            <div class="navbar-right">
                <button class="theme-toggle" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <div class="user-menu">
                    <div class="user-avatar">OA</div>
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                        <div class="user-role">Organisation Admin</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="container">
            <!-- Organisation Header -->
            <div class="org-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2><?php echo htmlspecialchars($organisation['name']); ?></h2>
                        <p class="mb-0">
                            <i class="fas fa-envelope me-2"></i> <?php echo htmlspecialchars($organisation['email']); ?>
                            <i class="fas fa-phone ms-3 me-2"></i> <?php echo htmlspecialchars($organisation['phone']); ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <span class="badge bg-light text-dark">
                            Plan: <?php echo ucfirst($organisation['plan_type']); ?>
                        </span>
                        <span class="badge bg-light text-dark ms-2">
                            User Limit: <?php echo number_format($organisation['user_limit']); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-value"><?php echo number_format($stats['total_votes']); ?></div>
                                <div class="card-title">Total Votes</div>
                            </div>
                            <div class="card-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-value"><?php echo number_format($stats['total_elections']); ?></div>
                                <div class="card-title">Total Elections</div>
                            </div>
                            <div class="card-icon">
                                <i class="fas fa-vote-yea"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-value"><?php echo number_format($stats['completed_elections']); ?></div>
                                <div class="card-title">Completed Elections</div>
                            </div>
                            <div class="card-icon">
                                <i class="fas fa-flag-checkered"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-value"><?php echo number_format($stats['total_voters']); ?></div>
                                <div class="card-title">Total Voters</div>
                            </div>
                            <div class="card-icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="quick-action" onclick="location.href='add-voter.php'">
                        <div class="quick-action-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h6>Add Voter</h6>
                        <small class="text-muted">Register new voters</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-action" onclick="location.href='add-candidate.php'">
                        <div class="quick-action-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h6>Add Candidate</h6>
                        <small class="text-muted">Add election candidates</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-action" onclick="location.href='create-election.php'">
                        <div class="quick-action-icon">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                        <h6>Create Election</h6>
                        <small class="text-muted">Schedule new election</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="quick-action" onclick="location.href='reports.php'">
                        <div class="quick-action-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <h6>View Reports</h6>
                        <small class="text-muted">See detailed reports</small>
                    </div>
                </div>
            </div>
            
            <!-- Recent Elections -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Recent Elections</h5>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Election Title</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentElections as $election): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($election['title']); ?></strong></td>
                                <td><?php echo date('d M Y', strtotime($election['start_date'])); ?></td>
                                <td><?php echo date('d M Y', strtotime($election['end_date'])); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $election['status'] == 'ongoing' ? 'success' : 
                                             ($election['status'] == 'upcoming' ? 'info' : 
                                              ($election['status'] == 'completed' ? 'secondary' : 'warning')); 
                                    ?>">
                                        <?php echo ucfirst($election['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewElection(<?php echo $election['id']; ?>)">
                                        <i class="fas fa-eye"></i>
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
        function viewElection(id) {
            window.location.href = 'view-election.php?id=' + id;
        }
    </script>
</body>
</html>