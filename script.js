// Data storage (in-memory for this example, could be replaced with backend/Firestore)
let cart = JSON.parse(localStorage.getItem('cart')) || [];

// Customer info storage
let customerInfo = JSON.parse(localStorage.getItem('customerInfo')) || {
    name: '',
    phone: '',
    address: ''
};

// Mock data for menu items (prices are intentionally very high as per request)
const menuItems = [
    // Main Courses (Món chính)
    {
        id: '1',
        name: '24K Gold-Plated Kobe Beef', // Updated name in English
        description: 'Premium Kobe beef plated with edible 24K gold, served with a truffle reduction sauce. A true culinary masterpiece.', // Updated description in English
        price: 10000000000, // $10 Billion USD
        image: 'images/main course/Bò Kobe Dát Vàng 24k.jpg',
        category: 'main-courses'
    },
    {
        id: '2',
        name: 'Billion Dollar Lobster Frittata', // Updated name in English
        description: 'An extravagant frittata with fresh lobster and Beluga caviar, adorned with edible diamonds. An incredibly luxurious appetizer.', // Updated description in English
        price: 15000000000, // $15 Billion USD
        image: 'images/main course/Tôm hùm Zillion Dollar Frittata.jpg',
        category: 'main-courses'
    },
    {
        id: '3',
        name: 'Royal Pizza', // Updated name in English
        description: 'Handmade pizza with rare white truffles, 24K gold leaf, and premium caviar, offering a regal taste.', // Updated description in English
        price: 12000000000, // $12 Billion USD
        image: 'images/main course/Pizza Hoàng gia.jpg',
        category: 'main-courses'
    },
    {
        id: '4',
        name: 'Fleur Burger', // Updated name in English
        description: 'A high-end burger with Wagyu beef, truffles, foie gras, and special sauce, served with gold-dusted fries. A unique burger experience.', // Updated description in English
        price: 18000000000, // $18 Billion USD
        image: 'images/main course/Fleur Burger.jpg',
        category: 'main-courses'
    },
    {
        id: '7',
        name: 'Luxury Sandwich', // Updated name in English
        description: 'A sandwich filled with Kobe beef, foie gras, and black truffles, meticulously prepared and served warm.', // Updated description in English
        price: 11000000000, // $11 Billion USD
        image: 'images/main course/Bánh sandwich.png',
        category: 'main-courses'
    },

    // Beverages (Đồ uống)
    {
        id: '6',
        name: 'Acqua di Cristallo Mineral Water', // Updated name in English
        description: 'The purest mineral water in the world, designed by Fernando Altamirano and crafted from 24K gold. A symbol of luxury.', // Updated description in English
        price: 5000000000, // $5 Billion USD
        image: 'images/drinking water/Acqua di Cristallo Tributo a Modigliani.jpg',
        category: 'beverages'
    },
    {
        id: '9',
        name: 'Bling H2O Mineral Water', // Updated name in English
        description: 'Pure spring water bottled by hand, adorned with Swarovski crystals, offering a sparkling and classy appearance.', // Updated description in English
        price: 7000000000, // $7 Billion USD
        image: 'images/drinking water/Bling H2O.jpg',
        category: 'beverages'
    },
    {
        id: '10',
        name: 'Fillico Mineral Water', // Updated name in English
        description: 'Natural mineral water from Japan, bottled in elaborately decorated chess piece-shaped glass bottles, symbolizing nobility.', // Updated description in English
        price: 9000000000, // $9 Billion USD
        image: 'images/drinking water/Fillico.jpg',
        category: 'beverages'
    },
    {
        id: '11',
        name: 'Tasmanian Rain Mineral Water', // Updated name in English
        description: 'Pure rainwater collected from the pristine air of Tasmania, simply yet elegantly bottled, offering the most natural taste.', // Updated description in English
        price: 13000000000, // $13 Billion USD
        image: 'images/drinking water/Tasmanian Rain.jpg',
        category: 'beverages'
    },

    // Desserts (Tráng miệng)
    {
        id: '5',
        name: 'Byakuya Ice Cream', // Updated name in English
        description: 'Premium ice cream from Japan, made with rare Alba white truffles and Parmigiano Reggiano cheese, offering a unique and luxurious flavor.', // Updated description in English
        price: 8000000000, // $8 Billion USD
        image: 'images/cream/Byakuya.jpg',
        category: 'desserts'
    },
    {
        id: '12',
        name: 'Cellato Cake', // Updated name in English
        description: 'A special cake with rare ingredients like white truffles and gold leaf, creating a high-class and expensive dessert.', // Updated description in English
        price: 10500000000, // $10.5 Billion USD
        image: 'images/cream/Cellato.gif',
        category: 'desserts'
    },
    {
        id: '13',
        name: 'Frrrozen Haute Chocolate Ice Cream', // Updated name in English
        description: 'Frozen chocolate ice cream made from 28 of the world\'s rarest cocoas, adorned with gold leaf and edible diamonds. A truly extravagant dessert.', // Updated description in English
        price: 9500000000, // $9.5 Billion USD
        image: 'images/cream/Kem Socola Frrrozen Haute.jpg',
        category: 'desserts'
    },
    {
        id: '15',
        name: 'Golden Sundae', // Updated name in English
        description: 'A lavish sundae featuring layers of artisanal ice cream, edible gold leaf, rare berries, and a drizzle of 100-year-old maple syrup, crowned with a diamond cherry.', // Updated description in English
        price: 9800000000, // $9.8 Billion USD
        image: 'images/cream/Kem sundae.jpg',
        category: 'desserts'
    }
];

