<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']); exit();
}

$customerId  = $_SESSION['user_id'];
$title       = trim($_POST['title']       ?? '');
$description = trim($_POST['description'] ?? '');
$categoryId  = intval($_POST['category_id'] ?? 0);
$location    = trim($_POST['location']    ?? '');
$budget      = !empty($_POST['budget']) ? floatval($_POST['budget']) : null;

if (empty($title) || empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Title and description are required']); exit();
}
if (!$categoryId) {
    echo json_encode(['success' => false, 'message' => 'Please select a category']); exit();
}

$conn = getDBConnection();

// Get category name from ID
$stmt = $conn->prepare("SELECT name FROM categories WHERE id = ?");
$stmt->bind_param("i", $categoryId);
$stmt->execute();
$catRow = $stmt->get_result()->fetch_assoc();
if (!$catRow) {
    echo json_encode(['success' => false, 'message' => 'Invalid category']); exit();
}
$categoryName = $catRow['name'];

// Handle image uploads
$uploadedImages = [];
$uploadErrors   = [];

if (!empty($_FILES['images']['name'][0])) {
    $allowed    = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $maxSize    = 5 * 1024 * 1024; // 5MB per image
    $maxImages  = 5;
    $uploadDir  = '../../public/assets/uploads/jobs/';

    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileCount = count($_FILES['images']['name']);
    $fileCount = min($fileCount, $maxImages); // cap at 5

    for ($i = 0; $i < $fileCount; $i++) {
        if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($_FILES['images']['size'][$i] > $maxSize) {
            $uploadErrors[] = $_FILES['images']['name'][$i] . ' is too large (max 5MB)';
            continue;
        }

        // Validate it's actually an image
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['images']['tmp_name'][$i]);
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($mimeType, $allowedMimes)) {
            $uploadErrors[] = $_FILES['images']['name'][$i] . ' is not a valid image';
            continue;
        }

        $ext      = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
        $filename = 'job_' . uniqid('', true) . '.' . $ext;
        $target   = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $target)) {
            $uploadedImages[] = [
                'filename'      => $filename,
                'original_name' => $_FILES['images']['name'][$i],
                'file_size'     => $_FILES['images']['size'][$i],
            ];
        }
    }
}

$conn->begin_transaction();
try {
    // Insert job request
    $stmt = $conn->prepare("
        INSERT INTO job_requests (customer_id, title, description, category, category_id, location, budget)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("isssisd", $customerId, $title, $description, $categoryName, $categoryId, $location, $budget);
    $stmt->execute();
    $jobId = $stmt->insert_id;

    // Insert image records
    if (!empty($uploadedImages)) {
        // Check if job_images table exists
        $tableCheck = $conn->query("SHOW TABLES LIKE 'job_images'");
        if ($tableCheck->num_rows > 0) {
            $imgStmt = $conn->prepare("
                INSERT INTO job_images (job_id, filename, original_name, file_size)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($uploadedImages as $img) {
                $imgStmt->bind_param("issi", $jobId, $img['filename'], $img['original_name'], $img['file_size']);
                $imgStmt->execute();
            }
        }
    }

    $conn->commit();

    $response = [
        'success'        => true,
        'message'        => 'Job request created successfully!',
        'job_id'         => $jobId,
        'images_uploaded'=> count($uploadedImages),
    ];
    if (!empty($uploadErrors)) {
        $response['warnings'] = $uploadErrors;
    }
    echo json_encode($response);

} catch (Exception $e) {
    $conn->rollback();
    // Clean up any uploaded files on DB failure
    foreach ($uploadedImages as $img) {
        @unlink('../../public/assets/uploads/jobs/' . $img['filename']);
    }
    echo json_encode(['success' => false, 'message' => 'Failed to create job request']);
}
$conn->close();
?>