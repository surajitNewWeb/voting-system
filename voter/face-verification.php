<?php
// voter/face-verification.php
require_once '../config/config.php';

if (!isLoggedIn() || !isVoter()) {
    redirect('auth/login.php');
}

$db = (new Database())->getConnection();

// Get voter details
$query = "SELECT * FROM voters WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$voter = $stmt->fetch(PDO::FETCH_ASSOC);

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['face_image'])) {
    $face_image = $_POST['face_image'];
    $face_image = str_replace('data:image/jpeg;base64,', '', $face_image);
    $face_image = str_replace(' ', '+', $face_image);
    $imageBinary = base64_decode($face_image);
    
    $tempFile = sys_get_temp_dir() . '/face_' . uniqid() . '.jpg';
    file_put_contents($tempFile, $imageBinary);
    
    // Call Python face recognition API for enrollment
    $ch = curl_init(FACE_API_URL . '/enroll');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'image_path' => $tempFile,
        'user_id' => $_SESSION['user_id']
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    unlink($tempFile);
    
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        if ($result['success']) {
            // Update voter face verification status
            $updateQuery = "UPDATE voters SET face_verified = 1 WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->execute([':id' => $voter['id']]);
            
            $message = 'Face enrolled and verified successfully!';
            $messageType = 'success';
            $voter['face_verified'] = 1;
        } else {
            $message = 'Face verification failed. Please try again.';
            $messageType = 'danger';
        }
    } else {
        $message = 'Face recognition service unavailable.';
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Verification - Voter Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .video-container {
            background: #1a1a2e;
            border-radius: 20px;
            overflow: hidden;
            position: relative;
        }
        video, canvas {
            width: 100%;
            height: auto;
        }
        .capture-btn {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
        }
        .guide-box {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 200px;
            border: 2px solid #fff;
            border-radius: 50%;
            box-shadow: 0 0 0 9999px rgba(0,0,0,0.5);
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
                <a href="profile.php" class="sidebar-link active">
                    <i class="fas fa-user"></i>
                    <span>My Profile</span>
                </a>
                <a href="elections.php" class="sidebar-link">
                    <i class="fas fa-vote-yea"></i>
                    <span>Active Elections</span>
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
                <h1 class="page-title">Face Verification</h1>
            </div>
        </div>
        
        <div class="container">
            <div class="row">
                <div class="col-md-8 mx-auto">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Face Enrollment & Verification</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($message): ?>
                                <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
                            <?php endif; ?>
                            
                            <?php if ($voter['face_verified']): ?>
                                <div class="alert alert-success text-center">
                                    <i class="fas fa-check-circle fa-3x mb-3"></i>
                                    <h4>Face Verified Successfully!</h4>
                                    <p>Your face has been verified. You can now participate in elections.</p>
                                    <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                                </div>
                            <?php else: ?>
                                <div class="text-center mb-4">
                                    <p>Please position your face within the circle and click capture.</p>
                                </div>
                                
                                <div class="video-container">
                                    <video id="video" autoplay playsinline></video>
                                    <canvas id="canvas" style="display: none;"></canvas>
                                    <div class="guide-box"></div>
                                    <button type="button" class="btn btn-primary capture-btn" onclick="capture()">
                                        <i class="fas fa-camera"></i> Capture & Verify
                                    </button>
                                </div>
                                
                                <form method="POST" id="faceForm">
                                    <input type="hidden" name="face_image" id="faceImage">
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const faceImage = document.getElementById('faceImage');
        let stream = null;
        
        async function setupWebcam() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
            } catch (error) {
                alert('Unable to access webcam. Please check permissions.');
            }
        }
        
        function capture() {
            const context = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            const imageData = canvas.toDataURL('image/jpeg');
            faceImage.value = imageData;
            
            document.getElementById('faceForm').submit();
        }
        
        setupWebcam();
        
        window.addEventListener('beforeunload', function() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
            }
        });
    </script>
</body>
</html>