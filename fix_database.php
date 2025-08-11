<?php
// Database Fix and Setup Script
// Run this to fix all database and authentication issues

require_once 'config/database.php';

echo "<!DOCTYPE html>
<html lang='vi'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Fix - Luxury Dining</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: #17a2b8; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .warning { color: #856404; background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; }
        hr { margin: 20px 0; }
        .credentials { background: #f8f9fa; padding: 15px; border-left: 4px solid #007bff; margin: 15px 0; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Database Fix & Setup - Luxury Dining</h1>
        <p>This script will fix all database and authentication issues.</p>";

try {
    $db = new Database();
    $pdo = $db->connect();
    
    echo "<div class='success'>✅ Database connection successful!</div>";
    
    // Step 1: Create all necessary tables
    echo "<h2>📋 Step 1: Creating Database Tables</h2>";
    
    // Users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone_number VARCHAR(20) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        email VARCHAR(100),
        address TEXT,
        role ENUM('customer', 'admin') DEFAULT 'customer',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "<div class='info'>✓ Users table created/verified</div>";
    
    // Categories table
    $sql = "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        image_url VARCHAR(255),
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "<div class='info'>✓ Categories table created/verified</div>";
    
    // Products table
    $sql = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        image VARCHAR(255),
        category VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "<div class='info'>✓ Products table created/verified</div>";
    
    // Orders table
    $sql = "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        customer_name VARCHAR(255) NOT NULL,
        customer_phone VARCHAR(20) NOT NULL,
        customer_district VARCHAR(100) NOT NULL,
        customer_address TEXT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        order_status ENUM('pending', 'confirmed', 'preparing', 'delivered', 'cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "<div class='info'>✓ Orders table created/verified</div>";
    
    // Order items table
    $sql = "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_name VARCHAR(255) NOT NULL,
        product_price DECIMAL(10,2) NOT NULL,
        quantity INT NOT NULL,
        item_total DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql);
    echo "<div class='info'>✓ Order items table created/verified</div>";
    
    // Contact messages table
    $sql = "CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL,
        phone VARCHAR(20),
        subject VARCHAR(200),
        message TEXT NOT NULL,
        status ENUM('new', 'read', 'replied') DEFAULT 'new',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    echo "<div class='info'>✓ Contact messages table created/verified</div>";
    
    // Step 2: Create/Fix Admin User
    echo "<h2>👤 Step 2: Setting up Admin User</h2>";
    
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE phone_number = ? AND role = 'admin'");
    $stmt->execute(['12345']);
    $existingAdmin = $stmt->fetch();
    
    if ($existingAdmin) {
        echo "<div class='warning'>⚠️ Admin user already exists. Updating password...</div>";
        // Update admin password to ensure it works
        $hashedPassword = password_hash('adg', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, full_name = ? WHERE phone_number = ? AND role = 'admin'");
        $stmt->execute([$hashedPassword, 'Administrator', '12345']);
        echo "<div class='success'>✅ Admin password updated successfully!</div>";
    } else {
        echo "<div class='info'>📝 Creating new admin user...</div>";
        $hashedPassword = password_hash('adg', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (phone_number, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['12345', $hashedPassword, 'Administrator', 'admin']);
        echo "<div class='success'>✅ Admin user created successfully!</div>";
    }
    
    // Test admin login
    echo "<h3>🧪 Testing Admin Login</h3>";
    $stmt = $pdo->prepare("SELECT * FROM users WHERE phone_number = ? AND role = 'admin'");
    $stmt->execute(['12345']);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify('adg', $admin['password'])) {
        echo "<div class='success'>✅ Admin login test PASSED!</div>";
        echo "<div class='credentials'>
            <strong>Admin Credentials (Working):</strong><br>
            📱 Phone: <strong>12345</strong><br>
            🔐 Password: <strong>adg</strong><br>
            👤 Name: {$admin['full_name']}<br>
            🆔 ID: {$admin['id']}
        </div>";
    } else {
        echo "<div class='error'>❌ Admin login test FAILED!</div>";
    }
    
    // Step 3: Insert Sample Data
    echo "<h2>📦 Step 3: Setting up Sample Data</h2>";
    
    // Insert categories
    $categories = [
        [1, 'main-courses', 'Món chính sang trọng', 'images/main-course.jpg'],
        [2, 'beverages', 'Thức uống cao cấp', 'images/beverages.jpg'],
        [3, 'desserts', 'Tráng miệng tinh tế', 'images/desserts.jpg'],
        [4, 'appetizers', 'Khai vị đặc biệt', 'images/appetizers.jpg']
    ];
    
    foreach ($categories as $category) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO categories (id, name, description, image_url) VALUES (?, ?, ?, ?)");
        $stmt->execute($category);
    }
    echo "<div class='info'>✓ Sample categories inserted</div>";
    
    // Insert products
    $products = [
        [1, 'Bò Kobe Dát Vàng 24k', 'Thịt bò Kobe cao cấp được dát vàng 24k, mang đến trải nghiệm ẩm thực đỉnh cao', 2500000.00, 'images/main course/Bò Kobe Dát Vàng 24k.jpg', 1],
        [2, 'Fleur Burger', 'Burger cao cấp với thịt bò Wagyu và truffle đen', 850000.00, 'images/main course/Fleur Burger.jpg', 1],
        [3, 'Pizza Hoàng gia', 'Pizza với nguyên liệu cao cấp nhất thế giới', 1200000.00, 'images/main course/Pizza Hoàng gia.jpg', 1],
        [4, 'Tôm hùm Zillion Dollar Frittata', 'Món trứng chiên với tôm hùm và caviar', 3200000.00, 'images/main course/Tôm hùm Zillion Dollar Frittata.jpg', 1],
        [5, 'Bánh sandwich', 'Sandwich cao cấp với các nguyên liệu tuyển chọn', 450000.00, 'images/main course/Bánh sandwich.png', 1],
        [6, 'Acqua di Cristallo Tributo a Modigliani', 'Nước uống cao cấp nhất thế giới', 1800000.00, 'images/drinking water/Acqua di Cristallo Tributo a Modigliani.jpg', 2],
        [7, 'Bling H2O', 'Nước tinh khiết trong chai pha lê Swarovski', 650000.00, 'images/drinking water/Bling H2O.jpg', 2],
        [8, 'Fillico', 'Nước khoáng Nhật Bản cao cấp', 420000.00, 'images/drinking water/Fillico.jpg', 2],
        [9, 'Tasmanian Rain', 'Nước mưa Tasmania tinh khiết', 380000.00, 'images/drinking water/Tasmanian Rain.jpg', 2],
        [10, 'Byakuya', 'Kem cao cấp với vị tinh tế từ Nhật Bản', 180000.00, 'images/cream/Byakuya.jpg', 3],
        [11, 'Cellato', 'Kem với truffle trắng và lá vàng', 950000.00, 'images/cream/Cellato.gif', 3],
        [12, 'Kem Socola Frozen Haute', 'Kem socola với vàng 24k và diamant', 2800000.00, 'images/cream/Kem Socola Frrrozen Haute.jpg', 3],
        [13, 'Kem sundae', 'Kem sundae truyền thống với twist hiện đại', 85000.00, 'images/cream/Kem sundae.jpg', 3]
    ];
    
    foreach ($products as $product) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO products (id, name, description, price, image_url, category_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute($product);
    }
    echo "<div class='info'>✓ Sample products inserted</div>";
    
    // Step 4: Create a test customer user
    echo "<h2>👥 Step 4: Creating Test Customer Account</h2>";
    
    $testCustomerPhone = '0123456789';
    $stmt = $pdo->prepare("SELECT * FROM users WHERE phone_number = ? AND role = 'customer'");
    $stmt->execute([$testCustomerPhone]);
    $existingCustomer = $stmt->fetch();
    
    if (!$existingCustomer) {
        $hashedPassword = password_hash('123456', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (phone_number, password, full_name, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$testCustomerPhone, $hashedPassword, 'Test Customer', 'customer']);
        echo "<div class='success'>✅ Test customer account created!</div>";
        echo "<div class='credentials'>
            <strong>Test Customer Credentials:</strong><br>
            📱 Phone: <strong>0123456789</strong><br>
            🔐 Password: <strong>123456</strong><br>
            👤 Name: Test Customer
        </div>";
    } else {
        echo "<div class='info'>ℹ️ Test customer account already exists</div>";
        echo "<div class='credentials'>
            <strong>Existing Test Customer:</strong><br>
            📱 Phone: <strong>0123456789</strong><br>
            🔐 Password: <strong>123456</strong> (if unchanged)<br>
            👤 Name: {$existingCustomer['full_name']}
        </div>";
    }
    
    // Step 5: Database Statistics
    echo "<h2>📊 Step 5: Database Statistics</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    $adminCount = $stmt->fetch()['count'];
    echo "<div class='info'>👤 Admin users: {$adminCount}</div>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'customer'");
    $customerCount = $stmt->fetch()['count'];
    echo "<div class='info'>👥 Customer users: {$customerCount}</div>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM categories");
    $categoryCount = $stmt->fetch()['count'];
    echo "<div class='info'>📂 Categories: {$categoryCount}</div>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $productCount = $stmt->fetch()['count'];
    echo "<div class='info'>🍽️ Products: {$productCount}</div>";
    
    echo "<hr>";
    echo "<div class='success'>
        <h3>🎉 Setup Complete!</h3>
        <p>All database tables have been created and sample data has been inserted.</p>
        <p>You can now:</p>
        <ul>
            <li>Login to admin panel with phone: <strong>12345</strong> and password: <strong>adg</strong></li>
            <li>Test customer registration and login</li>
            <li>Test adding products to cart and purchasing (requires customer login)</li>
        </ul>
    </div>";
    
    echo "<div style='margin-top: 20px;'>
        <h3>🔗 Quick Links:</h3>
        <p><a href='admin/login.php' style='color: #007bff; text-decoration: none;'>🔐 Admin Login</a></p>
        <p><a href='login.html' style='color: #007bff; text-decoration: none;'>👤 Customer Login</a></p>
        <p><a href='Registration.html' style='color: #007bff; text-decoration: none;'>📝 Customer Registration</a></p>
        <p><a href='index.html' style='color: #007bff; text-decoration: none;'>🏠 Main Website</a></p>
        <p><a href='menu.html' style='color: #007bff; text-decoration: none;'>🍽️ Menu (Test Cart)</a></p>
    </div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
    echo "<div class='warning'>
        <h3>⚠️ Troubleshooting:</h3>
        <ul>
            <li>Make sure XAMPP/WAMP is running</li>
            <li>Make sure MySQL service is started</li>
            <li>Check if the 'luxury_dining' database exists</li>
            <li>Verify database credentials in config/database.php</li>
        </ul>
    </div>";
}

echo "</div></body></html>";
?>
