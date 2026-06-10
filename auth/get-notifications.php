<?php
// api/get-notifications.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$db = (new Database())->getConnection();

$query = "SELECT * FROM notifications 
          WHERE user_id = :user_id 
          ORDER BY created_at DESC 
          LIMIT 20";
$stmt = $db->prepare($query);
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread count
$countQuery = "SELECT COUNT(*) as unread FROM notifications 
               WHERE user_id = :user_id AND is_read = 0";
$countStmt = $db->prepare($countQuery);
$countStmt->execute([':user_id' => $_SESSION['user_id']]);
$unreadCount = $countStmt->fetch(PDO::FETCH_ASSOC)['unread'];

echo json_encode([
    'success' => true,
    'notifications' => $notifications,
    'unread_count' => $unreadCount
]);
?>