<?php
// voter/face-enroll-api.php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$user_id = $data['user_id'] ?? 0;
$face_data = $data['face_data'] ?? '';

if (!$user_id || !$face_data) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

if ($action === 'enroll' || $action === 'update') {
    // Save face data to database (in production, save to file and store path)
    // Remove base64 header
    $face_data = str_replace('data:image/jpeg;base64,', '', $face_data);
    $face_data = str_replace(' ', '+', $face_data);
    
    // Create directory if not exists
    $face_dir = __DIR__ . '/../assets/uploads/faces/';
    if (!file_exists($face_dir)) {
        mkdir($face_dir, 0777, true);
    }
    
    // Save face image
    $face_filename = 'face_' . $user_id . '_' . time() . '.jpg';
    $face_path = $face_dir . $face_filename;
    file_put_contents($face_path, base64_decode($face_data));
    
    // Update database
    $query = "UPDATE users SET face_enrolled = 1, face_data = :face_data WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        ':face_data' => $face_filename,
        ':user_id' => $user_id
    ]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Face enrolled successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>