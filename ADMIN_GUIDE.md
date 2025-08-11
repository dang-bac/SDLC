# 🍽️ Luxury Dining - Hướng dẫn sử dụng Admin Panel

## 📋 Tổng quan

Hệ thống Admin Panel của Luxury Dining được thiết kế để quản lý toàn bộ hoạt động của nhà hàng cao cấp. Giao diện được tối ưu hóa với theme tối sang trọng và màu vàng đặc trưng.

## 🔐 Đăng nhập Admin

**URL:** `/admin/login.php`

**Tài khoản admin:**
- **Số điện thoại:** `admin`
- **Mật khẩu:** `admin1`

**Lưu ý:** Trước khi sử dụng, hãy chạy `setup_admin.php` để tạo tài khoản admin và cài đặt database.

## 🎯 Các chức năng chính

### 1. 📊 Dashboard (`/admin/dashboard.php`)
- **Thống kê tổng quan:**
  - Tổng số khách hàng
  - Tổng số sản phẩm
  - Tổng số đơn hàng
  - Doanh thu tổng
- **Đơn hàng gần đây:** Hiển thị 10 đơn hàng mới nhất
- **Cảnh báo tin nhắn mới** từ khách hàng

### 2. 🍴 Quản lý sản phẩm (`/admin/products.php`)
- **✅ Thêm sản phẩm mới:**
  - Tên sản phẩm, mô tả
  - Giá cả và danh mục
  - Hình ảnh và tồn kho
  - Trạng thái (có sẵn/không có sẵn)

- **✏️ Chỉnh sửa sản phẩm:**
  - Cập nhật thông tin
  - Thay đổi trạng thái
  - Chỉnh sửa giá cả và tồn kho

- **🗑️ Xóa sản phẩm:**
  - Xác nhận trước khi xóa
  - Cập nhật database tự động

- **🔍 Tìm kiếm và lọc:**
  - Tìm theo tên sản phẩm
  - Lọc theo danh mục
  - Lọc theo trạng thái

### 3. 👥 Quản lý khách hàng (`/admin/customers.php`)
- **📋 Danh sách khách hàng:**
  - Thông tin cá nhân
  - Lịch sử đơn hàng
  - Tổng chi tiêu

- **📊 Thống kê chi tiêu:**
  - Số đơn hàng đã đặt
  - Tổng tiền đã chi
  - Đơn hàng gần đây

### 4. 📦 Quản lý đơn hàng (`/admin/orders.php`)
- **📋 Danh sách đơn hàng:**
  - Thông tin khách hàng
  - Chi tiết sản phẩm
  - Trạng thái đơn hàng

- **🔄 Cập nhật trạng thái:**
  - Pending → Confirmed → Preparing → Ready → Delivered
  - Hủy đơn hàng nếu cần

- **💰 Quản lý thanh toán:**
  - Xem trạng thái thanh toán
  - Cập nhật phương thức thanh toán

### 5. 💬 Quản lý tin nhắn (`/admin/messages.php`)
- **📨 Tin nhắn liên hệ:**
  - Đánh dấu đã đọc
  - Đánh dấu đã trả lời
  - Xóa tin nhắn cũ

## 🆕 Tính năng mới: Hệ thống thanh toán QR Code

### 🔄 Quy trình thanh toán đơn giản:
1. **Khách hàng đặt hàng** → Lưu vào database
2. **Chuyển đến trang thanh toán** → Hiển thị **mã QR duy nhất**
3. **Quét mã QR** → Thanh toán qua ứng dụng ngân hàng
4. **Nhấn "Đã Thanh Toán Thành Công"** → Lưu vào database
5. **Trang thành công** → Hiển thị xác nhận hoàn tất

### 📱 Trang thanh toán (`payment_qr_only.html`):
- **🎯 Mã QR duy nhất** - Hoàn toàn không có phương thức thanh toán khác
- **📋 Thông tin đơn hàng** chi tiết và rõ ràng
- **📱 Hướng dẫn thanh toán** từng bước cụ thể
- **🔄 Chỉ báo bước** (Quét QR → Xác nhận)
- **✅ Nút "Đã Thanh Toán Thành Công"** để lưu database
- **💾 Tự động lưu trữ** thông tin thanh toán
- **🎨 Giao diện tối ưu** với mã QR nổi bật và hướng dẫn rõ ràng

### ✅ Trang xác nhận (`payment_success.html`):
- **🎉 Thông báo thành công** với animation và badge QR
- **💳 Chi tiết thanh toán** hoàn chỉnh với thời gian xác nhận
- **🗄️ Xác nhận lưu database** với thông tin giao dịch
- **🏠 Nút điều hướng** về trang chủ/đặt hàng tiếp
- **📞 Thông tin liên hệ** hỗ trợ khách hàng

### 🗄️ Database Integration:
- **Bảng payments:** Lưu thông tin thanh toán
- **Bảng payment_logs:** Ghi log hoạt động
- **Cập nhật orders:** Trạng thái thanh toán
- **Transaction safety:** Đảm bảo tính toàn vẹn dữ liệu

## 🚀 Cài đặt và Khởi động

### 1. **Chạy setup admin:**
```bash
# Truy cập URL: your-domain/setup_admin.php
# Hoặc chạy trực tiếp: php setup_admin.php
```

### 2. **Kiểm tra database:**
- Đảm bảo file `config/database.php` được cấu hình đúng
- Chạy `database_setup.sql` nếu chưa có database

### 3. **Đăng nhập admin:**
- Truy cập `/admin/login.php`
- Sử dụng: `admin` / `admin1`

## 🔧 Cấu hình Database

### Bảng cần thiết:
- `users` - Người dùng và admin
- `roles` - Phân quyền
- `products` - Sản phẩm
- `orders` - Đơn hàng
- `payments` - Thanh toán
- `payment_logs` - Log thanh toán
- `customers` - Khách hàng
- `contact_messages` - Tin nhắn liên hệ

## 📱 Responsive Design

- **Desktop:** Giao diện đầy đủ với sidebar
- **Tablet:** Layout tối ưu cho màn hình vừa
- **Mobile:** Giao diện dọc, dễ sử dụng

## 🎨 Theme và Styling

- **Dark Theme:** Nền tối sang trọng
- **Accent Color:** Vàng (#d4af37) - màu chủ đạo
- **Typography:** Font Inter, dễ đọc
- **Icons:** Font Awesome 6.0
- **Animations:** Hover effects và transitions

## 🔒 Bảo mật

- **Session Management:** Kiểm tra đăng nhập mọi trang
- **SQL Injection Protection:** Prepared statements
- **XSS Protection:** htmlspecialchars
- **CSRF Protection:** Token validation
- **Role-based Access:** Phân quyền theo vai trò

## 📞 Hỗ trợ

Nếu gặp vấn đề, vui lòng:
1. Kiểm tra log lỗi PHP
2. Xác nhận kết nối database
3. Chạy lại `setup_admin.php`
4. Liên hệ developer

---

**Luxury Dining Admin Panel** - Hệ thống quản trị chuyên nghiệp cho nhà hàng cao cấp 🍽️✨
