<?php
session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}

$jobId  = intval($_GET['job_id'] ?? 0);
$userId = $_SESSION['user_id'];

if (!$jobId) {
    echo json_encode(['success' => false, 'message' => 'Job ID required']); exit();
}

$conn = getDBConnection();

// Verify the requesting user is involved in this job (customer or assigned handyman)
$stmt = $conn->prepare("SELECT customer_id, assigned_handyman_id FROM job_requests WHERE id = ?");
$stmt->bind_param("i", $jobId);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job || ($job['customer_id'] != $userId && $job['assigned_handyman_id'] != $userId)) {
    echo json_encode(['success' => false, 'message' => 'Access denied']); exit();
}

$stmt = $conn->prepare("
    SELECT
        jf.id, jf.job_id, jf.flagged_by, jf.flag_category,
        jf.description, jf.status, jf.response,
        jf.responded_by, jf.response_deadline,
        jf.created_at, jf.resolved_at,
        uf.name  AS flagged_by_name,
        uf.user_type AS flagged_by_type,
        ur.name  AS responded_by_name,
        cu.name  AS customer_name,
        hu.name  AS handyman_name
    FROM job_flags jf
    INNER JOIN users uf ON jf.flagged_by = uf.id
    LEFT JOIN  users ur ON jf.responded_by = ur.id
    INNER JOIN job_requests jr ON jf.job_id = jr.id
    INNER JOIN users cu ON jr.customer_id = cu.id
    LEFT JOIN  users hu ON jr.assigned_handyman_id = hu.id
    WHERE jf.job_id = ?
    ORDER BY jf.created_at DESC
");
$stmt->bind_param("i", $jobId);
$stmt->execute();
$result = $stmt->get_result();

$flags = [];
while ($row = $result->fetch_assoc()) {
    $flags[] = $row;
}

echo json_encode(['success' => true, 'flags' => $flags]);
$conn->close();
?>