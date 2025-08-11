<?php
// Admin Setup Script - Run this to ensure admin user exists
require_once '../config/database.php';

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Check if admin user already exists (check both old and new admin accounts)
    $stmt = $pdo->prepare("SELECT * FROM user WHERE email = 'admin@example.com' OR phone = '12345'");
    $stmt->execute();
    $existingAdmin = $stmt->fetch();
    
    if ($existingAdmin && $existingAdmin['email'] == 'admin@example.com') {
        echo "New admin user already exists!<br>";
        echo "Email: admin@example.com<br>";
        echo "Password: admin_password<br>";
        echo "Full Name: " . $existingAdmin['name'] . "<br>";
    } else {
        // Get admin role_id
        $stmt = $pdo->prepare("SELECT role_id FROM role WHERE role_name = 'admin'");
        $stmt->execute();
        $adminRole = $stmt->fetch();
        $roleId = $adminRole ? $adminRole['role_id'] : 1; // Default to 1 if not found
        
        // Delete old admin if exists
        if ($existingAdmin) {
            $stmt = $pdo->prepare("DELETE FROM user WHERE phone = '12345'");
            $stmt->execute();
            echo "Old admin user removed.<br>";
        }
        
        // Create new admin user with email
        $hashedPassword = password_hash('admin_password', PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO user (email, phone, password, name, role_id) VALUES (?, ?, ?, ?, ?)");
        $result = $stmt->execute(['admin@example.com', '0123456789', $hashedPassword, 'Administrator', $roleId]);
        
        if ($result) {
            echo "New admin user created successfully!<br>";
            echo "Email: admin@example.com<br>";
            echo "Phone: 0123456789<br>";
            echo "Password: admin_password<br>";
            echo "You can now login to the admin panel using email or phone.<br>";
        } else {
            echo "Failed to create admin user.<br>";
        }
    }
    
    // Test the admin login credentials
    echo "<hr>";
    echo "<h3>Testing Admin Login:</h3>";
    
    $stmt = $pdo->prepare("SELECT u.*, r.role_name FROM user u JOIN role r ON u.role_id = r.role_id WHERE u.email = ? AND r.role_name = 'admin'");
    $stmt->execute(['admin@example.com']);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify('admin_password', $admin['password'])) {
        echo "✅ Admin login test PASSED - Credentials are working correctly!<br>";
        echo "Admin ID: " . $admin['user_id'] . "<br>";
        echo "Admin Name: " . $admin['name'] . "<br>";
        echo "Admin Email: " . $admin['email'] . "<br>";
        echo "Role ID: " . $admin['role_id'] . "<br>";
    } else {
        echo "❌ Admin login test FAILED - There's an issue with the credentials.<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    echo "Make sure your database is set up correctly and the 'luxury_dining' database exists.<br>";
    echo "You may need to run the database_setup.sql file first.<br>";
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup - Luxury Dining</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { color: #17a2b8; }
        hr { margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Admin Setup - Luxury Dining</h1>
        <p>This script sets up the admin user for the Luxury Dining system.</p>
        
        <div class="info">
            <strong>Default Admin Credentials:</strong><br>
            Phone: 12345<br>
            Password: adg
        </div>
        
        <hr>
        
        <h2>Setup Results:</h2>
        <!-- PHP output will appear above -->
        
        <hr>
        
        <p><a href="login.php">Go to Admin Login</a></p>
        <p><a href="../index.html">Back to Main Site</a></p>
    </div>
</body>
</html>