// Mock data for reviews
let reviews = JSON.parse(localStorage.getItem('reviews')) || [
    {
        id: 'rev1',
        userName: 'Alistair Finch',
        foodRating: 5,
        restaurantRating: 5,
        deliveryRating: 5,
        comment: 'The Golden Wagyu Steak was an absolute masterpiece! Every bite was a symphony of flavors. The restaurant ambiance was divine, and the delivery was impeccably swift and professional.',
        date: '2025-07-30'
    },
    {
        id: 'rev2',
        userName: 'Lady Seraphina',
        foodRating: 4,
        restaurantRating: 5,
        deliveryRating: 4,
        comment: 'The Diamond Caviar Blini was exquisite, though I found the edible diamonds slightly distracting. The service was unparalleled, truly a royal experience.',
        date: '2025-07-28'
    }
];

/**
 * Displays a custom message box instead of alert().
 * @param {string} message - The message to display.
 * @param {string} type - 'success', 'error', or 'info'.
 */
function showMessageBox(message, type = 'info') {
    const messageBox = document.getElementById('message-box') || document.getElementById('contact-message-box');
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
        messageBox.style.display = 'block'; // Ensure it's visible
        setTimeout(() => {
            messageBox.style.display = 'none';
            messageBox.classList.add('hidden');
        }, 3000); // Hide after 3 seconds
    } else {
        console.warn('Message box element not found.');
        // Fallback for environments where custom message box isn't rendered
        console.log(`Message (${type}): ${message}`);
    }
}

/**
 * Updates the cart item count displayed in the header.
 */
function updateCartCount() {
    const cartItemCountElement = document.getElementById('cart-item-count');
    if (cartItemCountElement) {
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        cartItemCountElement.textContent = totalItems.toString();
    }
}

/**
 * Saves the current cart state to localStorage.
 */
function saveCart() {
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
}

/**
 * Saves the current customer info state to localStorage.
 */
function saveCustomerInfo() {
    localStorage.setItem('customerInfo', JSON.stringify(customerInfo));
}

/**
 * Formats a number as USD currency.
 * @param {number} amount - The amount to format.
 * @returns {string} Formatted currency string.
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(amount);
}

/**
 * Checks if user is logged in and redirects to login if not
 * @param {string} redirectUrl - URL to redirect back to after login
 */
function checkLoginAndRedirect(redirectUrl = null) {
    // STRICT authentication check - must have valid user data
    const isLoggedIn = auth.isUserLoggedIn();
    const currentUser = auth.getCurrentUser();
    
    if (!isLoggedIn || !currentUser || !currentUser.phone || !currentUser.fullName) {
        if (redirectUrl) {
            localStorage.setItem('redirectAfterLogin', redirectUrl);
        }
        showMessageBox('Bạn phải đăng nhập để tiếp tục. Đang chuyển hướng...', 'error');
        setTimeout(() => {
            window.location.href = 'login.html';
        }, 1500);
        return false;
    }
    return true;
}

// --- Common UI Functions ---

/**
 * Initializes mobile menu functionality.
 */
function setupMobileMenu() {
    const mobileMenuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    const closeMobileMenuButton = document.getElementById('close-mobile-menu');

    if (mobileMenuButton && mobileMenu && closeMobileMenuButton) {
        mobileMenuButton.addEventListener('click', () => {
            mobileMenu.classList.remove('hidden');
            document.body.style.overflow = 'hidden'; // Prevent scrolling when menu is open
        });

        closeMobileMenuButton.addEventListener('click', () => {
            mobileMenu.classList.add('hidden');
            document.body.style.overflow = ''; // Restore scrolling
        });
    }
}

// --- Page Specific Logic ---

// Handle direct purchase (Mua ngay) - SIMPLIFIED VERSION
function handleDirectPurchase(itemId) {
    // Simple product data - hardcoded for reliability
    const products = {
        '1': { id: '1', name: '24K Gold-Plated Kobe Beef', price: 10000000000, image: 'images/main course/Bò Kobe Dát Vàng 24k.jpg' },
        '2': { id: '2', name: 'Billion Dollar Lobster Frittata', price: 15000000000, image: 'images/main course/Tôm hùm Zillion Dollar Frittata.jpg' },
        // Add other products as needed
    };

    const item = products[itemId];
    if (!item) {
        alert('Không tìm thấy sản phẩm. Vui lòng thử lại.');
        return;
    }

    // Simple order object
    const order = {
        orderId: 'DH-' + Date.now(),
        items: [{
            id: item.id,
            name: item.name,
            price: item.price,
            quantity: 1,
            image: item.image,
            total: item.price
        }],
        customer: {},
        total: item.price,
        status: 'pending',
        createdAt: new Date().toISOString()
    };

    // Save to localStorage
    localStorage.setItem('current_order', JSON.stringify(order));
    
    // Redirect to checkout
    window.location.href = 'checkout_form.html';
}

// Add click handlers for all 'Mua ngay' buttons
document.addEventListener('DOMContentLoaded', () => {
    // This will handle buy now buttons on any page
    document.body.addEventListener('click', (e) => {
        const buyNowBtn = e.target.closest('.buy-now-btn');
        if (buyNowBtn) {
            e.preventDefault();
            const itemId = buyNowBtn.dataset.itemId;
            if (itemId) {
                handleDirectPurchase(itemId);
            }
        }
    });
});

