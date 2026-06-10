<?php
// voter/download-receipt.php
require_once '../config/config.php';
require_once '../vendor/autoload.php';

if (!isLoggedIn() || !isVoter()) {
    redirect('auth/login.php');
}

$vote_id = $_GET['vote_id'] ?? '';

if (empty($vote_id)) {
    redirect('history.php');
}

$db = (new Database())->getConnection();

// Get vote details
$query = "SELECT v.*, e.title as election_title, e.start_date, e.end_date, 
          c.name as candidate_name, c.position, 
          o.name as organisation_name,
          u.full_name as voter_name
          FROM votes v 
          JOIN elections e ON v.election_id = e.id 
          JOIN candidates c ON v.candidate_id = c.id 
          JOIN organisations o ON e.organisation_id = o.id
          JOIN voters vt ON v.voter_id = vt.id
          JOIN users u ON vt.user_id = u.id
          WHERE v.vote_id = :vote_id AND u.id = :user_id";
$stmt = $db->prepare($query);
$stmt->execute([':vote_id' => $vote_id, ':user_id' => $_SESSION['user_id']]);
$vote = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vote) {
    redirect('history.php');
}

// Generate PDF receipt
$pdf = new Dompdf\Dompdf();

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Voting Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 40px;
        }
        .receipt {
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 30px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #667eea;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .title {
            font-size: 28px;
            color: #667eea;
            margin-bottom: 10px;
        }
        .receipt-no {
            font-size: 14px;
            color: #666;
        }
        .content {
            margin: 20px 0;
        }
        .row {
            margin: 10px 0;
            display: flex;
        }
        .label {
            width: 150px;
            font-weight: bold;
            color: #555;
        }
        .value {
            flex: 1;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #999;
        }
        .signature {
            margin-top: 40px;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <div class="title">VOTING RECEIPT</div>
            <div class="receipt-no">Receipt No: ' . $vote['vote_id'] . '</div>
        </div>
        
        <div class="content">
            <div class="row">
                <div class="label">Voter Name:</div>
                <div class="value">' . htmlspecialchars($vote['voter_name']) . '</div>
            </div>
            <div class="row">
                <div class="label">Organisation:</div>
                <div class="value">' . htmlspecialchars($vote['organisation_name']) . '</div>
            </div>
            <div class="row">
                <div class="label">Election:</div>
                <div class="value">' . htmlspecialchars($vote['election_title']) . '</div>
            </div>
            <div class="row">
                <div class="label">Voted For:</div>
                <div class="value">' . htmlspecialchars($vote['candidate_name']) . ' (' . htmlspecialchars($vote['position']) . ')</div>
            </div>
            <div class="row">
                <div class="label">Date & Time:</div>
                <div class="value">' . date('F d, Y - h:i A', strtotime($vote['created_at'])) . '</div>
            </div>
            <div class="row">
                <div class="label">Transaction Hash:</div>
                <div class="value">' . substr($vote['vote_hash'], 0, 20) . '...</div>
            </div>
        </div>
        
        <div class="signature">
            <div>Authorized Signature</div>
            <div style="margin-top: 10px;">___________________</div>
        </div>
        
        <div class="footer">
            This is an electronically generated receipt. This serves as proof of your vote.
        </div>
    </div>
</body>
</html>';

$pdf->loadHtml($html);
$pdf->setPaper('A4', 'portrait');
$pdf->render();

$pdf->stream("voting_receipt_{$vote_id}.pdf", array("Attachment" => true));
exit();
?>