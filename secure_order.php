<?php
require_once 'auth_middleware.php';

// Bắt buộc customer phải đăng nhập trước khi đặt hàng
requireCustomerLogin('secure_order.php');

// Lấy thông tin customer đã đăng nhập
$customer = getCustomerInfo();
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
        .customer-info-box { background: linear-gradient(135deg, #1a4a1a, #2a5a2a); border: 1px solid #4a7c59; }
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
                <p class="text-sm text-gray-400">Trải nghiệm ẩm thực đẳng cấp</p>
            </div>
        </div>
        
        <!-- Customer Info Display -->
        <div class="flex items-center space-x-4">
            <div class="customer-info-box px-4 py-2 rounded-lg">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-user-check text-green-400"></i>
                    <span class="text-sm font-semibold text-green-300">Đã đăng nhập:</span>
                    <span class="text-white font-bold"></span>
                </div>
                <div class="text-xs text-gray-300">
                    
                </div>
            </div>
            <a href="logout.php" class="text-red-400 hover:text-red-300 transition-colors">
                <i class="fas fa-sign-out-alt mr-1"></i>Đăng xuất
            </a>
        </div>
    </header>

    <main class="flex-1 pt-24 pb-12 px-6 md:px-12">
        <div class="max-w-6xl mx-auto">
            <!-- Welcome Message -->
            <div class="bg-gradient-to-r from-green-600 to-green-700 p-4 rounded-lg mb-6 text-center">
                <h2 class="text-2xl font-bold text-white">
                    <i class="fas fa-heart mr-2"></i>Chào mừng!
                </h2>
                <p class="text-green-100">Cảm ơn bạn đã đăng nhập. Bây giờ bạn có thể đặt hàng và thanh toán.</p>
            </div>

            <!-- Order Summary Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Left: Order Items -->
                <div class="lg:col-span-2">
                    <div class="order-item-card p-6 rounded-lg">
                        <h3 class="text-2xl font-bold text-amber-400 mb-6">
                            <i class="fas fa-shopping-cart mr-2"></i>Đơn Hàng Của Bạn
                        </h3>
                        
                        <div id="order-items-container">
                            <!-- Order items will be loaded here by JavaScript -->
                            <div class="text-center text-gray-400 py-8">
                                <i class="fas fa-spinner fa-spin text-4xl mb-4"></i>
                                <p>Đang tải đơn hàng...</p>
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
                </div>

                <!-- Right: Customer Info & Actions -->
                <div class="space-y-6">
                    <!-- Customer Information (Pre-filled) -->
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
                            <!-- Khu vực giao hàng (chỉ Hà Nội) -->
                            <div class="bg-blue-900 bg-opacity-30 border border-blue-500 rounded-lg p-4 mb-4">
                                <div class="flex items-center space-x-2">
                                    <i class="fas fa-info-circle text-blue-400"></i>
                                    <span class="text-blue-300 font-semibold">Khu vực giao hàng: Chỉ trong nội thành Hà Nội</span>
                                </div>
                            </div>

                            <!-- Quận/Huyện tại Hà Nội -->
                            <div>
                                <label for="district" class="block text-sm font-medium text-gray-300 mb-2">
                                    <i class="fas fa-building mr-1"></i>Quận/Huyện *
                                </label>
                                <select id="district" class="select-field w-full p-3 rounded-lg focus:outline-none" required>
                                    <option value="">Chọn Quận/Huyện tại Hà Nội</option>
                                    <!-- Các quận nội thành -->
                                    <option value="hoan-kiem">Quận Hoàn Kiếm</option>
                                    <option value="ba-dinh">Quận Ba Đình</option>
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
                                    <!-- Thị xã -->
                                    <option value="son-tay">Thị xã Sơn Tây</option>
                                    <!-- Các huyện -->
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
                                </select>
                            </div>

                            <!-- Địa chỉ chi tiết -->
                            <div>
                                <label for="delivery-address" class="block text-sm font-medium text-gray-300 mb-2">
                                    <i class="fas fa-map-marker-alt mr-1"></i>Địa chỉ chi tiết *
                                </label>
                                <textarea id="delivery-address" rows="3" 
                                          placeholder="Nhập địa chỉ chi tiết: số nhà, tên đường, phường/xã..."
                                          class="input-field w-full p-3 rounded-lg focus:outline-none resize-none" required></textarea>
                                <p class="text-xs text-gray-500 mt-1">VD: Số 123 Nguyễn Du, Phường Hai Bà Trưng</p>
                            </div>
                            
                            <!-- Ghi chú giao hàng -->
                            <div>
                                <label for="delivery-notes" class="block text-sm font-medium text-gray-300 mb-2">
                                    <i class="fas fa-sticky-note mr-1"></i>Ghi chú giao hàng (tùy chọn)
                                </label>
                                <textarea id="delivery-notes" rows="2" 
                                          placeholder="Ghi chú đặc biệt cho shipper..."
                                          class="input-field w-full p-3 rounded-lg focus:outline-none resize-none"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-4">
                        <button onclick="proceedToPayment()" 
                                class="btn-action w-full text-xl py-4 px-6 rounded-lg flex items-center justify-center space-x-2">
                            <i class="fas fa-credit-card"></i>
                            <span>Tiến Hành Thanh Toán</span>
                        </button>
                        
                        <button onclick="saveOrder()" 
                                class="btn-secondary w-full text-lg py-3 px-6 rounded-lg flex items-center justify-center space-x-2 border-2 border-amber-400 text-amber-400 hover:bg-amber-400 hover:text-black transition-all">
                            <i class="fas fa-save"></i>
                            <span>Lưu Đơn Hàng</span>
                        </button>
                        
                        <a href="index.html" 
                           class="block text-center text-gray-400 hover:text-amber-400 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>Quay lại menu
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Hidden customer data for JavaScript -->
    <script>
        // Customer information from PHP session
        window.customerInfo = {
            user_id: <?php echo $customer['user_id']; ?>,
            name: "",
            email: "",
            phone: "",
            role_id: <?php echo $customer['role_id'] ?? 'null'; ?>
        };
        
        console.log('Customer logged in:', window.customerInfo);
    </script>
    
    <!-- Load existing order.html JavaScript functionality -->
    <script src="auth.js"></script>
    <script>
        // Load order items from localStorage
        function loadOrderItems() {
            const orderItems = JSON.parse(localStorage.getItem('orderItems') || '[]');
            const container = document.getElementById('order-items-container');
            
            // Debug logging
            console.log('Loading order items:', orderItems);
            console.log('Container element:', container);
            
            if (orderItems.length === 0) {
                container.innerHTML = `
                    <div class="bg-gradient-to-r from-gray-800 to-gray-700 p-8 rounded-xl border border-gray-600 text-center">
                        <div class="mb-6">
                            <i class="fas fa-shopping-cart text-6xl text-gray-500 mb-4"></i>
                            <h3 class="text-xl font-bold text-gray-300 mb-2">Chưa Có Món Nào</h3>
                            <p class="text-gray-400">Hãy chọn món ăn yêu thích từ menu của chúng tôi</p>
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
            
            orderItems.forEach((item, index) => {
                console.log(`Processing item ${index}:`, item);
                console.log(`Item properties - name: ${item.name}, price: ${item.price}, quantity: ${item.quantity}, image: ${item.image}`);
                
                const itemTotal = item.price * item.quantity;
                totalAmount += itemTotal;
                
                itemsHTML += `
                    <div class="bg-gradient-to-r from-gray-800 to-gray-700 p-6 rounded-xl border border-amber-500/20 shadow-lg mb-4">
                        <!-- Product Header -->
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center space-x-1">
                                <i class="fas fa-utensils text-amber-400 text-lg"></i>
                                <h4 class="text-lg font-bold text-amber-400">Món Đã Chọn</h4>
                            </div>
                            <button onclick="removeItem(${index})" class="text-red-400 hover:text-red-300 transition-colors duration-200 bg-red-900/20 px-3 py-1 rounded-lg">
                                <i class="fas fa-trash mr-1"></i>Xóa
                            </button>
                        </div>
                        
                        <!-- Product Details -->
                        <div class="flex items-center space-x-6">
                            <!-- Product Image -->
                            <div class="flex-shrink-0">
                                <img src="${item.image}" alt="${item.name}" class="w-24 h-24 rounded-xl object-cover border-2 border-amber-400/30 shadow-lg">
                            </div>
                            
                            <!-- Product Info -->
                            <div class="flex-1 space-y-2">
                                <h3 class="text-xl font-bold text-white">${item.name}</h3>
                                <p class="text-sm text-gray-300 leading-relaxed">${item.description || 'Món ăn cao cấp được chế biến từ nguyên liệu tươi ngon nhất.'}</p>
                                
                                <!-- Price & Quantity Info -->
                                <div class="grid grid-cols-2 gap-4 mt-4">
                                    <div class="bg-gray-900/50 p-3 rounded-lg">
                                        <div class="text-xs text-gray-400 uppercase tracking-wide">Đơn Giá</div>
                                        <div class="text-lg font-bold text-amber-400">${item.price.toLocaleString()} VNĐ</div>
                                    </div>
                                    <div class="bg-gray-900/50 p-3 rounded-lg">
                                        <div class="text-xs text-gray-400 uppercase tracking-wide">Số Lượng</div>
                                        <div class="text-lg font-bold text-white">x${item.quantity}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Total Amount -->
                        <div class="mt-6 pt-4 border-t border-gray-600">
                            <div class="flex justify-between items-center">
                                <span class="text-lg font-semibold text-gray-300">Thành Tiền:</span>
                                <div class="text-right">
                                    <div class="text-2xl font-bold text-amber-400 drop-shadow-lg">
                                        ${itemTotal.toLocaleString()} VNĐ
                                    </div>
                                    <div class="text-xs text-gray-400 mt-1">
                                        ${item.price.toLocaleString()} × ${item.quantity}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = itemsHTML;
            document.getElementById('total-amount').textContent = totalAmount.toLocaleString() + ' VNĐ';
        }
        
        function removeItem(index) {
            const orderItems = JSON.parse(localStorage.getItem('orderItems') || '[]');
            orderItems.splice(index, 1);
            localStorage.setItem('orderItems', JSON.stringify(orderItems));
            loadOrderItems();
        }
        
        function proceedToPayment() {
            const orderItems = JSON.parse(localStorage.getItem('orderItems') || '[]');
            if (orderItems.length === 0) {
                alert('Không có sản phẩm nào để thanh toán!');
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
            
            // Collect delivery information (simplified for Hanoi only)
            const deliveryInfo = {
                district: district,
                districtName: document.getElementById('district').options[document.getElementById('district').selectedIndex].text,
                fullAddress: deliveryAddress,
                deliveryNotes: document.getElementById('delivery-notes').value,
                city: 'Hà Nội'
            };
            
            // Store delivery info
            localStorage.setItem('deliveryInfo', JSON.stringify(deliveryInfo));
            localStorage.setItem('deliveryAddress', `${deliveryAddress}, ${deliveryInfo.districtName}, Hà Nội`);
            localStorage.setItem('deliveryNotes', document.getElementById('delivery-notes').value);
            
            // Show confirmation before proceeding
            const confirmMessage = `Xác nhận thông tin giao hàng:\n\n📍 ${deliveryInfo.districtName}, Hà Nội\n📍 ${deliveryAddress}${deliveryInfo.deliveryNotes ? `\n📝 Ghi chú: ${deliveryInfo.deliveryNotes}` : ''}\n\nTiếp tục thanh toán?`;
            
            if (confirm(confirmMessage)) {
                // Redirect to payment page
                window.location.href = 'secure_payment.php';
            }
        }
        
        function saveOrder() {
            const orderItems = JSON.parse(localStorage.getItem('orderItems') || '[]');
            const deliveryAddress = document.getElementById('delivery-address').value.trim();
            
            if (orderItems.length === 0) {
                alert('Không có sản phẩm để lưu!');
                return;
            }
            
            if (!deliveryAddress) {
                alert('Vui lòng nhập địa chỉ giao hàng!');
                return;
            }
            
            // Prepare order data
            const orderData = {
                customer: window.customerInfo,
                items: orderItems,
                delivery_address: deliveryAddress,
                delivery_notes: document.getElementById('delivery-notes').value,
                total_amount: orderItems.reduce((total, item) => total + (item.price * item.quantity), 0)
            };
            
            // Send to server
            fetch('save_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Đơn hàng đã được lưu thành công! ID: ' + data.order_id);
                    localStorage.removeItem('orderItems');
                    window.location.href = 'index.html';
                } else {
                    alert('Lỗi: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi lưu đơn hàng!');
            });
        }
        
        // Simple validation for Hanoi-only delivery
        function validateDeliveryInfo() {
            const district = document.getElementById('district').value.trim();
            const address = document.getElementById('delivery-address').value.trim();
            
            if (!district) {
                document.getElementById('district').style.borderColor = '#ef4444';
                return false;
            } else {
                document.getElementById('district').style.borderColor = '#444';
            }
            
            if (!address) {
                document.getElementById('delivery-address').style.borderColor = '#ef4444';
                return false;
            } else {
                document.getElementById('delivery-address').style.borderColor = '#444';
            }
            
            return true;
        }

        // Load order items when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadOrderItems();
            
            // Simple validation on input change
            document.getElementById('district').addEventListener('change', function() {
                if (this.value) {
                    this.style.borderColor = '#444';
                }
            });
            
            document.getElementById('delivery-address').addEventListener('input', function() {
                if (this.value.trim()) {
                    this.style.borderColor = '#444';
                }
            });
        });
    </script>
</body>
</html>
