<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in and is a handyman
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'handyman') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get form data
$jobId = intval($_POST['job_id'] ?? 0);
$status = $_POST['status'] ?? '';

// Validate status (must be accepted or rejected)
if (!in_array($status, ['accepted', 'rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit();
}

$handymanId = $_SESSION['user_id'];
$conn = getDBConnection();

// Update job status (only if it belongs to this handyman)
$stmt = $conn->prepare("UPDATE job_requests SET status = ? WHERE id = ? AND handyman_id = ?");
$stmt->bind_param("sii", $status, $jobId, $handymanId);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Job status updated']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update status']);
}

$conn->close();
?>