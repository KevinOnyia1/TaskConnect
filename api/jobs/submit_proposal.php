<?php
session_start();
require_once '../../config/database.php';
require_once '../../core/validation.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'handyman') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']); exit();
}

$handymanId      = $_SESSION['user_id'];
$jobRequestId    = intval($_POST['job_request_id'] ?? 0);
$proposalMessage = sanitizeInput($_POST['proposal_message'] ?? '');
$proposedRate    = floatval($_POST['proposed_rate'] ?? 0);
$estimatedHours  = floatval($_POST['estimated_hours'] ?? 0);

if (!$jobRequestId || empty($proposalMessage)) {
    echo json_encode(['success' => false, 'message' => 'Job ID and proposal message are required']); exit();
}
if ($proposedRate <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid hourly rate']); exit();
}
if ($estimatedHours <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please enter your estimated hours']); exit();
}

$estimatedTotal = round($proposedRate * $estimatedHours, 2);
$conn = getDBConnection();

$stmt = $conn->prepare("SELECT id, status, category, category_id FROM job_requests WHERE id = ? AND status = 'open'");
$stmt->bind_param("i", $jobRequestId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Job not found or no longer open']); exit();
}
$job = $result->fetch_assoc();

// Category check — allow legacy handymen with no handyman_categories entries
$hasCategory = false;
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM handyman_categories WHERE user_id = ?");
$stmt->bind_param("i", $handymanId);
$stmt->execute();
$totalCats = $stmt->get_result()->fetch_assoc()['cnt'];

if ($totalCats === 0) {
    $hasCategory = true; // legacy account
} elseif ($job['category_id']) {
    $stmt = $conn->prepare("SELECT id FROM handyman_categories WHERE user_id = ? AND category_id = ?");
    $stmt->bind_param("ii", $handymanId, $job['category_id']);
    $stmt->execute();
    $hasCategory = $stmt->get_result()->num_rows > 0;
} else {
    $stmt = $conn->prepare("SELECT hc.id FROM handyman_categories hc INNER JOIN categories c ON hc.category_id = c.id WHERE hc.user_id = ? AND c.name = ?");
    $stmt->bind_param("is", $handymanId, $job['category']);
    $stmt->execute();
    $hasCategory = $stmt->get_result()->num_rows > 0;
}

if (!$hasCategory) {
    echo json_encode(['success' => false, 'message' => 'This job category does not match your registered skills']); exit();
}

$stmt = $conn->prepare("SELECT id FROM job_proposals WHERE job_request_id = ? AND handyman_id = ?");
$stmt->bind_param("ii", $jobRequestId, $handymanId);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'You have already submitted a proposal for this job']); exit();
}

// Check if new columns exist and insert accordingly
$colCheck = $conn->query("SHOW COLUMNS FROM job_proposals LIKE 'estimated_hours'");
$hasNewCols = $colCheck->num_rows > 0;

if ($hasNewCols) {
    $stmt = $conn->prepare("INSERT INTO job_proposals (job_request_id, handyman_id, proposal_message, proposed_rate, proposed_duration, estimated_hours, estimated_total) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisdddd", $jobRequestId, $handymanId, $proposalMessage, $proposedRate, $estimatedHours, $estimatedHours, $estimatedTotal);
} else {
    $stmt = $conn->prepare("INSERT INTO job_proposals (job_request_id, handyman_id, proposal_message, proposed_rate, proposed_duration) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisdd", $jobRequestId, $handymanId, $proposalMessage, $proposedRate, $estimatedHours);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Proposal submitted successfully', 'estimated_total' => $estimatedTotal]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit proposal']);
}
$conn->close();
?>