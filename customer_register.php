<?php
session_start();
require_once 'config/database.php';

$error_message = '';
$success_message = '';
$returnUrl = $_GET['return'] ?? 'secure_order.php';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Ký Khách Hàng - Luxury Dining</title>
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
            <h2 class="text-2xl font-semibold text-white mb-2">Tạo Tài Khoản Mới</h2>
            <p class="text-gray-400">Đăng ký để trải nghiệm ẩm thực đẳng cấp</p>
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

        <!-- Registration Form -->
        <form method="POST" class="space-y-4">
            <div>
                <label for="fullName" class="block text-sm font-medium text-gray-300 mb-2">
                    <i class="fas fa-user mr-2"></i>Họ và tên
                </label>
                <input type="text" id="fullName" name="fullName" placeholder="Nguyễn Văn A" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required
                       value="<?php echo htmlspecialchars($_POST['fullName'] ?? ''); ?>">
            </div>
            
            <div>
                <label for="email" class="block text-sm font-medium text-gray-300 mb-2">
                    <i class="fas fa-envelope mr-2"></i>Email
                </label>
                <input type="email" id="email" name="email" placeholder="example@email.com" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-300 mb-2">
                    <i class="fas fa-phone mr-2"></i>Số điện thoại
                </label>
                <input type="tel" id="phone" name="phone" placeholder="0123456789" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required
                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                <div class="text-sm text-gray-500 mt-1">
                    Số điện thoại phải có 10 chữ số và bắt đầu bằng 0
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-300 mb-2">
                    <i class="fas fa-lock mr-2"></i>Mật khẩu
                </label>
                <input type="password" id="password" name="password" placeholder="Ít nhất 6 ký tự" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required>
            </div>
            
            <div>
                <label for="confirmPassword" class="block text-sm font-medium text-gray-300 mb-2">
                    <i class="fas fa-lock mr-2"></i>Xác nhận mật khẩu
                </label>
                <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Nhập lại mật khẩu" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required>
            </div>
            
            <button type="submit" class="btn-primary w-full text-xl py-3 px-6 rounded-lg">
                <i class="fas fa-user-plus mr-2"></i>Tạo Tài Khoản
            </button>
        </form>

        <!-- Login Link -->
        <div class="mt-8 text-center">
            <div class="bg-gray-800 p-4 rounded-lg">
                <p class="text-gray-300 mb-3">Đã có tài khoản?</p>
                <a href="customer_login.php?return=<?php echo urlencode($returnUrl); ?>" 
                   class="btn-secondary inline-block px-6 py-3 rounded-lg">
                    <i class="fas fa-sign-in-alt mr-2"></i>Đăng Nhập Ngay
                </a>
            </div>
        </div>

        <!-- Benefits Info -->
        <div class="mt-6 p-4 bg-gray-800 rounded-lg">
            <h3 class="text-lg font-semibold text-amber-400 mb-3">
                <i class="fas fa-star mr-2"></i>Lợi ích khi đăng ký:
            </h3>
            <ul class="text-sm text-gray-300 space-y-2">
                <li><i class="fas fa-check text-green-400 mr-2"></i>Theo dõi đơn hàng dễ dàng</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Lưu thông tin giao hàng</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Xem lịch sử mua hàng</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Nhận ưu đãi đặc biệt</li>
                <li><i class="fas fa-check text-green-400 mr-2"></i>Mã ID khách hàng riêng</li>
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
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const phone = document.getElementById('phone').value;
            const email = document.getElementById('email').value;
            
            // Password validation
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Mật khẩu xác nhận không khớp!');
                return false;
            }
            
            // Phone validation
            if (!/^0\d{9}$/.test(phone)) {
                e.preventDefault();
                alert('Số điện thoại phải có 10 chữ số và bắt đầu bằng 0!');
                return false;
            }
            
            // Email validation
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                e.preventDefault();
                alert('Địa chỉ email không hợp lệ!');
                return false;
            }
        });

        // Real-time password confirmation check
        document.getElementById('confirmPassword').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.style.borderColor = '#dc2626';
                this.style.boxShadow = '0 0 0 2px rgba(220, 38, 38, 0.5)';
            } else {
                this.style.borderColor = '#d4af37';
                this.style.boxShadow = '0 0 0 2px rgba(212, 175, 55, 0.5)';
            }
        });
    </script>
</body>
</html>
