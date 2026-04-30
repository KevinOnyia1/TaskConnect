<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

$categoryId = intval($_GET['category_id'] ?? 0);

if (!$categoryId) {
    echo json_encode(['success' => false, 'message' => 'Category ID required']);
    exit();
}

$conn = getDBConnection();

$stmt = $conn->prepare("
    SELECT 
        ROUND(AVG(jp.proposed_rate), 2)   AS avg_rate,
        ROUND(AVG(jp.estimated_hours), 1) AS avg_hours,
        ROUND(AVG(jp.estimated_total), 2) AS avg_total,
        COUNT(*)                           AS sample_size
    FROM job_proposals jp
    INNER JOIN job_requests jr ON jp.job_request_id = jr.id
    WHERE jr.category_id = ?
    AND jp.status IN ('accepted', 'pending')
    AND jp.created_at > DATE_SUB(NOW(), INTERVAL 90 DAY)
");
$stmt->bind_param("i", $categoryId);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

// Only return if enough data points (avoids misleading 1-sample averages)
if ($data && $data['sample_size'] >= 3) {
    echo json_encode(['success' => true, 'market_data' => $data]);
} else {
    echo json_encode(['success' => true, 'market_data' => null]);
}

$conn->close();
?>