<?php
require_once 'config/database.php';

try {
    $db = new Database();
    $pdo = $db->connect();
    
    echo "<h2>Setting up Admin Account...</h2>";
    
    // 1. Tạo role admin nếu chưa có
    $stmt = $pdo->prepare("SELECT role_id FROM role WHERE role_name = 'admin'");
    $stmt->execute();
    $adminRole = $stmt->fetch();
    
    if (!$adminRole) {
        $stmt = $pdo->prepare("INSERT INTO role (role_name, description) VALUES ('admin', 'Administrator role')");
        $stmt->execute();
        $adminRoleId = $pdo->lastInsertId();
        echo "<p>✅ Created admin role with ID: $adminRoleId</p>";
    } else {
        $adminRoleId = $adminRole['role_id'];
        echo "<p>✅ Admin role already exists with ID: $adminRoleId</p>";
    }
    
    // 2. Kiểm tra xem admin user đã tồn tại chưa
    $stmt = $pdo->prepare("SELECT user_id FROM user WHERE phone = 'admin' OR email = 'admin'");
    $stmt->execute();
    $existingAdmin = $stmt->fetch();
    
    if ($existingAdmin) {
        // Cập nhật mật khẩu admin
        $hashedPassword = password_hash('admin1', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE user SET password = ?, role_id = ? WHERE user_id = ?");
        $stmt->execute([$hashedPassword, $adminRoleId, $existingAdmin['user_id']]);
        echo "<p>✅ Updated existing admin password</p>";
    } else {
        // Tạo admin user mới
        $hashedPassword = password_hash('admin1', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            INSERT INTO user (name, email, phone, password, role_id, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute(['Admin User', 'admin@luxurydining.com', 'admin', $hashedPassword, $adminRoleId]);
        echo "<p>✅ Created new admin user</p>";
    }
    
    // 3. Tạo bảng payments nếu chưa có
    $stmt = $pdo->prepare("
        CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            payment_method VARCHAR(50) NOT NULL,
            payment_status VARCHAR(20) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_date DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )
    ");
    $stmt->execute();
    echo "<p>✅ Payments table ready</p>";
    
    // 4. Tạo bảng payment_logs nếu chưa có
    $stmt = $pdo->prepare("
        CREATE TABLE IF NOT EXISTS payment_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            payment_id INT NOT NULL,
            order_id INT NOT NULL,
            action VARCHAR(50) NOT NULL,
            details TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
        )
    ");
    $stmt->execute();
    echo "<p>✅ Payment logs table ready</p>";
    
    // 5. Cập nhật bảng orders để có các trường cần thiết
    $stmt = $pdo->prepare("
        ALTER TABLE orders 
        ADD COLUMN IF NOT EXISTS payment_status VARCHAR(20) DEFAULT 'pending',
        ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) DEFAULT NULL,
        ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ");
    $stmt->execute();
    echo "<p>✅ Orders table updated</p>";
    
    echo "<h3>🎉 Admin setup completed successfully!</h3>";
    echo "<p><strong>Admin Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li><strong>Phone/Email:</strong> admin</li>";
    echo "<li><strong>Password:</strong> admin1</li>";
    echo "</ul>";
    echo "<p><a href='admin/login.php'>Go to Admin Login</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error during setup:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection and try again.</p>";
}
?>

