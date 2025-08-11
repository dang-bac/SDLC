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
    
    // Handle message status updates
    if ($_POST && isset($_POST['action'])) {
        $action = $_POST['action'];
        $message_id = intval($_POST['message_id'] ?? 0);
        
        if ($action === 'mark_read' && $message_id > 0) {
            $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
            if ($stmt->execute([$message_id])) {
                $message = 'Đánh dấu tin nhắn đã đọc thành công!';
                $message_type = 'success';
            }
        } elseif ($action === 'mark_replied' && $message_id > 0) {
            $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'replied' WHERE id = ?");
            if ($stmt->execute([$message_id])) {
                $message = 'Đánh dấu tin nhắn đã trả lời thành công!';
                $message_type = 'success';
            }
        } elseif ($action === 'delete' && $message_id > 0) {
            $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
            if ($stmt->execute([$message_id])) {
                $message = 'Xóa tin nhắn thành công!';
                $message_type = 'success';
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
        $where_conditions[] = "(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($status_filter)) {
        $where_conditions[] = "status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($date_from)) {
        $where_conditions[] = "created_at >= ?";
        $params[] = $date_from . " 00:00:00";
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "created_at <= ?";
        $params[] = $date_to . " 23:59:59";
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Get messages
    $sql = "SELECT * FROM contact_messages $where_clause ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $messages = $stmt->fetchAll();
    
    // Get message statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_messages,
            COUNT(CASE WHEN status = 'new' THEN 1 END) as new_messages,
            COUNT(CASE WHEN status = 'read' THEN 1 END) as read_messages,
            COUNT(CASE WHEN status = 'replied' THEN 1 END) as replied_messages
        FROM contact_messages
    ");
    $message_stats = $stmt->fetch();
    
} catch (Exception $e) {
    $error_message = 'Lỗi hệ thống: ' . $e->getMessage();
    $messages = [];
    $message_stats = ['total_messages' => 0, 'new_messages' => 0, 'read_messages' => 0, 'replied_messages' => 0];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tin nhắn - Admin</title>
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
        .message-new {
            border-left: 4px solid #fbbf24;
        }
        .message-read {
            border-left: 4px solid #3b82f6;
        }
        .message-replied {
            border-left: 4px solid #10b981;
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
                <a href="orders.php" class="nav-link flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Đơn hàng</span>
                </a>
                <a href="messages.php" class="nav-link active flex items-center space-x-3 px-4 py-3 text-gray-200">
                    <i class="fas fa-envelope"></i>
                    <span>Tin nhắn</span>
                    <?php if ($message_stats['new_messages'] > 0): ?>
                    <span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full"><?php echo $message_stats['new_messages']; ?></span>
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
                <h1 class="text-4xl font-bold text-amber-400 mb-2">Quản lý tin nhắn</h1>
                <p class="text-gray-400">Xem và trả lời tin nhắn liên hệ từ khách hàng</p>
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
                            <p class="text-gray-400 text-sm">Tổng tin nhắn</p>
                            <p class="text-3xl font-bold text-blue-400"><?php echo number_format($message_stats['total_messages']); ?></p>
                        </div>
                        <div class="text-blue-400 text-3xl">
                            <i class="fas fa-envelope"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Tin nhắn mới</p>
                            <p class="text-3xl font-bold text-yellow-400"><?php echo number_format($message_stats['new_messages']); ?></p>
                        </div>
                        <div class="text-yellow-400 text-3xl">
                            <i class="fas fa-bell"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Đã đọc</p>
                            <p class="text-3xl font-bold text-blue-600"><?php echo number_format($message_stats['read_messages']); ?></p>
                        </div>
                        <div class="text-blue-600 text-3xl">
                            <i class="fas fa-eye"></i>
                        </div>
                    </div>
                </div>
                
                <div class="card p-6 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-400 text-sm">Đã trả lời</p>
                            <p class="text-3xl font-bold text-green-400"><?php echo number_format($message_stats['replied_messages']); ?></p>
                        </div>
                        <div class="text-green-400 text-3xl">
                            <i class="fas fa-reply"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="card p-6 rounded-lg mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Tìm kiếm:</label>
                        <input type="text" name="search" placeholder="Tên, email, tiêu đề..." 
                               class="input-field w-full p-3 rounded-lg focus:outline-none"
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Trạng thái:</label>
                        <select name="status" class="input-field w-full p-3 rounded-lg focus:outline-none">
                            <option value="">Tất cả trạng thái</option>
                            <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>Tin nhắn mới</option>
                            <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Đã đọc</option>
                            <option value="replied" <?php echo $status_filter === 'replied' ? 'selected' : ''; ?>>Đã trả lời</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Từ ngày:</label>
                        <input type="date" name="date_from" 
                               class="input-field w-full p-3 rounded-lg focus:outline-none"
                               value="<?php echo htmlspecialchars($date_from); ?>">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="btn-primary w-full px-4 py-3 rounded-lg">
                            <i class="fas fa-search mr-2"></i>Lọc
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Messages List -->
            <div class="space-y-4">
                <?php if (empty($messages)): ?>
                <div class="card p-12 rounded-lg text-center">
                    <i class="fas fa-inbox text-6xl text-gray-400 mb-4"></i>
                    <p class="text-xl text-gray-400">Không có tin nhắn nào</p>
                </div>
                <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                <div class="card p-6 rounded-lg message-<?php echo $msg['status']; ?>">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex-1">
                            <div class="flex items-center space-x-4 mb-2">
                                <h3 class="text-xl font-semibold text-amber-400">
                                    <?php echo htmlspecialchars($msg['name']); ?>
                                </h3>
                                <div class="flex items-center space-x-2">
                                    <?php
                                    $status_info = [
                                        'new' => ['text' => 'Mới', 'class' => 'bg-yellow-600', 'icon' => 'fa-bell'],
                                        'read' => ['text' => 'Đã đọc', 'class' => 'bg-blue-600', 'icon' => 'fa-eye'],
                                        'replied' => ['text' => 'Đã trả lời', 'class' => 'bg-green-600', 'icon' => 'fa-reply']
                                    ];
                                    $status = $status_info[$msg['status']] ?? ['text' => $msg['status'], 'class' => 'bg-gray-600', 'icon' => 'fa-question'];
                                    ?>
                                    <span class="<?php echo $status['class']; ?> text-white px-3 py-1 rounded-full text-sm flex items-center">
                                        <i class="fas <?php echo $status['icon']; ?> mr-1"></i>
                                        <?php echo $status['text']; ?>
                                    </span>
                                    <span class="text-gray-400 text-sm">
                                        <?php echo date('d/m/Y H:i', strtotime($msg['created_at'])); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4 text-sm">
                                <div>
                                    <span class="text-gray-400">Email:</span>
                                    <span class="text-white ml-2"><?php echo htmlspecialchars($msg['email']); ?></span>
                                </div>
                                <div>
                                    <span class="text-gray-400">SĐT:</span>
                                    <span class="text-white ml-2"><?php echo htmlspecialchars($msg['phone'] ?: 'Không có'); ?></span>
                                </div>
                            </div>
                            
                            <?php if ($msg['subject']): ?>
                            <div class="mb-4">
                                <span class="text-gray-400 text-sm">Tiêu đề:</span>
                                <p class="text-white font-semibold"><?php echo htmlspecialchars($msg['subject']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mb-4">
                                <span class="text-gray-400 text-sm">Nội dung:</span>
                                <p class="text-gray-200 mt-2 leading-relaxed">
                                    <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <?php if ($msg['status'] === 'new'): ?>
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                            <button type="submit" class="text-blue-400 hover:text-blue-300 px-3 py-2 rounded bg-blue-900 bg-opacity-50">
                                <i class="fas fa-eye mr-2"></i>Đánh dấu đã đọc
                            </button>
                        </form>
                        <?php endif; ?>
                        
                        <?php if ($msg['status'] !== 'replied'): ?>
                        <button onclick="composeReply('<?php echo htmlspecialchars($msg['email']); ?>', '<?php echo htmlspecialchars($msg['name']); ?>', '<?php echo htmlspecialchars($msg['subject']); ?>', <?php echo $msg['id']; ?>)" 
                                class="text-green-400 hover:text-green-300 px-3 py-2 rounded bg-green-900 bg-opacity-50">
                            <i class="fas fa-reply mr-2"></i>Trả lời
                        </button>
                        <?php endif; ?>
                        
                        <form method="POST" class="inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa tin nhắn này?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                            <button type="submit" class="text-red-400 hover:text-red-300 px-3 py-2 rounded bg-red-900 bg-opacity-50">
                                <i class="fas fa-trash mr-2"></i>Xóa
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Reply Modal -->
    <div id="replyModal" class="modal fixed inset-0 flex items-center justify-center hidden">
        <div class="modal-content w-11/12 md:w-2/3 lg:w-1/2 p-8 rounded-lg relative">
            <button onclick="closeReplyModal()" class="absolute top-4 right-4 text-gray-400 hover:text-white text-2xl">
                <i class="fas fa-times"></i>
            </button>
            
            <h3 class="text-3xl font-bold text-amber-400 mb-6">Trả lời tin nhắn</h3>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="mark_replied">
                <input type="hidden" name="message_id" id="replyMessageId">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Gửi đến:</label>
                    <div class="flex items-center space-x-4">
                        <span id="replyRecipient" class="text-white"></span>
                        <span class="text-gray-400">(<span id="replyEmail"></span>)</span>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Tiêu đề:</label>
                    <input type="text" id="replySubject" class="input-field w-full p-3 rounded-lg focus:outline-none" readonly>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-300 mb-2">Nội dung trả lời:</label>
                    <textarea rows="6" class="input-field w-full p-3 rounded-lg focus:outline-none" 
                              placeholder="Nhập nội dung trả lời..."></textarea>
                    <p class="text-sm text-gray-400 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Chức năng này sẽ đánh dấu tin nhắn là đã trả lời. Bạn cần sử dụng email client để gửi email thực tế.
                    </p>
                </div>
                
                <div class="flex justify-end space-x-4">
                    <button type="button" onclick="closeReplyModal()" 
                            class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        Hủy
                    </button>
                    <button type="submit" class="btn-primary px-6 py-3 rounded-lg">
                        <i class="fas fa-check mr-2"></i>Đánh dấu đã trả lời
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function composeReply(email, name, subject, messageId) {
            document.getElementById('replyMessageId').value = messageId;
            document.getElementById('replyRecipient').textContent = name;
            document.getElementById('replyEmail').textContent = email;
            document.getElementById('replySubject').value = 'Re: ' + (subject || 'Liên hệ từ khách hàng');
            document.getElementById('replyModal').classList.remove('hidden');
        }
        
        function closeReplyModal() {
            document.getElementById('replyModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const replyModal = document.getElementById('replyModal');
            if (event.target === replyModal) {
                closeReplyModal();
            }
        }
    </script>
</body>
</html>





