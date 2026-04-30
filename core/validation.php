<?php
// Validation helper functions

// Check if email is valid
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Check if password is at least 6 characters
function validatePassword($password) {
    return strlen($password) >= 6;
}

// Clean user input to prevent XSS attacks
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Check if required fields are filled
function validateRequired($fields) {
    foreach ($fields as $field => $value) {
        if (empty($value)) {
            return ['valid' => false, 'message' => ucfirst($field) . ' is required'];
        }
    }
    return ['valid' => true];
}
?>