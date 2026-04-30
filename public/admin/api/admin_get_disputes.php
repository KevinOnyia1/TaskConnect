<?php
session_start();
require_once '../../../config/database.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit();
}
$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT jf.*,
           uf.name AS flagged_by_name, uf.user_type AS flagged_by_type,
           ur.name AS responded_by_name,
           jr.title AS job_title, jr.status AS job_status,
           cu.name AS customer_name, hu.name AS handyman_name
    FROM job_flags jf
    INNER JOIN users uf ON jf.flagged_by = uf.id
    LEFT JOIN users ur ON jf.responded_by = ur.id
    INNER JOIN job_requests jr ON jf.job_id = jr.id
    INNER JOIN users cu ON jr.customer_id = cu.id
    LEFT JOIN users hu ON jr.assigned_handyman_id = hu.id
    ORDER BY jf.created_at DESC
");
$stmt->execute();
$result = $stmt->get_result();
$disputes = [];
while ($row = $result->fetch_assoc()) $disputes[] = $row;
echo json_encode(['success'=>true,'disputes'=>$disputes]);
$conn->close();
?>