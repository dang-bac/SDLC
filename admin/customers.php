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
    
    // Get search and filter parameters
    $search = $_GET['search'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    // Build query
    $where_conditions = ["role = 'customer'"];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(phone_number LIKE ? OR full_name LIKE ? OR email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($date_from)) {
        $where_conditions[] = "created_at >= ?";
        $params[] = $date_from . " 00:00:00";
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "created_at <= ?";
        $params[] = $date_to . " 23:59:59";
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Get customers with order statistics
    $sql = "SELECT u.*, 
                   COUNT(DISTINCT o.id) as total_orders,
                   COALESCE(SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END), 0) as total_spent,
                   MAX(o.created_at) as last_order_date
            FROM users u
            LEFT JOIN orders o ON u.id = o.user_id
            $where_clause
            GROUP BY u.id
            ORDER BY u.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
    
    // Get new contact messages count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM contact_messages WHERE status = 'new'");
    $new_messages = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    $error_message = 'Lỗi hệ thống: ' . $e->getMessage();
    $customers = [];
    $new_messages = 0;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý khách hàng - Admin</title>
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
                <a href="customers.php" class="nav-link active flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-users"></i>
                    <span>Khách hàng</span>
                </a>
                <a href="orders.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Đơn hàng</span>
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
                <h1 class="text-4xl font-bold text-amber-400 mb-2">Quản lý khách hàng</h1>
                <p class="text-gray-400">Theo dõi thông tin và hoạt động của khách hàng</p>
            </div>
            
            <?php if (isset($error_message)): ?>
            <div class="mb-6 p-4 rounded-lg bg-red-600 text-white">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>
            
            <!-- Filters -->
            <div class="card p-6 rounded-lg mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Tìm kiếm:</label>
                        <input type="text" name="search" placeholder="SĐT, tên, email..." 
                               class="input-field w-full p-3 rounded-lg focus:outline-none"
                               value="<?php echo htmlspecialchars($search); ?>">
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
            
            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Tổng khách hàng</p>
                            <p class="text-3xl font-bold text-blue-400"><?php echo number_format(count($customers)); ?></p>
                        </div>
                        <div class="text-blue-400 text-3xl">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Khách hàng có đơn hàng</p>
                            <p class="text-3xl font-bold text-green-400">
                                <?php echo number_format(count(array_filter($customers, function($c) { return $c['total_orders'] > 0; }))); ?>
                            </p>
                        </div>
                        <div class="text-green-400 text-3xl">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Tổng chi tiêu</p>
                            <p class="text-3xl font-bold text-amber-400">
                                <?php 
                                $total_spent = array_sum(array_column($customers, 'total_spent'));
                                echo number_format($total_spent); 
                                ?>đ
                            </p>
                        </div>
                        <div class="text-amber-400 text-3xl">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Customers Table -->
            <div class="card rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-800">
                            <tr class="text-gray-300">
                                <th class="text-left py-4 px-6">Thông tin khách hàng</th>
                                <th class="text-left py-4 px-6">Liên hệ</th>
                                <th class="text-left py-4 px-6">Tổng đơn hàng</th>
                                <th class="text-left py-4 px-6">Tổng chi tiêu</th>
                                <th class="text-left py-4 px-6">Đơn hàng cuối</th>
                                <th class="text-left py-4 px-6">Ngày đăng ký</th>
                                <th class="text-left py-4 px-6">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customers)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-12 text-gray-400">
                                    <i class="fas fa-user-slash text-6xl mb-4"></i>
                                    <p class="text-xl">Không có khách hàng nào</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($customers as $customer): ?>
                            <tr class="table-row border-b border-gray-700">
                                <td class="py-4 px-6">
                                    <div>
                                        <p class="font-semibold text-amber-400">
                                            <?php echo htmlspecialchars($customer['full_name'] ?: 'Chưa cập nhật'); ?>
                                        </p>
                                        <p class="text-sm text-gray-400">ID: #<?php echo $customer['id']; ?></p>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <div>
                                        <p class="text-white"><?php echo htmlspecialchars($customer['phone_number']); ?></p>
                                        <p class="text-sm text-gray-400">
                                            <?php echo htmlspecialchars($customer['email'] ?: 'Chưa có email'); ?>
                                        </p>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="text-blue-400 font-semibold text-lg">
                                        <?php echo number_format($customer['total_orders']); ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="text-amber-400 font-semibold">
                                        <?php echo number_format($customer['total_spent']); ?>đ
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-gray-300">
                                    <?php 
                                    if ($customer['last_order_date']) {
                                        echo date('d/m/Y', strtotime($customer['last_order_date']));
                                    } else {
                                        echo 'Chưa có';
                                    }
                                    ?>
                                </td>
                                <td class="py-4 px-6 text-gray-300">
                                    <?php echo date('d/m/Y', strtotime($customer['created_at'])); ?>
                                </td>
                                <td class="py-4 px-6">
                                    <button onclick="viewCustomerDetails(<?php echo htmlspecialchars(json_encode($customer)); ?>)" 
                                            class="text-blue-400 hover:text-blue-300 p-2" title="Xem chi tiết">
                                        <i class="fas fa-eye"></i>
                                    </button>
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
    
    <!-- Customer Details Modal -->
    <div id="customerModal" class="modal fixed inset-0 flex items-center justify-center hidden">
        <div class="modal-content w-11/12 md:w-2/3 lg:w-1/2 p-8 rounded-lg relative max-h-90vh overflow-y-auto">
            <button onclick="closeModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white text-2xl">
                <i class="fas fa-times"></i>
            </button>
            
            <h3 class="text-3xl font-bold text-amber-400 mb-6">Chi tiết khách hàng</h3>
            
            <div class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Họ tên:</label>
                        <p id="customerFullName" class="text-white text-lg"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Số điện thoại:</label>
                        <p id="customerPhone" class="text-white text-lg"></p>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Email:</label>
                        <p id="customerEmail" class="text-white text-lg"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Ngày đăng ký:</label>
                        <p id="customerJoinDate" class="text-white text-lg"></p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Địa chỉ:</label>
                    <p id="customerAddress" class="text-white text-lg"></p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="text-center p-4 bg-blue-600 rounded-lg">
                        <p class="text-2xl font-bold text-white" id="customerTotalOrders">0</p>
                        <p class="text-blue-200">Tổng đơn hàng</p>
                    </div>
                    <div class="text-center p-4 bg-amber-600 rounded-lg">
                        <p class="text-2xl font-bold text-white" id="customerTotalSpent">0đ</p>
                        <p class="text-amber-200">Tổng chi tiêu</p>
                    </div>
                    <div class="text-center p-4 bg-green-600 rounded-lg">
                        <p class="text-lg font-bold text-white" id="customerLastOrder">Chưa có</p>
                        <p class="text-green-200">Đơn hàng cuối</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function viewCustomerDetails(customer) {
            document.getElementById('customerFullName').textContent = customer.full_name || 'Chưa cập nhật';
            document.getElementById('customerPhone').textContent = customer.phone_number;
            document.getElementById('customerEmail').textContent = customer.email || 'Chưa có email';
            document.getElementById('customerAddress').textContent = customer.address || 'Chưa có địa chỉ';
            document.getElementById('customerJoinDate').textContent = new Date(customer.created_at).toLocaleDateString('vi-VN');
            document.getElementById('customerTotalOrders').textContent = customer.total_orders;
            document.getElementById('customerTotalSpent').textContent = Number(customer.total_spent).toLocaleString('vi-VN') + 'đ';
            document.getElementById('customerLastOrder').textContent = customer.last_order_date ? 
                new Date(customer.last_order_date).toLocaleDateString('vi-VN') : 'Chưa có';
            
            document.getElementById('customerModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('customerModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('customerModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>

