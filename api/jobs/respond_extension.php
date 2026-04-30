<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$customerId   = $_SESSION['user_id'];
$extensionId  = intval($_POST['extension_id'] ?? 0);
$response     = $_POST['response'] ?? '';

if (!$extensionId || !in_array($response, ['approved', 'declined'])) {
    echo json_encode(['success' => false, 'message' => 'Extension ID and valid response (approved/declined) required']);
    exit();
}

$conn = getDBConnection();

// Verify extension belongs to a job owned by this customer
$stmt = $conn->prepare("
    SELECT de.id, de.job_id, de.requested_duration, jr.customer_id
    FROM duration_extensions de
    INNER JOIN job_requests jr ON de.job_id = jr.id
    WHERE de.id = ? AND de.status = 'pending' AND jr.customer_id = ?
");
$stmt->bind_param("ii", $extensionId, $customerId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Extension request not found']);
    exit();
}

$extension = $result->fetch_assoc();

$conn->begin_transaction();

try {
    // Update extension status
    $stmt = $conn->prepare("UPDATE duration_extensions SET status = ?, responded_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $response, $extensionId);
    $stmt->execute();

    // If approved, update job's estimated_duration
    if ($response === 'approved') {
        $stmt = $conn->prepare("UPDATE job_requests SET estimated_duration = ? WHERE id = ?");
        $stmt->bind_param("di", $extension['requested_duration'], $extension['job_id']);
        $stmt->execute();
    }

    $conn->commit();
    $msg = $response === 'approved' ? 'Extension approved. Job duration updated.' : 'Extension declined.';
    echo json_encode(['success' => true, 'message' => $msg]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to process response']);
}

$conn->close();
?>