/**
 * Royal Spice Restaurant Management System - Frontend Interactivity
 */

document.addEventListener('DOMContentLoaded', function() {
    // 1. Menu Category Filtering & Live Search
    initMenuFilter();

    // 2. POS Order Cart Initialization
    initPOSCart();

    // 3. Modal Controllers
    initModals();

    // 4. Live Clock Widget
    initLiveClock();
});

/**
 * Live Clock Update Helper
 */
function initLiveClock() {
    const clockEl = document.getElementById('liveClock');
    if (!clockEl) return;

    function update() {
        const now = new Date();
        const options = { weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
        clockEl.textContent = now.toLocaleDateString('en-US', options);
    }
    update();
    setInterval(update, 1000);
}

/**
 * Filter menu items by category tab or live search text
 */
function initMenuFilter() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    const searchInput = document.getElementById('menuSearch');
    const foodCards = document.querySelectorAll('.food-card');

    if (!foodCards.length) return;

    let activeCategory = 'all';
    let searchQuery = '';

    function filterCards() {
        foodCards.forEach(card => {
            const category = card.dataset.category || '';
            const title = (card.dataset.name || '').toLowerCase();
            
            const matchesCategory = (activeCategory === 'all' || category.toLowerCase() === activeCategory.toLowerCase());
            const matchesSearch = title.includes(searchQuery);

            if (matchesCategory && matchesSearch) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            tabBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            activeCategory = this.dataset.category;
            filterCards();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            searchQuery = this.value.toLowerCase().trim();
            filterCards();
        });
    }
}

/**
 * POS Cart System
 */
let cart = [];

function initPOSCart() {
    const cartContainer = document.getElementById('cartItems');
    if (!cartContainer) return;

    window.addToCart = function(id, name, price) {
        price = parseFloat(price);
        const existingItem = cart.find(item => item.id === id);

        if (existingItem) {
            existingItem.quantity += 1;
        } else {
            cart.push({ id: id, name: name, price: price, quantity: 1 });
        }
        renderCart();
    };

    window.updateQty = function(id, delta) {
        const itemIndex = cart.findIndex(item => item.id === id);
        if (itemIndex > -1) {
            cart[itemIndex].quantity += delta;
            if (cart[itemIndex].quantity <= 0) {
                cart.splice(itemIndex, 1);
            }
        }
        renderCart();
    };

    function renderCart() {
        const cartItemsEl = document.getElementById('cartItems');
        const subtotalEl = document.getElementById('cartSubtotal');
        const taxEl = document.getElementById('cartTax');
        const grandTotalEl = document.getElementById('cartGrandTotal');
        const itemsInput = document.getElementById('cartItemsInput');
        const placeOrderBtn = document.getElementById('placeOrderBtn');

        if (!cartItemsEl) return;

        if (cart.length === 0) {
            cartItemsEl.innerHTML = '<p class="text-muted text-center" style="padding:20px; font-size:13px;">No items selected yet. Click food items to add to cart.</p>';
            subtotalEl.textContent = '₹0.00';
            taxEl.textContent = '₹0.00';
            grandTotalEl.textContent = '₹0.00';
            if (itemsInput) itemsInput.value = '';
            if (placeOrderBtn) placeOrderBtn.disabled = true;
            return;
        }

        let html = '';
        let subtotal = 0;

        cart.forEach(item => {
            const itemSubtotal = item.price * item.quantity;
            subtotal += itemSubtotal;

            html += `
                <div class="cart-item">
                    <div>
                        <div class="cart-item-title">${escapeHtml(item.name)}</div>
                        <div class="cart-item-price">₹${item.price.toFixed(2)} × ${item.quantity} = ₹${itemSubtotal.toFixed(2)}</div>
                    </div>
                    <div class="qty-controls">
                        <button type="button" class="btn-qty" onclick="updateQty(${item.id}, -1)">-</button>
                        <span class="qty-num">${item.quantity}</span>
                        <button type="button" class="btn-qty" onclick="updateQty(${item.id}, 1)">+</button>
                    </div>
                </div>
            `;
        });

        const tax = subtotal * 0.05; // 5% GST
        const grandTotal = subtotal + tax;

        cartItemsEl.innerHTML = html;
        subtotalEl.textContent = '₹' + subtotal.toFixed(2);
        taxEl.textContent = '₹' + tax.toFixed(2);
        grandTotalEl.textContent = '₹' + grandTotal.toFixed(2);

        if (itemsInput) {
            itemsInput.value = JSON.stringify(cart);
        }
        if (placeOrderBtn) {
            placeOrderBtn.disabled = false;
        }
    }
}

/**
 * Modal Handling
 */
function initModals() {
    window.openModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
        }
    };

    window.closeModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
        }
    };

    // Edit item modal populate helper
    window.openEditMenuModal = function(id, name, category, price, description, availability) {
        document.getElementById('edit_item_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_category').value = category;
        document.getElementById('edit_price').value = price;
        document.getElementById('edit_description').value = description;
        document.getElementById('edit_availability').value = availability;
        openModal('editMenuModal');
    };

    // Open Pay Bill modal helper
    window.openPayModal = function(billId, orderNum, amount) {
        document.getElementById('pay_bill_id').value = billId;
        document.getElementById('pay_order_num').textContent = orderNum;
        document.getElementById('pay_amount').textContent = '₹' + parseFloat(amount).toFixed(2);
        openModal('payBillModal');
    };
}

/**
 * Thermal Print Receipt Helper
 */
function printReceipt() {
    window.print();
}

/**
 * Helper to escape HTML characters
 */
function escapeHtml(text) {
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}
