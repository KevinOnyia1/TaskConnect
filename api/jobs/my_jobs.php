<?php
session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'handyman') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}

$handymanId = $_SESSION['user_id'];
$conn = getDBConnection();

// Check if category_id column exists on job_requests
$colCheck = $conn->query("SHOW COLUMNS FROM job_requests LIKE 'category_id'");
$hasCatId = $colCheck->num_rows > 0;

// Check if handyman has any category registrations
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM handyman_categories WHERE user_id = ?");
$stmt->bind_param("i", $handymanId);
$stmt->execute();
$totalCats = $stmt->get_result()->fetch_assoc()['cnt'];

// Check if new proposal columns exist
$colCheck2 = $conn->query("SHOW COLUMNS FROM job_proposals LIKE 'estimated_hours'");
$hasNewProposalCols = $colCheck2->num_rows > 0;

$proposalSelect = $hasNewProposalCols
    ? "jp.proposed_rate, jp.estimated_hours, jp.estimated_total,"
    : "jp.proposed_rate, jp.proposed_duration AS estimated_hours, (jp.proposed_rate * jp.proposed_duration) AS estimated_total,";

// Check flag columns
$flagJoin = "";
$flagSelect = "NULL AS flag_id, NULL AS flag_status, NULL AS flag_category, NULL AS flag_flagged_by";
$flagColCheck = $conn->query("SHOW TABLES LIKE 'job_flags'");
if ($flagColCheck->num_rows > 0) {
    $flagSelect = "jf.id AS flag_id, jf.status AS flag_status, jf.flag_category, jf.flagged_by AS flag_flagged_by";
    $flagJoin = "LEFT JOIN job_flags jf ON jf.job_id = jr.id AND jf.status IN ('open','responded')";
}

$extJoin = "";
$extSelect = "NULL AS pending_extension_id, NULL AS extension_status";
$extColCheck = $conn->query("SHOW TABLES LIKE 'duration_extensions'");
if ($extColCheck->num_rows > 0) {
    $extSelect = "de.id AS pending_extension_id, de.status AS extension_status";
    $extJoin = "LEFT JOIN duration_extensions de ON de.job_id = jr.id AND de.handyman_id = ? AND de.status = 'pending'";
}

if ($totalCats === 0 || !$hasCatId) {
    // Legacy: show all open jobs
    $whereClause = "jr.status = 'open' OR jr.assigned_handyman_id = ?";
    $query = "
        SELECT jr.id, jr.title, jr.description, jr.category, jr.location, jr.budget,
               jr.status, jr.created_at, jr.assigned_handyman_id,
               u.name AS customer_name, u.email AS customer_email,
               $proposalSelect
               (SELECT COUNT(*) FROM job_proposals WHERE job_request_id = jr.id AND handyman_id = ?) AS my_proposal_count,
               '📋' AS category_icon,
               $extSelect,
               $flagSelect
        FROM job_requests jr
        INNER JOIN users u ON jr.customer_id = u.id
        LEFT JOIN job_proposals jp ON jp.job_request_id = jr.id AND jp.handyman_id = ?
        $extJoin
        $flagJoin
        WHERE ($whereClause)
        ORDER BY jr.created_at DESC
    ";
    $paramCount = $extJoin ? 4 : 3;
    $stmt = $conn->prepare($query);
    if ($extJoin) {
        $stmt->bind_param("iiii", $handymanId, $handymanId, $handymanId, $handymanId);
    } else {
        $stmt->bind_param("iii", $handymanId, $handymanId, $handymanId);
    }
} else {
    // Category-filtered
    $query = "
        SELECT jr.id, jr.title, jr.description, jr.category, jr.location, jr.budget,
               jr.status, jr.created_at, jr.assigned_handyman_id,
               u.name AS customer_name, u.email AS customer_email,
               $proposalSelect
               (SELECT COUNT(*) FROM job_proposals WHERE job_request_id = jr.id AND handyman_id = ?) AS my_proposal_count,
               COALESCE(c.icon, '📋') AS category_icon,
               $extSelect,
               $flagSelect
        FROM job_requests jr
        INNER JOIN users u ON jr.customer_id = u.id
        LEFT JOIN categories c ON jr.category_id = c.id
        LEFT JOIN job_proposals jp ON jp.job_request_id = jr.id AND jp.handyman_id = ?
        $extJoin
        $flagJoin
        WHERE (
            (jr.status = 'open' AND jr.category_id IN (SELECT category_id FROM handyman_categories WHERE user_id = ?))
            OR jr.assigned_handyman_id = ?
        )
        ORDER BY jr.created_at DESC
    ";
    $stmt = $conn->prepare($query);
    if ($extJoin) {
        $stmt->bind_param("iiiii", $handymanId, $handymanId, $handymanId, $handymanId, $handymanId);
    } else {
        $stmt->bind_param("iiii", $handymanId, $handymanId, $handymanId, $handymanId);
    }
}

$stmt->execute();
$result = $stmt->get_result();
$jobs = [];
while ($row = $result->fetch_assoc()) {
    $jobs[] = $row;
}

echo json_encode(['success' => true, 'jobs' => $jobs]);
$conn->close();
?>