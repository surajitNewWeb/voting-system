<?php
// org_admin/create-election.php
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
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $type = sanitizeInput($_POST['type']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $is_anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $max_votes_per_voter = (int)$_POST['max_votes_per_voter'];
    
    $election_id = generateUniqueId('ELEC_');
    
    $query = "INSERT INTO elections (election_id, organisation_id, title, description, type, start_date, end_date, is_anonymous, max_votes_per_voter, created_by, status) 
              VALUES (:election_id, :org_id, :title, :description, :type, :start_date, :end_date, :is_anonymous, :max_votes, :created_by, 'upcoming')";
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':election_id' => $election_id,
        ':org_id' => $organisation['id'],
        ':title' => $title,
        ':description' => $description,
        ':type' => $type,
        ':start_date' => $start_date,
        ':end_date' => $end_date,
        ':is_anonymous' => $is_anonymous,
        ':max_votes' => $max_votes_per_voter,
        ':created_by' => $_SESSION['user_id']
    ]);
    
    logActivity($_SESSION['user_id'], 'create_election', 'election', $db->lastInsertId());
    $success = 'Election created successfully!';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Election - Organisation Admin</title>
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
                <h1 class="page-title">Create Election</h1>
            </div>
        </div>
        
        <div class="container">
            <div class="row">
                <div class="col-md-8 mx-auto">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">New Election Details</h5>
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
                                    <label class="form-label">Election Title *</label>
                                    <input type="text" name="title" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="3"></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Election Type</label>
                                    <select name="type" class="form-select">
                                        <option value="general">General Election</option>
                                        <option value="presidential">Presidential Election</option>
                                        <option value="board">Board Election</option>
                                        <option value="department">Department Election</option>
                                    </select>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Start Date & Time *</label>
                                        <input type="datetime-local" name="start_date" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">End Date & Time *</label>
                                        <input type="datetime-local" name="end_date" class="form-control" required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="is_anonymous" class="form-check-input" id="anonymous">
                                            <label class="form-check-label" for="anonymous">Anonymous Voting</label>
                                            <small class="d-block text-muted">Votes will be completely anonymous</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Max Votes Per Voter</label>
                                        <input type="number" name="max_votes_per_voter" class="form-control" value="1" min="1">
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-calendar-plus me-2"></i> Create Election
                                </button>
                                <a href="elections.php" class="btn btn-secondary">Cancel</a>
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