// Logic for index.html
if (window.location.pathname.endsWith('index.html') || window.location.pathname === '/') {
    document.addEventListener('DOMContentLoaded', () => {
        setupMobileMenu();
        updateCartCount();
    });
}

// Logic for menu.html
if (window.location.pathname.endsWith('menu.html')) {
    let currentCategory = 'all'; // Default category
    let currentSearchTerm = ''; // Default search term
    let currentSortOrder = 'default'; // Default sort order

    document.addEventListener('DOMContentLoaded', () => {
        setupMobileMenu();
        updateCartCount();
        renderMenuItems(); // Initial render

        // Event listeners for category filters
        const categoryFilters = document.getElementById('category-filters');
        if (categoryFilters) {
            categoryFilters.addEventListener('click', (event) => {
                const target = event.target;
                if (target.classList.contains('filter-button')) {
                    // Remove active class from all buttons
                    categoryFilters.querySelectorAll('.filter-button').forEach(btn => btn.classList.remove('active'));
                    // Add active class to clicked button
                    target.classList.add('active');
                    currentCategory = target.dataset.category;
                    renderMenuItems(); // Re-render items based on new filter
                }
            });
        }

        // Event listener for search bar
        const menuSearchInput = document.getElementById('menu-search');
        if (menuSearchInput) {
            menuSearchInput.addEventListener('input', (event) => {
                currentSearchTerm = event.target.value.toLowerCase();
                renderMenuItems(); // Re-render items based on new search term
            });
        }

        // Event listener for sort options
        const sortOptionsSelect = document.getElementById('sort-options');
        if (sortOptionsSelect) {
            sortOptionsSelect.addEventListener('change', (event) => {
                currentSortOrder = event.target.value;
                renderMenuItems(); // Re-render items based on new sort order
            });
        }

        // Event delegation for quantity controls and add/buy buttons
        document.getElementById('menu-items-container').addEventListener('click', (event) => {
            const target = event.target;
            const itemId = target.dataset.id || target.closest('button')?.dataset.id; // Check button's data-id if target is an icon inside it
            const item = menuItems.find(i => i.id === itemId);

            if (!item) return;

            // Handle quick view modal click
            if (target.classList.contains('menu-item-card') || target.closest('.menu-item-card')) {
                // Ensure click is not on a button inside the card
                if (!target.classList.contains('btn-action') && !target.closest('.btn-action') &&
                    !target.classList.contains('quantity-control') && !target.closest('.quantity-control')) {
                    openQuickViewModal(item);
                    return; // Prevent further processing if modal is opened
                }
            }

            const quantityInput = target.closest('.menu-item-card')?.querySelector(`.quantity-input[data-id="${itemId}"]`);
            let currentQuantity = quantityInput ? parseInt(quantityInput.value) : 1;

            if (target.classList.contains('increase-quantity') || target.closest('.increase-quantity')) {
                currentQuantity++;
                if (quantityInput) quantityInput.value = currentQuantity;
            } else if (target.classList.contains('decrease-quantity') || target.closest('.decrease-quantity')) {
                if (currentQuantity > 1) {
                    currentQuantity--;
                    if (quantityInput) quantityInput.value = currentQuantity;
                }
            } else if (target.classList.contains('add-to-cart') || target.closest('.add-to-cart')) {
                // Authentication check is now handled inside addToCart function
                addToCart(item, currentQuantity);
            } else if (target.classList.contains('buy-now') || target.closest('.buy-now')) {
                // Allow buy now without authentication - login only required at checkout
                const selectedItem = { ...item, quantity: currentQuantity };
                
                // Store for direct purchase (secure_order.php expects 'orderItems')
                localStorage.setItem('orderItems', JSON.stringify([selectedItem]));
                
                // Also update cart for consistency
                cart = [selectedItem];
                saveCart();
                
                showMessageBox(`Mua ngay: ${item.name} x${currentQuantity}. Chuyển đến trang đặt hàng...`, 'success');
                setTimeout(() => {
                    window.location.href = 'secure_order.php';
                }, 800);
            }
        });

        // Event listener for quantity input changes
        document.getElementById('menu-items-container').addEventListener('change', (event) => {
            const target = event.target;
            if (target.classList.contains('quantity-input')) {
                let value = parseInt(target.value);
                if (isNaN(value) || value < 1) {
                    target.value = 1; // Reset to 1 if invalid
                }
            }
        });

        // Modal quantity controls
        const modal = document.getElementById('quick-view-modal');
        if (modal) {
            modal.addEventListener('click', (event) => {
                const target = event.target;
                const modalQuantityInput = modal.querySelector('.quantity-input-modal');
                const itemId = modalQuantityInput ? modalQuantityInput.dataset.id : null;
                const item = menuItems.find(i => i.id === itemId);

                if (!item) return;

                let currentQuantity = modalQuantityInput ? parseInt(modalQuantityInput.value) : 1;

                if (target.classList.contains('increase-quantity-modal') || target.closest('.increase-quantity-modal')) {
                    currentQuantity++;
                    if (modalQuantityInput) modalQuantityInput.value = currentQuantity;
                } else if (target.classList.contains('decrease-quantity-modal') || target.closest('.decrease-quantity-modal')) {
                    if (currentQuantity > 1) {
                        currentQuantity--;
                        if (modalQuantityInput) modalQuantityInput.value = currentQuantity;
                    }
                } else if (target.id === 'modal-add-to-cart') {
                    // Authentication check is now handled inside addToCart function
                    addToCart(item, currentQuantity);
                    closeQuickViewModal();
                } else if (target.id === 'modal-buy-now') {
                    // Allow buy now without authentication - login only required at checkout
                    const selectedItem = { ...item, quantity: currentQuantity };
                    
                    // Store for direct purchase (secure_order.php expects 'orderItems')
                    localStorage.setItem('orderItems', JSON.stringify([selectedItem]));
                    
                    // Also update cart for consistency
                    cart = [selectedItem];
                    saveCart();
                    
                    showMessageBox(`Mua ngay: ${item.name} x${currentQuantity}. Chuyển đến trang đặt hàng...`, 'success');
                    closeQuickViewModal();
                    setTimeout(() => {
                        window.location.href = 'secure_order.php';
                    }, 800);
                }
            });

            modal.addEventListener('change', (event) => {
                const target = event.target;
                if (target.classList.contains('quantity-input-modal')) {
                    let value = parseInt(target.value);
                    if (isNaN(value) || value < 1) {
                        target.value = 1; // Reset to 1 if invalid
                    }
                }
            });

            // Close modal when clicking outside content or on close button
            modal.addEventListener('click', (event) => {
                if (event.target === modal || event.target.closest('.modal-close-button')) {
                    closeQuickViewModal();
                }
            });
        }
    });

    /**
     * Renders menu items to the page based on current filters and search term.
     */
    function renderMenuItems() {
        const container = document.getElementById('menu-items-container');
        if (!container) return;
        container.innerHTML = ''; // Clear existing items

        let filteredAndSortedItems = menuItems.filter(item => {
            const matchesCategory = currentCategory === 'all' || item.category === currentCategory;
            const matchesSearch = item.name.toLowerCase().includes(currentSearchTerm) ||
                                  item.description.toLowerCase().includes(currentSearchTerm);
            return matchesCategory && matchesSearch;
        });

        // Apply sorting
        if (currentSortOrder !== 'default') {
            filteredAndSortedItems.sort((a, b) => {
                if (currentSortOrder === 'price-asc') {
                    return a.price - b.price;
                } else if (currentSortOrder === 'price-desc') {
                    return b.price - a.price;
                } else if (currentSortOrder === 'name-asc') {
                    return a.name.localeCompare(b.name);
                } else if (currentSortOrder === 'name-desc') {
                    return b.name.localeCompare(a.name);
                }
                return 0;
            });
        }

        if (filteredAndSortedItems.length === 0) {
            container.innerHTML = '<p class="text-center text-gray-400">No items found matching your criteria.</p>';
            return;
        }

        filteredAndSortedItems.forEach(item => {
            const itemCard = document.createElement('div');
            itemCard.classList.add('menu-item-card', 'rounded-lg', 'overflow-hidden', 'p-6', 'relative');
            itemCard.dataset.id = item.id; // Set data-id for quick view
            itemCard.innerHTML = `
                <img src="${item.image}" alt="${item.name}" class="w-full h-64 object-cover rounded-md mb-4 shadow-md" onerror="this.onerror=null;this.src='https://placehold.co/400x300/444/ccc?text=Image+Not+Found';">
                <h3 class="text-3xl font-bold text-amber-400 mb-2">${item.name}</h3>
                <p class="text-gray-300 text-lg mb-4">
                    ${item.description.substring(0, 100)}... <!-- Truncate description for card view -->
                </p>
                <div class="flex items-center justify-between mb-4">
                    <span class="price-tag">${formatCurrency(item.price)}</span>
                    <div class="quantity-control flex items-center space-x-2">
                        <button class="decrease-quantity" data-id="${item.id}">-</button>
                        <input type="number" class="quantity-input" value="1" min="1" data-id="${item.id}">
                        <button class="increase-quantity" data-id="${item.id}">+</button>
                    </div>
                </div>
                <div class="flex justify-between space-x-4">
                    <button class="btn-action flex-1 add-to-cart" data-id="${item.id}">
                        <i class="fas fa-cart-plus mr-2"></i> Add to Cart
                    </button>
                    <button class="btn-action flex-1 buy-now" data-id="${item.id}">
                        <i class="fas fa-money-bill-wave mr-2"></i> Buy Now
                    </button>
                </div>
            `;
            container.appendChild(itemCard);
        });
    }

    /**
     * Adds an item to the cart or updates its quantity.
     * @param {object} item - The item object to add.
     * @param {number} quantity - The quantity to add.
     */
    function addToCart(item, quantity) {
        // Allow adding to cart without authentication - login only required at checkout
        const existingItemIndex = cart.findIndex(cartItem => cartItem.id === item.id);
        if (existingItemIndex > -1) {
            cart[existingItemIndex].quantity += quantity;
            showMessageBox(`Đã cập nhật số lượng ${item.name} trong giỏ hàng!`, 'success');
        } else {
            cart.push({ ...item, quantity: quantity });
            showMessageBox(`${quantity} x ${item.name} đã được thêm vào giỏ hàng! Bạn có thể tiếp tục mua sắm hoặc thanh toán.`, 'success');
        }
        saveCart();
    }

    /**
     * Opens the quick view modal with details of the selected item.
     * @param {object} item - The item object to display in the modal.
     */
    function openQuickViewModal(item) {
        const modal = document.getElementById('quick-view-modal');
        if (!modal) return;

        // Populate modal content
        document.getElementById('modal-item-image').src = item.image;
        document.getElementById('modal-item-image').alt = item.name;
        document.getElementById('modal-item-name').textContent = item.name;
        document.getElementById('modal-item-description').textContent = item.description;
        document.getElementById('modal-item-price').textContent = formatCurrency(item.price);

        // Set data-id for modal buttons and input
        modal.querySelector('.decrease-quantity-modal').dataset.id = item.id;
        modal.querySelector('.quantity-input-modal').dataset.id = item.id;
        modal.querySelector('.quantity-input-modal').value = 1; // Reset quantity to 1
        modal.querySelector('.increase-quantity-modal').dataset.id = item.id;
        document.getElementById('modal-add-to-cart').dataset.id = item.id;
        document.getElementById('modal-buy-now').dataset.id = item.id;

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Prevent scrolling
    }

    /**
     * Closes the quick view modal.
     */
    function closeQuickViewModal() {
        const modal = document.getElementById('quick-view-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = ''; // Restore scrolling
        }
    }
}

