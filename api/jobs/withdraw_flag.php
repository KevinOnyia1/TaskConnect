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

$userId = $_SESSION['user_id'];
$flagId = intval($_POST['flag_id'] ?? 0);

if (!$flagId) {
    echo json_encode(['success' => false, 'message' => 'Flag ID required']);
    exit();
}

$conn = getDBConnection();

// Only the original flagger can withdraw
$stmt = $conn->prepare("SELECT jf.id, jf.job_id FROM job_flags jf WHERE jf.id = ? AND jf.flagged_by = ? AND jf.status IN ('open','responded')");
$stmt->bind_param("ii", $flagId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Flag not found or you cannot withdraw it']);
    exit();
}

$flag = $result->fetch_assoc();

$conn->begin_transaction();
try {
    // Withdraw flag
    $stmt = $conn->prepare("UPDATE job_flags SET status = 'withdrawn', resolved_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $flagId);
    $stmt->execute();

    // Check if any other active flags on this job — if not, resume to in_progress
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM job_flags WHERE job_id = ? AND status IN ('open','responded')");
    $stmt->bind_param("i", $flag['job_id']);
    $stmt->execute();
    $remaining = $stmt->get_result()->fetch_assoc()['cnt'];

    if ($remaining === 0) {
        $stmt = $conn->prepare("UPDATE job_requests SET status = 'in_progress' WHERE id = ? AND status = 'disputed'");
        $stmt->bind_param("i", $flag['job_id']);
        $stmt->execute();
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Flag withdrawn. Job has resumed.']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to withdraw flag']);
}

$conn->close();
?>