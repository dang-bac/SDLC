<?php
// Admin Interface Diagnostic Script
echo "<h1>Admin Interface Diagnostic</h1>";
echo "<hr>";

// 1. Check PHP version
echo "<h2>1. PHP Version Check</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "✅ PHP is working<br><br>";

// 2. Check database connection
echo "<h2>2. Database Connection Test</h2>";
try {
    require_once '../config/database.php';
    $db = new Database();
    $pdo = $db->connect();
    echo "✅ Database connection successful<br>";
    
    // Check if database exists
    $stmt = $pdo->query("SELECT DATABASE() as db_name");
    $current_db = $stmt->fetch();
    echo "Current database: " . $current_db['db_name'] . "<br>";
    
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    echo "<strong>Solution:</strong> Make sure XAMPP MySQL is running and database 'luxury_dining' exists<br>";
}
echo "<br>";

// 3. Check if tables exist
echo "<h2>3. Database Tables Check</h2>";
try {
    $tables = ['user', 'role', 'product', 'order', 'order_item', 'message', 'review', 'payment'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "✅ Table '$table' exists<br>";
        } else {
            echo "❌ Table '$table' missing<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Error checking tables: " . $e->getMessage() . "<br>";
    echo "<strong>Solution:</strong> Run database_setup.sql to create tables<br>";
}
echo "<br>";

// 4. Check admin user
echo "<h2>4. Admin User Check</h2>";
try {
    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u JOIN role r ON u.role_id = r.role_id WHERE r.role_name = 'admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll();
    
    if (count($admins) > 0) {
        echo "✅ Found " . count($admins) . " admin user(s):<br>";
        foreach ($admins as $admin) {
            echo "- ID: " . $admin['user_id'] . ", Phone: " . $admin['phone'] . ", Name: " . $admin['name'] . "<br>";
        }
        
        // Test login credentials
        $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u JOIN role r ON u.role_id = r.role_id WHERE u.phone = ? AND r.role_name = 'admin'");
        $stmt->execute(['12345']);
        $testAdmin = $stmt->fetch();
        
        if ($testAdmin && password_verify('adg', $testAdmin['password'])) {
            echo "✅ Test admin credentials (12345/adg) are working<br>";
        } else {
            echo "❌ Test admin credentials (12345/adg) are not working<br>";
        }
    } else {
        echo "❌ No admin users found<br>";
        echo "<strong>Solution:</strong> Run setup_admin.php to create admin user<br>";
    }
} catch (Exception $e) {
    echo "❌ Error checking admin user: " . $e->getMessage() . "<br>";
}
echo "<br>";

// 5. Check session functionality
echo "<h2>5. Session Test</h2>";
session_start();
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "✅ Sessions are working<br>";
    echo "Session ID: " . session_id() . "<br>";
} else {
    echo "❌ Sessions are not working<br>";
}
echo "<br>";

// 6. Check file permissions
echo "<h2>6. File Permissions Check</h2>";
$files_to_check = [
    '../config/database.php',
    'login.php',
    'dashboard.php',
    'setup_admin.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        if (is_readable($file)) {
            echo "✅ $file is readable<br>";
        } else {
            echo "❌ $file is not readable<br>";
        }
    } else {
        echo "❌ $file does not exist<br>";
    }
}
echo "<br>";

echo "<h2>Quick Actions</h2>";
echo "<a href='setup_admin.php' style='background: #d4af37; color: #000; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Setup Admin User</a>";
echo "<a href='login.php' style='background: #28a745; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Try Admin Login</a>";
echo "<a href='../index.html' style='background: #007bff; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Back to Main Site</a>";

echo "<br><br>";
echo "<p><strong>If you see any ❌ errors above, those need to be fixed for the admin interface to work properly.</strong></p>";
?>
