<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in and is a handyman
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'handyman') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$handymanId = $_SESSION['user_id'];
$conn = getDBConnection();

// Get all proposals 
$query = "
    SELECT 
        jp.id as proposal_id,
        jp.proposal_message,
        jp.proposed_rate,
        jp.status as proposal_status,
        jp.created_at as proposal_created_at,
        jr.id as job_id,
        jr.title as job_title,
        jr.description as job_description,
        jr.category as job_category,
        jr.location as job_location,
        jr.budget as job_budget,
        jr.status as job_status,
        u.name as customer_name,
        u.email as customer_email
    FROM job_proposals jp
    INNER JOIN job_requests jr ON jp.job_request_id = jr.id
    INNER JOIN users u ON jr.customer_id = u.id
    WHERE jp.handyman_id = ?
    ORDER BY jp.created_at DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $handymanId);
$stmt->execute();
$result = $stmt->get_result();

$proposals = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $proposals[] = $row;
    }
}

echo json_encode(['success' => true, 'proposals' => $proposals]);

$conn->close();
?>