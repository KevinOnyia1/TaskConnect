<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$userId      = $_SESSION['user_id'];
$userType    = $_SESSION['user_type'];
$jobId       = intval($_POST['job_id'] ?? 0);
$flagCat     = $_POST['flag_category'] ?? '';
$description = trim($_POST['description'] ?? '');

$validCategories = ['scope_dispute', 'no_show', 'payment_issue', 'unsafe_behavior', 'job_abandoned', 'poor_quality', 'other'];

if (!$jobId || !in_array($flagCat, $validCategories) || empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Job ID, flag category, and description are required']);
    exit();
}

$conn = getDBConnection();

// Verify user is part of this job
if ($userType === 'customer') {
    $stmt = $conn->prepare("SELECT id, status, assigned_handyman_id FROM job_requests WHERE id = ? AND customer_id = ?");
    $stmt->bind_param("ii", $jobId, $userId);
} else {
    $stmt = $conn->prepare("SELECT id, status, assigned_handyman_id FROM job_requests WHERE id = ? AND assigned_handyman_id = ?");
    $stmt->bind_param("ii", $jobId, $userId);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Job not found or you are not part of this job']);
    exit();
}

$job = $result->fetch_assoc();

if (!in_array($job['status'], ['in_progress', 'disputed'])) {
    echo json_encode(['success' => false, 'message' => 'Only in-progress jobs can be flagged']);
    exit();
}

// Check no active flag already
$stmt = $conn->prepare("SELECT id FROM job_flags WHERE job_id = ? AND flagged_by = ? AND status IN ('open','responded')");
$stmt->bind_param("ii", $jobId, $userId);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'You already have an active flag on this job']);
    exit();
}

$deadline = date('Y-m-d H:i:s', strtotime('+48 hours'));

$conn->begin_transaction();
try {
    // Insert flag
    $stmt = $conn->prepare("INSERT INTO job_flags (job_id, flagged_by, flag_category, description, response_deadline) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $jobId, $userId, $flagCat, $description, $deadline);
    $stmt->execute();

    // Set job to disputed
    $stmt = $conn->prepare("UPDATE job_requests SET status = 'disputed' WHERE id = ?");
    $stmt->bind_param("i", $jobId);
    $stmt->execute();

    $conn->commit();
    echo json_encode([
        'success' => true,
        'message' => 'Job flagged. The other party has 48 hours to respond. The job is now paused until the dispute is resolved.'
    ]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to submit flag']);
}

$conn->close();
?>