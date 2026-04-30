<?php
session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}

$jobId = intval($_GET['job_id'] ?? 0);
if (!$jobId) {
    echo json_encode(['success' => false, 'message' => 'Job ID required']); exit();
}

$conn = getDBConnection();

$check = $conn->query("SHOW TABLES LIKE 'job_images'");
if ($check->num_rows === 0) {
    echo json_encode(['success' => true, 'images' => []]); exit();
}

$stmt = $conn->prepare("
    SELECT id, filename, original_name, file_size, uploaded_at
    FROM job_images
    WHERE job_id = ?
    ORDER BY uploaded_at ASC
");
$stmt->bind_param("i", $jobId);
$stmt->execute();
$result = $stmt->get_result();

// Build a full absolute URL the browser can actually load:
// protocol + host + /taskconnect/public/assets/uploads/jobs/filename.jpg
$protocol    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host        = $_SERVER['HTTP_HOST'];                          // e.g. localhost
$scriptName  = $_SERVER['SCRIPT_NAME'];                        // /taskconnect/api/jobs/get_job_images.php
$projectRoot = dirname(dirname(dirname($scriptName)));         // /taskconnect
$projectRoot = rtrim($projectRoot, '/');
$uploadsUrl  = $protocol . '://' . $host . $projectRoot . '/public/assets/uploads/jobs/';

$images = [];
while ($row = $result->fetch_assoc()) {
    $row['url'] = $uploadsUrl . $row['filename'];
    $images[] = $row;
}

echo json_encode(['success' => true, 'images' => $images]);
$conn->close();
?>  