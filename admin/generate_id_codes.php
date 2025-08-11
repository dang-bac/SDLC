<?php
require_once '../config/database.php';

echo "<h1>🔑 Tạo Mã ID Đăng Nhập</h1>";
echo "<style>body{background:#1a1a1a;color:#e0e0e0;font-family:Arial;padding:20px;} .success{background:#4caf50;padding:15px;margin:10px 0;border-radius:5px;} .error{background:#f44336;padding:15px;margin:10px 0;border-radius:5px;} .info{background:#2196f3;padding:15px;margin:10px 0;border-radius:5px;} .code{background:#333;padding:15px;margin:10px 0;border-radius:5px;font-family:monospace;font-size:18px;} .btn{background:#d4af37;color:#000;padding:10px 20px;text-decoration:none;border-radius:5px;margin:5px;display:inline-block;}</style>";

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Generate unique ID codes
    function generateAdminCode() {
        return 'ADM' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    }
    
    function generateCustomerCode() {
        return 'CUS' . str_pad(rand(10000, 99999), 5, '0', STR_PAD_LEFT);
    }
    
    echo "<div class='info'>";
    echo "<h2>📋 Tạo Mã ID Đăng Nhập Cho Hệ Thống</h2>";
    echo "Hệ thống sẽ tạo mã ID riêng biệt cho Admin và Customer để dễ phân biệt.";
    echo "</div>";
    
    // Check if login_codes table exists, if not create it
    $createTableSQL = "
    CREATE TABLE IF NOT EXISTS login_codes (
        code_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        login_code VARCHAR(20) UNIQUE NOT NULL,
        code_type ENUM('admin', 'customer') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT TRUE,
        FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
    )";
    
    $pdo->exec($createTableSQL);
    echo "<div class='success'>✅ Bảng login_codes đã được tạo/kiểm tra!</div>";
    
    // Generate admin code
    echo "<h2>👑 Tạo Mã Admin:</h2>";
    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u JOIN role r ON u.role_id = r.role_id WHERE r.role_name = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        // Check if admin already has a code
        $stmt = $pdo->prepare("SELECT login_code FROM login_codes WHERE user_id = ? AND code_type = 'admin' AND is_active = 1");
        $stmt->execute([$admin['user_id']]);
        $existingCode = $stmt->fetch();
        
        if ($existingCode) {
            $adminCode = $existingCode['login_code'];
            echo "<div class='info'>Admin đã có mã ID: <strong>{$adminCode}</strong></div>";
        } else {
            $adminCode = generateAdminCode();
            $stmt = $pdo->prepare("INSERT INTO login_codes (user_id, login_code, code_type) VALUES (?, ?, 'admin')");
            $stmt->execute([$admin['user_id'], $adminCode]);
            echo "<div class='success'>✅ Mã Admin mới đã được tạo!</div>";
        }
        
        echo "<div class='code'>";
        echo "<strong>🔑 MÃ ADMIN:</strong><br>";
        echo "<span style='font-size:24px;color:#d4af37;'>{$adminCode}</span><br>";
        echo "<small>Email: {$admin['email']}</small><br>";
        echo "<small>Password: admin_password</small>";
        echo "</div>";
    } else {
        echo "<div class='error'>❌ Không tìm thấy admin user! Vui lòng chạy setup_admin.php trước.</div>";
    }
    
    // Generate sample customer codes
    echo "<h2>👤 Tạo Mã Customer Mẫu:</h2>";
    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u LEFT JOIN role r ON u.role_id = r.role_id WHERE r.role_name = 'customer' OR r.role_name IS NULL LIMIT 3");
    $stmt->execute();
    $customers = $stmt->fetchAll();
    
    if (empty($customers)) {
        echo "<div class='info'>Chưa có customer nào. Tạo customer mẫu...</div>";
        
        // Create sample customers
        $sampleCustomers = [
            ['name' => 'Nguyễn Văn A', 'email' => 'customer1@example.com', 'phone' => '0987654321'],
            ['name' => 'Trần Thị B', 'email' => 'customer2@example.com', 'phone' => '0976543210'],
            ['name' => 'Lê Văn C', 'email' => 'customer3@example.com', 'phone' => '0965432109']
        ];
        
        // Get customer role_id
        $stmt = $pdo->prepare("SELECT role_id FROM role WHERE role_name = 'customer'");
        $stmt->execute();
        $customerRole = $stmt->fetch();
        $customerRoleId = $customerRole ? $customerRole['role_id'] : 2;
        
        foreach ($sampleCustomers as $customer) {
            $hashedPassword = password_hash('123456', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO user (name, email, phone, password, role_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$customer['name'], $customer['email'], $customer['phone'], $hashedPassword, $customerRoleId]);
            
            $userId = $pdo->lastInsertId();
            $customerCode = generateCustomerCode();
            
            $stmt = $pdo->prepare("INSERT INTO login_codes (user_id, login_code, code_type) VALUES (?, ?, 'customer')");
            $stmt->execute([$userId, $customerCode]);
            
            echo "<div class='code'>";
            echo "<strong>👤 CUSTOMER:</strong> {$customer['name']}<br>";
            echo "<strong>🔑 MÃ:</strong> <span style='color:#4caf50;'>{$customerCode}</span><br>";
            echo "<small>Email: {$customer['email']} | Phone: {$customer['phone']} | Password: 123456</small>";
            echo "</div>";
        }
    } else {
        foreach ($customers as $customer) {
            // Check if customer already has a code
            $stmt = $pdo->prepare("SELECT login_code FROM login_codes WHERE user_id = ? AND code_type = 'customer' AND is_active = 1");
            $stmt->execute([$customer['user_id']]);
            $existingCode = $stmt->fetch();
            
            if ($existingCode) {
                $customerCode = $existingCode['login_code'];
            } else {
                $customerCode = generateCustomerCode();
                $stmt = $pdo->prepare("INSERT INTO login_codes (user_id, login_code, code_type) VALUES (?, ?, 'customer')");
                $stmt->execute([$customer['user_id'], $customerCode]);
            }
            
            echo "<div class='code'>";
            echo "<strong>👤 CUSTOMER:</strong> {$customer['name']}<br>";
            echo "<strong>🔑 MÃ:</strong> <span style='color:#4caf50;'>{$customerCode}</span><br>";
            echo "<small>Email: {$customer['email']} | Phone: {$customer['phone']}</small>";
            echo "</div>";
        }
    }
    
    echo "<h2>🚀 Sử Dụng Mã ID:</h2>";
    echo "<div class='info'>";
    echo "<p><strong>Cách sử dụng:</strong></p>";
    echo "<ol>";
    echo "<li>Truy cập: <a href='../unified_login.php' style='color:#d4af37;'>unified_login.php</a></li>";
    echo "<li>Chọn loại tài khoản (Admin hoặc Customer)</li>";
    echo "<li>Nhập mã ID tương ứng</li>";
    echo "<li>Nhập password</li>";
    echo "<li>Đăng nhập và sử dụng hệ thống</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<div style='margin-top:30px;'>";
    echo "<a href='../unified_login.php' class='btn'>🔑 Đăng nhập với Mã ID</a>";
    echo "<a href='setup_admin.php' class='btn'>👑 Setup Admin</a>";
    echo "<a href='diagnose.php' class='btn'>🔍 Kiểm tra hệ thống</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Lỗi: " . $e->getMessage() . "</div>";
    echo "<div class='info'>Vui lòng kiểm tra database connection và chạy database_setup_new.sql trước.</div>";
}
?>
