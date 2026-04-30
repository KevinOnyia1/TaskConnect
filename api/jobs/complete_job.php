<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method. Use POST.']);
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in. Please login first.']);
    exit();
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];
$jobId = intval($_POST['job_id'] ?? 0);

if (empty($jobId)) {
    echo json_encode(['success' => false, 'message' => 'Job ID is required. Received: ' . ($jobId ?? 'nothing')]);
    exit();
}

try {
    $conn = getDBConnection();
    
    // Get job details
    $stmt = $conn->prepare("SELECT customer_id, assigned_handyman_id, status FROM job_requests WHERE id = ?");
    $stmt->bind_param("i", $jobId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Job #' . $jobId . ' not found in database.']);
        exit();
    }
    
    $job = $result->fetch_assoc();
    
    // Verify authorization
    $authorized = false;
    $authReason = '';
    
    if ($userType === 'customer' && $job['customer_id'] == $userId) {
        $authorized = true;
        $authReason = 'You are the customer';
    }
    
    if ($userType === 'handyman' && $job['assigned_handyman_id'] == $userId) {
        $authorized = true;
        $authReason = 'You are the assigned handyman';
    }
    
    if (!$authorized) {
        echo json_encode([
            'success' => false, 
            'message' => 'Not authorized. Your ID: ' . $userId . ', Customer ID: ' . $job['customer_id'] . ', Handyman ID: ' . $job['assigned_handyman_id']
        ]);
        exit();
    }
    
    // Check if job is in progress
    if ($job['status'] !== 'in_progress') {
        echo json_encode([
            'success' => false, 
            'message' => 'Job must be "in_progress" to complete. Current status: "' . $job['status'] . '"'
        ]);
        exit();
    }
    
    // Update job status to completed
    $stmt = $conn->prepare("UPDATE job_requests SET status = 'completed' WHERE id = ?");
    $stmt->bind_param("i", $jobId);
    
    if (!$stmt->execute()) {
        echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $stmt->error]);
        exit();
    }
    
    // Update handyman's completed jobs count
    if ($job['assigned_handyman_id']) {
        $stmt = $conn->prepare("UPDATE handyman_profiles SET completed_jobs = completed_jobs + 1 WHERE user_id = ?");
        $stmt->bind_param("i", $job['assigned_handyman_id']);
        $stmt->execute();
    }
    
    echo json_encode(['success' => true, 'message' => 'Job marked as completed successfully! (' . $authReason . ')']);
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>