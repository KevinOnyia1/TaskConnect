<?php
session_start();
require_once '../../config/database.php';
require_once '../../core/helpers.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Use trim only — NOT htmlspecialchars (corrupts data stored in DB)
$name     = trim($_POST['name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$userType = trim($_POST['user_type'] ?? '');

if (empty($name) || empty($email) || empty($password) || empty($userType)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit();
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
    exit();
}

if (!in_array($userType, ['customer', 'handyman'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user type']);
    exit();
}

// Parse category IDs for handyman
$categoryIds   = [];
$categoryNames = [];
if ($userType === 'handyman') {
    $raw     = $_POST['category_ids'] ?? '[]';
    $decoded = json_decode($raw, true);
    $categoryIds = is_array($decoded) ? array_filter(array_map('intval', $decoded)) : [];

    if (empty($categoryIds)) {
        echo json_encode(['success' => false, 'message' => 'Please select at least one service category']);
        exit();
    }
}

$conn = getDBConnection();

// Check duplicate email
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit();
}

// Validate category IDs and collect names
if (!empty($categoryIds)) {
    $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
    $stmt = $conn->prepare("SELECT id, name FROM categories WHERE id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($categoryIds)), ...$categoryIds);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $categoryNames[] = $row['name'];
    }
    if (count($categoryNames) !== count($categoryIds)) {
        echo json_encode(['success' => false, 'message' => 'One or more selected categories are invalid']);
        exit();
    }
}

// Handle profile image upload
$profileImage = null;
if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
    $profileImage = uploadImage($_FILES['profile_image']);
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$conn->begin_transaction();
try {
    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, user_type, profile_image) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $name, $email, $hashedPassword, $userType, $profileImage);
    $stmt->execute();
    $userId = $stmt->insert_id;

    if ($userType === 'handyman') {
        $bio        = trim($_POST['bio'] ?? '');
        $hourlyRate = floatval($_POST['hourly_rate'] ?? 0);
        $skillsStr  = implode(', ', $categoryNames);

        // Insert handyman profile
        $stmt = $conn->prepare("INSERT INTO handyman_profiles (user_id, skills, bio, hourly_rate) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issd", $userId, $skillsStr, $bio, $hourlyRate);
        $stmt->execute();

        // Insert category links
        $stmt = $conn->prepare("INSERT IGNORE INTO handyman_categories (user_id, category_id) VALUES (?, ?)");
        foreach ($categoryIds as $catId) {
            $stmt->bind_param("ii", $userId, $catId);
            $stmt->execute();
        }
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Registration successful! Please login.']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]);
}

$conn->close();
?>