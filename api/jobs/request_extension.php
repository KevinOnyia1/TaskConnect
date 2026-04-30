<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'handyman') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$handymanId       = $_SESSION['user_id'];
$jobId            = intval($_POST['job_id'] ?? 0);
$requestedHours   = floatval($_POST['requested_duration'] ?? 0);
$reason           = trim($_POST['reason'] ?? '');

if (!$jobId || $requestedHours <= 0 || empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Job ID, requested duration, and reason are required']);
    exit();
}

$conn = getDBConnection();

// Verify job is in_progress and assigned to this handyman
$stmt = $conn->prepare("SELECT id, assigned_handyman_id, estimated_duration FROM job_requests WHERE id = ? AND assigned_handyman_id = ? AND status = 'in_progress'");
$stmt->bind_param("ii", $jobId, $handymanId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Job not found or not assigned to you']);
    exit();
}

$job = $result->fetch_assoc();

// Check no pending extension already exists
$stmt = $conn->prepare("SELECT id FROM duration_extensions WHERE job_id = ? AND status = 'pending'");
$stmt->bind_param("i", $jobId);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'A pending extension request already exists for this job']);
    exit();
}

// Insert extension request
$originalDuration = $job['estimated_duration'];
$stmt = $conn->prepare("INSERT INTO duration_extensions (job_id, handyman_id, original_duration, requested_duration, reason) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iidds", $jobId, $handymanId, $originalDuration, $requestedHours, $reason);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Extension request sent to customer']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit extension request']);
}

$conn->close();
?>