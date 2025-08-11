-- Luxury Dining Database Setup - Updated Schema
-- This script creates the database structure matching the ERD diagram

CREATE DATABASE IF NOT EXISTS luxury_dining;
USE luxury_dining;

-- Drop existing tables if they exist (in correct order to avoid foreign key constraints)
DROP TABLE IF EXISTS payment;
DROP TABLE IF EXISTS review;
DROP TABLE IF EXISTS message;
DROP TABLE IF EXISTS order_item;
DROP TABLE IF EXISTS `order`;
DROP TABLE IF EXISTS product;
DROP TABLE IF EXISTS user;
DROP TABLE IF EXISTS role;

-- Role table
CREATE TABLE role (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
);

-- Insert default roles
INSERT INTO role (role_name) VALUES 
('admin'),
('customer');

-- User table
CREATE TABLE user (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES role(role_id)
);

-- Product table
CREATE TABLE product (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255),
    status ENUM('available', 'unavailable') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Order table
CREATE TABLE `order` (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE
);

-- Order_Item table
CREATE TABLE order_item (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES `order`(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product(product_id) ON DELETE CASCADE
);

-- Message table (for contact messages)
CREATE TABLE message (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    subject VARCHAR(200),
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('new', 'read', 'replied') DEFAULT 'new',
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE SET NULL
);

-- Review table
CREATE TABLE review (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product(product_id) ON DELETE CASCADE
);

-- Payment table
CREATE TABLE payment (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    transaction_id VARCHAR(100),
    FOREIGN KEY (order_id) REFERENCES `order`(order_id) ON DELETE CASCADE
);

-- Insert sample data
-- Insert admin user (password is 'adg')
INSERT IGNORE INTO user (name, email, phone, password, role_id) 
VALUES ('Admin', 'admin@luxurydining.com', '0123456789', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- Insert sample products to prevent foreign key errors
INSERT IGNORE INTO product (product_id, name, description, price, status) VALUES
(1, 'Món ăn mặc định', 'Sản phẩm mặc định cho hệ thống', 50000, 'available'),
(2, 'Phở Bò Đặc Biệt', 'Phở bò với thịt bò tươi ngon', 85000, 'available'),
(3, 'Bún Chả Hà Nội', 'Bún chả truyền thống Hà Nội', 75000, 'available'),
(4, 'Cơm Tấm Sài Gòn', 'Cơm tấm với sườn nướng', 65000, 'available'),
(5, 'Bánh Mì Thịt Nướng', 'Bánh mì với thịt nướng thơm ngon', 35000, 'available'),
(6, 'Chả Cá Lã Vọng', 'Chả cá truyền thống Hà Nội', 120000, 'available'),
(7, 'Gỏi Cuốn Tôm Thịt', 'Gỏi cuốn tươi với tôm và thịt', 45000, 'available'),
(8, 'Nem Nướng Nha Trang', 'Nem nướng đặc sản Nha Trang', 95000, 'available'),
(9, 'Cao Lầu Hội An', 'Cao lầu đặc sản Hội An', 70000, 'available'),
(10, 'Mì Quảng', 'Mì Quảng với tôm và thịt', 80000, 'available');

-- Insert some sample products
INSERT INTO product (name, description, price, image_url) VALUES 
('Phở Bò Đặc Biệt', 'Phở bò truyền thống với thịt bò tái, chín, gân', 85000, 'images/pho-bo.jpg'),
('Bún Chả Hà Nội', 'Bún chả thơm ngon với thịt nướng than hoa', 75000, 'images/bun-cha.jpg'),
('Cơm Tấm Sài Gòn', 'Cơm tấm với sườn nướng, chả trứng, bì', 65000, 'images/com-tam.jpg'),
('Bánh Mì Thịt Nướng', 'Bánh mì giòn với thịt nướng và rau sống', 35000, 'images/banh-mi.jpg'),
('Chè Ba Màu', 'Chè truyền thống với đậu xanh, đậu đỏ, thạch', 25000, 'images/che-ba-mau.jpg');

-- Show success message
SELECT 'Database setup completed successfully!' as message;
SELECT 'Default admin account: Phone: 12345, Password: adg' as admin_info;
