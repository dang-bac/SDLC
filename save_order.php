<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Use the existing database configuration
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->connect();
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
    exit();
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required_fields = ['customer_name', 'customer_phone', 'customer_district', 'customer_address', 'cart_items', 'total_amount'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

// Check if user is logged in (required for database save)
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'BẮT BUỘC: Để thanh toán các mặt hàng và lưu đơn hàng vào database, khách hàng phải đăng nhập hoặc đăng ký tài khoản trước.', 
        'require_login' => true,
        'redirect' => 'login.html',
        'debug_info' => [
            'session_exists' => isset($_SESSION['user_id']),
            'session_empty' => empty($_SESSION['user_id']),
            'session_value' => $_SESSION['user_id'] ?? 'not_set'
        ]
    ]);
    exit();
}

// Debug: Log user_id for troubleshooting
error_log("save_order.php - User ID from session: " . $_SESSION['user_id']);

$customer_name = $input['customer_name'];
$customer_phone = $input['customer_phone'];
$customer_district = $input['customer_district'];
$customer_address = $input['customer_address'];
$cart_items = $input['cart_items'];
$total_amount = floatval($input['total_amount']);
$user_id = $_SESSION['user_id'];

try {
    // Start transaction
    $conn->beginTransaction();
    
    // Insert order into order table (fixed schema - only use payment_status)
    $order_sql = "INSERT INTO `order` (user_id, total_amount, payment_status, order_date) 
                  VALUES (:user_id, :total_amount, 'pending', NOW())";
    
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bindParam(':user_id', $user_id);
    $order_stmt->bindParam(':total_amount', $total_amount);
    
    $order_stmt->execute();
    $order_id = $conn->lastInsertId();
    
    // Insert order items into order_item table (updated schema)
    $item_sql = "INSERT INTO order_item (order_id, product_id, quantity, unit_price) 
                 VALUES (:order_id, :product_id, :quantity, :unit_price)";
    $item_stmt = $conn->prepare($item_sql);
    
    foreach ($cart_items as $item) {
        // Validate and get product_id
        $product_id = null;
        
        // First, try to get product_id from item
        if (isset($item['product_id']) && !empty($item['product_id'])) {
            // Verify this product_id exists in database
            $verify_product_sql = "SELECT product_id FROM product WHERE product_id = :product_id LIMIT 1";
            $verify_stmt = $conn->prepare($verify_product_sql);
            $verify_stmt->bindParam(':product_id', $item['product_id']);
            $verify_stmt->execute();
            if ($verify_stmt->fetch()) {
                $product_id = $item['product_id'];
            }
        }
        
        // If no valid product_id, try to find by name
        if (!$product_id && isset($item['name'])) {
            $find_product_sql = "SELECT product_id FROM product WHERE name LIKE :name LIMIT 1";
            $find_stmt = $conn->prepare($find_product_sql);
            $search_name = '%' . $item['name'] . '%';
            $find_stmt->bindParam(':name', $search_name);
            $find_stmt->execute();
            $product_result = $find_stmt->fetch();
            $product_id = $product_result ? $product_result['product_id'] : null;
        }
        
        // If still no product_id, create a generic product entry
        if (!$product_id) {
            $create_product_sql = "INSERT INTO product (name, price, description) 
                                   VALUES (:name, :price, 'Sản phẩm từ đơn hàng')";
            $create_stmt = $conn->prepare($create_product_sql);
            $create_stmt->bindParam(':name', $item['name']);
            $create_stmt->bindParam(':price', $item['price']);
            $create_stmt->execute();
            $product_id = $conn->lastInsertId();
        }
        
        $item_stmt->bindParam(':order_id', $order_id);
        $item_stmt->bindParam(':product_id', $product_id);
        $item_stmt->bindParam(':quantity', $item['quantity']);
        $item_stmt->bindParam(':unit_price', $item['price']);
        
        $item_stmt->execute();
    }
    
    // Create initial payment record
    $payment_sql = "INSERT INTO payment (order_id, amount, payment_method, status) 
                    VALUES (:order_id, :amount, 'pending', 'pending')";
    $payment_stmt = $conn->prepare($payment_sql);
    $payment_stmt->bindParam(':order_id', $order_id);
    $payment_stmt->bindParam(':amount', $total_amount);
    $payment_stmt->execute();
    $payment_id = $conn->lastInsertId();
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Order saved successfully to database',
        'order_id' => $order_id,
        'payment_id' => $payment_id,
        'user_id' => $user_id,
        'customer_name' => $customer_name,
        'customer_phone' => $customer_phone,
        'customer_address' => $customer_address,
        'total_amount' => $total_amount,
        'payment_status' => 'pending',
        'next_step' => 'process_payment'
    ]);
    
} catch(PDOException $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn = null;
?>
