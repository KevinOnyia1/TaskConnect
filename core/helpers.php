<?php
// Helper functions

// Check if user is logged in
function requireAuth() {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: /HandyMan/public/login.php');
        exit();
    }
}

// Check if user has correct role (customer or handyman)
function requireUserType($type) {
    session_start();
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== $type) {
        header('Location: /HandyMan/public/login.php');
        exit();
    }
}

// Upload profile image
function uploadImage($file, $targetDir = '../public/assets/uploads/') {
    // Check if file exists
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return null;
    }
    
    // Get file extension
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    
    // Check if extension is allowed
    if (!in_array($fileExt, $allowed)) {
        return null;
    }
    
    // Create unique filename
    $fileName = uniqid('profile_', true) . '.' . $fileExt;
    $targetFile = $targetDir . $fileName;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return $fileName;
    }
    
    return null;
}
?>