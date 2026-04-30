<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in JSON response

// Log errors to a variable
$errors = [];

try {
    // Check authentication
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit();
    }

    // Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit();
    }

    $customerId = $_SESSION['user_id'];
    $jobId = intval($_POST['job_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $review = trim($_POST['review'] ?? '');

    // Validate inputs
    if (empty($jobId)) {
        echo json_encode(['success' => false, 'message' => 'Job ID is required']);
        exit();
    }

    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
        exit();
    }

    $conn = getDBConnection();

    // Check if job exists, is completed, and belongs to this customer
    $stmt = $conn->prepare("
        SELECT assigned_handyman_id, status 
        FROM job_requests 
        WHERE id = ? AND customer_id = ?
    ");
    $stmt->bind_param("ii", $jobId, $customerId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Job not found or does not belong to you']);
        exit();
    }

    $job = $result->fetch_assoc();

    if ($job['status'] !== 'completed') {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Job must be completed before rating']);
        exit();
    }

    if (empty($job['assigned_handyman_id'])) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'No handyman assigned to this job']);
        exit();
    }

    $handymanId = $job['assigned_handyman_id'];

    // Check if rating already exists
    $stmt = $conn->prepare("SELECT id FROM ratings WHERE job_id = ?");
    $stmt->bind_param("i", $jobId);
    $stmt->execute();
    $existingRating = $stmt->get_result();

    if ($existingRating->num_rows > 0) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'You have already rated this job']);
        exit();
    }

    // Insert rating
    $stmt = $conn->prepare("
        INSERT INTO ratings (job_id, handyman_id, customer_id, rating, review, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    if (!$stmt) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit();
    }
    
    $stmt->bind_param("iiiis", $jobId, $handymanId, $customerId, $rating, $review);

    if (!$stmt->execute()) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Failed to insert rating: ' . $stmt->error]);
        exit();
    }

    // Update handyman's average rating
    $stmt = $conn->prepare("
        UPDATE handyman_profiles 
        SET rating = (
            SELECT AVG(rating) 
            FROM ratings 
            WHERE handyman_id = ?
        )
        WHERE user_id = ?
    ");
    
    if (!$stmt) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Database error updating average: ' . $conn->error]);
        exit();
    }
    
    $stmt->bind_param("ii", $handymanId, $handymanId);
    $stmt->execute();
    
    $conn->close();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Rating submitted successfully!'
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>