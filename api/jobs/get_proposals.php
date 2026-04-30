<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}

$jobRequestId = intval($_GET['job_request_id'] ?? 0);
if (!$jobRequestId) {
    echo json_encode(['success' => false, 'message' => 'Job request ID required']); exit();
}

$customerId = $_SESSION['user_id'];
$conn = getDBConnection();

// Verify job belongs to this customer AND get budget
$stmt = $conn->prepare("SELECT id, budget, category_id FROM job_requests WHERE id = ? AND customer_id = ?");
$stmt->bind_param("ii", $jobRequestId, $customerId);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();

if (!$job) {
    echo json_encode(['success' => false, 'message' => 'Job not found or does not belong to you']); exit();
}

// Detect whether new columns exist
$colCheck   = $conn->query("SHOW COLUMNS FROM job_proposals LIKE 'estimated_hours'");
$hasNewCols = $colCheck->num_rows > 0;

$extraSelect = $hasNewCols
    ? "jp.estimated_hours, jp.estimated_total,"
    : "jp.proposed_duration AS estimated_hours, ROUND(jp.proposed_rate * COALESCE(jp.proposed_duration,0), 2) AS estimated_total,";

$stmt = $conn->prepare("
    SELECT
        jp.id,
        jp.proposal_message,
        jp.proposed_rate,
        $extraSelect
        jp.status,
        jp.created_at,
        jp.handyman_id,
        u.name        AS handyman_name,
        u.email       AS handyman_email,
        hp.skills,
        hp.rating,
        hp.completed_jobs,
        hp.hourly_rate,
        hp.bio,
        GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ') AS category_skills
    FROM job_proposals jp
    INNER JOIN users u ON jp.handyman_id = u.id
    INNER JOIN handyman_profiles hp ON u.id = hp.user_id
    LEFT JOIN handyman_categories hc ON hc.user_id = u.id
    LEFT JOIN categories c ON hc.category_id = c.id
    WHERE jp.job_request_id = ?
    GROUP BY jp.id
    ORDER BY
        CASE WHEN jp.status = 'pending' THEN 0 ELSE 1 END,
        jp.estimated_total ASC,
        jp.created_at ASC
");
$stmt->bind_param("i", $jobRequestId);
$stmt->execute();
$result = $stmt->get_result();

$proposals = [];
while ($row = $result->fetch_assoc()) {
    // Use category_skills if populated (new system), fall back to skills text
    $row['skills']        = $row['category_skills'] ?: $row['skills'];
    $row['over_budget']   = ($job['budget'] && $row['estimated_total'] > $job['budget']);
    $row['estimated_total'] = floatval($row['estimated_total']);
    $row['estimated_hours'] = floatval($row['estimated_hours']);
    $row['proposed_rate']   = floatval($row['proposed_rate']);
    $row['rating']          = floatval($row['rating']);
    $proposals[] = $row;
}

// Market average
$marketData = null;
if ($job['category_id']) {
    $stmt = $conn->prepare("
        SELECT
            ROUND(AVG(jp.proposed_rate), 2)                                          AS avg_rate,
            ROUND(AVG(COALESCE(jp.estimated_hours, jp.proposed_duration)), 1)        AS avg_hours,
            ROUND(AVG(COALESCE(jp.estimated_total, jp.proposed_rate * jp.proposed_duration)), 2) AS avg_total,
            COUNT(*) AS sample_size
        FROM job_proposals jp
        INNER JOIN job_requests jr ON jp.job_request_id = jr.id
        WHERE jr.category_id = ?
        AND jp.created_at > DATE_SUB(NOW(), INTERVAL 90 DAY)
    ");
    $stmt->bind_param("i", $job['category_id']);
    $stmt->execute();
    $md = $stmt->get_result()->fetch_assoc();
    if ($md && $md['sample_size'] >= 3) $marketData = $md;
}

echo json_encode([
    'success'     => true,
    'proposals'   => $proposals,
    'job_budget'  => $job['budget'] ? floatval($job['budget']) : null,
    'market_data' => $marketData,
]);
$conn->close();
?>