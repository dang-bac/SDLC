<?php
session_start();

/**
 * Authentication Middleware
 * Kiểm tra customer đã đăng nhập chưa trước khi cho phép thanh toán
 */

function requireCustomerLogin($redirectTo = 'order.html') {
    // Kiểm tra xem customer đã đăng nhập chưa
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
        // Lưu URL hiện tại để redirect sau khi login
        $_SESSION['return_url'] = $redirectTo;
        
        // Chuyển hướng đến trang đăng nhập riêng biệt
        header('Location: customer_login.php?required=true&return=' . urlencode($redirectTo));
        exit();
    }
    
    // Kiểm tra role (đảm bảo không phải admin đang cố thanh toán)
    if (isset($_SESSION['role_name']) && $_SESSION['role_name'] === 'admin') {
        header('Location: admin/dashboard.php');
        exit();
    }
    
    return true;
}

function requireAdminLogin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || 
        !isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
        header('Location: admin/login.php');
        exit();
    }
    return true;
}

function isCustomerLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && 
           isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
}

function getCustomerInfo() {
    if (!isCustomerLoggedIn()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'phone' => $_SESSION['user_phone'] ?? '',
        'role_id' => $_SESSION['role_id'] ?? null
    ];
}

function getAdminInfo() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'admin_id' => $_SESSION['admin_id'],
        'name' => $_SESSION['admin_name'] ?? '',
        'email' => $_SESSION['admin_email'] ?? '',
        'phone' => $_SESSION['admin_phone'] ?? '',
        'role_id' => $_SESSION['role_id']
    ];
}
?>
