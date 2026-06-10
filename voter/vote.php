<?php
// voter/vote.php
require_once '../config/config.php';

if (!isLoggedIn() || !isVoter()) {
    redirect('auth/login.php');
}

$election_id = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

$db = (new Database())->getConnection();

// Get election details
$electionQuery = "SELECT e.*, o.name as organisation_name 
                  FROM elections e 
                  JOIN organisations o ON e.organisation_id = o.id 
                  WHERE e.id = :election_id AND e.status = 'ongoing'";
$electionStmt = $db->prepare($electionQuery);
$electionStmt->execute([':election_id' => $election_id]);
$election = $electionStmt->fetch(PDO::FETCH_ASSOC);

if (!$election) {
    redirect('dashboard.php');
}

// Get voter
$voterQuery = "SELECT * FROM voters WHERE user_id = :user_id";
$voterStmt = $db->prepare($voterQuery);
$voterStmt->execute([':user_id' => $_SESSION['user_id']]);
$voter = $voterStmt->fetch(PDO::FETCH_ASSOC);

// Check if already voted
$checkVoteQuery = "SELECT id FROM votes WHERE election_id = :election_id AND voter_id = :voter_id";
$checkVoteStmt = $db->prepare($checkVoteQuery);
$checkVoteStmt->execute([':election_id' => $election_id, ':voter_id' => $voter['id']]);

if ($checkVoteStmt->fetch()) {
    $_SESSION['error'] = 'You have already voted in this election';
    redirect('dashboard.php');
}

