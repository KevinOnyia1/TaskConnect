<?php
session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}

$customerId = $_SESSION['user_id'];
$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT
        jr.*,
        COALESCE(c.icon, '📋') AS category_icon,
        COALESCE(c.name, jr.category) AS category_display,
        u.name AS assigned_handyman_name,
        r.rating, r.review,
        de.id AS extension_id,
        de.requested_duration AS extension_requested_hours,
        de.reason AS extension_reason,
        de.status AS extension_status,
        jf.id AS flag_id,
        jf.flag_category,
        jf.status AS flag_status,
        jf.flagged_by AS flag_flagged_by
    FROM job_requests jr
    LEFT JOIN categories c ON jr.category_id = c.id
    LEFT JOIN users u ON jr.assigned_handyman_id = u.id
    LEFT JOIN ratings r ON jr.id = r.job_id
    LEFT JOIN duration_extensions de ON jr.id = de.job_id AND de.status = 'pending'
    LEFT JOIN job_flags jf ON jr.id = jf.job_id AND jf.status IN ('open','responded')
    WHERE jr.customer_id = ?
    ORDER BY jr.created_at DESC
");
$stmt->bind_param("i", $customerId);
$stmt->execute();
$result = $stmt->get_result();

$jobs = [];
while ($row = $result->fetch_assoc()) {
    // Normalise category display
    $row['category'] = $row['category_display'] ?? $row['category'];
    $jobs[] = $row;
}

echo json_encode(['success' => true, 'jobs' => $jobs]);
$conn->close();
?>