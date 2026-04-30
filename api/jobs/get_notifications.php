<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$userId   = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];
$conn     = getDBConnection();

$notifications = ['count' => 0, 'breakdown' => []];

if ($userType === 'customer') {
    // New pending proposals (last 7 days)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as cnt FROM job_proposals jp
        INNER JOIN job_requests jr ON jp.job_request_id = jr.id
        WHERE jr.customer_id = ? AND jp.status = 'pending'
        AND jp.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $proposals = $stmt->get_result()->fetch_assoc()['cnt'];

    // Pending extension requests
    $stmt = $conn->prepare("
        SELECT COUNT(*) as cnt FROM duration_extensions de
        INNER JOIN job_requests jr ON de.job_id = jr.id
        WHERE jr.customer_id = ? AND de.status = 'pending'
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $extensions = $stmt->get_result()->fetch_assoc()['cnt'];

    // Active flags needing customer response
    $stmt = $conn->prepare("
        SELECT COUNT(*) as cnt FROM job_flags jf
        INNER JOIN job_requests jr ON jf.job_id = jr.id
        WHERE jr.customer_id = ? AND jf.status = 'open' AND jf.flagged_by != ?
    ");
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();
    $flags = $stmt->get_result()->fetch_assoc()['cnt'];

    $notifications['breakdown'] = [
        'proposals'  => (int)$proposals,
        'extensions' => (int)$extensions,
        'flags'      => (int)$flags
    ];
    $notifications['count'] = $proposals + $extensions + $flags;

} else {
    // Accepted proposals (last 7 days)
    $stmt = $conn->prepare("
        SELECT COUNT(*) as cnt FROM job_proposals
        WHERE handyman_id = ? AND status = 'accepted'
        AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $accepted = $stmt->get_result()->fetch_assoc()['cnt'];

    // Extension responses
    $stmt = $conn->prepare("
        SELECT COUNT(*) as cnt FROM duration_extensions
        WHERE handyman_id = ? AND status IN ('approved','declined')
        AND responded_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $extResponses = $stmt->get_result()->fetch_assoc()['cnt'];

    // Flags needing handyman response
    $stmt = $conn->prepare("
        SELECT COUNT(*) as cnt FROM job_flags jf
        INNER JOIN job_requests jr ON jf.job_id = jr.id
        WHERE jr.assigned_handyman_id = ? AND jf.status = 'open' AND jf.flagged_by != ?
    ");
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();
    $flags = $stmt->get_result()->fetch_assoc()['cnt'];

    $notifications['breakdown'] = [
        'accepted'       => (int)$accepted,
        'ext_responses'  => (int)$extResponses,
        'flags'          => (int)$flags
    ];
    $notifications['count'] = $accepted + $extResponses + $flags;
}

echo json_encode(['success' => true, 'notifications' => $notifications]);

$conn->close();
?>