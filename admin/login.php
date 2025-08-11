<?php
session_start();
require_once '../config/database.php';

// Redirect if already logged in as admin
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}

$error_message = '';

if ($_POST) {
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($phone) || empty($password)) {
        $error_message = 'Vui lòng nhập đầy đủ thông tin!';
    } else {
        try {
            $db = new Database();
            $pdo = $db->connect();
            
            // First check if admin user exists (support both phone and email login)
            $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u JOIN role r ON u.role_id = r.role_id WHERE (u.phone = ? OR u.email = ?) AND r.role_name = 'admin'");
            $stmt->execute([$phone, $phone]);
            $admin = $stmt->fetch();
            
            if (!$admin) {
                $error_message = 'Tài khoản admin không tồn tại! Vui lòng chạy setup_admin.php để tạo tài khoản admin.';
            } else if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['user_id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_phone'] = $admin['phone'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['role_id'] = $admin['role_id']; // Important for role checking
                $_SESSION['role_name'] = $admin['role_name'];
                
                header('Location: dashboard.php');
                exit();
            } else {
                $error_message = 'Mật khẩu không đúng! Số điện thoại: 12345, Mật khẩu: adg';
            }
        } catch (Exception $e) {
            $error_message = 'Lỗi hệ thống: ' . $e->getMessage() . ' - Vui lòng kiểm tra kết nối database và chạy database_setup.sql';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Luxury Dining</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        .admin-badge {
            background: linear-gradient(45deg, #d4af37, #f4d03f);
            color: #1a1a1a;
            font-weight: bold;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="login-container p-8 rounded-xl max-w-md w-full">
        <div class="text-center mb-8">
            <div class="admin-badge inline-block mb-4">
                <i class="fas fa-shield-alt mr-2"></i>
                ADMIN ACCESS
            </div>
            <img src="../Logo/logo.jpg" alt="Brand Logo" class="h-24 w-24 mx-auto rounded-full shadow-lg border-2 border-amber-400 mb-4">
            <h2 class="text-4xl font-bold text-amber-400 mb-2">Admin Panel</h2>
            <p class="text-gray-400">Đăng nhập vào hệ thống quản trị</p>
        </div>

        <?php if ($error_message): ?>
        <div class="bg-red-600 text-white p-3 rounded-lg mb-6 text-center">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label for="phone" class="block text-lg font-semibold text-gray-300 mb-2">
                    <i class="fas fa-user mr-2"></i>Email hoặc Số điện thoại Admin:
                </label>
                <input type="text" id="phone" name="phone" placeholder="Nhập email hoặc số điện thoại admin" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required
                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>
            
            <div>
                <label for="password" class="block text-lg font-semibold text-gray-300 mb-2">
                    <i class="fas fa-lock mr-2"></i>Mật khẩu:
                </label>
                <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" 
                       class="input-field w-full p-3 rounded-lg focus:outline-none" required>
            </div>
            
            <button type="submit" class="btn-primary w-full text-xl py-3 px-6 rounded-lg flex items-center justify-center space-x-2">
                <i class="fas fa-sign-in-alt"></i>
                <span>Đăng nhập Admin</span>
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="../index.html" class="text-amber-400 hover:underline">
                <i class="fas fa-home mr-2"></i>Về trang chủ
            </a>
        </div>

        <div class="mt-6 p-4 bg-gray-800 rounded-lg">
            <h4 class="text-amber-400 font-semibold mb-2">Demo Admin Account:</h4>
            <p class="text-sm text-gray-400">Phone: 12345</p>
            <p class="text-sm text-gray-400">Password: adg</p>
            <div class="mt-3">
                <a href="setup_admin.php" class="text-blue-400 hover:text-blue-300 text-sm underline">
                    <i class="fas fa-tools mr-1"></i>Setup Admin Account
                </a>
            </div>
        </div>
    </div>
</body>
</html>

