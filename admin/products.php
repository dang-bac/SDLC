<?php
session_start();
require_once '../config/database.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || 
    !isset($_SESSION['role_id']) || $_SESSION['role_id'] != 1) {
    header('Location: login.php');
    exit();
}

$message = '';
$message_type = '';

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Handle form submissions
    if ($_POST) {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $category_id = intval($_POST['category_id'] ?? 0);
            $image_url = trim($_POST['image_url'] ?? '');
            $stock_quantity = intval($_POST['stock_quantity'] ?? 0);
            $status = $_POST['status'] ?? 'available';
            
            if (empty($name) || $price <= 0) {
                $message = 'Vui lòng nhập đầy đủ thông tin hợp lệ!';
                $message_type = 'error';
            } else {
                $stmt = $pdo->prepare("INSERT INTO product (name, description, price, category_id, image_url, stock_quantity, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$name, $description, $price, $category_id, $image_url, $stock_quantity, $status])) {
                    $message = 'Thêm sản phẩm thành công!';
                    $message_type = 'success';
                } else {
                    $message = 'Lỗi khi thêm sản phẩm!';
                    $message_type = 'error';
                }
            }
        }
        
        elseif ($action === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = floatval($_POST['price'] ?? 0);
            $category_id = intval($_POST['category_id'] ?? 0);
            $image_url = trim($_POST['image_url'] ?? '');
            $stock_quantity = intval($_POST['stock_quantity'] ?? 0);
            $status = $_POST['status'] ?? 'available';
            
            if (empty($name) || $price <= 0 || $id <= 0) {
                $message = 'Vui lòng nhập đầy đủ thông tin hợp lệ!';
                $message_type = 'error';
            } else {
                $stmt = $pdo->prepare("UPDATE product SET name = ?, description = ?, price = ?, category_id = ?, image_url = ?, stock_quantity = ?, status = ? WHERE product_id = ?");
                if ($stmt->execute([$name, $description, $price, $category_id, $image_url, $stock_quantity, $status, $id])) {
                    $message = 'Cập nhật sản phẩm thành công!';
                    $message_type = 'success';
                } else {
                    $message = 'Lỗi khi cập nhật sản phẩm!';
                    $message_type = 'error';
                }
            }
        }
        
        elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare("DELETE FROM product WHERE product_id = ?");
                if ($stmt->execute([$id])) {
                    $message = 'Xóa sản phẩm thành công!';
                    $message_type = 'success';
                } else {
                    $message = 'Lỗi khi xóa sản phẩm!';
                    $message_type = 'error';
                }
            }
        }
    }
    
    // Get all categories for dropdowns
    $stmt = $pdo->query("SELECT * FROM category ORDER BY name");
    $categories = $stmt->fetchAll();
    
    // Get all products with category info
    $search = $_GET['search'] ?? '';
    $category_filter = $_GET['category'] ?? '';
    $status_filter = $_GET['status'] ?? '';
    
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($category_filter)) {
        $where_conditions[] = "p.category_id = ?";
        $params[] = $category_filter;
    }
    
    if (!empty($status_filter)) {
        $where_conditions[] = "p.status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    $sql = "SELECT p.*, c.name as category_name FROM product p 
            LEFT JOIN category c ON p.category_id = c.category_id 
            $where_clause 
            ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    
} catch (Exception $e) {
    $message = 'Lỗi hệ thống: ' . $e->getMessage();
    $message_type = 'error';
    $products = [];
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sản phẩm - Admin</title>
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
        .modal {
            background-color: rgba(0, 0, 0, 0.8);
        }
        .modal-content {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
            border: 1px solid #d4af37;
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
                <a href="dashboard.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="products.php" class="nav-link active flex items-center space-x-3 px-4 py-3 text-gray-200">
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
                <a href="logout.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-red-400 hover:text-red-300">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Đăng xuất</span>
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="content-area flex-1 p-8">
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-4xl font-bold text-amber-400 mb-2">Quản lý sản phẩm</h1>
                    <p class="text-gray-400">Thêm, sửa, xóa sản phẩm</p>
                </div>
                <button onclick="openAddModal()" class="btn-primary px-6 py-3 rounded-lg flex items-center space-x-2">
                    <i class="fas fa-plus"></i>
                    <span>Thêm sản phẩm</span>
                </button>
            </div>
            
            <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-600' : 'bg-red-600'; ?> text-white">
                <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>
            
            <!-- Filters -->
            <div class="card p-6 rounded-lg mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Tìm kiếm:</label>
                        <input type="text" name="search" placeholder="Tên hoặc mô tả sản phẩm..." 
                               class="input-field w-full p-3 rounded-lg focus:outline-none"
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Danh mục:</label>
                        <select name="category" class="input-field w-full p-3 rounded-lg focus:outline-none">
                            <option value="">Tất cả danh mục</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Trạng thái:</label>
                        <select name="status" class="input-field w-full p-3 rounded-lg focus:outline-none">
                            <option value="">Tất cả trạng thái</option>
                            <option value="available" <?php echo $status_filter === 'available' ? 'selected' : ''; ?>>Có sẵn</option>
                            <option value="unavailable" <?php echo $status_filter === 'unavailable' ? 'selected' : ''; ?>>Không có sẵn</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="btn-primary w-full px-4 py-3 rounded-lg">
                            <i class="fas fa-search mr-2"></i>Lọc
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Products Table -->
            <div class="card rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-800">
                            <tr class="text-gray-300">
                                <th class="text-left py-4 px-6">Hình ảnh</th>
                                <th class="text-left py-4 px-6">Tên sản phẩm</th>
                                <th class="text-left py-4 px-6">Danh mục</th>
                                <th class="text-left py-4 px-6">Giá</th>
                                <th class="text-left py-4 px-6">Tồn kho</th>
                                <th class="text-left py-4 px-6">Trạng thái</th>
                                <th class="text-left py-4 px-6">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-12 text-gray-400">
                                    <i class="fas fa-box-open text-6xl mb-4"></i>
                                    <p class="text-xl">Không có sản phẩm nào</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($products as $product): ?>
                            <tr class="table-row border-b border-gray-700">
                                <td class="py-4 px-6">
                                    <?php if ($product['image_url']): ?>
                                    <img src="../<?php echo htmlspecialchars($product['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="w-16 h-16 object-cover rounded-lg">
                                    <?php else: ?>
                                    <div class="w-16 h-16 bg-gray-600 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-image text-gray-400"></i>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6">
                                    <div>
                                        <p class="font-semibold text-amber-400"><?php echo htmlspecialchars($product['name']); ?></p>
                                        <p class="text-sm text-gray-400 mt-1"><?php echo htmlspecialchars(substr($product['description'], 0, 50)) . '...'; ?></p>
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-gray-300"><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                <td class="py-4 px-6 text-amber-400 font-semibold"><?php echo number_format($product['price']); ?>đ</td>
                                <td class="py-4 px-6 text-gray-300"><?php echo number_format($product['stock_quantity']); ?></td>
                                <td class="py-4 px-6">
                                    <span class="px-3 py-1 rounded-full text-sm <?php echo $product['status'] === 'available' ? 'bg-green-600 text-white' : 'bg-red-600 text-white'; ?>">
                                        <?php echo $product['status'] === 'available' ? 'Có sẵn' : 'Không có sẵn'; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="flex space-x-2">
                                        <button onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                                class="text-blue-400 hover:text-blue-300 p-2">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')" 
                                                class="text-red-400 hover:text-red-300 p-2">
                                            <i class="fas fa-trash"></i>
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
    
    <!-- Add/Edit Product Modal -->
    <div id="productModal" class="modal fixed inset-0 flex items-center justify-center hidden">
        <div class="modal-content w-11/12 md:w-2/3 lg:w-1/2 p-8 rounded-lg relative max-h-90vh overflow-y-auto">
            <button onclick="closeModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white text-2xl">
                <i class="fas fa-times"></i>
            </button>
            
            <h3 id="modalTitle" class="text-3xl font-bold text-amber-400 mb-6">Thêm sản phẩm mới</h3>
            
            <form id="productForm" method="POST" class="space-y-6">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="productId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Tên sản phẩm *</label>
                        <input type="text" name="name" id="productName" required
                               class="input-field w-full p-3 rounded-lg focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Danh mục *</label>
                        <select name="category_id" id="productCategory" required
                                class="input-field w-full p-3 rounded-lg focus:outline-none">
                            <option value="">Chọn danh mục</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Mô tả</label>
                    <textarea name="description" id="productDescription" rows="3"
                              class="input-field w-full p-3 rounded-lg focus:outline-none"></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Giá (VNĐ) *</label>
                        <input type="number" name="price" id="productPrice" required min="0" step="1000"
                               class="input-field w-full p-3 rounded-lg focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Số lượng tồn kho</label>
                        <input type="number" name="stock_quantity" id="productStock" min="0"
                               class="input-field w-full p-3 rounded-lg focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Trạng thái</label>
                        <select name="status" id="productStatus"
                                class="input-field w-full p-3 rounded-lg focus:outline-none">
                            <option value="available">Có sẵn</option>
                            <option value="unavailable">Không có sẵn</option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">URL hình ảnh</label>
                    <input type="url" name="image_url" id="productImage"
                           class="input-field w-full p-3 rounded-lg focus:outline-none"
                           placeholder="images/folder/image.jpg">
                    <p class="text-sm text-gray-400 mt-1">Đường dẫn tương đối từ thư mục gốc</p>
                </div>
                
                <div class="flex justify-end space-x-4">
                    <button type="button" onclick="closeModal()" 
                            class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        Hủy
                    </button>
                    <button type="submit" class="btn-primary px-6 py-3 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Lưu
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal fixed inset-0 flex items-center justify-center hidden">
        <div class="modal-content w-11/12 md:w-1/3 p-8 rounded-lg text-center">
            <i class="fas fa-exclamation-triangle text-6xl text-red-400 mb-4"></i>
            <h3 class="text-2xl font-bold text-white mb-4">Xác nhận xóa</h3>
            <p class="text-gray-300 mb-6">Bạn có chắc chắn muốn xóa sản phẩm <span id="deleteProductName" class="text-amber-400 font-semibold"></span>?</p>
            
            <form id="deleteForm" method="POST" class="flex justify-center space-x-4">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteProductId">
                
                <button type="button" onclick="closeDeleteModal()" 
                        class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                    Hủy
                </button>
                <button type="submit" class="px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700">
                    <i class="fas fa-trash mr-2"></i>Xóa
                </button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Thêm sản phẩm mới';
            document.getElementById('formAction').value = 'add';
            document.getElementById('productForm').reset();
            document.getElementById('productId').value = '';
            document.getElementById('productModal').classList.remove('hidden');
        }
        
        function editProduct(product) {
            document.getElementById('modalTitle').textContent = 'Chỉnh sửa sản phẩm';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('productId').value = product.id;
            document.getElementById('productName').value = product.name;
            document.getElementById('productDescription').value = product.description || '';
            document.getElementById('productPrice').value = product.price;
            document.getElementById('productCategory').value = product.category_id || '';
            document.getElementById('productImage').value = product.image_url || '';
            document.getElementById('productStock').value = product.stock_quantity || 0;
            document.getElementById('productStatus').value = product.status;
            document.getElementById('productModal').classList.remove('hidden');
        }
        
        function deleteProduct(id, name) {
            document.getElementById('deleteProductId').value = id;
            document.getElementById('deleteProductName').textContent = name;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('productModal').classList.add('hidden');
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const productModal = document.getElementById('productModal');
            const deleteModal = document.getElementById('deleteModal');
            
            if (event.target === productModal) {
                closeModal();
            }
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
        }
    </script>
</body>
</html>

