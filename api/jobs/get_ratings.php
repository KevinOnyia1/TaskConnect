<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Get handyman ID from query string
$handymanId = intval($_GET['handyman_id'] ?? 0);

if (empty($handymanId)) {
    echo json_encode(['success' => false, 'message' => 'Handyman ID required']);
    exit();
}

$conn = getDBConnection();

// Get ratings for this handyman
$stmt = $conn->prepare("
    SELECT 
        r.rating,
        r.review,
        r.created_at,
        u.name as customer_name,
        jr.title as job_title,
        jr.category as job_category
    FROM ratings r
    INNER JOIN users u ON r.customer_id = u.id
    INNER JOIN job_requests jr ON r.job_id = jr.id
    WHERE r.handyman_id = ?
    ORDER BY r.created_at DESC
");
$stmt->bind_param("i", $handymanId);
$stmt->execute();
$result = $stmt->get_result();

$ratings = [];
while ($row = $result->fetch_assoc()) {
    $ratings[] = $row;
}

// Get average rating and count
$stmt = $conn->prepare("
    SELECT 
        AVG(rating) as avg_rating,
        COUNT(*) as total_ratings
    FROM ratings 
    WHERE handyman_id = ?
");
$stmt->bind_param("i", $handymanId);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

echo json_encode([
    'success' => true,
    'ratings' => $ratings,
    'average_rating' => round($stats['avg_rating'], 1),
    'total_ratings' => $stats['total_ratings']
]);

$conn->close();
?>