// Authentication and User Management System
class AuthSystem {
    constructor() {
        this.users = JSON.parse(localStorage.getItem('users')) || [];
        this.currentUser = JSON.parse(localStorage.getItem('currentUser')) || null;
        this.isLoggedIn = localStorage.getItem('isLoggedIn') === 'true';
        
        // Restore session immediately on initialization
        this.restoreSession();
        
        // Check PHP session on initialization
        this.checkPHPSession();
    }

    // Restore session from localStorage immediately
    restoreSession() {
        const storedUser = JSON.parse(localStorage.getItem('currentUser') || 'null');
        const storedLoginState = localStorage.getItem('isLoggedIn') === 'true';
        const sessionExpiration = localStorage.getItem('sessionExpiration');
        const currentTime = new Date().getTime();
        
        // Check if session is still valid
        if (storedLoginState && storedUser && storedUser.phone && (storedUser.fullName || storedUser.name)) {
            // Check expiration - extend session if close to expiry
            if (!sessionExpiration || currentTime < parseInt(sessionExpiration)) {
                this.currentUser = storedUser;
                this.isLoggedIn = true;
                
                // Auto-extend session if within 1 day of expiry
                if (sessionExpiration && (parseInt(sessionExpiration) - currentTime) < (24 * 60 * 60 * 1000)) {
                    this.extendSession();
                }
                
                console.log('Session restored for user:', storedUser.fullName || storedUser.name);
            } else {
                // Session expired - clear it
                this.clearSession();
            }
        }
    }

    // Clear session data
    clearSession() {
        this.currentUser = null;
        this.isLoggedIn = false;
        localStorage.removeItem('currentUser');
        localStorage.removeItem('sessionExpiration');
        localStorage.setItem('isLoggedIn', 'false');
    }
    
    // Extend session expiration (for persistent login)
    extendSession() {
        const extendedExpiration = new Date().getTime() + (7 * 24 * 60 * 60 * 1000); // 7 days
        localStorage.setItem('sessionExpiration', extendedExpiration.toString());
        console.log('Session extended for 7 more days');
    }

    // Register a new user (with PHP backend fallback to localStorage)
    async register(phoneNumber, password, confirmPassword, fullName, email = '') {
        // Validation
        if (!phoneNumber || !password || !confirmPassword || !fullName) {
            return { success: false, message: 'Vui lòng điền đầy đủ thông tin.' };
        }
        
        // Email validation if provided
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            return { success: false, message: 'Địa chỉ email không hợp lệ.' };
        }
        
        if (password !== confirmPassword) {
            return { success: false, message: 'Mật khẩu xác nhận không khớp.' };
        }
        
        if (!/^0\d{9}$/.test(phoneNumber)) {
            return { success: false, message: 'Số điện thoại phải có 10 chữ số và bắt đầu bằng 0.' };
        }

