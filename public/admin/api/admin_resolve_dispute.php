<?php
session_start();
require_once '../../../config/database.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'message'=>'Invalid method']); exit();
}

$flagId   = intval($_POST['flag_id'] ?? 0);
$status   = $_POST['status'] ?? 'resolved'; 
$decision = $_POST['decision'] ?? 'neutral'; 
$note     = trim($_POST['note'] ?? '');

if (!$flagId) { echo json_encode(['success'=>false,'message'=>'Flag ID required']); exit(); }

$conn = getDBConnection();

// Get flag + job info
$stmt = $conn->prepare("SELECT jf.job_id, jf.status AS flag_status FROM job_flags jf WHERE jf.id = ?");
$stmt->bind_param("i", $flagId);
$stmt->execute();
$flag = $stmt->get_result()->fetch_assoc();
if (!$flag) { echo json_encode(['success'=>false,'message'=>'Flag not found']); exit(); }

$conn->begin_transaction();
try {
    // Update flag
    $resolvedAt = date('Y-m-d H:i:s');
    $fullNote = $note ? "[Admin: $note] Decision: $decision" : "Decision: $decision";
    $stmt = $conn->prepare("UPDATE job_flags SET status=?, response=?, responded_by=?, resolved_at=? WHERE id=?");
    $stmt->bind_param("ssisi", $status, $fullNote, $_SESSION['user_id'], $resolvedAt, $flagId);
    $stmt->execute();

    // Check if any other active flags on this job
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM job_flags WHERE job_id=? AND status IN ('open','responded') AND id!=?");
    $stmt->bind_param("ii", $flag['job_id'], $flagId);
    $stmt->execute();
    $remaining = $stmt->get_result()->fetch_assoc()['cnt'];

    // If no more flags, restore job to in_progress
    if ($remaining === 0) {
        $newJobStatus = ($status === 'resolved') ? 'in_progress' : 'in_progress';
        if ($decision === 'dismissed') $newJobStatus = 'in_progress';
        $stmt = $conn->prepare("UPDATE job_requests SET status=? WHERE id=? AND status='disputed'");
        $stmt->bind_param("si", $newJobStatus, $flag['job_id']);
        $stmt->execute();
    }

    $conn->commit();
    $msg = $decision === 'dismissed' ? 'Flag dismissed. Job resumed.' : "Dispute resolved ($decision). Job resumed.";
    echo json_encode(['success'=>true,'message'=>$msg]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success'=>false,'message'=>'Failed to resolve dispute']);
}
$conn->close();
?>