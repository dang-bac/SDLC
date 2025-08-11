<?php
session_start();
require_once 'config/database.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginId = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $userType = $_POST['user_type'] ?? 'customer'; // admin or customer
    
    if (empty($loginId) || empty($password)) {
        $error_message = 'Vui lòng nhập đầy đủ thông tin đăng nhập.';
    } else {
        try {
            $db = new Database();
            $pdo = $db->connect();
            
            // Build query based on user type and login method
            if ($userType === 'admin') {
                // Admin login - check by login code first, then email/phone
                if (preg_match('/^ADM\d{4}$/', $loginId)) {
                    // Login with admin code
                    $stmt = $pdo->prepare("SELECT u.*, r.role_name, lc.login_code FROM user u JOIN role r ON u.role_id = r.role_id JOIN login_codes lc ON u.user_id = lc.user_id WHERE lc.login_code = ? AND lc.code_type = 'admin' AND lc.is_active = 1 AND r.role_name = 'admin'");
                    $stmt->execute([$loginId]);
                } else {
                    // Login with email/phone
                    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u JOIN role r ON u.role_id = r.role_id WHERE (u.email = ? OR u.phone = ?) AND r.role_name = 'admin'");
                    $stmt->execute([$loginId, $loginId]);
                }
            } else {
                // Customer login - check by login code first, then email/phone
                if (preg_match('/^CUS\d{5}$/', $loginId)) {
                    // Login with customer code
                    $stmt = $pdo->prepare("SELECT u.*, r.role_name, lc.login_code FROM user u LEFT JOIN role r ON u.role_id = r.role_id JOIN login_codes lc ON u.user_id = lc.user_id WHERE lc.login_code = ? AND lc.code_type = 'customer' AND lc.is_active = 1");
                    $stmt->execute([$loginId]);
                } else {
                    // Login with email/phone
                    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u LEFT JOIN role r ON u.role_id = r.role_id WHERE (u.email = ? OR u.phone = ?) AND (r.role_name = 'customer' OR r.role_name IS NULL OR u.role_id IS NULL)");
                    $stmt->execute([$loginId, $loginId]);
                }
            }
            
            $user = $stmt->fetch();
            
            if (!$user) {
                if ($userType === 'admin') {
                    $error_message = 'Tài khoản admin không tồn tại hoặc không có quyền admin!';
                } else {
                    $error_message = 'Tài khoản không tồn tại!';
                }
            } else if (password_verify($password, $user['password'])) {
                // Login successful - set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['role_name'] = $user['role_name'];
                $_SESSION['is_logged_in'] = true;
                
                if ($userType === 'admin') {
                    // Admin-specific session variables
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $user['user_id'];
                    $_SESSION['admin_name'] = $user['name'];
                    $_SESSION['admin_email'] = $user['email'];
                    $_SESSION['admin_phone'] = $user['phone'];
                    
                    // Redirect to admin dashboard
                    header('Location: admin/dashboard.php');
                    exit();
                } else {
                    // Customer-specific session variables
                    $_SESSION['customer_logged_in'] = true;
                    $_SESSION['customer_id'] = $user['user_id'];
                    $_SESSION['customer_name'] = $user['name'];
                    $_SESSION['customer_email'] = $user['email'];
                    $_SESSION['customer_phone'] = $user['phone'];
                    
                    // Check if there's a return URL for order resumption
                    $returnUrl = $_GET['return'] ?? 'order.html';
                    header('Location: ' . $returnUrl);
                    exit();
                }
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
    <title>Đăng Nhập - Luxury Dining</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0d0d0d, #1a1a1a);
            color: #e0e0e0;
        }
        .login-container {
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
            box-shadow: 0 2px 10px rgba(212, 175, 55, 0.3);
        }
        .btn-primary:hover {
            background-color: #c0a030;
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.5);
            transform: translateY(-1px);
        }
        .user-type-selector {
            display: flex;
            background-color: #333;
            border-radius: 8px;
            padding: 4px;
            margin-bottom: 20px;
        }
        .user-type-option {
            flex: 1;
            padding: 10px;
            text-align: center;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            background-color: transparent;
            border: none;
            color: #e0e0e0;
        }
        .user-type-option.active {
            background-color: #d4af37;
            color: #1a1a1a;
            font-weight: 600;
        }
        .user-type-option:hover {
            background-color: rgba(212, 175, 55, 0.2);
        }
        .user-type-option.active:hover {
            background-color: #c0a030;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="login-container w-full max-w-md p-8 rounded-lg">
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-amber-400 mb-2">
                <i class="fas fa-utensils mr-2"></i>Luxury Dining
            </h1>
            <p class="text-gray-400">Hệ thống đăng nhập thống nhất</p>
        </div>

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

        <form method="POST" class="space-y-6">
            <!-- User Type Selector -->
            <div>
                <label class="block text-lg font-semibold text-gray-300 mb-3">
                    <i class="fas fa-user-tag mr-2"></i>Loại tài khoản:
                </label>
                <div class="user-type-selector">
                    <button type="button" class="user-type-option active" data-type="customer" id="customer-btn">
                        <i class="fas fa-user mr-2"></i>Khách hàng
                    </button>
                    <button type="button" class="user-type-option" data-type="admin" id="admin-btn">
                        <i class="fas fa-user-shield mr-2"></i>Quản trị viên
                    </button>
                </div>
                <input type="hidden" name="user_type" id="user_type" value="customer">
            </div>

            <!-- Login ID Field -->
            <div>
                <label for="login_id" class="block text-lg font-semibold text-gray-300 mb-2">
                    <i class="fas fa-envelope mr-2"></i>
                    <span id="login-label">Email hoặc Số điện thoại:</span>
                </label>
                <input type="text" id="login_id" name="login_id" 
                       placeholder="Nhập email hoặc số điện thoại" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required
                       value="<?php echo htmlspecialchars($_POST['login_id'] ?? ''); ?>">
                <div id="login-hint" class="text-sm text-gray-500 mt-1">
                    Ví dụ: user@example.com hoặc 0123456789
                </div>
            </div>
            
            <!-- Password Field -->
            <div>
                <label for="password" class="block text-lg font-semibold text-gray-300 mb-2">
                    <i class="fas fa-lock mr-2"></i>Mật khẩu:
                </label>
                <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required>
            </div>
            
            <!-- Login Button -->
            <button type="submit" class="btn-primary w-full text-xl py-3 px-6 rounded-lg flex items-center justify-center space-x-2">
                <i class="fas fa-sign-in-alt"></i>
                <span id="login-btn-text">Đăng nhập</span>
            </button>
        </form>

        <!-- Quick Access Info -->
        <div class="mt-8 p-4 bg-gray-800 rounded-lg">
            <h3 class="text-lg font-semibold text-amber-400 mb-3">
                <i class="fas fa-info-circle mr-2"></i>Thông tin đăng nhập nhanh:
            </h3>
            
            <div id="admin-info" class="mb-4 hidden">
                <h4 class="text-yellow-400 font-semibold">👑 Admin:</h4>
                <p class="text-sm text-gray-300">
                    <strong>Cách 1 - Mã ID:</strong> <code class="bg-gray-700 px-2 py-1 rounded">ADM####</code> + password<br>
                    <strong>Cách 2 - Email:</strong> <code class="bg-gray-700 px-2 py-1 rounded">admin@example.com</code><br>
                    Password: <code class="bg-gray-700 px-2 py-1 rounded">admin_password</code><br>
                    <small class="text-yellow-300">💡 Chạy generate_id_codes.php để lấy mã ID admin</small>
                </p>
            </div>
            
            <div id="customer-info" class="">
                <h4 class="text-blue-400 font-semibold">👤 Khách hàng:</h4>
                <p class="text-sm text-gray-300">
                    <strong>Cách 1 - Mã ID:</strong> <code class="bg-gray-700 px-2 py-1 rounded">CUS#####</code> + password<br>
                    <strong>Cách 2 - Email/Phone:</strong> Sử dụng email hoặc số điện thoại đã đăng ký<br>
                    <small class="text-blue-300">💡 Chạy generate_id_codes.php để lấy mã ID customer</small><br>
                    <a href="Registration.html" class="text-amber-400 underline">Hoặc tạo tài khoản mới</a>
                </p>
            </div>
        </div>

        <!-- Navigation Links -->
        <div class="mt-6 text-center space-x-4">
            <a href="Registration.html" class="text-amber-400 hover:text-amber-300 underline">
                <i class="fas fa-user-plus mr-1"></i>Đăng ký tài khoản mới
            </a>
            <a href="index.html" class="text-blue-400 hover:text-blue-300 underline">
                <i class="fas fa-home mr-1"></i>Về trang chủ
            </a>
        </div>
    </div>

    <script>
        // Handle user type switching
        const customerBtn = document.getElementById('customer-btn');
        const adminBtn = document.getElementById('admin-btn');
        const userTypeInput = document.getElementById('user_type');
        const loginLabel = document.getElementById('login-label');
        const loginHint = document.getElementById('login-hint');
        const loginBtnText = document.getElementById('login-btn-text');
        const adminInfo = document.getElementById('admin-info');
        const customerInfo = document.getElementById('customer-info');
        const loginIdInput = document.getElementById('login_id');

        function switchToCustomer() {
            customerBtn.classList.add('active');
            adminBtn.classList.remove('active');
            userTypeInput.value = 'customer';
            loginLabel.innerHTML = '<i class="fas fa-envelope mr-2"></i>Email hoặc Số điện thoại:';
            loginHint.textContent = 'Ví dụ: user@example.com hoặc 0123456789';
            loginBtnText.textContent = 'Đăng nhập Khách hàng';
            adminInfo.classList.add('hidden');
            customerInfo.classList.remove('hidden');
            loginIdInput.placeholder = 'Nhập email hoặc số điện thoại';
        }

        function switchToAdmin() {
            adminBtn.classList.add('active');
            customerBtn.classList.remove('active');
            userTypeInput.value = 'admin';
            loginLabel.innerHTML = '<i class="fas fa-user-shield mr-2"></i>Mã ID Admin:';
            loginHint.textContent = 'Sử dụng email admin hoặc mã ID đặc biệt';
            loginBtnText.textContent = 'Đăng nhập Admin';
            customerInfo.classList.add('hidden');
            adminInfo.classList.remove('hidden');
            loginIdInput.placeholder = 'Nhập email admin hoặc mã ID';
        }

        customerBtn.addEventListener('click', switchToCustomer);
        adminBtn.addEventListener('click', switchToAdmin);

        // Auto-fill admin credentials when admin tab is selected
        adminBtn.addEventListener('click', function() {
            setTimeout(() => {
                if (confirm('Bạn có muốn tự động điền thông tin admin không?')) {
                    document.getElementById('login_id').value = 'admin@example.com';
                    document.getElementById('password').value = 'admin_password';
                }
            }, 100);
        });

        // Handle form submission with user type validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const userType = userTypeInput.value;
            const loginId = loginIdInput.value.trim();
            
            if (userType === 'admin' && loginId && !loginId.includes('admin')) {
                if (!confirm('Bạn đang đăng nhập với quyền Admin. Bạn có chắc chắn không?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });
    </script>
</body>
</html>
