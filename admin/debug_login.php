<?php
require_once '../config/database.php';

echo "<h1>🔍 Debug Admin Login</h1>";
echo "<style>body{background:#1a1a1a;color:#e0e0e0;font-family:Arial;padding:20px;} .success{background:#4caf50;padding:10px;margin:5px 0;} .error{background:#f44336;padding:10px;margin:5px 0;} .info{background:#2196f3;padding:10px;margin:5px 0;}</style>";

try {
    $db = new Database();
    $pdo = $db->connect();
    echo "<div class='success'>✅ Database connection successful!</div>";
    
    // Check if role table exists and has admin role
    echo "<h2>1. Kiểm tra Role Table:</h2>";
    $stmt = $pdo->query("SELECT * FROM role");
    $roles = $stmt->fetchAll();
    
    if (empty($roles)) {
        echo "<div class='error'>❌ Role table is empty!</div>";
        echo "<div class='info'>Tạo admin role...</div>";
        $pdo->exec("INSERT INTO role (role_name, description) VALUES ('admin', 'Administrator'), ('customer', 'Customer')");
        echo "<div class='success'>✅ Admin role created!</div>";
    } else {
        echo "<div class='success'>✅ Role table exists:</div>";
        foreach ($roles as $role) {
            echo "- Role ID: {$role['role_id']}, Name: {$role['role_name']}<br>";
        }
    }
    
    // Check admin user
    echo "<h2>2. Kiểm tra Admin User:</h2>";
    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u LEFT JOIN role r ON u.role_id = r.role_id WHERE u.email = ? OR u.phone = ?");
    $stmt->execute(['admin@example.com', '0123456789']);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        echo "<div class='error'>❌ Admin user không tồn tại!</div>";
        echo "<div class='info'>Tạo admin user...</div>";
        
        // Get admin role_id
        $stmt = $pdo->prepare("SELECT role_id FROM role WHERE role_name = 'admin'");
        $stmt->execute();
        $adminRole = $stmt->fetch();
        $roleId = $adminRole ? $adminRole['role_id'] : 1;
        
        // Create admin user
        $hashedPassword = password_hash('admin_password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO user (email, phone, password, name, role_id) VALUES (?, ?, ?, ?, ?)");
        $result = $stmt->execute(['admin@example.com', '0123456789', $hashedPassword, 'Administrator', $roleId]);
        
        if ($result) {
            echo "<div class='success'>✅ Admin user created successfully!</div>";
            echo "<strong>Thông tin đăng nhập:</strong><br>";
            echo "Email: admin@example.com<br>";
            echo "Phone: 0123456789<br>";
            echo "Password: admin_password<br>";
        } else {
            echo "<div class='error'>❌ Failed to create admin user!</div>";
        }
    } else {
        echo "<div class='success'>✅ Admin user exists:</div>";
        echo "User ID: {$admin['user_id']}<br>";
        echo "Name: {$admin['name']}<br>";
        echo "Email: {$admin['email']}<br>";
        echo "Phone: {$admin['phone']}<br>";
        echo "Role: {$admin['role_name']}<br>";
        echo "Role ID: {$admin['role_id']}<br>";
        
        // Test password
        if (password_verify('admin_password', $admin['password'])) {
            echo "<div class='success'>✅ Password 'admin_password' is correct!</div>";
        } else {
            echo "<div class='error'>❌ Password 'admin_password' is incorrect!</div>";
            echo "<div class='info'>Updating password...</div>";
            $hashedPassword = password_hash('admin_password', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE user SET password = ? WHERE user_id = ?");
            $stmt->execute([$hashedPassword, $admin['user_id']]);
            echo "<div class='success'>✅ Password updated to 'admin_password'!</div>";
        }
    }
    
    echo "<h2>3. Test Login:</h2>";
    echo "<div class='info'>";
    echo "<strong>Bạn có thể đăng nhập bằng:</strong><br>";
    echo "🔹 Email: <strong>admin@example.com</strong><br>";
    echo "🔹 Hoặc Phone: <strong>0123456789</strong><br>";
    echo "🔹 Password: <strong>admin_password</strong><br>";
    echo "</div>";
    
    echo "<h2>4. Quick Actions:</h2>";
    echo "<a href='login.php' style='background:#d4af37;color:#000;padding:10px 20px;text-decoration:none;border-radius:5px;margin:5px;'>🔑 Đăng nhập Admin</a><br><br>";
    echo "<a href='dashboard.php' style='background:#28a745;color:#fff;padding:10px 20px;text-decoration:none;border-radius:5px;margin:5px;'>🏠 Dashboard (cần login)</a><br><br>";
    echo "<a href='test_role.php' style='background:#007bff;color:#fff;padding:10px 20px;text-decoration:none;border-radius:5px;margin:5px;'>🧪 Test Role Access</a>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Database Error: " . $e->getMessage() . "</div>";
    echo "<div class='info'>Vui lòng kiểm tra:</div>";
    echo "1. XAMPP đã chạy chưa?<br>";
    echo "2. Database 'luxury_dining' đã tạo chưa?<br>";
    echo "3. File database_setup_new.sql đã chạy chưa?<br>";
}
?>
