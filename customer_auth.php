<?php
session_start();
require_once 'config/database.php';

$error_message = '';
$success_message = '';
$mode = $_GET['mode'] ?? 'login'; // login or register
$required = $_GET['required'] ?? false;
$returnUrl = $_GET['return'] ?? 'order.html';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'login') {
        // Handle login
        $loginId = trim($_POST['login_id'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($loginId) || empty($password)) {
            $error_message = 'Vui lòng nhập đầy đủ thông tin đăng nhập.';
        } else {
            try {
                $db = new Database();
                $pdo = $db->connect();
                
                // Check by login code first, then email/phone
                if (preg_match('/^CUS\d{5}$/', $loginId)) {
                    // Login with customer code
                    $stmt = $pdo->prepare("SELECT u.*, r.role_name, lc.login_code FROM user u LEFT JOIN role r ON u.role_id = r.role_id JOIN login_codes lc ON u.user_id = lc.user_id WHERE lc.login_code = ? AND lc.code_type = 'customer' AND lc.is_active = 1");
                    $stmt->execute([$loginId]);
                } else {
                    // Login with email/phone
                    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u LEFT JOIN role r ON u.role_id = r.role_id WHERE (u.email = ? OR u.phone = ?) AND (r.role_name = 'customer' OR r.role_name IS NULL OR u.role_id IS NULL)");
                    $stmt->execute([$loginId, $loginId]);
                }
                
                $user = $stmt->fetch();
                
                if (!$user) {
                    $error_message = 'Tài khoản không tồn tại! Vui lòng đăng ký tài khoản mới.';
                } else if (password_verify($password, $user['password'])) {
                    // Login successful
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_phone'] = $user['phone'];
                    $_SESSION['role_id'] = $user['role_id'];
                    $_SESSION['role_name'] = $user['role_name'];
                    $_SESSION['is_logged_in'] = true;
                    $_SESSION['customer_logged_in'] = true;
                    
                    $success_message = 'Đăng nhập thành công! Đang chuyển đến trang thanh toán...';
                    
                    // Redirect after 2 seconds
                    echo "<script>setTimeout(() => { window.location.href = '{$returnUrl}'; }, 2000);</script>";
                } else {
                    $error_message = 'Mật khẩu không đúng!';
                }
            } catch (Exception $e) {
                $error_message = 'Lỗi hệ thống: ' . $e->getMessage();
            }
        }
    } else if ($action === 'register') {
        // Handle registration
        $fullName = trim($_POST['fullName'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirmPassword'] ?? '';
        
        // Validation
        if (empty($fullName) || empty($email) || empty($phone) || empty($password) || empty($confirmPassword)) {
            $error_message = 'Vui lòng điền đầy đủ thông tin.';
        } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Địa chỉ email không hợp lệ.';
        } else if (!preg_match('/^0\d{9}$/', $phone)) {
            $error_message = 'Số điện thoại phải có 10 chữ số và bắt đầu bằng 0.';
        } else if (strlen($password) < 6) {
            $error_message = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } else if ($password !== $confirmPassword) {
            $error_message = 'Mật khẩu xác nhận không khớp.';
        } else {
            try {
                $db = new Database();
                $pdo = $db->connect();
                
                // Check if email or phone already exists
                $stmt = $pdo->prepare("SELECT user_id FROM user WHERE email = ? OR phone = ?");
                $stmt->execute([$email, $phone]);
                $existingUser = $stmt->fetch();
                
                if ($existingUser) {
                    $error_message = 'Email hoặc số điện thoại đã được sử dụng! Vui lòng đăng nhập hoặc sử dụng thông tin khác.';
                } else {
                    // Get customer role_id
                    $stmt = $pdo->prepare("SELECT role_id FROM role WHERE role_name = 'customer'");
                    $stmt->execute();
                    $customerRole = $stmt->fetch();
                    $roleId = $customerRole ? $customerRole['role_id'] : 2;
                    
                    // Create new user
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO user (name, email, phone, password, role_id) VALUES (?, ?, ?, ?, ?)");
                    $result = $stmt->execute([$fullName, $email, $phone, $hashedPassword, $roleId]);
                    
                    if ($result) {
                        $userId = $pdo->lastInsertId();
                        
                        // Set session variables
                        $_SESSION['user_id'] = $userId;
                        $_SESSION['user_name'] = $fullName;
                        $_SESSION['user_email'] = $email;
                        $_SESSION['user_phone'] = $phone;
                        $_SESSION['role_id'] = $roleId;
                        $_SESSION['role_name'] = 'customer';
                        $_SESSION['is_logged_in'] = true;
                        $_SESSION['customer_logged_in'] = true;
                        
                        $success_message = 'Đăng ký thành công! Đang chuyển đến trang thanh toán...';
                        
                        // Redirect after 2 seconds
                        echo "<script>setTimeout(() => { window.location.href = '{$returnUrl}'; }, 2000);</script>";
                    } else {
                        $error_message = 'Không thể tạo tài khoản. Vui lòng thử lại.';
                    }
                }
            } catch (Exception $e) {
                $error_message = 'Lỗi hệ thống: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập/Đăng Ký - Luxury Dining</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0d0d0d, #1a1a1a);
            color: #e0e0e0;
        }
        .auth-container {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
            border: 1px solid #333;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
        }
        .input-field {
            background-color: #1a1a1a;
            border: 1px solid #444;
            color: #e0e0e0;
        }
        .input-field:focus {
            border-color: #d4af37;
            box-shadow: 0 0 0 2px rgba(212, 175, 55, 0.5);
        }
        .btn-primary {
            background-color: #d4af37;
            color: #1a1a1a;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #c0a030;
            transform: translateY(-1px);
        }
        .btn-secondary {
            background-color: transparent;
            border: 2px solid #d4af37;
            color: #d4af37;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-secondary:hover {
            background-color: #d4af37;
            color: #1a1a1a;
        }
        .tab-button {
            padding: 12px 24px;
            border: none;
            background-color: transparent;
            color: #888;
            font-weight: 600;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        .tab-button.active {
            color: #d4af37;
            border-bottom-color: #d4af37;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="auth-container w-full max-w-md p-8 rounded-lg">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-amber-400 mb-2">
                <i class="fas fa-utensils mr-2"></i>Luxury Dining
            </h1>
            <?php if ($required): ?>
            <div class="bg-yellow-600 text-white p-3 rounded-lg mb-4">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <strong>Bắt buộc đăng nhập để thanh toán!</strong>
            </div>
            <?php endif; ?>
            <p class="text-gray-400">Đăng nhập hoặc tạo tài khoản để tiếp tục</p>
        </div>

        <!-- Messages -->
        <?php if ($error_message): ?>
        <div class="bg-red-600 text-white p-3 rounded-lg mb-6 text-center">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
        <div class="bg-green-600 text-white p-3 rounded-lg mb-6 text-center">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo htmlspecialchars($success_message); ?>
        </div>
        <?php endif; ?>

        <!-- Tab Navigation -->
        <div class="flex mb-6 border-b border-gray-600">
            <button class="tab-button active" onclick="switchTab('login')" id="login-tab">
                <i class="fas fa-sign-in-alt mr-2"></i>Đăng Nhập
            </button>
            <button class="tab-button" onclick="switchTab('register')" id="register-tab">
                <i class="fas fa-user-plus mr-2"></i>Đăng Ký
            </button>
        </div>

        <!-- Login Form -->
        <div id="login-content" class="tab-content active">
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="login">
                
                <div>
                    <label for="login_id" class="block text-lg font-semibold text-gray-300 mb-2">
                        <i class="fas fa-envelope mr-2"></i>Email hoặc Số điện thoại:
                    </label>
                    <input type="text" id="login_id" name="login_id" 
                           placeholder="Nhập email hoặc số điện thoại" 
                           class="input-field w-full p-3 rounded-lg focus:outline-none" required>
                    <div class="text-sm text-gray-500 mt-1">
                        Ví dụ: user@example.com hoặc 0123456789 hoặc CUS12345
                    </div>
                </div>
                
                <div>
                    <label for="login_password" class="block text-lg font-semibold text-gray-300 mb-2">
                        <i class="fas fa-lock mr-2"></i>Mật khẩu:
                    </label>
                    <input type="password" id="login_password" name="password" placeholder="Nhập mật khẩu" 
                           class="input-field w-full p-3 rounded-lg focus:outline-none" required>
                </div>
                
                <button type="submit" class="btn-primary w-full text-xl py-3 px-6 rounded-lg">
                    <i class="fas fa-sign-in-alt mr-2"></i>Đăng Nhập
                </button>
            </form>
            
            <div class="mt-4 text-center">
                <p class="text-gray-400">Chưa có tài khoản?</p>
                <button onclick="switchTab('register')" class="text-amber-400 hover:text-amber-300 underline">
                    Đăng ký ngay
                </button>
            </div>
        </div>

        <!-- Register Form -->
        <div id="register-content" class="tab-content">
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="register">
                
                <div>
                    <label for="fullName" class="block text-sm font-medium text-gray-300 mb-1">Họ và tên</label>
                    <input type="text" id="fullName" name="fullName" placeholder="Nguyễn Văn A" 
                           class="input-field w-full p-3 rounded-lg focus:outline-none" required>
                </div>
                
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-300 mb-1">Email</label>
                    <input type="email" id="email" name="email" placeholder="example@email.com" 
                           class="input-field w-full p-3 rounded-lg focus:outline-none" required>
                </div>
                
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-300 mb-1">Số điện thoại</label>
                    <input type="tel" id="phone" name="phone" placeholder="0123456789" 
                           class="input-field w-full p-3 rounded-lg focus:outline-none" required>
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-300 mb-1">Mật khẩu</label>
                    <input type="password" id="password" name="password" placeholder="Ít nhất 6 ký tự" 
                           class="input-field w-full p-3 rounded-lg focus:outline-none" required>
                </div>
                
                <div>
                    <label for="confirmPassword" class="block text-sm font-medium text-gray-300 mb-1">Xác nhận mật khẩu</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Nhập lại mật khẩu" 
                           class="input-field w-full p-3 rounded-lg focus:outline-none" required>
                </div>
                
                <button type="submit" class="btn-primary w-full text-xl py-3 px-6 rounded-lg">
                    <i class="fas fa-user-plus mr-2"></i>Đăng Ký
                </button>
            </form>
            
            <div class="mt-4 text-center">
                <p class="text-gray-400">Đã có tài khoản?</p>
                <button onclick="switchTab('login')" class="text-amber-400 hover:text-amber-300 underline">
                    Đăng nhập ngay
                </button>
            </div>
        </div>

        <!-- Info Box -->
        <div class="mt-8 p-4 bg-gray-800 rounded-lg">
            <h3 class="text-lg font-semibold text-amber-400 mb-3">
                <i class="fas fa-info-circle mr-2"></i>Tại sao cần đăng nhập?
            </h3>
            <ul class="text-sm text-gray-300 space-y-2">
                <li><i class="fas fa-check text-green-400 mr-2"></i>Theo dõi đơn hàng của bạn</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Lưu thông tin giao hàng</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Xem lịch sử mua hàng</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Nhận ưu đãi đặc biệt</li>
            </ul>
        </div>

        <!-- Navigation -->
        <div class="mt-6 text-center">
            <a href="index.html" class="text-blue-400 hover:text-blue-300 underline">
                <i class="fas fa-home mr-1"></i>Về trang chủ
            </a>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            // Update tab buttons
            document.getElementById('login-tab').classList.remove('active');
            document.getElementById('register-tab').classList.remove('active');
            document.getElementById(tab + '-tab').classList.add('active');
            
            // Update tab content
            document.getElementById('login-content').classList.remove('active');
            document.getElementById('register-content').classList.remove('active');
            document.getElementById(tab + '-content').classList.add('active');
            
            // Clear messages
            const messageBoxes = document.querySelectorAll('.bg-red-600, .bg-green-600');
            messageBoxes.forEach(box => box.remove());
        }

        // Auto-switch to register if mode is register
        <?php if ($mode === 'register'): ?>
        switchTab('register');
        <?php endif; ?>

        // Form validation
        document.getElementById('register-content').querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Mật khẩu xác nhận không khớp!');
                return false;
            }
        });
    </script>
</body>
</html>
