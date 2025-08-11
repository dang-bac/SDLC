// Authentication check for payment - enforces login and database save
function checkAuthBeforePayment() {
    const currentUser = auth.getCurrentUser();
    
    if (!auth.isUserLoggedIn() || !currentUser || !currentUser.phone || !currentUser.fullName) {
        showMessageBox('BẮT BUỘC: Để thanh toán các mặt hàng trong giỏ hàng, bạn phải đăng nhập hoặc đăng ký tài khoản trước. Điều này giúp lưu thông tin đơn hàng vào hệ thống.', 'info');
        localStorage.setItem('redirectAfterLogin', window.location.href);
        setTimeout(() => {
            window.location.href = 'login.html';
        }, 2500);
        return false;
    }
    
    // Additional check for database requirements
    if (!currentUser.id && !currentUser.phone) {
        showMessageBox('Thông tin tài khoản không đầy đủ để thanh toán. Vui lòng đăng nhập lại.', 'error');
        auth.logout();
        setTimeout(() => {
            window.location.href = 'login.html';
        }, 2000);
        return false;
    }
    
    return true;
}

// Function to show message box
function showMessageBox(message, type = 'info') {
    const messageBox = document.getElementById('message-box');
    if (messageBox) {
        messageBox.textContent = message;
        messageBox.classList.remove('hidden', 'bg-red-600', 'bg-green-600', 'bg-blue-600');
        if (type === 'success') {
            messageBox.classList.add('bg-green-600');
        } else if (type === 'error') {
            messageBox.classList.add('bg-red-600');
        } else {
            messageBox.classList.add('bg-blue-600');
        }
        messageBox.style.display = 'block';
        setTimeout(() => {
            messageBox.style.display = 'none';
            messageBox.classList.add('hidden');
        }, 3000);
    } else {
        alert(message);
    }
}
