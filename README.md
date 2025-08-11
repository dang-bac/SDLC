# Luxury Dining - Hệ thống Đặt hàng với Authentication

## Tổng quan

Đây là hệ thống đặt hàng nhà hàng sang trọng với tính năng authentication hoàn chỉnh. Khách hàng phải đăng ký và đăng nhập trước khi có thể mua hàng.

## Tính năng chính

### 🔐 Hệ thống Authentication
- **Đăng ký**: Khách hàng đăng ký bằng số điện thoại và mật khẩu
- **Đăng nhập**: Xác thực thông tin đăng nhập
- **Bảo mật**: Kiểm tra đăng nhập trước khi thanh toán
- **Lưu trữ**: Dữ liệu người dùng được lưu trong localStorage

### 🛒 Quy trình mua hàng
1. **Đăng ký/Đăng nhập**: Khách hàng phải có tài khoản
2. **Xem menu**: Duyệt các món ăn sang trọng
3. **Thêm vào giỏ hàng**: Chỉ có thể thêm khi đã đăng nhập
4. **Thanh toán**: Kiểm tra authentication trước khi thanh toán
5. **Xác nhận**: Lưu lịch sử đơn hàng cho người dùng

### 📱 Giao diện
- Responsive design cho mobile và desktop
- Giao diện sang trọng với màu sắc vàng-đen
- Navigation menu với mobile support
- Message box thông báo thân thiện

## Cấu trúc file

```
SDLC/
├── auth.js                    # Hệ thống authentication
├── auth_check.js              # Kiểm tra auth trước thanh toán
├── script.js                  # Logic chính của ứng dụng
├── login.html                 # Trang đăng nhập
├── Registration.html          # Trang đăng ký
├── menu.html                  # Trang menu
├── cart.html                  # Giỏ hàng
├── order.html                 # Trang đặt hàng
├── reviews.html               # Đánh giá
├── contact.html               # Liên hệ
└── index.html                 # Trang chủ
```

## Cách sử dụng

### 1. Đăng ký tài khoản
- Truy cập `Registration.html`
- Nhập số điện thoại và mật khẩu
- Hệ thống sẽ chuyển hướng đến trang đăng nhập sau khi đăng ký thành công

### 2. Đăng nhập
- Truy cập `login.html`
- Nhập số điện thoại và mật khẩu đã đăng ký
- Sau khi đăng nhập thành công, chuyển hướng đến menu

### 3. Mua hàng
- **Xem menu**: Duyệt các món ăn tại `menu.html`
- **Thêm vào giỏ**: Chỉ có thể thêm khi đã đăng nhập
- **Giỏ hàng**: Xem và chỉnh sửa giỏ hàng tại `cart.html`
- **Thanh toán**: Hoàn tất đơn hàng tại `order.html`

### 4. Tính năng khác
- **Đánh giá**: Đăng nhập để viết đánh giá tại `reviews.html`
- **Liên hệ**: Gửi tin nhắn liên hệ tại `contact.html`

## Logic Authentication

### Kiểm tra đăng nhập
```javascript
// Kiểm tra trước khi thêm vào giỏ hàng
if (!checkAuthBeforePayment()) {
    return;
}
```

### Lưu trữ dữ liệu
```javascript
// Lưu thông tin người dùng
localStorage.setItem('users', JSON.stringify(users));
localStorage.setItem('currentUser', JSON.stringify(currentUser));
localStorage.setItem('isLoggedIn', 'true');
```

### Chuyển hướng sau đăng nhập
```javascript
// Lưu trang hiện tại để chuyển hướng sau đăng nhập
localStorage.setItem('redirectAfterLogin', window.location.href);
```

## Bảo mật

- **Validation**: Kiểm tra định dạng số điện thoại và mật khẩu
- **Session**: Duy trì trạng thái đăng nhập trong localStorage
- **Redirect**: Tự động chuyển hướng về trang gốc sau đăng nhập
- **Protection**: Bảo vệ các trang cần authentication

## Cải tiến có thể thêm

1. **Backend Integration**: Kết nối với server thực tế
2. **Database**: Lưu trữ dữ liệu trong database
3. **Payment Gateway**: Tích hợp cổng thanh toán thực tế
4. **Email Verification**: Xác thực email
5. **Password Recovery**: Khôi phục mật khẩu
6. **Admin Panel**: Panel quản lý cho admin
7. **Order Tracking**: Theo dõi đơn hàng
8. **Push Notifications**: Thông báo đơn hàng

## Chạy ứng dụng

1. Mở file `login.html` trong trình duyệt
2. Đăng ký tài khoản mới hoặc đăng nhập
3. Bắt đầu mua sắm!

## Lưu ý

- Đây là demo frontend, dữ liệu được lưu trong localStorage
- Trong môi trường production, cần tích hợp backend và database
- Hệ thống authentication hiện tại là cơ bản, có thể nâng cấp thêm
