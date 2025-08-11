<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once 'config/database.php';

try {
    if (!isset($_GET['order_id'])) {
        throw new Exception('Thiếu order_id');
    }

    $orderId = (int) $_GET['order_id'];

    // Yêu cầu đăng nhập để xem đơn hàng của mình
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'require_login' => true,
            'message' => 'Vui lòng đăng nhập để xem đơn hàng',
        ]);
        exit();
    }

    $db = new Database();
    $pdo = $db->connect();

    // Lấy thông tin đơn hàng và khách hàng (xác thực chủ sở hữu)
    $stmt = $pdo->prepare("SELECT o.*, u.name, u.email, u.phone 
                           FROM `order` o 
                           JOIN `user` u ON u.user_id = o.user_id 
                           WHERE o.order_id = :order_id AND o.user_id = :user_id");
    $stmt->execute([
        ':order_id' => $orderId,
        ':user_id' => $_SESSION['user_id']
    ]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception('Đơn hàng không tồn tại hoặc không thuộc về bạn');
    }

    // Lấy danh sách sản phẩm của đơn hàng
    $itemsStmt = $pdo->prepare("SELECT oi.product_id, oi.quantity, oi.unit_price,
                                       COALESCE(p.name, 'Sản phẩm') AS product_name
                                FROM order_item oi
                                LEFT JOIN product p ON p.product_id = oi.product_id
                                WHERE oi.order_id = :order_id");
    $itemsStmt->execute([':order_id' => $orderId]);
    $rows = $itemsStmt->fetchAll();

    $items = [];
    foreach ($rows as $row) {
        $items[] = [
            'product_id' => $row['product_id'],
            'name' => $row['product_name'],
            'price' => (float) $row['unit_price'],
            'quantity' => (int) $row['quantity']
        ];
    }

    echo json_encode([
        'success' => true,
        'order' => [
            'order_id' => (int) $order['order_id'],
            'total_amount' => (float) $order['total_amount'],
            'payment_status' => $order['payment_status'],
            'order_date' => $order['order_date'],
            'items' => $items,
            'customer' => [
                'name' => $order['name'],
                'email' => $order['email'],
                'phone' => $order['phone']
            ]
        ]
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>