// Logic for order.html
if (window.location.pathname.endsWith('order.html')) {
    document.addEventListener('DOMContentLoaded', () => {
        // Load cart from localStorage if available
        const savedCart = localStorage.getItem('checkout_cart');
        if (savedCart) {
            cart = JSON.parse(savedCart);
            saveCart();
            localStorage.removeItem('checkout_cart');
        }
        // Allow access to order page without login - authentication only required at payment

        setupMobileMenu();
        updateCartCount();
        renderOrderSummary(); // Render items and total when page loads

        const proceedToPaymentBtn = document.getElementById('proceed-to-payment-btn');

        const customerNameInput = document.getElementById('customer-name');
        const customerPhoneInput = document.getElementById('customer-phone');
        const customerAddressInput = document.getElementById('customer-address');
        const customerInfoSection = document.getElementById('customer-info-section');
        const initialOrderTotalContainer = document.getElementById('initial-order-total-container');

        // Populate customer info fields if data exists in localStorage
        if (customerNameInput) customerNameInput.value = customerInfo.name;
        if (customerPhoneInput) customerPhoneInput.value = customerInfo.phone;
        if (customerAddressInput) customerAddressInput.value = customerInfo.address;

        // Add event listeners to save customer info as they type
        if (customerNameInput) {
            customerNameInput.addEventListener('input', (event) => {
                customerInfo.name = event.target.value;
                saveCustomerInfo();
            });
        }
        if (customerPhoneInput) {
            customerPhoneInput.addEventListener('input', (event) => {
                customerInfo.phone = event.target.value;
                saveCustomerInfo();
            });
        }
        if (customerAddressInput) {
            customerAddressInput.addEventListener('input', (event) => {
                customerInfo.address = event.target.value;
                saveCustomerInfo();
            });
        }

        if (proceedToPaymentBtn) {
            proceedToPaymentBtn.addEventListener('click', async () => {
                const currentUser = auth.getCurrentUser();
                if (!auth.isUserLoggedIn() || !currentUser || !currentUser.phone || !currentUser.fullName) {
                    localStorage.setItem('redirectAfterLogin', 'order.html');
                    showMessageBox('BẮT BUỘC: Đăng nhập để tiếp tục thanh toán.', 'info');
                    setTimeout(() => { window.location.href = 'login.html'; }, 1500);
                    return;
                }

                // Ghi chú món
                document.querySelectorAll('.order-item-card textarea').forEach(textarea => {
                    const itemId = textarea.id.replace('special-request-', '');
                    const itemInCart = cart.find(item => item.id === itemId);
                    if (itemInCart) itemInCart.specialRequest = textarea.value;
                });
                saveCart();

                // Validate (chỉ cần họ tên và SĐT, bỏ địa chỉ)
                if (!customerInfo.name?.trim()) { showMessageBox('Vui lòng nhập họ tên.', 'error'); return; }
                const phoneRegex = /^0\d{9}$/;
                if (!customerInfo.phone || !phoneRegex.test(customerInfo.phone)) { showMessageBox('SĐT không hợp lệ.', 'error'); return; }
                if (cart.length === 0) { showMessageBox('Giỏ hàng trống.', 'info'); return; }

                // Chuẩn bị dữ liệu lưu DB
                const totalAmount = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
                const orderPayload = {
                    customer_name: customerInfo.name,
                    customer_phone: customerInfo.phone,
                    customer_district: 'N/A',
                    customer_address: 'N/A',
                    cart_items: cart,
                    total_amount: totalAmount,
                    user_id: currentUser.user_id || currentUser.id || currentUser.phone
                };

                try {
                    const res = await fetch('save_order.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(orderPayload)
                    });
                    const result = await res.json();
                    if (!result.success) {
                        showMessageBox(result.message || 'Không thể lưu đơn hàng.', 'error');
                        return;
                    }

                    // Lưu localStorage cho trang QR
                    const orderDataForPayment = {
                        orderId: result.order_id,
                        customerName: customerInfo.name,
                        customerPhone: customerInfo.phone,
                        customerEmail: currentUser.email || '',
                        items: cart,
                        totalAmount
                    };
                    localStorage.setItem('current_order_id', result.order_id);
                    localStorage.setItem('current_order_data', JSON.stringify(orderDataForPayment));

                    // Clear cart và chuyển trang
                    localStorage.removeItem('cart');
                    updateCartCount();
                    // Redirect to payment page with order ID
                    window.location.href = 'payment_qr_only.html?order_id=' + encodeURIComponent(result.order_id) + '&amount=' + encodeURIComponent(totalAmount);
                } catch (e) {
                    console.error('save_order error', e);
                    showMessageBox('Không thể kết nối máy chủ. Vui lòng thử lại.', 'error');
                }
            });
        }
    });

    /**
     * Renders the order summary based on current cart items.
     * This function is for the initial order confirmation view.
     */
    function renderOrderSummary() {
        const orderItemsDetailedList = document.getElementById('order-items-detailed-list');
        const orderTotalElement = document.getElementById('order-total');
        const proceedToPaymentContainer = document.getElementById('proceed-to-payment-container');
        const customerInfoSection = document.getElementById('customer-info-section');

        if (!orderItemsDetailedList || !orderTotalElement) return;

        orderItemsDetailedList.innerHTML = ''; // Clear existing items
        let total = 0;

        // If cart is empty, display a message and hide the payment button and customer info
        if (cart.length === 0) {
            orderItemsDetailedList.innerHTML = '<p class="text-center text-gray-400">Giỏ hàng của bạn đang trống. Vui lòng thêm món ăn từ <a href="menu.html" class="text-amber-400 hover:underline">thực đơn</a>.</p>';
            orderTotalElement.textContent = formatCurrency(0);
            if (proceedToPaymentContainer) {
                proceedToPaymentContainer.classList.add('hidden'); // Hide button if cart is empty
            }
            if (customerInfoSection) {
                customerInfoSection.classList.add('hidden');
            }
            return;
        } else {
            if (proceedToPaymentContainer) {
                proceedToPaymentContainer.classList.remove('hidden'); // Show button if cart has items
            }
            if (customerInfoSection) {
                customerInfoSection.classList.remove('hidden'); // Show customer info if cart has items
            }
        }

        cart.forEach(item => {
            const itemElement = document.createElement('div');
            itemElement.classList.add('order-item-card', 'flex', 'flex-col', 'md:flex-row', 'items-center', 'p-4', 'rounded-lg', 'space-y-4', 'md:space-y-0', 'md:space-x-4');
            const itemPrice = item.price * item.quantity;
            total += itemPrice;
            itemElement.innerHTML = `
                <img src="${item.image}" alt="${item.name}" class="w-32 h-24 object-cover rounded-md flex-shrink-0" onerror="this.onerror=null;this.src='https://placehold.co/128x96/444/ccc?text=No+Image';">
                <div class="flex-1 text-center md:text-left">
                    <h3 class="text-xl font-semibold text-amber-400 mb-1">${item.name}</h3>
                    <p class="text-gray-300">Số lượng: ${item.quantity}</p>
                    <p class="text-gray-300">Đơn giá: ${formatCurrency(item.price)}</p>
                    <!-- Special Request for this item -->
                    <div class="mt-3 w-full">
                        <label for="special-request-${item.id}" class="block text-sm font-semibold text-gray-400 mb-1">Yêu cầu đặc biệt cho ${item.name}:</label>
                        <textarea id="special-request-${item.id}" rows="2" placeholder="Ví dụ: 'Không hạt', 'Thêm cay', 'Thông tin dị ứng'"
                                  class="input-field w-full p-2 text-sm rounded-lg">${item.specialRequest || ''}</textarea>
                    </div>
                </div>
                <span class="price-tag text-2xl md:self-start">${formatCurrency(itemPrice)}</span>
            `;
            orderItemsDetailedList.appendChild(itemElement);

            // Add event listener to textarea to save special request immediately
            const textarea = itemElement.querySelector(`#special-request-${item.id}`);
            if (textarea) {
                textarea.addEventListener('input', (event) => {
                    const updatedItem = cart.find(cartItem => cartItem.id === item.id);
                    if (updatedItem) {
                        updatedItem.specialRequest = event.target.value;
                        saveCart(); // Save the cart whenever a special request is updated
                    }
                });
            }
        });

        orderTotalElement.textContent = formatCurrency(total);
    }
}

