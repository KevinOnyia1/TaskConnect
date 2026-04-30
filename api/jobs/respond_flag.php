<?php
// api/jobs/respond_flag.php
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

$userId   = $_SESSION['user_id'];
$flagId   = intval($_POST['flag_id'] ?? 0);
$response = trim($_POST['response'] ?? '');

if (!$flagId || empty($response)) {
    echo json_encode(['success' => false, 'message' => 'Flag ID and response are required']);
    exit();
}

$conn = getDBConnection();

// Get flag — responder must be the OTHER party (not the flagger)
$stmt = $conn->prepare("
    SELECT jf.*, jr.customer_id, jr.assigned_handyman_id
    FROM job_flags jf
    INNER JOIN job_requests jr ON jf.job_id = jr.id
    WHERE jf.id = ? AND jf.status = 'open' AND jf.flagged_by != ?
    AND (jr.customer_id = ? OR jr.assigned_handyman_id = ?)
");
$stmt->bind_param("iiii", $flagId, $userId, $userId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Flag not found or you are not authorised to respond to it']);
    exit();
}

$stmt = $conn->prepare("UPDATE job_flags SET status = 'responded', response = ?, responded_by = ? WHERE id = ?");
$stmt->bind_param("sii", $response, $userId, $flagId);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Response submitted. The dispute is now under review. Both parties will be notified once resolved.'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit response']);
}

$conn->close();
?>