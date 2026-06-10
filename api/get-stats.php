<?php
// api/get-stats.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$db = (new Database())->getConnection();
$role = $_SESSION['role'];

$stats = [];

if ($role === 'super_admin') {
    // Get organisation stats
    $orgQuery = "SELECT COUNT(*) as total, 
                        SUM(CASE WHEN plan_type = 'free' THEN 1 ELSE 0 END) as free,
                        SUM(CASE WHEN plan_type = 'basic' THEN 1 ELSE 0 END) as basic,
                        SUM(CASE WHEN plan_type = 'premium' THEN 1 ELSE 0 END) as premium,
                        SUM(CASE WHEN plan_type = 'enterprise' THEN 1 ELSE 0 END) as enterprise
                 FROM organisations";
    $stats['organisations'] = $db->query($orgQuery)->fetch(PDO::FETCH_ASSOC);
    
    // Get user stats
    $userQuery = "SELECT COUNT(*) as total,
                         SUM(CASE WHEN role = 'org_admin' THEN 1 ELSE 0 END) as admins,
                         SUM(CASE WHEN role = 'voter' THEN 1 ELSE 0 END) as voters
                  FROM users";
    $stats['users'] = $db->query($userQuery)->fetch(PDO::FETCH_ASSOC);
    
    // Get revenue
    $revenueQuery = "SELECT SUM(amount) as total, 
                            MONTH(created_at) as month 
                     FROM subscriptions 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                     GROUP BY MONTH(created_at)";
    $stats['revenue'] = $db->query($revenueQuery)->fetchAll(PDO::FETCH_ASSOC);
    
} elseif ($role === 'org_admin') {
    // Get organisation ID
    $orgQuery = "SELECT id FROM organisations WHERE admin_id = :admin_id";
    $orgStmt = $db->prepare($orgQuery);
    $orgStmt->execute([':admin_id' => $_SESSION['user_id']]);
    $orgId = $orgStmt->fetch(PDO::FETCH_ASSOC)['id'];
    
    // Get election stats
    $electionQuery = "SELECT COUNT(*) as total,
                             SUM(CASE WHEN status = 'ongoing' THEN 1 ELSE 0 END) as ongoing,
                             SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                             SUM(CASE WHEN status = 'upcoming' THEN 1 ELSE 0 END) as upcoming
                      FROM elections WHERE organisation_id = :org_id";
    $electionStmt = $db->prepare($electionQuery);
    $electionStmt->execute([':org_id' => $orgId]);
    $stats['elections'] = $electionStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get voter stats
    $voterQuery = "SELECT COUNT(*) as total FROM voters WHERE organisation_id = :org_id";
    $voterStmt = $db->prepare($voterQuery);
    $voterStmt->execute([':org_id' => $orgId]);
    $stats['voters']['total'] = $voterStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get vote stats
    $voteQuery = "SELECT COUNT(*) as total FROM votes v 
                  JOIN elections e ON v.election_id = e.id 
                  WHERE e.organisation_id = :org_id";
    $voteStmt = $db->prepare($voteQuery);
    $voteStmt->execute([':org_id' => $orgId]);
    $stats['votes'] = $voteStmt->fetch(PDO::FETCH_ASSOC)['total'];
}

echo json_encode(['success' => true, 'data' => $stats]);
?>