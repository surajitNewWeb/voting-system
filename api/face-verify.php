<?php
// api/face-verify.php
header('Content-Type: application/json');
require_once '../config/config.php';

$input = json_decode(file_get_contents('php://input'), true);
$imageData = $input['image'] ?? '';
$userId = $input['user_id'] ?? $_SESSION['user_id'] ?? null;

if (!$imageData || !$userId) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit();
}

// Remove base64 header
$imageData = str_replace('data:image/jpeg;base64,', '', $imageData);
$imageData = str_replace(' ', '+', $imageData);
$imageBinary = base64_decode($imageData);

// Save temporary image
$tempFile = sys_get_temp_dir() . '/face_' . uniqid() . '.jpg';
file_put_contents($tempFile, $imageBinary);

// Call Python face recognition API
$ch = curl_init(FACE_API_URL . '/verify');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'image_path' => $tempFile,
    'user_id' => $userId
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Clean up
unlink($tempFile);

if ($httpCode === 200) {
    $result = json_decode($response, true);
    
    if ($result['verified']) {
        // Update user face verification status
        $db = (new Database())->getConnection();
        $updateQuery = "UPDATE users SET face_enrolled = TRUE, face_verified = TRUE WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([':id' => $userId]);
        
        echo json_encode(['success' => true, 'verified' => true, 'confidence' => $result['confidence']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Face verification failed', 'confidence' => $result['confidence']]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Face recognition service unavailable']);
}
?>