// Get candidates
$candidatesQuery = "SELECT * FROM candidates WHERE election_id = :election_id AND status = 'active' ORDER BY name";
$candidatesStmt = $db->prepare($candidatesQuery);
$candidatesStmt->execute([':election_id' => $election_id]);
$candidates = $candidatesStmt->fetchAll(PDO::FETCH_ASSOC);

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['candidate_id'])) {
    $candidate_id = (int)$_POST['candidate_id'];
    $face_verified = isset($_POST['face_verified']) ? 1 : 0;
    
    // Verify face if required
    if (!$voter['face_verified'] && $face_verified) {
        // Face verification would be done here
        $face_verified = 1;
    }
    
    // Create vote
    $vote_id = generateUniqueId('VOTE_');
    $vote_hash = hash('sha256', $vote_id . $voter['id'] . $election_id . time());
    $ip = $_SERVER['REMOTE_ADDR'];
    
    $voteQuery = "INSERT INTO votes (vote_id, election_id, candidate_id, voter_id, vote_hash, ip_address, verified_by_face) 
                  VALUES (:vote_id, :election_id, :candidate_id, :voter_id, :vote_hash, :ip, :face_verified)";
    $voteStmt = $db->prepare($voteQuery);
    
    if ($voteStmt->execute([
        ':vote_id' => $vote_id,
        ':election_id' => $election_id,
        ':candidate_id' => $candidate_id,
        ':voter_id' => $voter['id'],
        ':vote_hash' => $vote_hash,
        ':ip' => $ip,
        ':face_verified' => $face_verified
    ])) {
        // Update candidate vote count
        $updateQuery = "UPDATE candidates SET votes_count = votes_count + 1 WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([':id' => $candidate_id]);
        
        // Log activity
        logActivity($_SESSION['user_id'], 'vote_cast', 'election', $election_id);
        
        // Send confirmation email
        $emailBody = "
            <h2>Vote Confirmation</h2>
            <p>Dear {$voter['full_name']},</p>
            <p>Your vote has been successfully cast in the election: <strong>{$election['title']}</strong></p>
            <p>Vote ID: <strong>$vote_id</strong></p>
            <p>Date: " . date('Y-m-d H:i:s') . "</p>
            <p>Thank you for participating in the democratic process!</p>
        ";
        sendEmail($_SESSION['email'], 'Vote Confirmation - ' . SITE_NAME, $emailBody);
        
        $_SESSION['success'] = 'Your vote has been cast successfully!';
        redirect('dashboard.php');
    } else {
        $message = 'Failed to cast vote. Please try again.';
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cast Vote - <?php echo htmlspecialchars($election['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }
        
        .vote-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .candidate-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .candidate-card.selected {
            border-color: #667eea;
            box-shadow: 0 10px 25px -5px rgba(102, 126, 234, 0.3);
        }
        
        .candidate-card:hover {
            transform: translateY(-5px);
        }
        
        .candidate-photo {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: #f3f4f6;
        }
        
        .candidate-info {
            padding: 20px;
        }
        
        .vote-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 15px;
            padding: 15px 30px;
            font-size: 18px;
            font-weight: 600;
        }
        
        .modal-content {
            border-radius: 20px;
        }
        
        .video-container {
            background: #000;
            border-radius: 15px;
            overflow: hidden;
        }
        
        video {
            width: 100%;
            height: auto;
        }
    </style>
</head>
<body>
    <div class="vote-container">
        <div class="text-center mb-4">
            <a href="dashboard.php" class="btn btn-light mb-3">
                <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
            </a>
            <h1 class="text-white"><?php echo htmlspecialchars($election['title']); ?></h1>
            <p class="text-white-50">
                <i class="fas fa-calendar me-2"></i> 
                Ends: <?php echo date('d F Y', strtotime($election['end_date'])); ?>
            </p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="voteForm">
            <input type="hidden" name="candidate_id" id="selectedCandidate" value="">
            <input type="hidden" name="face_verified" id="faceVerified" value="<?php echo $voter['face_verified'] ? 1 : 0; ?>">
            
            <div class="row">
                <?php foreach ($candidates as $index => $candidate): ?>
                <div class="col-md-6 col-lg-3 mb-4">
                    <div class="candidate-card" onclick="selectCandidate(<?php echo $candidate['id']; ?>, this)">
                        <img src="<?php echo $candidate['photo'] ? '../assets/uploads/photos/' . $candidate['photo'] : 'https://via.placeholder.com/300x250?text=Candidate'; ?>" 
                             alt="<?php echo htmlspecialchars($candidate['name']); ?>" 
                             class="candidate-photo">
                        <div class="candidate-info">
                            <h5 class="mb-2"><?php echo htmlspecialchars($candidate['name']); ?></h5>
                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($candidate['position']); ?></p>
                            <p class="small"><?php echo htmlspecialchars(substr($candidate['bio'], 0, 80)); ?></p>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#profileModal<?php echo $candidate['id']; ?>">
                                View Profile
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Candidate Profile Modal -->
                <div class="modal fade" id="profileModal<?php echo $candidate['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Candidate Profile</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="text-center mb-3">
                                    <img src="<?php echo $candidate['photo'] ? '../assets/uploads/photos/' . $candidate['photo'] : 'https://via.placeholder.com/150x150?text=Candidate'; ?>" 
                                         style="width: 150px; height: 150px; object-fit: cover; border-radius: 50%;">
                                    <h4 class="mt-3"><?php echo htmlspecialchars($candidate['name']); ?></h4>
                                    <p class="text-muted"><?php echo htmlspecialchars($candidate['position']); ?></p>
                                </div>
                                <h6>Biography</h6>
                                <p><?php echo nl2br(htmlspecialchars($candidate['bio'])); ?></p>
                                <h6>Manifesto</h6>
                                <p><?php echo nl2br(htmlspecialchars($candidate['manifesto'])); ?></p>
                                <h6>Department</h6>
                                <p><?php echo htmlspecialchars($candidate['department']); ?></p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4">
                <button type="button" class="btn vote-btn text-white" id="confirmVoteBtn" disabled>
                    <i class="fas fa-check-circle me-2"></i> Cast Vote
                </button>
            </div>
        </form>
    </div>
    
    <!-- Face Verification Modal -->
    <div class="modal fade" id="faceModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Face Verification Required</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Please verify your face before casting your vote.</p>
                    <div class="video-container">
                        <video id="faceVideo" autoplay playsinline></video>
                    </div>
                    <canvas id="faceCanvas" style="display: none;"></canvas>
                    <div id="faceStatus" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="verifyFace()">Verify Face</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Confirmation Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Your Vote</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                    <p>Are you sure you want to cast your vote for:</p>
                    <h4 id="selectedCandidateName"></h4>
                    <p class="text-muted">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" onclick="submitVote()">
                        <i class="fas fa-check me-2"></i> Confirm Vote
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedCandidateId = null;
        let selectedCard = null;
        let stream = null;
        let isFaceVerified = <?php echo $voter['face_verified'] ? 1 : 0; ?>;
        
        function selectCandidate(id, card) {
            // Remove selected class from all cards
            document.querySelectorAll('.candidate-card').forEach(c => {
                c.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            card.classList.add('selected');
            
            selectedCandidateId = id;
            selectedCard = card;
            
            const candidateName = card.querySelector('h5').innerText;
            document.getElementById('selectedCandidateName').innerText = candidateName;
            
            const confirmBtn = document.getElementById('confirmVoteBtn');
            confirmBtn.disabled = false;
        }
        
        document.getElementById('confirmVoteBtn').addEventListener('click', function() {
            if (!selectedCandidateId) return;
            
            if (!isFaceVerified) {
                showFaceVerification();
            } else {
                showConfirmation();
            }
        });
        
        function showFaceVerification() {
            const modal = new bootstrap.Modal(document.getElementById('faceModal'));
            modal.show();
            setupWebcam();
        }
        
        function showConfirmation() {
            const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
            modal.show();
        }
        
        async function setupWebcam() {
            const video = document.getElementById('faceVideo');
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
            } catch (error) {
                document.getElementById('faceStatus').innerHTML = 
                    '<div class="alert alert-danger">Unable to access webcam</div>';
            }
        }
        
        async function verifyFace() {
            const video = document.getElementById('faceVideo');
            const canvas = document.getElementById('faceCanvas');
            const ctx = canvas.getContext('2d');
            
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            const imageData = canvas.toDataURL('image/jpeg');
            
            document.getElementById('faceStatus').innerHTML = 
                '<div class="spinner-border text-primary"></div> Verifying...';
            
            // Simulate face verification (replace with actual API call)
            setTimeout(() => {
                isFaceVerified = true;
                document.getElementById('faceVerified').value = '1';
                document.getElementById('faceStatus').innerHTML = 
                    '<div class="alert alert-success">Face verified successfully!</div>';
                
                setTimeout(() => {
                    bootstrap.Modal.getInstance(document.getElementById('faceModal')).hide();
                    showConfirmation();
                    if (stream) {
                        stream.getTracks().forEach(track => track.stop());
                    }
                }, 1000);
            }, 2000);
        }
        
        function submitVote() {
            if (!selectedCandidateId) return;
            
            document.getElementById('selectedCandidate').value = selectedCandidateId;
            document.getElementById('voteForm').submit();
        }
        
        // Clean up webcam when modal closes
        document.getElementById('faceModal').addEventListener('hidden.bs.modal', function() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
            }
        });
    </script>
</body>
</html>