        try {
            // Try PHP backend first
            const response = await fetch('register.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    phone: phoneNumber,
                    password: password,
                    confirmPassword: confirmPassword,
                    fullName: fullName,
                    email: email
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Update local state
                this.currentUser = result.user;
                this.isLoggedIn = true;
                localStorage.setItem('currentUser', JSON.stringify(result.user));
                localStorage.setItem('isLoggedIn', 'true');
            }
            
            return result;
        } catch (error) {
            // Fallback to localStorage registration
            console.log('PHP backend not available, using localStorage registration');
            
            // Check if user already exists
            const existingUser = this.users.find(u => u.phone === phoneNumber);
            if (existingUser) {
                return { success: false, message: 'Số điện thoại này đã được đăng ký.' };
            }
            
            // Create new user
            const newUser = {
                id: Date.now().toString(),
                phone: phoneNumber,
                fullName: fullName,
                password: password, // In real app, this should be hashed
                orders: [],
                createdAt: new Date().toISOString()
            };
            
            this.users.push(newUser);
            localStorage.setItem('users', JSON.stringify(this.users));
            
            // Auto-login after registration with persistent session
            this.currentUser = newUser;
            this.isLoggedIn = true;
            localStorage.setItem('currentUser', JSON.stringify(newUser));
            localStorage.setItem('isLoggedIn', 'true');
            
            // Set session expiration (7 days from now for testing convenience)
            const expirationTime = new Date().getTime() + (7 * 24 * 60 * 60 * 1000);
            localStorage.setItem('sessionExpiration', expirationTime.toString());
            
            return { 
                success: true, 
                message: 'Đăng ký thành công!',
                user: newUser
            };
        }
    }

    // Login user (with PHP backend fallback to localStorage)
    async login(phoneNumber, password) {
        // Validation
        if (!phoneNumber || !password) {
            return { success: false, message: 'Vui lòng nhập đầy đủ số điện thoại và mật khẩu.' };
        }

        try {
            // Try PHP backend first
            const response = await fetch('login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    phone: phoneNumber,
                    password: password
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Update local state
                this.currentUser = result.user;
                this.isLoggedIn = true;
                localStorage.setItem('currentUser', JSON.stringify(result.user));
                localStorage.setItem('isLoggedIn', 'true');
            }
            
            return result;
        } catch (error) {
            // Fallback to localStorage authentication
            console.log('PHP backend not available, using localStorage authentication');
            
            const user = this.users.find(u => u.phone === phoneNumber && u.password === password);
            
            if (user) {
                // Login successful with persistent session
                this.currentUser = user;
                this.isLoggedIn = true;
                localStorage.setItem('currentUser', JSON.stringify(user));
                localStorage.setItem('isLoggedIn', 'true');
                
                // Set session expiration (7 days from now for testing convenience)
                const expirationTime = new Date().getTime() + (7 * 24 * 60 * 60 * 1000);
                localStorage.setItem('sessionExpiration', expirationTime.toString());
                
                return { 
                    success: true, 
                    message: 'Đăng nhập thành công!',
                    user: user
                };
            } else {
                return { 
                    success: false, 
                    message: 'Số điện thoại hoặc mật khẩu không đúng.' 
                };
            }
        }
    }

    // Logout user (now uses PHP backend)
    async logout() {
        try {
            const response = await fetch('logout.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                }
            });
            
            const result = await response.json();
            
            // Clear local state regardless of server response
            this.currentUser = null;
            this.isLoggedIn = false;
            localStorage.removeItem('currentUser');
            localStorage.setItem('isLoggedIn', 'false');
            
            return result;
        } catch (error) {
            // Clear local state and session data even if server request fails
            this.currentUser = null;
            this.isLoggedIn = false;
            localStorage.removeItem('currentUser');
            localStorage.removeItem('sessionExpiration');
            localStorage.setItem('isLoggedIn', 'false');
            
            return { success: true, message: 'Đăng xuất thành công!' };
        }
    }

    // Check if user is logged in (optimized for persistent sessions)
    isUserLoggedIn() {
        // If already logged in memory, return true immediately
        if (this.isLoggedIn && this.currentUser && this.currentUser.phone) {
            return true;
        }
        
        // Try to restore from localStorage
        const storedLoginState = localStorage.getItem('isLoggedIn') === 'true';
        const storedUser = JSON.parse(localStorage.getItem('currentUser') || 'null');
        const sessionExpiration = localStorage.getItem('sessionExpiration');
        const currentTime = new Date().getTime();
        
        // Check if we have valid stored session
        if (storedLoginState && storedUser && storedUser.phone && (storedUser.fullName || storedUser.name)) {
            // Check expiration only if set - be more lenient
            if (sessionExpiration && currentTime > parseInt(sessionExpiration)) {
                // Instead of clearing immediately, try to extend if recent activity
                const timeSinceExpiry = currentTime - parseInt(sessionExpiration);
                if (timeSinceExpiry < (24 * 60 * 60 * 1000)) { // Within 24 hours
                    this.extendSession();
                } else {
                    this.clearSession();
                    return false;
                }
            }
            
            // Restore session
            this.currentUser = storedUser;
            this.isLoggedIn = true;
            return true;
        }
        
        return false;
    }

    // Get current user (optimized for persistent sessions)
    getCurrentUser() {
        // If we have user in memory, return immediately
        if (this.currentUser && this.currentUser.phone) {
            return this.currentUser;
        }
        
        // Try to restore from localStorage
        const storedUser = JSON.parse(localStorage.getItem('currentUser') || 'null');
        const storedLoginState = localStorage.getItem('isLoggedIn') === 'true';
        
        if (storedLoginState && storedUser && storedUser.phone && (storedUser.fullName || storedUser.name)) {
            // Check if session is still valid before restoring
            if (this.isUserLoggedIn()) {
                this.currentUser = storedUser;
                this.isLoggedIn = true;
                return this.currentUser;
            }
        }
        
        return null;
    }

    // Add order to user's history
    addOrderToUser(orderData) {
        if (!this.currentUser) return false;

        const order = {
            id: Date.now().toString(),
            ...orderData,
            orderDate: new Date().toISOString()
        };

        this.currentUser.orders.push(order);
        
        // Update user in users array
        const userIndex = this.users.findIndex(u => u.id === this.currentUser.id);
        if (userIndex !== -1) {
            this.users[userIndex] = this.currentUser;
            localStorage.setItem('users', JSON.stringify(this.users));
            localStorage.setItem('currentUser', JSON.stringify(this.currentUser));
        }

        return true;
    }

    // Get user's order history
    getUserOrders() {
        return this.currentUser ? this.currentUser.orders : [];
    }
    
    // Check PHP session on initialization (with fallback)
    async checkPHPSession() {
        try {
            const response = await fetch('check_session.php');
            const result = await response.json();
            
            if (result.success && result.user) {
                // Sync with PHP session
                this.currentUser = result.user;
                this.isLoggedIn = true;
                localStorage.setItem('currentUser', JSON.stringify(result.user));
                localStorage.setItem('isLoggedIn', 'true');
            }
        } catch (error) {
            // If PHP session check fails, rely on localStorage but ensure strict validation
            console.log('PHP backend not available, using localStorage with strict validation');
            // Validate localStorage data integrity
            if (this.currentUser && this.isLoggedIn) {
                // Ensure user data is valid
                if (!this.currentUser.phone || !this.currentUser.fullName) {
                    this.logout();
                }
            }
        }
    }
}

// Initialize auth system
const auth = new AuthSystem();

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AuthSystem;
}
