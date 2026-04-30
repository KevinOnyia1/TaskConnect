<?php
session_start();
require_once '../../../config/database.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit();
}
$conn = getDBConnection();
$result = $conn->query("
    SELECT u.id, u.name, u.email, u.user_type, u.created_at,
           CASE WHEN u.user_type='customer' THEN (SELECT COUNT(*) FROM job_requests WHERE customer_id=u.id)
                WHEN u.user_type='handyman' THEN (SELECT completed_jobs FROM handyman_profiles WHERE user_id=u.id)
                ELSE 0 END AS job_count,
           (SELECT ROUND(AVG(rating),1) FROM ratings WHERE handyman_id=u.id) AS avg_rating
    FROM users u
    WHERE u.user_type != 'admin'
    ORDER BY u.created_at DESC
");
$users = [];
while ($row = $result->fetch_assoc()) $users[] = $row;
echo json_encode(['success'=>true,'users'=>$users]);
$conn->close();
?>