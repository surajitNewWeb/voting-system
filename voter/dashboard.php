<?php
// voter/dashboard.php
require_once '../config/config.php';

if (!isLoggedIn() || !isVoter()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Get voter details
$voterQuery = "SELECT v.*, o.name as organisation_name, o.id as organisation_id 
               FROM voters v 
               JOIN organisations o ON v.organisation_id = o.id 
               WHERE v.user_id = :user_id";
$voterStmt = $db->prepare($voterQuery);
$voterStmt->execute([':user_id' => $_SESSION['user_id']]);
$voter = $voterStmt->fetch(PDO::FETCH_ASSOC);

if (!$voter) {
    redirect('auth/logout.php');
}

// Get active elections for this organisation
$activeElectionsQuery = "SELECT e.*, 
                         (SELECT COUNT(*) FROM candidates WHERE election_id = e.id) as total_candidates 
                         FROM elections e 
                         WHERE e.organisation_id = :org_id 
                         AND e.status IN ('ongoing', 'upcoming')
                         ORDER BY e.start_date ASC";
$activeElectionsStmt = $db->prepare($activeElectionsQuery);
$activeElectionsStmt->execute([':org_id' => $voter['organisation_id']]);
$activeElections = $activeElectionsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get vote history
$voteHistoryQuery = "SELECT v.*, e.title as election_title, c.name as candidate_name 
                     FROM votes v 
                     JOIN elections e ON v.election_id = e.id 
                     JOIN candidates c ON v.candidate_id = c.id 
                     WHERE v.voter_id = :voter_id 
                     ORDER BY v.created_at DESC LIMIT 10";
$voteHistoryStmt = $db->prepare($voteHistoryQuery);
$voteHistoryStmt->execute([':voter_id' => $voter['id']]);
$voteHistory = $voteHistoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Count votes cast
$votesCastQuery = "SELECT COUNT(*) as total FROM votes WHERE voter_id = :voter_id";
$votesCastStmt = $db->prepare($votesCastQuery);
$votesCastStmt->execute([':voter_id' => $voter['id']]);
$votesCast = $votesCastStmt->fetch(PDO::FETCH_ASSOC)['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Dashboard - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 24px;
            color: white;
            margin-bottom: 24px;
        }
        
        .qr-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
        }
        
        .election-card {
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .election-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);
        }
        
        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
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
                <a href="profile.php" class="sidebar-link">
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
                <div class="nav-section-title">Support</div>
                <a href="notifications.php" class="sidebar-link">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </a>
                <a href="help.php" class="sidebar-link">
                    <i class="fas fa-question-circle"></i>
                    <span>Help & Support</span>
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
                    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 2)); ?></div>
                    <div class="user-info">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                        <div class="user-role">Voter</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="container">
            <!-- Welcome Section -->
            <div class="welcome-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                        <p class="mb-0">
                            <i class="fas fa-id-card me-2"></i> Voter ID: <?php echo htmlspecialchars($voter['voter_id']); ?>
                            <i class="fas fa-building ms-3 me-2"></i> <?php echo htmlspecialchars($voter['organisation_name']); ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <?php if (!$voter['face_verified']): ?>
                            <button class="btn btn-light" onclick="location.href='face-verification.php'">
                                <i class="fas fa-face-smile me-2"></i> Verify Face
                            </button>
                        <?php else: ?>
                            <span class="badge bg-success">
                                <i class="fas fa-check-circle me-1"></i> Face Verified
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-value"><?php echo count($activeElections); ?></div>
                                <div class="card-title">Elections You Can Vote</div>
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
                                <div class="card-value"><?php echo $votesCast; ?></div>
                                <div class="card-title">Total Votes Cast</div>
                            </div>
                            <div class="card-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Active Elections -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Active & Upcoming Elections</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($activeElections as $election): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card election-card position-relative" onclick="viewElection(<?php echo $election['id']; ?>)">
                                <div class="status-badge">
                                    <span class="badge badge-<?php echo $election['status'] == 'ongoing' ? 'success' : 'info'; ?>">
                                        <?php echo ucfirst($election['status']); ?>
                                    </span>
                                </div>
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($election['title']); ?></h6>
                                    <p class="card-text small text-muted">
                                        <?php echo htmlspecialchars(substr($election['description'], 0, 100)); ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <small>
                                            <i class="fas fa-calendar"></i> 
                                            Ends: <?php echo date('d M Y', strtotime($election['end_date'])); ?>
                                        </small>
                                        <small>
                                            <i class="fas fa-users"></i> 
                                            <?php echo number_format($election['total_candidates']); ?> Candidates
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($activeElections)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No active elections at the moment</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Vote History -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Vote History</h5>
                    <a href="history.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Election</th>
                                <th>Voted For</th>
                                <th>Date</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($voteHistory as $vote): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($vote['election_title']); ?></td>
                                <td><?php echo htmlspecialchars($vote['candidate_name']); ?></td>
                                <td><?php echo date('d M Y, H:i', strtotime($vote['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="downloadReceipt('<?php echo $vote['vote_id']; ?>')">
                                        <i class="fas fa-download"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($voteHistory)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <p class="text-muted mb-0">No votes cast yet</p>
                                </td>
                            </tr>
                            <?php endif; ?>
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
            window.location.href = 'vote.php?election_id=' + id;
        }
        
        function downloadReceipt(voteId) {
            window.location.href = 'download-receipt.php?vote_id=' + voteId;
        }
    </script>
</body>
</html>