-- Luxury Dining Database Setup
CREATE DATABASE IF NOT EXISTS luxury_dining;
USE luxury_dining;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone_number VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    email VARCHAR(100),
    address TEXT,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255),
    category_id INT,
    status ENUM('available', 'unavailable') DEFAULT 'available',
    stock_quantity INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    delivery_address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT,
    order_id INT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Contact messages table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(200),
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin user
INSERT IGNORE INTO users (phone_number, password, full_name, role) 
VALUES ('12345', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Insert sample categories
INSERT IGNORE INTO categories (id, name, description, image_url) VALUES
(1, 'main-courses', 'Món chính sang trọng', 'images/main-course.jpg'),
(2, 'beverages', 'Thức uống cao cấp', 'images/beverages.jpg'),
(3, 'desserts', 'Tráng miệng tinh tế', 'images/desserts.jpg'),
(4, 'appetizers', 'Khai vị đặc biệt', 'images/appetizers.jpg');

-- Insert sample products using existing images
INSERT IGNORE INTO products (id, name, description, price, image_url, category_id) VALUES
(1, 'Bò Kobe Dát Vàng 24k', 'Thịt bò Kobe cao cấp được dát vàng 24k, mang đến trải nghiệm ẩm thực đỉnh cao', 2500000.00, 'images/main course/Bò Kobe Dát Vàng 24k.jpg', 1),
(2, 'Fleur Burger', 'Burger cao cấp với thịt bò Wagyu và truffle đen', 850000.00, 'images/main course/Fleur Burger.jpg', 1),
(3, 'Pizza Hoàng gia', 'Pizza với nguyên liệu cao cấp nhất thế giới', 1200000.00, 'images/main course/Pizza Hoàng gia.jpg', 1),
(4, 'Tôm hùm Zillion Dollar Frittata', 'Món trứng chiên với tôm hùm và caviar', 3200000.00, 'images/main course/Tôm hùm Zillion Dollar Frittata.jpg', 1),
(5, 'Bánh sandwich', 'Sandwich cao cấp với các nguyên liệu tuyển chọn', 450000.00, 'images/main course/Bánh sandwich.png', 1),

(6, 'Acqua di Cristallo Tributo a Modigliani', 'Nước uống cao cấp nhất thế giới', 1800000.00, 'images/drinking water/Acqua di Cristallo Tributo a Modigliani.jpg', 2),
(7, 'Bling H2O', 'Nước tinh khiết trong chai pha lê Swarovski', 650000.00, 'images/drinking water/Bling H2O.jpg', 2),
(8, 'Fillico', 'Nước khoáng Nhật Bản cao cấp', 420000.00, 'images/drinking water/Fillico.jpg', 2),
(9, 'Tasmanian Rain', 'Nước mưa Tasmania tinh khiết', 380000.00, 'images/drinking water/Tasmanian Rain.jpg', 2),

(10, 'Byakuya', 'Kem cao cấp với vị tinh tế từ Nhật Bản', 180000.00, 'images/cream/Byakuya.jpg', 3),
(11, 'Cellato', 'Kem với truffle trắng và lá vàng', 950000.00, 'images/cream/Cellato.gif', 3),
(12, 'Kem Socola Frozen Haute', 'Kem socola với vàng 24k và diamant', 2800000.00, 'images/cream/Kem Socola Frrrozen Haute.jpg', 3),
(13, 'Kem sundae', 'Kem sundae truyền thống với twist hiện đại', 85000.00, 'images/cream/Kem sundae.jpg', 3);

