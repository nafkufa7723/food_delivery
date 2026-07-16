<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart - FreshTable</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8f9fa; }
        
        .header { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .header .container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo { font-size: 24px; font-weight: bold; color: #ff6b35; text-decoration: none; }
        .nav a { margin-left: 25px; text-decoration: none; color: #333; font-weight: 500; }
        .nav a:hover { color: #ff6b35; }
        .btn-outline { border: 1px solid #ff6b35; color: #ff6b35 !important; padding: 8px 20px; border-radius: 25px; text-decoration: none; }
        .cart-badge { background: #ff6b35; color: white; border-radius: 50%; padding: 2px 8px; font-size: 12px; margin-left: 5px; }
        
        .cart-container { display: grid; grid-template-columns: 1fr 400px; gap: 30px; margin: 40px 0; }
        .cart-items { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .cart-header { display: grid; grid-template-columns: 3fr 1fr 1fr 0.5fr; gap: 15px; padding: 15px 0; border-bottom: 2px solid #eee; font-weight: 600; color: #666; }
        .cart-item { display: grid; grid-template-columns: 3fr 1fr 1fr 0.5fr; gap: 15px; align-items: center; padding: 20px 0; border-bottom: 1px solid #eee; transition: all 0.3s; }
        .cart-item:hover { background: #fafafa; }
        .item-info h3 { font-size: 16px; margin-bottom: 5px; }
        .item-info p { color: #888; font-size: 13px; }
        .item-price { font-weight: 600; color: #333; }
        .quantity-control { display: flex; align-items: center; gap: 10px; }
        .qty-btn { width: 30px; height: 30px; border-radius: 50%; border: 1px solid #ddd; background: white; cursor: pointer; transition: all 0.3s; }
        .qty-btn:hover { background: #ff6b35; color: white; border-color: #ff6b35; }
        .item-total { font-weight: 700; color: #ff6b35; }
        .remove-btn { color: #dc2626; cursor: pointer; font-size: 18px; text-align: center; transition: all 0.3s; }
        .remove-btn:hover { color: #991b1b; transform: scale(1.1); }
        
        /* Enhanced Order Summary Styles */
        .cart-summary { 
            background: white; 
            border-radius: 20px; 
            padding: 0; 
            position: sticky; 
            top: 100px; 
            height: fit-content; 
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .summary-header {
            background: linear-gradient(135deg, #ff6b35, #ff8c5a);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .summary-header h3 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        .summary-header p {
            font-size: 12px;
            opacity: 0.9;
        }
        .summary-body {
            padding: 20px;
        }
        .summary-row { 
            display: flex; 
            justify-content: space-between; 
            padding: 12px 0; 
            border-bottom: 1px solid #eee; 
        }
        .summary-row .label {
            color: #666;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .summary-row .label i {
            width: 20px;
            color: #ff6b35;
        }
        .summary-row .value {
            font-weight: 500;
            color: #333;
        }
        .discount-row {
            background: #f0fdf4;
            margin: 10px -20px;
            padding: 12px 20px;
            display: flex;
            justify-content: space-between;
            border-radius: 12px;
        }
        .discount-row .label {
            color: #22c55e;
        }
        .discount-row .value {
            color: #22c55e;
            font-weight: 700;
        }
        .summary-total { 
            display: flex; 
            justify-content: space-between; 
            padding: 15px 0; 
            font-size: 20px; 
            font-weight: 800; 
            color: #ff6b35; 
            border-top: 2px dashed #ff6b35; 
            margin-top: 15px;
            background: #fff5f0;
            margin: 15px -20px -20px;
            padding: 20px;
            border-radius: 0 0 20px 20px;
        }
        .checkout-btn { 
            width: 100%; 
            padding: 16px; 
            background: linear-gradient(135deg, #ff6b35, #ff8c5a);
            color: white; 
            border: none; 
            border-radius: 12px; 
            font-size: 16px; 
            font-weight: 700; 
            cursor: pointer; 
            margin-top: 20px; 
            transition: all 0.3s; 
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .checkout-btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 20px rgba(255,107,53,0.3);
        }
        .secure-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
            font-size: 11px;
            color: #888;
        }
        .secure-badge i {
            font-size: 14px;
        }
        
        .empty-cart { text-align: center; padding: 80px 20px; background: white; border-radius: 20px; }
        .empty-cart i { font-size: 80px; color: #ddd; margin-bottom: 20px; }
        .empty-cart h2 { margin-bottom: 10px; }
        .btn-browse { display: inline-block; padding: 12px 30px; background: #ff6b35; color: white; text-decoration: none; border-radius: 25px; margin-top: 20px; }
        
        .footer { background: #1a1a1a; color: #888; padding: 50px 0 20px; margin-top: 60px; text-align: center; }
        
        @media (max-width: 768px) {
            .cart-container { grid-template-columns: 1fr; }
            .cart-header { display: none; }
            .cart-item { grid-template-columns: 1fr; gap: 10px; text-align: center; }
            .quantity-control { justify-content: center; }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="container">
        <a href="index.php" class="logo">🍔 FreshTable</a>
        <div class="nav">
            <a href="index.php">Home</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="restaurant_directory.php">All Restaurants</a>
            <a href="cart.php">Cart <span class="cart-badge" id="headerCartCount">0</span></a>
            <a href="order_tracking.php">Track Order</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <span>Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                <a href="../backend/login.php?logout=1" class="btn-outline">Logout</a>
            <?php else: ?>
                <a href="../backend/login.php">Login</a>
                <a href="../backend/register.php" class="btn-outline">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="container">
    <h1 style="margin: 40px 0 20px;">🛒 Your Cart</h1>
    <div id="cartContent"></div>
</div>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 FreshTable. All rights reserved.</p>
    </div>
</footer>

<script>
    let cart = {};
    
    async function loadCart() {
        try {
            const response = await fetch('../backend/get_cart_api.php');
            const data = await response.json();
            cart = data.cart || {};
            renderCart();
            updateHeaderCartCount();
        } catch (error) {
            console.error('Error loading cart:', error);
            renderCart();
        }
    }
    
    async function updateHeaderCartCount() {
        try {
            const response = await fetch('../backend/get_cart_api.php');
            const data = await response.json();
            const cartData = data.cart || {};
            const count = Object.values(cartData).reduce((sum, item) => sum + item.quantity, 0);
            const cartCountElement = document.getElementById('headerCartCount');
            if (cartCountElement) {
                cartCountElement.textContent = count;
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }
    
    function renderCart() {
        const container = document.getElementById('cartContent');
        const cartItems = Object.values(cart);
        
        if (cartItems.length === 0) {
            container.innerHTML = `
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h2>Your cart is empty</h2>
                    <p>Looks like you haven't added any items yet</p>
                    <a href="restaurants.php" class="btn-browse">Browse Restaurants →</a>
                </div>
            `;
            return;
        }
        
        let subtotal = 0;
        let itemsHtml = '';
        
        for (let key in cart) {
            const item = cart[key];
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;
            
            itemsHtml += `
                <div class="cart-item">
                    <div class="item-info">
                        <h3>${escapeHtml(item.name)}</h3>
                        <p>${item.emoji || '🍽️'} • FreshTable</p>
                    </div>
                    <div class="item-price">${item.price} ETB</div>
                    <div class="quantity-control">
                        <button class="qty-btn" onclick="updateQuantity('${key}', -1)">−</button>
                        <span style="min-width: 30px; text-align: center;">${item.quantity}</span>
                        <button class="qty-btn" onclick="updateQuantity('${key}', 1)">+</button>
                    </div>
                    <div class="item-total">${itemTotal.toFixed(2)} ETB</div>
                    <div class="remove-btn" onclick="removeItem('${key}')"><i class="fas fa-trash"></i></div>
                </div>
            `;
        }
        
        // Calculate charges
        const deliveryFee = 50;
        const serviceFee = 30;
        const smallOrderFee = subtotal < 200 ? 40 : 0;
        const discount = subtotal > 500 ? 50 : (subtotal > 300 ? 25 : 0);
        const tax = (subtotal * 0.05);
        const total = subtotal + deliveryFee + serviceFee + smallOrderFee + tax - discount;
        
        container.innerHTML = `
            <div class="cart-container">
                <div class="cart-items">
                    <div class="cart-header">
                        <span>Item</span>
                        <span>Price</span>
                        <span>Quantity</span>
                        <span>Total</span>
                        <span></span>
                    </div>
                    ${itemsHtml}
                </div>
                <div class="cart-summary">
                    <div class="summary-header">
                        <h3><i class="fas fa-receipt"></i> Order Summary</h3>
                        <p>Review your order details</p>
                    </div>
                    <div class="summary-body">
                        <div class="summary-row">
                            <span class="label"><i class="fas fa-shopping-bag"></i> Subtotal</span>
                            <span class="value">${subtotal.toFixed(2)} ETB</span>
                        </div>
                        <div class="summary-row">
                            <span class="label"><i class="fas fa-motorcycle"></i> Delivery Fee</span>
                            <span class="value">${deliveryFee} ETB</span>
                        </div>
                        <div class="summary-row">
                            <span class="label"><i class="fas fa-concierge-bell"></i> Service Fee</span>
                            <span class="value">${serviceFee} ETB</span>
                        </div>
                        ${smallOrderFee > 0 ? `
                        <div class="summary-row">
                            <span class="label"><i class="fas fa-exclamation-triangle"></i> Small Order Fee</span>
                            <span class="value">${smallOrderFee} ETB</span>
                        </div>
                        ` : ''}
                        <div class="summary-row">
                            <span class="label"><i class="fas fa-chart-line"></i> Tax (5%)</span>
                            <span class="value">${tax.toFixed(2)} ETB</span>
                        </div>
                        ${discount > 0 ? `
                        <div class="discount-row">
                            <span class="label"><i class="fas fa-tag"></i> Discount Applied!</span>
                            <span class="value">- ${discount} ETB</span>
                        </div>
                        ` : ''}
                        <div class="summary-total">
                            <span><i class="fas fa-credit-card"></i> Total Amount</span>
                            <span>${total.toFixed(2)} ETB</span>
                        </div>
                        <button class="checkout-btn" onclick="proceedToCheckout()">
                            <i class="fas fa-arrow-right"></i> Proceed to Checkout
                        </button>
                        <div class="secure-badge">
                            <i class="fas fa-lock"></i> Secure Checkout
                            <i class="fas fa-credit-card"></i> Multiple Payments
                            <i class="fas fa-headset"></i> 24/7 Support
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
    
    async function updateQuantity(key, change) {
        if (cart[key]) {
            cart[key].quantity += change;
            if (cart[key].quantity <= 0) {
                delete cart[key];
            }
            await saveCart();
        }
    }
    
    async function removeItem(key) {
        delete cart[key];
        await saveCart();
    }
    
    async function saveCart() {
        try {
            const response = await fetch('../backend/update_cart_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart: cart })
            });
            const result = await response.json();
            if (result.success) {
                renderCart();
                updateHeaderCartCount();
            }
        } catch (error) {
            console.error('Error saving cart:', error);
        }
    }
    
    function proceedToCheckout() {
        if (Object.keys(cart).length === 0) {
            alert('Your cart is empty');
            return;
        }
        window.location.href = 'checkout.php';
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    loadCart();
</script>
</body>
</html>