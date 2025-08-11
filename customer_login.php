<?php
session_start();
require_once 'config/database.php';

$error_message = '';
$success_message = '';
$required = $_GET['required'] ?? false;
$returnUrl = $_GET['return'] ?? 'secure_order.php';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập Khách Hàng - Luxury Dining</title>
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
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="auth-container w-full max-w-md p-8 rounded-lg">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-amber-400 mb-2">
                <i class="fas fa-utensils mr-2"></i>Luxury Dining
            </h1>
            <h2 class="text-2xl font-semibold text-white mb-2">Đăng Nhập Khách Hàng</h2>
            
            <?php if ($required): ?>
            <div class="bg-yellow-600 text-white p-3 rounded-lg mb-4">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <strong>Bạn cần đăng nhập để tiếp tục thanh toán!</strong>
            </div>
            <?php endif; ?>
            
            <p class="text-gray-400">Đăng nhập để tiếp tục đặt hàng</p>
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

        <!-- Login Form -->
        <form method="POST" class="space-y-6">
            <div>
                <label for="login_id" class="block text-lg font-semibold text-gray-300 mb-2">
                    <i class="fas fa-envelope mr-2"></i>Email hoặc Số điện thoại:
                </label>
                <input type="text" id="login_id" name="login_id" 
                       placeholder="Nhập email hoặc số điện thoại" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required
                       value="<?php echo htmlspecialchars($_POST['login_id'] ?? ''); ?>">
                <div class="text-sm text-gray-500 mt-1">
                    Ví dụ: user@example.com hoặc 0123456789 hoặc CUS12345
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-lg font-semibold text-gray-300 mb-2">
                    <i class="fas fa-lock mr-2"></i>Mật khẩu:
                </label>
                <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required>
            </div>
            
            <button type="submit" class="btn-primary w-full text-xl py-3 px-6 rounded-lg">
                <i class="fas fa-sign-in-alt mr-2"></i>Đăng Nhập
            </button>
        </form>

        <!-- Register Link -->
        <div class="mt-8 text-center">
            <div class="bg-gray-800 p-4 rounded-lg">
                <p class="text-gray-300 mb-3">Chưa có tài khoản?</p>
                <a href="customer_register.php?return=<?php echo urlencode($returnUrl); ?>" 
                   class="btn-secondary inline-block px-6 py-3 rounded-lg">
                    <i class="fas fa-user-plus mr-2"></i>Đăng Ký Tài Khoản Mới
                </a>
            </div>
        </div>

        <!-- Quick Info -->
        <div class="mt-6 p-4 bg-gray-800 rounded-lg">
            <h3 class="text-lg font-semibold text-amber-400 mb-3">
                <i class="fas fa-info-circle mr-2"></i>Thông tin đăng nhập:
            </h3>
            <ul class="text-sm text-gray-300 space-y-2">
                <li><i class="fas fa-check text-green-400 mr-2"></i>Sử dụng email hoặc số điện thoại đã đăng ký</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Hoặc sử dụng mã ID khách hàng (CUS#####)</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Nhập mật khẩu đã tạo khi đăng ký</li>
            </ul>
        </div>

        <!-- Navigation -->
        <div class="mt-6 text-center space-x-4">
            <a href="index.html" class="text-blue-400 hover:text-blue-300 underline">
                <i class="fas fa-home mr-1"></i>Về trang chủ
            </a>
            <a href="unified_login.php" class="text-gray-400 hover:text-gray-300 underline">
                <i class="fas fa-users mr-1"></i>Đăng nhập Admin
            </a>
        </div>
    </div>
</body>
</html>
