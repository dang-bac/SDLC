<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    echo json_encode([
        'success' => true,
        'logged_in' => true,
        'user' => [
            'user_id' => $_SESSION['user_id'],
            'phone' => $_SESSION['user_phone'],
            'name' => $_SESSION['user_name'],
            'fullName' => $_SESSION['user_name'], // For compatibility
            'email' => isset($_SESSION['user_email']) ? $_SESSION['user_email'] : null,
            'role_id' => isset($_SESSION['user_role_id']) ? $_SESSION['user_role_id'] : null
        ]
    ]);
} else {
    echo json_encode([
        'success' => true,
        'logged_in' => false,
        'user' => null
    ]);
}
?>
