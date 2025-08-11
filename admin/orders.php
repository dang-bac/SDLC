<?php
session_start();
require_once '../config/database.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

$message = '';
$message_type = '';

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Handle order status updates
    if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $order_id = intval($_POST['order_id'] ?? 0);
        $new_status = $_POST['status'] ?? '';
        
        $valid_statuses = ['pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled'];
        
        if ($order_id > 0 && in_array($new_status, $valid_statuses)) {
            $stmt = $pdo->prepare("UPDATE `order` SET status = ? WHERE order_id = ?");
            if ($stmt->execute([$new_status, $order_id])) {
                $message = 'Cập nhật trạng thái đơn hàng thành công!';
                $message_type = 'success';
            } else {
                $message = 'Lỗi khi cập nhật trạng thái!';
                $message_type = 'error';
            }
        }
    }
    
    // Get search and filter parameters
    $search = $_GET['search'] ?? '';
    $status_filter = $_GET['status'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(o.order_id LIKE ? OR u.phone LIKE ? OR u.name LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($status_filter)) {
        $where_conditions[] = "o.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($date_from)) {
        $where_conditions[] = "o.created_at >= ?";
        $params[] = $date_from . " 00:00:00";
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "o.created_at <= ?";
        $params[] = $date_to . " 23:59:59";
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Get orders with customer info
    $sql = "SELECT o.*, u.phone, u.name, u.email
            FROM `order` o
            LEFT JOIN user u ON o.user_id = u.user_id
            $where_clause
            ORDER BY o.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    
    // Get order statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_orders,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
            COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_orders,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END), 0) as total_revenue
        FROM `order`
    ");
    $order_stats = $stmt->fetch();
    
} catch (Exception $e) {
    $error_message = 'Lỗi hệ thống: ' . $e->getMessage();
    $orders = [];
    $order_stats = ['total_orders' => 0, 'pending_orders' => 0, 'delivered_orders' => 0, 'total_revenue' => 0];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn hàng - Admin</title>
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
        .card {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
            border: 1px solid #333;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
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
        .input-field {
            background-color: #1a1a1a;
            border: 1px solid #444;
            color: #e0e0e0;
        }
        .input-field:focus {
            border-color: #d4af37;
            box-shadow: 0 0 0 2px rgba(212, 175, 55, 0.3);
        }
        .btn-primary {
            background-color: #d4af37;
            color: #1a1a1a;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: #c0a030;
            transform: translateY(-1px);
        }
        .table-row {
            background: linear-gradient(135deg, #1a1a1a, #252525);
            border: 1px solid #333;
        }
        .table-row:hover {
            background: linear-gradient(135deg, #252525, #303030);
            border-color: #d4af37;
        }
        .modal {
            background-color: rgba(0, 0, 0, 0.8);
        }
        .modal-content {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
            border: 1px solid #d4af37;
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
                <a href="dashboard.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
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
                <a href="orders.php" class="nav-link active flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Đơn hàng</span>
                </a>
                <a href="messages.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-envelope"></i>
                    <span>Tin nhắn</span>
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
                <h1 class="text-4xl font-bold text-amber-400 mb-2">Quản lý đơn hàng</h1>
                <p class="text-gray-400">Theo dõi và xử lý đơn hàng</p>
            </div>
            
            <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-600' : 'bg-red-600'; ?> text-white">
                <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
            <div class="mb-6 p-4 rounded-lg bg-red-600 text-white">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Tổng đơn hàng</p>
                            <p class="text-3xl font-bold text-blue-400"><?php echo number_format($order_stats['total_orders']); ?></p>
                        </div>
                        <div class="text-blue-400 text-3xl">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Chờ xử lý</p>
                            <p class="text-3xl font-bold text-yellow-400"><?php echo number_format($order_stats['pending_orders']); ?></p>
                        </div>
                        <div class="text-yellow-400 text-3xl">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Đã giao</p>
                            <p class="text-3xl font-bold text-green-400"><?php echo number_format($order_stats['delivered_orders']); ?></p>
                        </div>
                        <div class="text-green-400 text-3xl">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Doanh thu</p>
                            <p class="text-3xl font-bold text-amber-400"><?php echo number_format($order_stats['total_revenue']); ?>đ</p>
                        </div>
                        <div class="text-amber-400 text-3xl">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="card p-6 rounded-lg mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Tìm kiếm:</label>
                        <input type="text" name="search" placeholder="ID, SĐT, tên..." 
                               class="input-field w-full p-3 rounded-lg focus:outline-none"
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Trạng thái:</label>
                        <select name="status" class="input-field w-full p-3 rounded-lg focus:outline-none">
                            <option value="">Tất cả trạng thái</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Chờ xử lý</option>
                            <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                            <option value="preparing" <?php echo $status_filter === 'preparing' ? 'selected' : ''; ?>>Đang chuẩn bị</option>
                            <option value="ready" <?php echo $status_filter === 'ready' ? 'selected' : ''; ?>>Sẵn sàng</option>
                            <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Từ ngày:</label>
                        <input type="date" name="date_from" 
                               class="input-field w-full p-3 rounded-lg focus:outline-none"
                               value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Đến ngày:</label>
                        <input type="date" name="date_to" 
                               class="input-field w-full p-3 rounded-lg focus:outline-none"
                               value="<?php echo htmlspecialchars($date_to); ?>">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="btn-primary w-full px-4 py-3 rounded-lg">
                            <i class="fas fa-search mr-2"></i>Lọc
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Orders Table -->
            <div class="card rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-800">
                            <tr class="text-gray-300">
                                <th class="text-left py-4 px-6">ID</th>
                                <th class="text-left py-4 px-6">Khách hàng</th>
                                <th class="text-left py-4 px-6">Liên hệ</th>
                                <th class="text-left py-4 px-6">Tổng tiền</th>
                                <th class="text-left py-4 px-6">Trạng thái</th>
                                <th class="text-left py-4 px-6">Thanh toán</th>
                                <th class="text-left py-4 px-6">Ngày đặt</th>
                                <th class="text-left py-4 px-6">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-12 text-gray-400">
                                    <i class="fas fa-inbox text-6xl mb-4"></i>
                                    <p class="text-xl">Không có đơn hàng nào</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                            <tr class="table-row border-b border-gray-700">
                                <td class="py-4 px-6">
                                    <span class="font-semibold text-amber-400">#<?php echo $order['id']; ?></span>
                                </td>
                                <td class="py-4 px-6">
                                    <div>
                                        <p class="font-semibold text-white">
                                            <?php echo htmlspecialchars($order['name'] ?: 'Chưa cập nhật'); ?>
                                        </p>
                                        <p class="text-sm text-gray-400">
                                            ID: <?php echo $order['user_id']; ?>
                                        </p>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <div>
                                        <p class="text-white"><?php echo htmlspecialchars($order['phone']); ?></p>
                                        <p class="text-sm text-gray-400">
                                            <?php echo htmlspecialchars($order['email'] ?: 'Chưa có email'); ?>
                                        </p>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="text-amber-400 font-semibold text-lg">
                                        <?php echo number_format($order['total_amount']); ?>đ
                                    </span>
                                </td>
                                <td class="py-4 px-6">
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
                                <td class="py-4 px-6">
                                    <?php
                                    $payment_classes = [
                                        'pending' => 'bg-yellow-600',
                                        'paid' => 'bg-green-600',
                                        'failed' => 'bg-red-600'
                                    ];
                                    $payment_text = [
                                        'pending' => 'Chờ thanh toán',
                                        'paid' => 'Đã thanh toán',
                                        'failed' => 'Thất bại'
                                    ];
                                    $payment_class = $payment_classes[$order['payment_status']] ?? 'bg-gray-600';
                                    $payment_txt = $payment_text[$order['payment_status']] ?? $order['payment_status'];
                                    ?>
                                    <span class="<?php echo $payment_class; ?> text-white px-3 py-1 rounded-full text-sm">
                                        <?php echo $payment_txt; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-gray-300">
                                    <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="flex space-x-2">
                                        <button onclick="viewOrderDetails(<?php echo htmlspecialchars(json_encode($order)); ?>)" 
                                                class="text-blue-400 hover:text-blue-300 p-2" title="Xem chi tiết">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button onclick="updateOrderStatus(<?php echo $order['order_id']; ?>, '<?php echo $order['status']; ?>')" 
                                                class="text-green-400 hover:text-green-300 p-2" title="Cập nhật trạng thái">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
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
    
    <!-- Order Details Modal -->
    <div id="orderModal" class="modal fixed inset-0 flex items-center justify-center hidden">
        <div class="modal-content w-11/12 md:w-2/3 lg:w-1/2 p-8 rounded-lg relative max-h-90vh overflow-y-auto">
            <button onclick="closeModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white text-2xl">
                <i class="fas fa-times"></i>
            </button>
            
            <h3 class="text-3xl font-bold text-amber-400 mb-6">Chi tiết đơn hàng</h3>
            
            <div id="orderDetails" class="space-y-6">
                <!-- Order details will be populated here -->
            </div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div id="statusModal" class="modal fixed inset-0 flex items-center justify-center hidden">
        <div class="modal-content w-11/12 md:w-1/3 p-8 rounded-lg relative">
            <button onclick="closeStatusModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white text-2xl">
                <i class="fas fa-times"></i>
            </button>
            
            <h3 class="text-2xl font-bold text-amber-400 mb-6">Cập nhật trạng thái</h3>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="statusOrderId">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Trạng thái mới:</label>
                    <select name="status" id="newStatus" class="input-field w-full p-3 rounded-lg focus:outline-none" required>
                        <option value="pending">Chờ xử lý</option>
                        <option value="confirmed">Đã xác nhận</option>
                        <option value="preparing">Đang chuẩn bị</option>
                        <option value="ready">Sẵn sàng</option>
                        <option value="delivered">Đã giao</option>
                        <option value="cancelled">Đã hủy</option>
                    </select>
                </div>
                
                <div class="flex justify-end space-x-4">
                    <button type="button" onclick="closeStatusModal()" 
                            class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        Hủy
                    </button>
                    <button type="submit" class="btn-primary px-6 py-3 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function viewOrderDetails(order) {
            const modal = document.getElementById('orderModal');
            const detailsContainer = document.getElementById('orderDetails');
            
            detailsContainer.innerHTML = `
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">ID đơn hàng:</label>
                        <p class="text-white text-lg">#${order.id}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Khách hàng:</label>
                        <p class="text-white text-lg">${order.name || 'Chưa cập nhật'}</p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Số điện thoại:</label>
                        <p class="text-white text-lg">${order.phone}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Email:</label>
                        <p class="text-white text-lg">${order.email || 'Chưa có email'}</p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Địa chỉ giao hàng:</label>
                    <p class="text-white text-lg">${order.delivery_address || 'Chưa có địa chỉ'}</p>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Ghi chú:</label>
                    <p class="text-white text-lg">${order.notes || 'Không có ghi chú'}</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="text-center p-4 bg-amber-600 rounded-lg">
                        <p class="text-2xl font-bold text-white">${Number(order.total_amount).toLocaleString('vi-VN')}đ</p>
                        <p class="text-amber-200">Tổng tiền</p>
                    </div>
                    <div class="text-center p-4 bg-blue-600 rounded-lg">
                        <p class="text-lg font-bold text-white">${getStatusText(order.status)}</p>
                        <p class="text-blue-200">Trạng thái</p>
                    </div>
                    <div class="text-center p-4 bg-green-600 rounded-lg">
                        <p class="text-lg font-bold text-white">${getPaymentStatusText(order.payment_status)}</p>
                        <p class="text-green-200">Thanh toán</p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Ngày đặt:</label>
                    <p class="text-white text-lg">${new Date(order.created_at).toLocaleString('vi-VN')}</p>
                </div>
            `;
            
            modal.classList.remove('hidden');
        }
        
        function updateOrderStatus(orderId, currentStatus) {
            document.getElementById('statusOrderId').value = orderId;
            document.getElementById('newStatus').value = currentStatus;
            document.getElementById('statusModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('orderModal').classList.add('hidden');
        }
        
        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }
        
        function getStatusText(status) {
            const statusTexts = {
                'pending': 'Chờ xử lý',
                'confirmed': 'Đã xác nhận', 
                'preparing': 'Đang chuẩn bị',
                'ready': 'Sẵn sàng',
                'delivered': 'Đã giao',
                'cancelled': 'Đã hủy'
            };
            return statusTexts[status] || status;
        }
        
        function getPaymentStatusText(status) {
            const statusTexts = {
                'pending': 'Chờ thanh toán',
                'paid': 'Đã thanh toán',
                'failed': 'Thất bại'
            };
            return statusTexts[status] || status;
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const orderModal = document.getElementById('orderModal');
            const statusModal = document.getElementById('statusModal');
            
            if (event.target === orderModal) {
                closeModal();
            }
            if (event.target === statusModal) {
                closeStatusModal();
            }
        }
    </script>
</body>
</html>





