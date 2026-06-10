<?php
// voter/face-enroll.php - Face Enrollment for Voters
require_once __DIR__ . '/../config/config.php';

// Check if user is logged in and is voter
if (!isLoggedIn() || !isVoter()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$database = new Database();
$db = $database->getConnection();

// Get voter details
$voterQuery = "SELECT v.*, u.face_enrolled, u.face_data 
               FROM voters v 
               JOIN users u ON v.user_id = u.id 
               WHERE v.user_id = :user_id";
$voterStmt = $db->prepare($voterQuery);
$voterStmt->execute([':user_id' => $user_id]);
$voter = $voterStmt->fetch();

$is_face_enrolled = $voter['face_enrolled'] ?? 0;
$success = '';
$error = '';

// Handle face enrollment via AJAX
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Enrollment - <?php echo SITE_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-top: 40px;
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

        .card-header p {
            font-size: 14px;
            opacity: 0.9;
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

        #canvas {
            display: none;
        }

        .capture-preview {
            position: relative;
            display: inline-block;
        }

        .preview-img {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #667eea;
            margin: 20px auto;
            display: block;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-success:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-secondary:hover {
            background: #4b5563;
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

        .alert-info {
            background: #dbeafe;
            color: #3b82f6;
            border-left: 4px solid #3b82f6;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .status-enrolled {
            background: #d1fae5;
            color: #059669;
        }

        .status-not-enrolled {
            background: #fee2e2;
            color: #dc2626;
        }

        .instruction {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 12px;
            margin-top: 20px;
            font-size: 14px;
            color: #4b5563;
        }

        .instruction ul {
            margin-left: 20px;
            margin-top: 10px;
        }

        .instruction li {
            margin: 8px 0;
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

        .loading .spinner {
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

        .face-preview-area {
            text-align: center;
        }

        @media (max-width: 480px) {
            .card-body {
                padding: 24px;
            }
            
            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-face-smile"></i> Face Authentication Setup</h2>
                <p>Secure your account with face recognition</p>
            </div>
            <div class="card-body">
                <!-- Status -->
                <div class="text-center">
                    <?php if ($is_face_enrolled): ?>
                        <div class="status-badge status-enrolled">
                            <i class="fas fa-check-circle"></i> Face Already Enrolled
                        </div>
                    <?php else: ?>
                        <div class="status-badge status-not-enrolled">
                            <i class="fas fa-exclamation-triangle"></i> Face Not Enrolled Yet
                        </div>
                    <?php endif; ?>
                </div>

                <div id="alertMessage"></div>

                <?php if (!$is_face_enrolled): ?>
                    <!-- Face Enrollment Section -->
                    <div class="video-container">
                        <video id="video" width="100%" height="auto" autoplay muted></video>
                        <canvas id="canvas" style="display: none;"></canvas>
                    </div>

                    <div class="btn-group">
                        <button class="btn btn-primary" id="captureBtn">
                            <i class="fas fa-camera"></i> Capture Face
                        </button>
                        <button class="btn btn-secondary" id="retakeBtn" style="display: none;">
                            <i class="fas fa-redo"></i> Retake
                        </button>
                    </div>

                    <div id="previewArea" class="face-preview-area" style="display: none;">
                        <img id="capturedImage" class="preview-img">
                        <div class="btn-group">
                            <button class="btn btn-success" id="enrollBtn">
                                <i class="fas fa-save"></i> Enroll Face
                            </button>
                            <button class="btn btn-danger" id="cancelBtn">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </div>

                    <div class="instruction">
                        <i class="fas fa-info-circle"></i> <strong>Instructions:</strong>
                        <ul>
                            <li>Make sure your face is well-lit and visible</li>
                            <li>Look directly at the camera</li>
                            <li>Remove glasses or any face coverings</li>
                            <li>Keep a neutral expression</li>
                            <li>Face will be used to verify your identity during voting</li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Already Enrolled - Show options -->
                    <div class="instruction" style="text-align: center;">
                        <i class="fas fa-shield-alt" style="font-size: 48px; color: #10b981; margin-bottom: 15px; display: block;"></i>
                        <p>Your face is already enrolled in the system.</p>
                        <p>You can use face recognition to vote in elections.</p>
                        <button class="btn btn-primary" id="reEnrollBtn" style="margin-top: 15px;">
                            <i class="fas fa-sync"></i> Re-enroll Face
                        </button>
                    </div>
                    
                    <div id="reEnrollSection" style="display: none;">
                        <div class="video-container">
                            <video id="video2" width="100%" height="auto" autoplay muted></video>
                            <canvas id="canvas2" style="display: none;"></canvas>
                        </div>
                        <div class="btn-group">
                            <button class="btn btn-primary" id="captureBtn2">
                                <i class="fas fa-camera"></i> Capture New Face
                            </button>
                        </div>
                        <div id="previewArea2" style="display: none;" class="text-center">
                            <img id="capturedImage2" class="preview-img">
                            <div class="btn-group">
                                <button class="btn btn-success" id="updateEnrollBtn">
                                    <i class="fas fa-save"></i> Update Face
                                </button>
                                <button class="btn btn-danger" id="cancelEnrollBtn">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        let video = document.getElementById('video');
        let canvas = document.getElementById('canvas');
        let context = canvas.getContext('2d');
        let stream = null;
        let capturedImageData = null;

        // Access webcam
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: true })
                .then(function(streamObj) {
                    stream = streamObj;
                    video.srcObject = stream;
                    video.play();
                })
                .catch(function(err) {
                    showAlert('Unable to access camera. Please check permissions.', 'danger');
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

        // Capture face
        document.getElementById('captureBtn')?.addEventListener('click', function() {
            // Set canvas dimensions
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            
            // Draw video frame to canvas
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            // Get image data
            capturedImageData = canvas.toDataURL('image/jpeg', 0.8);
            
            // Show preview
            document.getElementById('capturedImage').src = capturedImageData;
            document.getElementById('previewArea').style.display = 'block';
            document.getElementById('retakeBtn').style.display = 'inline-block';
            this.style.display = 'none';
            
            // Stop video stream
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                video.style.display = 'none';
            }
        });

        // Retake
        document.getElementById('retakeBtn')?.addEventListener('click', function() {
            // Restart camera
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({ video: true })
                    .then(function(streamObj) {
                        stream = streamObj;
                        video.srcObject = stream;
                        video.play();
                        video.style.display = 'block';
                    });
            }
            
            document.getElementById('previewArea').style.display = 'none';
            this.style.display = 'none';
            document.getElementById('captureBtn').style.display = 'inline-block';
            capturedImageData = null;
        });

        // Enroll face
        document.getElementById('enrollBtn')?.addEventListener('click', function() {
            if (!capturedImageData) {
                showAlert('Please capture your face first', 'danger');
                return;
            }
            
            showLoading();
            
            // Send to server
            fetch('face-enroll-api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'enroll',
                    face_data: capturedImageData,
                    user_id: <?php echo $user_id; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showAlert('Face enrolled successfully!', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showAlert(data.message, 'danger');
                }
            })
            .catch(error => {
                hideLoading();
                showAlert('Error enrolling face. Please try again.', 'danger');
            });
        });

        // Cancel
        document.getElementById('cancelBtn')?.addEventListener('click', function() {
            document.getElementById('previewArea').style.display = 'none';
            document.getElementById('retakeBtn').style.display = 'none';
            document.getElementById('captureBtn').style.display = 'inline-block';
            capturedImageData = null;
            
            // Restart video if stopped
            if (!stream || !stream.active) {
                navigator.mediaDevices.getUserMedia({ video: true })
                    .then(function(streamObj) {
                        stream = streamObj;
                        video.srcObject = stream;
                        video.play();
                        video.style.display = 'block';
                    });
            }
        });

        // Re-enroll
        document.getElementById('reEnrollBtn')?.addEventListener('click', function() {
            document.getElementById('reEnrollSection').style.display = 'block';
            this.style.display = 'none';
            
            // Start camera for re-enroll
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({ video: true })
                    .then(function(streamObj) {
                        stream = streamObj;
                        const video2 = document.getElementById('video2');
                        video2.srcObject = stream;
                        video2.play();
                    });
            }
        });

        // Capture for re-enroll
        document.getElementById('captureBtn2')?.addEventListener('click', function() {
            const video2 = document.getElementById('video2');
            const canvas2 = document.getElementById('canvas2');
            const context2 = canvas2.getContext('2d');
            
            canvas2.width = video2.videoWidth;
            canvas2.height = video2.videoHeight;
            context2.drawImage(video2, 0, 0, canvas2.width, canvas2.height);
            
            const newFaceData = canvas2.toDataURL('image/jpeg', 0.8);
            document.getElementById('capturedImage2').src = newFaceData;
            document.getElementById('previewArea2').style.display = 'block';
            this.style.display = 'none';
            
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                video2.style.display = 'none';
            }
            
            // Store for update
            window.newFaceData = newFaceData;
        });

        // Update enrollment
        document.getElementById('updateEnrollBtn')?.addEventListener('click', function() {
            if (!window.newFaceData) {
                showAlert('Please capture your face first', 'danger');
                return;
            }
            
            showLoading();
            
            fetch('face-enroll-api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'update',
                    face_data: window.newFaceData,
                    user_id: <?php echo $user_id; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showAlert('Face updated successfully!', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showAlert(data.message, 'danger');
                }
            });
        });

        document.getElementById('cancelEnrollBtn')?.addEventListener('click', function() {
            document.getElementById('previewArea2').style.display = 'none';
            document.getElementById('captureBtn2').style.display = 'inline-block';
            window.location.reload();
        });
    </script>
</body>
</html>