// Logic for reviews.html
if (window.location.pathname.endsWith('reviews.html')) {
    document.addEventListener('DOMContentLoaded', () => {
        if (!checkLoginAndRedirect('reviews.html')) return;

        setupMobileMenu();
        updateCartCount();
        renderReviews();
        setupStarRating();

        const reviewForm = document.getElementById('review-form');
        if (reviewForm) {
            reviewForm.addEventListener('submit', (event) => {
                event.preventDefault();

                const foodRating = parseInt(document.getElementById('food-rating-value').value);
                const restaurantRating = parseInt(document.getElementById('restaurant-rating-value').value);
                const deliveryRating = parseInt(document.getElementById('delivery-rating-value').value);
                const comment = document.getElementById('comment').value.trim();

                if (foodRating === 0 || restaurantRating === 0 || deliveryRating === 0 || comment === '') {
                    showMessageBox('Vui lòng đánh giá tất cả các danh mục và để lại bình luận.', 'error');
                    return;
                }

                const currentUser = auth.getCurrentUser();
                const newReview = {
                    id: `rev${Date.now()}`, // Simple unique ID
                    userName: currentUser ? currentUser.phoneNumber : 'Khách hàng ẩn danh', // Use logged in user or default
                    foodRating: foodRating,
                    restaurantRating: restaurantRating,
                    deliveryRating: deliveryRating,
                    comment: comment,
                    date: new Date().toISOString().slice(0, 10) // YYYY-MM-DD
                };

                reviews.push(newReview);
                localStorage.setItem('reviews', JSON.stringify(reviews));
                showMessageBox('Đánh giá của bạn đã được gửi thành công!', 'success');
                reviewForm.reset(); // Clear form
                resetStarRatings(); // Reset stars
                renderReviews(); // Re-render reviews list
            });
        }
    });

    /**
     * Sets up interactive star rating functionality.
     */
    function setupStarRating() {
        document.querySelectorAll('.star-rating').forEach(ratingContainer => {
            const stars = ratingContainer.querySelectorAll('.star');
            const hiddenInput = document.getElementById(ratingContainer.id + '-value');

            stars.forEach(star => {
                star.addEventListener('click', () => {
                    const value = parseInt(star.dataset.value);
                    ratingContainer.dataset.rating = value;
                    hiddenInput.value = value;
                    updateStars(ratingContainer, value);
                });

                star.addEventListener('mouseover', () => {
                    const value = parseInt(star.dataset.value);
                    updateStars(ratingContainer, value, true);
                });

                star.addEventListener('mouseout', () => {
                    const currentRating = parseInt(ratingContainer.dataset.rating);
                    updateStars(ratingContainer, currentRating);
                });
            });
        });
    }

    /**
     * Updates the visual state of stars.
     * @param {HTMLElement} container - The star rating container.
     * @param {number} rating - The current rating value.
     * @param {boolean} isHover - True if hovering, false otherwise.
     */
    function updateStars(container, rating, isHover = false) {
        const stars = container.querySelectorAll('.star');
        stars.forEach(star => {
            const value = parseInt(star.dataset.value);
            star.classList.remove('fas', 'far', 'selected', 'hovered');
            if (value <= rating) {
                star.classList.add('fas', 'selected');
            } else {
                star.classList.add('far');
            }
            if (isHover && value <= rating) {
                star.classList.add('hovered');
            }
        });
    }

    /**
     * Resets all star rating inputs to 0.
     */
    function resetStarRatings() {
        document.querySelectorAll('.star-rating').forEach(ratingContainer => {
            ratingContainer.dataset.rating = '0';
            document.getElementById(ratingContainer.id + '-value').value = '0';
            updateStars(ratingContainer, 0);
        });
    }

    /**
     * Renders existing reviews to the page.
     */
    function renderReviews() {
        const reviewsListContainer = document.getElementById('reviews-list');
        if (!reviewsListContainer) return;

        reviewsListContainer.innerHTML = ''; // Clear existing reviews

        if (reviews.length === 0) {
            reviewsListContainer.innerHTML = '<p class="text-center text-gray-400">Chưa có đánh giá nào. Hãy là người đầu tiên chia sẻ trải nghiệm của bạn!</p>';
            return;
        }

        reviews.forEach(review => {
            const reviewCard = document.createElement('div');
            reviewCard.classList.add('review-card', 'rounded-lg', 'p-6');
            reviewCard.innerHTML = `
                <div class="flex items-center mb-4">
                    <img src="https://placehold.co/50x50/555/e0e0e0?text=${review.userName.charAt(0).toUpperCase()}" alt="User Avatar" class="w-12 h-12 rounded-full mr-4 border-2 border-amber-400">
                    <div>
                        <p class="font-semibold text-xl text-amber-400">${review.userName}</p>
                        <div class="flex text-lg text-amber-400">
                            ${'<i class="fas fa-star"></i>'.repeat(review.foodRating)}
                            ${'<i class="far fa-star"></i>'.repeat(5 - review.foodRating)}
                        </div>
                    </div>
                </div>
                <p class="text-gray-300 mb-2">"${review.comment}"</p>
                <p class="text-sm text-gray-500">Đánh giá món ăn: ${review.foodRating}/5, Đánh giá nhà hàng: ${review.restaurantRating}/5, Đánh giá giao hàng: ${review.deliveryRating}/5</p>
                <p class="text-sm text-gray-500">Đánh giá vào: ${review.date}</p>
            `;
            reviewsListContainer.appendChild(reviewCard);
        });
    }
}

