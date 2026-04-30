<?php
session_start();
require_once '../../../config/database.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit();
}
$conn = getDBConnection();
$result = $conn->query("
    SELECT jr.id, jr.title, jr.category, jr.status, jr.budget, jr.created_at,
           cu.name AS customer_name,
           hu.name AS handyman_name,
           (SELECT COUNT(*) FROM job_proposals WHERE job_request_id=jr.id) AS proposal_count,
           (SELECT COUNT(*) FROM job_flags WHERE job_id=jr.id AND status IN ('open','responded')) AS active_flags
    FROM job_requests jr
    INNER JOIN users cu ON jr.customer_id=cu.id
    LEFT JOIN users hu ON jr.assigned_handyman_id=hu.id
    ORDER BY jr.created_at DESC
");
$jobs = [];
while ($row = $result->fetch_assoc()) $jobs[] = $row;
echo json_encode(['success'=>true,'jobs'=>$jobs]);
$conn->close();
?>