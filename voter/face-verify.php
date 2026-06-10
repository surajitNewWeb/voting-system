<?php
// voter/face-verify.php - Face verification before voting
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn() || !isVoter()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$election_id = $_GET['election_id'] ?? 0;
$candidate_id = $_GET['candidate_id'] ?? 0;

// Check if user has face enrolled
$database = new Database();
$db = $database->getConnection();
$query = "SELECT face_enrolled FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->execute([':user_id' => $user_id]);
$user = $stmt->fetch();

if (!$user['face_enrolled']) {
    $_SESSION['flash_message'] = "Please enroll your face first before voting";
    $_SESSION['flash_type'] = "warning";
    redirect('voter/face-enroll.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Verification - Voting System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .verify-container {
            max-width: 500px;
            width: 100%;
        }

        .card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            text-align: center;
            color: white;
        }

        .card-header h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .card-body {
            padding: 40px;
        }

        .video-container {
            position: relative;
            background: #f3f4f6;
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        #video {
            width: 100%;
            height: auto;
            display: block;
        }

        .btn-verify {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-verify:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-info {
            background: #dbeafe;
            color: #3b82f6;
            border-left: 4px solid #3b82f6;
        }

        .alert-success {
            background: #d1fae5;
            color: #059669;
            border-left: 4px solid #059669;
        }

        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }

        .face-status {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <div class="verify-container">
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-face-smile"></i> Face Verification</h2>
                <p>Verify your identity to cast vote</p>
            </div>
            <div class="card-body">
                <div id="alertMessage"></div>

                <div class="video-container">
                    <video id="video" width="100%" height="auto" autoplay muted></video>
                    <canvas id="canvas" style="display: none;"></canvas>
                </div>

                <button class="btn-verify" id="verifyBtn">
                    <i class="fas fa-camera"></i> Verify Face & Continue to Vote
                </button>

                <div class="face-status" id="faceStatus"></div>
            </div>
        </div>
    </div>

    <script>
        let video = document.getElementById('video');
        let canvas = document.getElementById('canvas');
        let context = canvas.getContext('2d');
        let stream = null;

        // Access webcam
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: true })
                .then(function(streamObj) {
                    stream = streamObj;
                    video.srcObject = stream;
                    video.play();
                })
                .catch(function(err) {
                    showAlert('Unable to access camera', 'danger');
                });
        }

        function showAlert(message, type) {
            const alertDiv = document.getElementById('alertMessage');
            alertDiv.innerHTML = `
                <div class="alert alert-${type}">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : (type === 'danger' ? 'exclamation-circle' : 'info-circle')}"></i>
                    ${message}
                </div>
            `;
            setTimeout(() => {
                alertDiv.innerHTML = '';
            }, 5000);
        }

        function showLoading() {
            document.getElementById('loading').style.display = 'flex';
        }

        function hideLoading() {
            document.getElementById('loading').style.display = 'none';
        }

        document.getElementById('verifyBtn').addEventListener('click', function() {
            // Capture face
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            const faceData = canvas.toDataURL('image/jpeg', 0.8);
            
            showLoading();
            document.getElementById('faceStatus').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying face...';
            
            // Send for verification
            fetch('face-verify-api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'verify',
                    face_data: faceData,
                    user_id: <?php echo $user_id; ?>,
                    election_id: <?php echo $election_id; ?>,
                    candidate_id: <?php echo $candidate_id; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showAlert('Face verified successfully! Redirecting to vote...', 'success');
                    document.getElementById('faceStatus').innerHTML = '<i class="fas fa-check-circle" style="color: #10b981;"></i> Face verified!';
                    
                    setTimeout(() => {
                        window.location.href = 'cast-vote.php?election_id=<?php echo $election_id; ?>&candidate_id=<?php echo $candidate_id; ?>&verified=1';
                    }, 1500);
                } else {
                    showAlert(data.message, 'danger');
                    document.getElementById('faceStatus').innerHTML = '<i class="fas fa-times-circle" style="color: #dc2626;"></i> Verification failed. Please try again.';
                }
            })
            .catch(error => {
                hideLoading();
                showAlert('Error verifying face. Please try again.', 'danger');
                document.getElementById('faceStatus').innerHTML = '<i class="fas fa-times-circle" style="color: #dc2626;"></i> Error occurred';
            });
        });
    </script>
</body>
</html>