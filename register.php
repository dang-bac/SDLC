<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Fallback to POST data if JSON is not available
if (!$input) {
    $input = $_POST;
}

$phone = trim($input['phone'] ?? '');
$password = trim($input['password'] ?? '');
$confirmPassword = trim($input['confirmPassword'] ?? '');
$fullName = trim($input['fullName'] ?? '');
$email = trim($input['email'] ?? '');

// Validation
if (empty($phone) || empty($password) || empty($confirmPassword) || empty($fullName) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng điền đầy đủ thông tin!']);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Địa chỉ email không hợp lệ!']);
    exit;
}

// Validate phone number (10 digits, starts with 0)
if (!preg_match('/^0\d{9}$/', $phone)) {
    echo json_encode(['success' => false, 'message' => 'Số điện thoại phải có 10 chữ số và bắt đầu bằng 0!']);
    exit;
}

// Check password match
if ($password !== $confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'Mật khẩu xác nhận không khớp!']);
    exit;
}

// Check password length
if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Mật khẩu phải có ít nhất 6 ký tự!']);
    exit;
}

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Check if phone number already exists
    $stmt = $pdo->prepare("SELECT user_id FROM user WHERE phone = ?");
    $stmt->execute([$phone]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Số điện thoại này đã được đăng ký!']);
        exit;
    }
    
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT user_id FROM user WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Địa chỉ email này đã được đăng ký!']);
        exit;
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Get customer role_id (assuming role_id = 2 for customer, or find it dynamically)
    $stmt = $pdo->prepare("SELECT role_id FROM role WHERE role_name = 'customer'");
    $stmt->execute();
    $customerRole = $stmt->fetch();
    $roleId = $customerRole ? $customerRole['role_id'] : 2; // Default to 2 if not found
    
    // Insert new user
    $stmt = $pdo->prepare("INSERT INTO user (name, email, phone, password, role_id) VALUES (?, ?, ?, ?, ?)");
    $result = $stmt->execute([$fullName, $email, $phone, $hashedPassword, $roleId]);
    
    if ($result) {
        // Get the new user ID
        $userId = $pdo->lastInsertId();
        
        // Auto-login the user after registration
        $_SESSION['user_logged_in'] = true;
        $_SESSION['user_id'] = $userId;
        $_SESSION['user_name'] = $fullName;
        $_SESSION['user_phone'] = $phone;
        
        echo json_encode([
            'success' => true, 
            'message' => 'Đăng ký thành công! Bạn đã được tự động đăng nhập.',
            'user' => [
                'user_id' => $userId,
                'name' => $fullName,
                'email' => $email,
                'phone' => $phone
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi đăng ký. Vui lòng thử lại!']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>
