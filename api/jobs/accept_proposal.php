<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$customerId = $_SESSION['user_id'];
$proposalId = intval($_POST['proposal_id'] ?? 0);

if (empty($proposalId)) {
    echo json_encode(['success' => false, 'message' => 'Proposal ID required']);
    exit();
}

$conn = getDBConnection();

// Get proposal details and verify ownership
$stmt = $conn->prepare("
    SELECT jp.job_request_id, jp.handyman_id, jr.customer_id 
    FROM job_proposals jp
    INNER JOIN job_requests jr ON jp.job_request_id = jr.id
    WHERE jp.id = ?
");
$stmt->bind_param("i", $proposalId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Proposal not found']);
    exit();
}

$proposal = $result->fetch_assoc();

// Verify this job belongs to the customer
if ($proposal['customer_id'] != $customerId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Update proposal status to accepted
    $stmt = $conn->prepare("UPDATE job_proposals SET status = 'accepted' WHERE id = ?");
    $stmt->bind_param("i", $proposalId);
    $stmt->execute();
    
    // Reject all other proposals for this job
    $stmt = $conn->prepare("UPDATE job_proposals SET status = 'rejected' WHERE job_request_id = ? AND id != ?");
    $stmt->bind_param("ii", $proposal['job_request_id'], $proposalId);
    $stmt->execute();
    
    // Update job request status and assign handyman
    $stmt = $conn->prepare("UPDATE job_requests SET status = 'in_progress', assigned_handyman_id = ? WHERE id = ?");
    $stmt->bind_param("ii", $proposal['handyman_id'], $proposal['job_request_id']);
    $stmt->execute();
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Proposal accepted successfully']);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to accept proposal']);
}

$conn->close();
?>