// Logic for cart.html
if (window.location.pathname.endsWith('cart.html')) {
    document.addEventListener('DOMContentLoaded', () => {
        // Check for success message in URL
        const urlParams = new URLSearchParams(window.location.search);
        const paymentStatus = urlParams.get('payment');
        
        if (paymentStatus === 'success') {
            // Show success message and clear cart
            const successMessage = document.createElement('div');
            successMessage.className = 'fixed top-24 left-1/2 transform -translate-x-1/2 bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center';
            successMessage.innerHTML = `
                <i class="fas fa-check-circle mr-2 text-2xl"></i>
                <span class="font-semibold">Thanh toán thành công! Cảm ơn bạn đã đặt hàng.</span>
            `;
            document.body.appendChild(successMessage);
            
            // Remove message after 5 seconds
            setTimeout(() => {
                successMessage.remove();
                // Remove payment status from URL
                window.history.replaceState({}, document.title, window.location.pathname);
            }, 5000);
            
            // Clear cart after successful payment
            cart = [];
            saveCart();
        }
        // Allow access to cart page without login - authentication only required at payment

        setupMobileMenu();
        updateCartCount();
        renderCartItems();

        // Event delegation for cart item quantity controls and remove buttons
        document.getElementById('cart-items-list').addEventListener('click', (event) => {
            const target = event.target;
            const itemId = target.dataset.id || target.closest('button')?.dataset.id; // Check button's data-id if target is an icon inside it
            const cartItem = cart.find(item => item.id === itemId);

            if (!cartItem) return;

            if (target.classList.contains('increase-cart-quantity') || target.closest('.increase-cart-quantity')) {
                cartItem.quantity++;
                saveCart();
                renderCartItems();
            } else if (target.classList.contains('decrease-cart-quantity') || target.closest('.decrease-cart-quantity')) {
                if (cartItem.quantity > 1) {
                    cartItem.quantity--;
                    saveCart();
                    renderCartItems();
                }
            } else if (target.classList.contains('remove-from-cart') || target.closest('.remove-from-cart')) {
                removeFromCart(itemId);
            }
        });

        // Event listener for cart quantity input changes
        document.getElementById('cart-items-list').addEventListener('change', (event) => {
            const target = event.target;
            if (target.classList.contains('cart-quantity-input')) {
                const itemId = target.dataset.id;
                let value = parseInt(target.value);
                const cartItem = cart.find(item => item.id === itemId);

                if (cartItem) {
                    if (isNaN(value) || value < 1) {
                        value = 1; // Reset to 1 if invalid
                    }
                    cartItem.quantity = value;
                    saveCart();
                    renderCartItems(); // Re-render to update total
                }
            }
        });

        const proceedToCheckoutBtn = document.getElementById('proceed-to-checkout');
        if (proceedToCheckoutBtn) {
            proceedToCheckoutBtn.addEventListener('click', () => {
                if (cart.length === 0) {
                    showMessageBox('Giỏ hàng của bạn đang trống!', 'error');
                    return;
                }
                // Save cart to localStorage before redirecting
                localStorage.setItem('checkout_cart', JSON.stringify(cart));
                window.location.href = 'order.html';
            });
        }
    });

    /**
     * Renders items currently in the cart.
     */
    function renderCartItems() {
        const cartItemsListContainer = document.getElementById('cart-items-list');
        const cartSubtotalElement = document.getElementById('cart-subtotal');

        if (!cartItemsListContainer || !cartSubtotalElement) return;

        cartItemsListContainer.innerHTML = ''; // Clear existing items
        let subtotal = 0;

        if (cart.length === 0) {
            cartItemsListContainer.innerHTML = '<p class="text-center text-gray-400">Giỏ hàng của bạn đang trống. Thêm một số món ăn tinh tế từ <a href="menu.html" class="text-amber-400 hover:underline">thực đơn</a>.</p>';
            cartSubtotalElement.textContent = formatCurrency(0);
            return;
        }

        cart.forEach(item => {
            const itemElement = document.createElement('div');
            itemElement.classList.add('cart-item', 'flex', 'items-center', 'justify-between', 'p-4', 'rounded-lg');
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;

            itemElement.innerHTML = `
                <img src="${item.image}" alt="${item.name}" class="w-24 h-18 object-cover rounded-md mr-4">
                <div class="flex-1">
                    <h3 class="text-xl font-semibold text-amber-400">${item.name}</h3>
                    <p class="text-gray-300">${formatCurrency(item.price)}</p>
                </div>
                <div class="quantity-control flex items-center space-x-2 mr-4">
                    <button class="decrease-cart-quantity" data-id="${item.id}">-</button>
                    <input type="number" class="cart-quantity-input" value="${item.quantity}" min="1" data-id="${item.id}">
                    <button class="increase-cart-quantity" data-id="${item.id}">+</button>
                </div>
                <button class="btn-action bg-red-600 hover:bg-red-700 text-white remove-from-cart" data-id="${item.id}">
                    <i class="fas fa-trash-alt"></i> Gỡ bỏ
                </button>
            `;
            cartItemsListContainer.appendChild(itemElement);
        });

        cartSubtotalElement.textContent = formatCurrency(subtotal);
    }

    /**
     * Removes an item from the cart.
     * @param {string} itemId - The ID of the item to remove.
     */
    function removeFromCart(itemId) {
        cart = cart.filter(item => item.id !== itemId);
        saveCart();
        renderCartItems();
        showMessageBox('Mục đã được gỡ khỏi giỏ hàng.', 'info');
    }
}

// Logic for contact.html
if (window.location.pathname.endsWith('contact.html')) {
    document.addEventListener('DOMContentLoaded', () => {
        setupMobileMenu();
        updateCartCount();

        const contactForm = document.getElementById('contact-form');
        if (contactForm) {
            contactForm.addEventListener('submit', (event) => {
                event.preventDefault();
                // In a real app, this would send an email or store a message in a database.
                // For this example, we just simulate success.
                showMessageBox('Tin nhắn của bạn đã được gửi thành công! Chúng tôi sẽ liên hệ lại với bạn trong thời gian sớm nhất.', 'success');
                contactForm.reset();
            });
        }
    });
}

// Initial update on any page load
document.addEventListener('DOMContentLoaded', updateCartCount);
