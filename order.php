<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header('Location: customer_login.php');
    exit();
}

// Get customer information from database
$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? AND role = 'customer'");
$stmt->bind_param("i", $_SESSION['customer_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    session_destroy();
    header('Location: customer_login.php');
    exit();
}

$customer = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxury Dining - Đặt Hàng</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #0d0d0d; color: #e0e0e0; }
        .price-tag { color: #d4af37; font-weight: 700; font-size: 1.5rem; text-shadow: 0 0 8px rgba(212, 175, 55, 0.4); }
        .btn-action { background-color: #d4af37; color: #1a1a1a; font-weight: 600; padding: 0.5rem 1rem; border-radius: 0.5rem; transition: all 0.3s ease; box-shadow: 0 2px 10px rgba(212, 175, 55, 0.3); }
        .btn-action:hover { background-color: #c0a030; box-shadow: 0 4px 15px rgba(212, 175, 55, 0.5); transform: translateY(-1px); }
        .input-field, .select-field { background-color: #1a1a1a; border: 1px solid #444; color: #e0e0e0; }
        .input-field:focus, .select-field:focus { border-color: #d4af37; box-shadow: 0 0 0 2px rgba(212, 175, 55, 0.5); }
        .order-item-card { background: linear-gradient(135deg, #1a1a1a, #2a2a2a); border: 1px solid #333; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3); }
        .qr-code-container { background-color: #1a1a1a; border: 1px solid #333; padding: 2rem; border-radius: 0.75rem; box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4); }
        .error-message { color: #dc2626; font-weight: 600; margin-top: 0.5rem; text-align: center; }
    </style>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen flex flex-col">
    <header class="bg-black bg-opacity-80 shadow-lg py-4 px-6 md:px-12 flex justify-between items-center fixed w-full top-0 z-50 rounded-b-lg">
        <div class="flex items-center space-x-4">
            <img src="Logo/logo.jpg" alt="Brand Logo" class="h-12 w-12 rounded-full shadow-lg border-2 border-amber-400">
            <div class="bg-gradient-to-br from-orange-300 to-orange-600 rounded-full p-1 shadow-lg border-4 border-[#ff6600] flex items-center justify-center">
                <img src="logo BTEC/logo BTEC.jpg" alt="Logo BTEC" class="h-12 w-12 rounded-full object-contain bg-white">
            </div>
            <div>
                <h1 class="text-3xl font-bold text-amber-400">Luxury Dining</h1>
                <p class="text-sm text-gray-400 italic">delicious food we take care of</p>
            </div>
        </div>
        <nav class="hidden md:flex space-x-8">
            <a href="index.html" class="text-lg text-gray-200 hover:text-amber-400 navbar-link">Home</a>
            <a href="menu.html" class="text-lg text-gray-200 hover:text-amber-400 navbar-link">Menu</a>
            <a href="cart.html" class="text-lg text-gray-200 hover:text-amber-400 navbar-link">Cart</a>
            <a href="order.php" class="text-lg text-amber-400 hover:text-amber-400 navbar-link">Order</a>
            <a href="reviews.html" class="text-lg text-gray-200 hover:text-amber-400 navbar-link">Review</a>
            <a href="contact.html" class="text-lg text-gray-200 hover:text-amber-400 navbar-link">Contact</a>
        </nav>
        <div class="flex items-center space-x-4">
            <div class="text-right hidden md:block">
                <p class="text-sm text-gray-400">Xin chào,</p>
                <p class="text-amber-400 font-semibold"></p>
            </div>
            <a href="cart.html" class="relative text-gray-200 hover:text-amber-400 transition-colors duration-300">
                <i class="fas fa-shopping-basket text-3xl"></i>
                <span id="cart-item-count" class="absolute -top-2 -right-2 bg-red-600 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
            </a>
            <a href="logout.php" class="btn-action ml-4 text-white py-2 px-4 rounded-lg hidden md:inline-block">
                <i class="fas fa-sign-out-alt mr-2"></i>Logout
            </a>
        </div>
        <button id="mobile-menu-button" class="md:hidden text-gray-200 text-3xl hover:text-amber-400 focus:outline-none">
            <i class="fas fa-bars"></i>
        </button>
    </header>

    <!-- Mobile Menu Overlay -->
    <div id="mobile-menu" class="fixed inset-0 bg-black bg-opacity-95 z-40 hidden md:hidden flex flex-col items-center justify-center space-y-8">
        <button id="close-mobile-menu" class="absolute top-6 right-6 text-gray-200 text-4xl hover:text-amber-400 focus:outline-none">
            <i class="fas fa-times"></i>
        </button>
        <a href="index.html" class="text-4xl text-gray-200 hover:text-amber-400 transition-colors duration-300">Home</a>
        <a href="menu.html" class="text-4xl text-gray-200 hover:text-amber-400 transition-colors duration-300">Menu</a>
        <a href="cart.html" class="text-4xl text-gray-200 hover:text-amber-400 transition-colors duration-300">Cart</a>
        <a href="order.php" class="text-4xl text-amber-400 hover:text-amber-400 transition-colors duration-300">Order</a>
        <a href="reviews.html" class="text-4xl text-gray-200 hover:text-amber-400 transition-colors duration-300">Review</a>
        <a href="contact.html" class="text-4xl text-gray-200 hover:text-amber-400 transition-colors duration-300">Contact</a>
        <a href="logout.php" class="btn-action text-3xl px-8 py-4">Logout</a>
    </div>

    <main class="flex-grow pt-24 pb-16">
        <section class="container mx-auto px-6">
            <div class="max-w-6xl mx-auto">
                <h2 class="text-5xl font-bold text-center mb-12 text-amber-400">
                    <i class="fas fa-shopping-cart mr-4"></i>Đặt Hàng Qua Giỏ Hàng
                </h2>

                <!-- Two Column Layout -->
                <div class="grid lg:grid-cols-2 gap-8">
                    <!-- Left: Cart Items -->
                    <div class="order-item-card p-6 rounded-lg">
                        <h3 class="text-2xl font-bold text-amber-400 mb-6">
                            <i class="fas fa-utensils mr-2"></i>Món Ăn Đã Chọn
                        </h3>
                        
                        <div id="cart-items-container">
                            <!-- Cart items will be loaded here by JavaScript -->
                            <div class="text-center text-gray-400 py-8">
                                <i class="fas fa-spinner fa-spin text-4xl mb-4"></i>
                                <p>Đang tải giỏ hàng...</p>
                            </div>
                        </div>
                        
                        <!-- Grand Total Section -->
                        <div class="bg-gradient-to-r from-amber-900/30 to-amber-800/30 border border-amber-500/50 rounded-xl p-6 mt-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <i class="fas fa-receipt text-amber-400 text-xl"></i>
                                    <span class="text-xl font-bold text-amber-400">TỔNG CỘNG</span>
                                </div>
                                <div class="text-right">
                                    <div class="text-3xl font-bold text-amber-400 drop-shadow-lg" id="total-amount">0 VNĐ</div>
                                    <div class="text-sm text-gray-300 mt-1">Đã bao gồm tất cả phí</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Customer Info & Delivery -->
                    <div class="space-y-6">
                        <!-- Customer Information (Pre-filled from login) -->
                        <div class="order-item-card p-6 rounded-lg">
                            <h3 class="text-xl font-bold text-amber-400 mb-4">
                                <i class="fas fa-user mr-2"></i>Thông Tin Khách Hàng
                            </h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-2">Họ và tên</label>
                                    <input type="text" id="customer-name" 
                                           value=""
                                           class="input-field w-full p-3 rounded-lg focus:outline-none" readonly>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-2">Email</label>
                                    <input type="email" id="customer-email" 
                                           value=""
                                           class="input-field w-full p-3 rounded-lg focus:outline-none" readonly>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-2">Số điện thoại</label>
                                    <input type="tel" id="customer-phone" 
                                           value=""
                                           class="input-field w-full p-3 rounded-lg focus:outline-none" readonly>
                                </div>
                                
                                <div class="text-xs text-gray-400 bg-gray-800 p-2 rounded">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Thông tin này được lấy từ tài khoản đã đăng nhập
                                </div>
                            </div>
                        </div>

                        <!-- Delivery Information -->
                        <div class="order-item-card p-6 rounded-lg">
                            <h3 class="text-xl font-bold text-amber-400 mb-4">
                                <i class="fas fa-map-marker-alt mr-2"></i>Thông Tin Giao Hàng
                            </h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-2">Quận/Huyện tại Hà Nội <span class="text-red-400">*</span></label>
                                    <select id="district" class="select-field w-full p-3 rounded-lg" required>
                                        <option value="" disabled selected>Chọn Quận/Huyện</option>
                                        <option value="ba-dinh">Quận Ba Đình</option>
                                        <option value="hoan-kiem">Quận Hoàn Kiếm</option>
                                        <option value="dong-da">Quận Đống Đa</option>
                                        <option value="hai-ba-trung">Quận Hai Bà Trưng</option>
                                        <option value="cau-giay">Quận Cầu Giấy</option>
                                        <option value="thanh-xuan">Quận Thanh Xuân</option>
                                        <option value="tay-ho">Quận Tây Hồ</option>
                                        <option value="long-bien">Quận Long Biên</option>
                                        <option value="nam-tu-liem">Quận Nam Từ Liêm</option>
                                        <option value="bac-tu-liem">Quận Bắc Từ Liêm</option>
                                        <option value="ha-dong">Quận Hà Đông</option>
                                        <option value="hoang-mai">Quận Hoàng Mai</option>
                                        <option value="ba-vi">Huyện Ba Vì</option>
                                        <option value="chuong-my">Huyện Chương Mỹ</option>
                                        <option value="dan-phuong">Huyện Đan Phượng</option>
                                        <option value="dong-anh">Huyện Đông Anh</option>
                                        <option value="gia-lam">Huyện Gia Lâm</option>
                                        <option value="hoai-duc">Huyện Hoài Đức</option>
                                        <option value="me-linh">Huyện Mê Linh</option>
                                        <option value="my-duc">Huyện Mỹ Đức</option>
                                        <option value="phu-xuyen">Huyện Phú Xuyên</option>
                                        <option value="phuc-tho">Huyện Phúc Thọ</option>
                                        <option value="quoc-oai">Huyện Quốc Oai</option>
                                        <option value="soc-son">Huyện Sóc Sơn</option>
                                        <option value="thach-that">Huyện Thạch Thất</option>
                                        <option value="thanh-oai">Huyện Thanh Oai</option>
                                        <option value="thanh-tri">Huyện Thanh Trì</option>
                                        <option value="thuong-tin">Huyện Thường Tín</option>
                                        <option value="ung-hoa">Huyện Ứng Hòa</option>
                                        <option value="son-tay">Thị xã Sơn Tây</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-2">Địa chỉ chi tiết <span class="text-red-400">*</span></label>
                                    <textarea id="delivery-address" rows="3" 
                                              placeholder="Nhập địa chỉ chi tiết: số nhà, tên đường, phường/xã..."
                                              class="input-field w-full p-3 rounded-lg resize-none" required></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-300 mb-2">Ghi chú giao hàng</label>
                                    <textarea id="delivery-notes" rows="2" 
                                              placeholder="Ghi chú đặc biệt cho người giao hàng (tùy chọn)..."
                                              class="input-field w-full p-3 rounded-lg resize-none"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Order Button -->
                        <div class="text-center">
                            <button onclick="proceedToPayment()" class="btn-action text-white px-8 py-4 text-lg rounded-lg w-full">
                                <i class="fas fa-credit-card mr-2"></i>Tiến Hành Thanh Toán
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-black bg-opacity-80 py-8 px-6 md:px-12 text-center text-gray-400 text-sm rounded-t-lg mt-auto">
        <p>&copy; 2025 Luxury Dining. All rights reserved.</p>
        <p class="mt-2">Crafted with passion for the connoisseur.</p>
    </footer>

    <!-- Store customer info in JavaScript -->
    <script>
        // Store customer info globally for JavaScript access
        window.customerInfo = {
            id: <?php echo $customer['id']; ?>,
            name: "",
            email: "",
            phone: ""
        };
        console.log('Customer logged in:', window.customerInfo);
    </script>
    
    <!-- Load existing JavaScript functionality -->
    <script src="auth.js"></script>
    <script>
        // Load cart items from localStorage
        function loadCartItems() {
            const cartItems = JSON.parse(localStorage.getItem('cart') || '[]');
            const container = document.getElementById('cart-items-container');
            
            console.log('Loading cart items:', cartItems);
            
            if (cartItems.length === 0) {
                container.innerHTML = `
                    <div class="bg-gradient-to-r from-gray-800 to-gray-700 p-8 rounded-xl border border-gray-600 text-center">
                        <div class="mb-6">
                            <i class="fas fa-shopping-cart text-6xl text-gray-500 mb-4"></i>
                            <h3 class="text-xl font-bold text-gray-300 mb-2">Giỏ Hàng Trống</h3>
                            <p class="text-gray-400">Hãy thêm món ăn vào giỏ hàng từ menu</p>
                        </div>
                        <a href="menu.html" class="bg-amber-600 hover:bg-amber-500 text-black font-bold py-3 px-6 rounded-lg transition-colors duration-200 inline-flex items-center">
                            <i class="fas fa-utensils mr-2"></i>Xem Menu
                        </a>
                    </div>
                `;
                return;
            }
            
            let totalAmount = 0;
            let itemsHTML = '';
            
            cartItems.forEach((item, index) => {
                console.log(`Processing cart item ${index}:`, item);
                
                const itemTotal = item.price * item.quantity;
                totalAmount += itemTotal;
                
                itemsHTML += `
                    <div class="bg-gradient-to-r from-gray-800 to-gray-700 p-4 rounded-xl border border-amber-500/20 shadow-lg mb-4">
                        <div class="flex items-center space-x-4">
                            <img src="${item.image}" alt="${item.name}" class="w-16 h-16 rounded-lg object-cover border border-amber-400/30">
                            <div class="flex-1">
                                <h4 class="font-semibold text-white">${item.name}</h4>
                                <p class="text-sm text-gray-400">${item.price.toLocaleString()} VNĐ x ${item.quantity}</p>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold text-amber-400">${itemTotal.toLocaleString()} VNĐ</div>
                                <button onclick="removeCartItem(${index})" class="text-red-400 hover:text-red-300 text-sm mt-1">
                                    <i class="fas fa-trash mr-1"></i>Xóa
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = itemsHTML;
            document.getElementById('total-amount').textContent = totalAmount.toLocaleString() + ' VNĐ';
        }
        
        function removeCartItem(index) {
            const cartItems = JSON.parse(localStorage.getItem('cart') || '[]');
            cartItems.splice(index, 1);
            localStorage.setItem('cart', JSON.stringify(cartItems));
            loadCartItems();
        }
        
        function proceedToPayment() {
            const cartItems = JSON.parse(localStorage.getItem('cart') || '[]');
            if (cartItems.length === 0) {
                alert('Giỏ hàng trống! Vui lòng thêm món ăn trước khi thanh toán.');
                return;
            }
            
            // Validate required fields
            const district = document.getElementById('district').value.trim();
            const deliveryAddress = document.getElementById('delivery-address').value.trim();
            
            if (!district) {
                alert('Vui lòng chọn Quận/Huyện tại Hà Nội!');
                document.getElementById('district').focus();
                return;
            }
            
            if (!deliveryAddress) {
                alert('Vui lòng nhập địa chỉ chi tiết!');
                document.getElementById('delivery-address').focus();
                return;
            }
            
            // Collect delivery information
            const deliveryInfo = {
                district: district,
                districtName: document.getElementById('district').options[document.getElementById('district').selectedIndex].text,
                fullAddress: deliveryAddress,
                deliveryNotes: document.getElementById('delivery-notes').value,
                city: 'Hà Nội'
            };
            
            // Store delivery info
            localStorage.setItem('deliveryInfo', JSON.stringify(deliveryInfo));
            
            // Store cart items as orderItems for consistency with Buy Now flow
            localStorage.setItem('orderItems', JSON.stringify(cartItems));
            
            // Show confirmation
            const totalAmount = cartItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const confirmMessage = `Xác nhận đặt hàng:\n\nKhách hàng: ${window.customerInfo.name}\nSố điện thoại: ${window.customerInfo.phone}\nĐịa chỉ: ${deliveryInfo.fullAddress}, ${deliveryInfo.districtName}, ${deliveryInfo.city}\nTổng tiền: ${totalAmount.toLocaleString()} VNĐ\n\nBạn có muốn tiếp tục thanh toán?`;
            
            if (confirm(confirmMessage)) {
                // Redirect to payment page (you can create a payment.php or use existing payment flow)
                alert('Chức năng thanh toán đang được phát triển. Đơn hàng của bạn đã được ghi nhận!');
                
                // Clear cart after successful order
                localStorage.removeItem('cart');
                
                // Redirect to success page or menu
                window.location.href = 'menu.html';
            }
        }
        
        // Mobile menu functionality
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        const closeMobileMenuButton = document.getElementById('close-mobile-menu');

        if (mobileMenuButton && mobileMenu && closeMobileMenuButton) {
            mobileMenuButton.addEventListener('click', () => {
                mobileMenu.classList.remove('hidden');
                mobileMenu.classList.add('flex');
                document.body.style.overflow = 'hidden';
            });

            closeMobileMenuButton.addEventListener('click', () => {
                mobileMenu.classList.add('hidden');
                mobileMenu.classList.remove('flex');
                document.body.style.overflow = '';
            });
        }

        // Load cart items when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadCartItems();
        });
    </script>
</body>
</html>
