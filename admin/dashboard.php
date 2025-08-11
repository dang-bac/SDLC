<?php
session_start();
require_once '../config/database.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Get statistics
    $stats = [];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
    $stats['total_users'] = $stmt->fetch()['total'];
    
    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
    $stats['total_products'] = $stmt->fetch()['total'];
    
    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM `order`");
    $stats['total_orders'] = $stmt->fetch()['total'];
    
    // Total revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM `order` WHERE payment_status = 'paid'");
    $stats['total_revenue'] = $stmt->fetch()['total'];
    
    // Recent orders
    $stmt = $pdo->query("
        SELECT o.*, u.phone, u.name 
        FROM `order` o 
        LEFT JOIN user u ON o.user_id = u.user_id 
        ORDER BY o.created_at DESC 
        LIMIT 10
    ");
    $recent_orders = $stmt->fetchAll();
    
    // New contact messages
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM contact_messages WHERE status = 'new'");
    $new_messages = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    $error_message = 'Lỗi hệ thống: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Luxury Dining</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #0d0d0d;
            color: #e0e0e0;
        }
        .sidebar {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
            border-right: 1px solid #333;
        }
        .content-area {
            background-color: #121212;
        }
        .stat-card {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
            border: 1px solid #333;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
            border-color: #d4af37;
        }
        .nav-link {
            transition: all 0.3s ease;
            border-radius: 0.5rem;
        }
        .nav-link:hover, .nav-link.active {
            background-color: #d4af37;
            color: #1a1a1a;
            font-weight: 600;
        }
        .table-row {
            background: linear-gradient(135deg, #1a1a1a, #252525);
            border: 1px solid #333;
        }
        .table-row:hover {
            background: linear-gradient(135deg, #252525, #303030);
            border-color: #d4af37;
        }
    </style>
</head>
<body class="min-h-screen">
    <div class="flex">
        <!-- Sidebar -->
        <div class="sidebar w-64 min-h-screen p-6">
            <div class="text-center mb-8">
                <img src="../Logo/logo.jpg" alt="Brand Logo" class="h-16 w-16 mx-auto rounded-full shadow-lg border-2 border-amber-400 mb-2">
                <h2 class="text-2xl font-bold text-amber-400">Admin Panel</h2>
                <p class="text-gray-400 text-sm">Luxury Dining</p>
            </div>
            
            <div class="mb-6">
                <p class="text-gray-400 text-sm">Xin chào,</p>
                <p class="text-amber-400 font-semibold"><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></p>
            </div>
            
            <nav class="space-y-3">
                <a href="dashboard.php" class="nav-link active flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="products.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-utensils"></i>
                    <span>Quản lý sản phẩm</span>
                </a>
                <a href="customers.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-users"></i>
                    <span>Khách hàng</span>
                </a>
                <a href="orders.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Đơn hàng</span>
                </a>
                <a href="reviews.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-star"></i>
                    <span>Đánh giá</span>
                </a>
                <a href="messages.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-envelope"></i>
                    <span>Tin nhắn</span>
                    <?php if ($new_messages > 0): ?>
                    <span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full"><?php echo $new_messages; ?></span>
                    <?php endif; ?>
                </a>
                <a href="logout.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-red-400 hover:text-red-300">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Đăng xuất</span>
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="content-area flex-1 p-8">
            <div class="mb-8">
                <h1 class="text-4xl font-bold text-amber-400 mb-2">Dashboard</h1>
                <p class="text-gray-400">Tổng quan hệ thống Luxury Dining</p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="stat-card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Tổng khách hàng</p>
                            <p class="text-3xl font-bold text-blue-400"><?php echo number_format($stats['total_users']); ?></p>
                        </div>
                        <div class="text-blue-400 text-3xl">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Tổng sản phẩm</p>
                            <p class="text-3xl font-bold text-green-400"><?php echo number_format($stats['total_products']); ?></p>
                        </div>
                        <div class="text-green-400 text-3xl">
                            <i class="fas fa-utensils"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Tổng đơn hàng</p>
                            <p class="text-3xl font-bold text-purple-400"><?php echo number_format($stats['total_orders']); ?></p>
                        </div>
                        <div class="text-purple-400 text-3xl">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Doanh thu</p>
                            <p class="text-3xl font-bold text-amber-400"><?php echo number_format($stats['total_revenue']); ?>đ</p>
                        </div>
                        <div class="text-amber-400 text-3xl">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="stat-card p-6 rounded-lg">
                <h3 class="text-2xl font-bold text-amber-400 mb-6">Đơn hàng gần đây</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-gray-400 border-b border-gray-600">
                                <th class="text-left py-3 px-4">ID</th>
                                <th class="text-left py-3 px-4">Khách hàng</th>
                                <th class="text-left py-3 px-4">Số điện thoại</th>
                                <th class="text-left py-3 px-4">Tổng tiền</th>
                                <th class="text-left py-3 px-4">Trạng thái</th>
                                <th class="text-left py-3 px-4">Ngày đặt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_orders)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-8 text-gray-400">
                                    <i class="fas fa-inbox text-4xl mb-4"></i>
                                    <p>Chưa có đơn hàng nào</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                            <tr class="table-row">
                                <td class="py-3 px-4">#<?php echo $order['order_id']; ?></td>
                                <td class="py-3 px-4"><?php echo htmlspecialchars($order['name'] ?? 'N/A'); ?></td>
                                <td class="py-3 px-4"><?php echo htmlspecialchars($order['phone']); ?></td>
                                <td class="py-3 px-4 text-amber-400 font-semibold"><?php echo number_format($order['total_amount']); ?>đ</td>
                                <td class="py-3 px-4">
                                    <?php
                                    $status_classes = [
                                        'pending' => 'bg-yellow-600',
                                        'confirmed' => 'bg-blue-600',
                                        'preparing' => 'bg-orange-600',
                                        'ready' => 'bg-green-600',
                                        'delivered' => 'bg-green-800',
                                        'cancelled' => 'bg-red-600'
                                    ];
                                    $status_text = [
                                        'pending' => 'Chờ xử lý',
                                        'confirmed' => 'Đã xác nhận',
                                        'preparing' => 'Đang chuẩn bị',
                                        'ready' => 'Sẵn sàng',
                                        'delivered' => 'Đã giao',
                                        'cancelled' => 'Đã hủy'
                                    ];
                                    $class = $status_classes[$order['status']] ?? 'bg-gray-600';
                                    $text = $status_text[$order['status']] ?? $order['status'];
                                    ?>
                                    <span class="<?php echo $class; ?> text-white px-3 py-1 rounded-full text-sm">
                                        <?php echo $text; ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-400">
                                    <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

