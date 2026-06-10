<?php
// voter/cast-vote.php - Cast Vote After Face Verification
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !isVoter()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$election_id = (int)($_GET['election_id'] ?? 0);
$candidate_id = (int)($_GET['candidate_id'] ?? 0);
$face_verified = $_GET['verified'] ?? 0;

// Check if face was verified
if (!$face_verified) {
    redirect("voter/dashboard.php?error=face_verification_required");
}

$database = new Database();
$db = $database->getConnection();

// Get voter details
$voterQuery = "SELECT v.id as voter_id, v.organisation_id, u.full_name 
               FROM voters v 
               JOIN users u ON v.user_id = u.id 
               WHERE v.user_id = :user_id";
$voterStmt = $db->prepare($voterQuery);
$voterStmt->execute([':user_id' => $user_id]);
$voter = $voterStmt->fetch();

if (!$voter) {
    redirect('voter/dashboard.php?error=not_registered');
}

// Check if already voted in this election
$checkVote = "SELECT id FROM votes WHERE election_id = :election_id AND voter_id = :voter_id";
$checkStmt = $db->prepare($checkVote);
$checkStmt->execute([
    ':election_id' => $election_id,
    ':voter_id' => $voter['voter_id']
]);

if ($checkStmt->fetch()) {
    $_SESSION['flash_message'] = "You have already voted in this election!";
    $_SESSION['flash_type'] = "warning";
    redirect('voter/dashboard.php');
}

// Get election and candidate details
$electionQuery = "SELECT * FROM elections WHERE id = :id AND status = 'ongoing'";
$electionStmt = $db->prepare($electionQuery);
$electionStmt->execute([':id' => $election_id]);
$election = $electionStmt->fetch();

if (!$election) {
    redirect('voter/dashboard.php?error=invalid_election');
}

$candidateQuery = "SELECT * FROM candidates WHERE id = :id AND election_id = :election_id";
$candidateStmt = $db->prepare($candidateQuery);
$candidateStmt->execute([
    ':id' => $candidate_id,
    ':election_id' => $election_id
]);
$candidate = $candidateStmt->fetch();

if (!$candidate) {
    redirect('voter/dashboard.php?error=invalid_candidate');
}

// Process vote
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirm = $_POST['confirm'] ?? '';
    
    if ($confirm === 'yes') {
        try {
            $db->beginTransaction();
            
            // Generate unique vote ID and hash
            $vote_id = generateUniqueId('VOTE_');
            $vote_hash = hash('sha256', $vote_id . $user_id . $election_id . time());
            
            // Insert vote
            $voteQuery = "INSERT INTO votes (vote_id, election_id, candidate_id, voter_id, vote_hash, ip_address, device_info, verified_by_face, created_at) 
                          VALUES (:vote_id, :election_id, :candidate_id, :voter_id, :vote_hash, :ip, :device, 1, NOW())";
            $voteStmt = $db->prepare($voteQuery);
            $voteStmt->execute([
                ':vote_id' => $vote_id,
                ':election_id' => $election_id,
                ':candidate_id' => $candidate_id,
                ':voter_id' => $voter['voter_id'],
                ':vote_hash' => $vote_hash,
                ':ip' => $_SERVER['REMOTE_ADDR'],
                ':device' => $_SERVER['HTTP_USER_AGENT']
            ]);
            
            // Update candidate vote count
            $updateCandidate = "UPDATE candidates SET votes_count = votes_count + 1 WHERE id = :id";
            $updateStmt = $db->prepare($updateCandidate);
            $updateStmt->execute([':id' => $candidate_id]);
            
            $db->commit();
            
            // Log activity
            logActivity($user_id, 'vote_cast', 'election', $election_id);
            
            // Send notification
            addNotification($user_id, "Vote Cast Successfully", 
                "You have successfully voted for " . $candidate['name'] . " in " . $election['title']);
            
            $_SESSION['flash_message'] = "Your vote has been cast successfully!";
            $_SESSION['flash_type'] = "success";
            redirect('voter/dashboard.php');
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Failed to cast vote. Please try again.";
        }
    } else {
        redirect('voter/dashboard.php');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cast Vote - <?php echo SITE_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            max-width: 500px;
            width: 100%;
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            text-align: center;
            color: white;
        }
        .card-header h2 { font-size: 24px; margin-bottom: 8px; }
        .card-body { padding: 40px; }
        .candidate-info {
            text-align: center;
            padding: 20px;
            background: #f3f4f6;
            border-radius: 16px;
            margin-bottom: 30px;
        }
        .candidate-name { font-size: 24px; font-weight: 700; color: #1f2937; }
        .election-title { color: #6b7280; margin-top: 5px; }
        .warning-box {
            background: #fee2e2;
            border-left: 4px solid #dc2626;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        .btn-group { display: flex; gap: 15px; }
        .btn {
            flex: 1;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
        }
        .btn-danger { background: #dc2626; color: white; }
        .btn-success { background: #10b981; color: white; }
        .btn-secondary { background: #6b7280; color: white; }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-check-circle"></i> Cast Your Vote</h2>
            <p>Please confirm your vote</p>
        </div>
        <div class="card-body">
            <div class="candidate-info">
                <div class="candidate-name"><?php echo htmlspecialchars($candidate['name']); ?></div>
                <div class="election-title"><?php echo htmlspecialchars($election['title']); ?></div>
            </div>
            
            <div class="warning-box">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Warning:</strong> Once you cast your vote, it cannot be changed or withdrawn.
            </div>
            
            <form method="POST">
                <div class="btn-group">
                    <button type="submit" name="confirm" value="yes" class="btn btn-success">
                        <i class="fas fa-check"></i> Confirm Vote
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary" style="text-align: center; text-decoration: none;">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>