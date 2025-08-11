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

// Validation
if (empty($phone) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin!']);
    exit;
}

// Validate phone number format
if (!preg_match('/^0\d{9}$/', $phone)) {
    echo json_encode(['success' => false, 'message' => 'Số điện thoại không hợp lệ!']);
    exit;
}

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Find user by phone number (customers only) - join with role table
    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u JOIN role r ON u.role_id = r.role_id WHERE u.phone = ? AND r.role_name = 'customer'");
    $stmt->execute([$phone]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Số điện thoại chưa được đăng ký!']);
        exit;
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Mật khẩu không đúng!']);
        exit;
    }
    
    // Login successful - create session
    $_SESSION['user_logged_in'] = true;
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_phone'] = $user['phone'];
    
    echo json_encode([
        'success' => true, 
        'message' => 'Đăng nhập thành công!',
        'user' => [
            'user_id' => $user['user_id'],
            'phone' => $user['phone'],
            'name' => $user['name']
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>
