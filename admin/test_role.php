<?php
session_start();

// Check if user is logged in as admin
function isAdmin() {
    return isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1; // Assuming admin role_id is 1
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Role-Based Access Control</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #1a1a1a;
            color: #e0e0e0;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: #2a2a2a;
            padding: 30px;
            border-radius: 10px;
            border: 1px solid #444;
        }
        .success {
            background-color: #4caf50;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error {
            background-color: #f44336;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .info {
            background-color: #2196f3;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .session-data {
            background-color: #333;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
            font-family: monospace;
        }
        .btn {
            background-color: #d4af37;
            color: #1a1a1a;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Test Role-Based Access Control</h1>
        
        <?php if (isLoggedIn()): ?>
            <div class="success">
                ✅ Bạn đã đăng nhập thành công!
            </div>
            
            <?php if (isAdmin()): ?>
                <div class="success">
                    ✅ Bạn có quyền ADMIN! $_SESSION['role_id'] = <?php echo $_SESSION['role_id']; ?>
                </div>
                
                <div class="info">
                    <h3>🎉 Chức năng Admin có thể sử dụng:</h3>
                    <ul>
                        <li>✅ Xem dashboard admin</li>
                        <li>✅ Quản lý đơn hàng</li>
                        <li>✅ Xem báo cáo</li>
                        <li>✅ Quản lý người dùng</li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="error">
                    ❌ Bạn KHÔNG có quyền admin! $_SESSION['role_id'] = <?php echo $_SESSION['role_id'] ?? 'không có'; ?>
                </div>
            <?php endif; ?>
            
            <div class="session-data">
                <h3>📊 Thông tin Session hiện tại:</h3>
                <pre><?php print_r($_SESSION); ?></pre>
            </div>
            
            <div>
                <a href="dashboard.php" class="btn">🏠 Dashboard</a>
                <a href="orders.php" class="btn">📋 Đơn hàng</a>
                <a href="logout.php" class="btn">🚪 Đăng xuất</a>
            </div>
            
        <?php else: ?>
            <div class="error">
                ❌ Bạn chưa đăng nhập!
            </div>
            
            <div class="info">
                <p>Để test role-based access control, vui lòng:</p>
                <ol>
                    <li>Đăng nhập với thông tin admin</li>
                    <li>Quay lại trang này để kiểm tra quyền</li>
                </ol>
            </div>
            
            <div>
                <a href="login.php" class="btn">🔑 Đăng nhập Admin</a>
            </div>
        <?php endif; ?>
        
        <hr style="border-color: #444; margin: 30px 0;">
        
        <div class="info">
            <h3>📝 Hướng dẫn sử dụng $_SESSION['role_id']:</h3>
            <div class="session-data">
                <strong>Trong code PHP của bạn:</strong><br><br>
                
                // Kiểm tra quyền admin<br>
                if (isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1) {<br>
                &nbsp;&nbsp;&nbsp;&nbsp;// User là admin - hiển thị chức năng admin<br>
                &nbsp;&nbsp;&nbsp;&nbsp;echo "Chào mừng Admin!";<br>
                } else {<br>
                &nbsp;&nbsp;&nbsp;&nbsp;// User không phải admin<br>
                &nbsp;&nbsp;&nbsp;&nbsp;echo "Bạn không có quyền truy cập!";<br>
                }<br><br>
                
                // Hoặc tạo function helper<br>
                function isAdmin() {<br>
                &nbsp;&nbsp;&nbsp;&nbsp;return isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;<br>
                }
            </div>
        </div>
    </div>
</body>
</html>
