<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';

if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - FreshTable</title>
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
        
        .checkout-container { display: grid; grid-template-columns: 1fr 420px; gap: 30px; margin: 40px 0; }
        .checkout-form { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .form-section { margin-bottom: 30px; border-bottom: 1px solid #eee; padding-bottom: 25px; }
        .form-section:last-child { border-bottom: none; padding-bottom: 0; }
        .form-section h3 { margin-bottom: 20px; color: #333; display: flex; align-items: center; gap: 10px; }
        .form-section h3 i { color: #ff6b35; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #555; }
        .form-group input, .form-group textarea, .form-group select { 
            width: 100%; padding: 12px 15px; border: 2px solid #e5e7eb; border-radius: 12px; 
            font-size: 14px; transition: all 0.3s; font-family: inherit;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { 
            outline: none; border-color: #ff6b35; box-shadow: 0 0 0 3px rgba(255,107,53,0.1);
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        
        .payment-methods { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px; }
        .payment-option { 
            padding: 20px; border: 2px solid #e5e7eb; border-radius: 16px; 
            cursor: pointer; text-align: center; transition: all 0.3s; background: white;
        }
        .payment-option:hover { border-color: #ff6b35; transform: translateY(-2px); }
        .payment-option.selected { border-color: #ff6b35; background: #fff5f0; }
        .payment-option i { font-size: 32px; margin-bottom: 10px; display: block; }
        .payment-option .method-name { font-weight: 700; font-size: 16px; }
        .payment-option .method-desc { font-size: 11px; color: #888; margin-top: 4px; }
        
        /* Payment Instruction Box */
        .payment-instructions { 
            background: #fef3c7; 
            border-radius: 16px; 
            padding: 20px; 
            margin-top: 20px; 
            display: none; 
            border: 1px solid #fde68a;
            animation: slideDown 0.3s ease;
        }
        .payment-instructions.show { display: block; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .payment-instructions h4 { color: #d97706; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
        .payment-instructions .instruction-content { font-size: 14px; color: #92400e; line-height: 1.6; }
        .payment-instructions .account-details { 
            background: white; 
            border-radius: 12px; 
            padding: 12px; 
            margin: 12px 0; 
            font-family: monospace;
            font-size: 13px;
        }
        .proof-upload { margin-top: 15px; }
        .proof-upload label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .proof-upload input[type="file"] { 
            padding: 10px; 
            border: 1px dashed #ff6b35; 
            background: #fff5f0;
            cursor: pointer;
        }
        .preview-image { margin-top: 10px; max-width: 200px; display: none; }
        .preview-image img { width: 100%; border-radius: 8px; border: 1px solid #ddd; }
        
        .order-summary { 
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
            background: linear-gradient(135deg, #1a1a1a, #2d2d2d);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .summary-header h3 { font-size: 18px; margin-bottom: 5px; }
        .summary-header p { font-size: 11px; opacity: 0.7; }
        .summary-items { max-height: 300px; overflow-y: auto; padding: 15px; border-bottom: 1px solid #eee; }
        .summary-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
        .summary-item-info { flex: 1; }
        .summary-item-name { font-size: 14px; font-weight: 500; margin-bottom: 3px; }
        .summary-item-meta { font-size: 11px; color: #888; }
        .summary-item-price { font-weight: 600; color: #ff6b35; font-size: 14px; }
        .summary-details { padding: 20px; }
        .summary-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; }
        .summary-row .label { color: #666; display: flex; align-items: center; gap: 8px; }
        .summary-row .label i { width: 18px; color: #ff6b35; font-size: 13px; }
        .summary-row .value { font-weight: 500; color: #333; }
        .discount-row { background: #f0fdf4; margin: 10px -20px; padding: 12px 20px; display: flex; justify-content: space-between; border-radius: 12px; }
        .discount-row .label { color: #22c55e; }
        .discount-row .value { color: #22c55e; font-weight: 700; }
        .summary-total { display: flex; justify-content: space-between; padding: 15px 0; font-size: 18px; font-weight: 800; color: #ff6b35; border-top: 2px dashed #ff6b35; margin-top: 10px; background: #fff5f0; margin: 15px -20px -20px; padding: 20px; border-radius: 0 0 20px 20px; }
        .place-order-btn { width: 100%; padding: 16px; background: linear-gradient(135deg, #22c55e, #16a34a); color: white; border: none; border-radius: 12px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 20px; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .place-order-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(34,197,94,0.3); }
        .place-order-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        .secure-badge { display: flex; align-items: center; justify-content: center; gap: 15px; margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; font-size: 10px; color: #888; }
        
        /* Toast Notification */
        .toast { 
            position: fixed; 
            bottom: 20px; 
            right: 20px; 
            background: white; 
            padding: 12px 20px; 
            border-radius: 10px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.2); 
            z-index: 9999; 
            animation: slideIn 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        
        .footer { background: #1a1a1a; color: #888; padding: 50px 0 20px; margin-top: 60px; text-align: center; }
        
        @media (max-width: 768px) { 
            .checkout-container { grid-template-columns: 1fr; }
            .payment-methods { grid-template-columns: 1fr 1fr; }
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
            <a href="cart.php">Cart</a>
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
    <h1 style="margin: 40px 0 20px;">📋 Checkout</h1>
    
    <div class="checkout-container">
        <div class="checkout-form">
            <div class="form-section">
                <h3><i class="fas fa-user"></i> Delivery Information</h3>
                <div class="form-row">
                    <div class="form-group"><label>Full Name *</label><input type="text" id="fullName" placeholder="John Doe" value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Phone Number *</label><input type="tel" id="phone" placeholder="+251 XXX XXX XXX"></div>
                </div>
                <div class="form-group"><label>Email Address *</label><input type="email" id="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($_SESSION['user'] ?? ''); ?>"></div>
                <div class="form-group"><label>Delivery Address *</label><textarea id="address" rows="3" placeholder="Street, Building, Floor, Apartment"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>City</label><input type="text" id="city" placeholder="Addis Ababa" value="Addis Ababa"></div>
                    <div class="form-group"><label>Area / Kebele</label><input type="text" id="area" placeholder="Bole, Kazanchis, etc."></div>
                </div>
            </div>
            
            <div class="form-section">
                <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                <div class="payment-methods">
                    <div class="payment-option selected" onclick="selectPayment(this, 'cash', 'Cash on Delivery', 'Pay when your food arrives. No advance payment needed.')">
                        <i class="fas fa-money-bill-wave"></i>
                        <div class="method-name">Cash on Delivery</div>
                        <div class="method-desc">Pay when you receive</div>
                    </div>
                    <div class="payment-option" onclick="selectPayment(this, 'card', 'Credit / Debit Card', 'Pay securely using your card. You will be redirected to payment gateway.')">
                        <i class="fab fa-cc-visa"></i>
                        <div class="method-name">Card Payment</div>
                        <div class="method-desc">Visa, Mastercard</div>
                    </div>
                    <div class="payment-option" onclick="selectPayment(this, 'telebirr', 'TeleBirr', 'Pay using TeleBirr mobile money. Send payment to the number below.')">
                        <i class="fas fa-mobile-alt"></i>
                        <div class="method-name">TeleBirr</div>
                        <div class="method-desc">Mobile money</div>
                    </div>
                    <div class="payment-option" onclick="selectPayment(this, 'cbe', 'CBE Birr', 'Pay using CBE Birr. Transfer to the account details below.')">
                        <i class="fas fa-university"></i>
                        <div class="method-name">CBE Birr</div>
                        <div class="method-desc">Commercial Bank</div>
                    </div>
                </div>
                
                <!-- Payment Instructions Box -->
                <div id="paymentInstructions" class="payment-instructions">
                    <h4><i class="fas fa-info-circle"></i> <span id="instructionTitle">Cash on Delivery</span></h4>
                    <div class="instruction-content" id="instructionContent">
                        Pay with cash when your food arrives at your doorstep. No advance payment required.
                    </div>
                    <div id="accountDetails" class="account-details" style="display: none;"></div>
                    
                    <!-- Proof Upload Section (for non-cash payments) -->
                    <div id="proofUploadSection" class="proof-upload" style="display: none;">
                        <label><i class="fas fa-upload"></i> Upload Payment Proof/Screenshot</label>
                        <input type="file" id="proofImage" accept="image/*" onchange="previewImage(this)">
                        <div class="preview-image" id="imagePreview"></div>
                        <div class="form-group" style="margin-top: 10px;">
                            <label>Transaction ID / Reference Number *</label>
                            <input type="text" id="transactionId" placeholder="Enter transaction ID from your payment">
                        </div>
                        <div class="form-group">
                            <label>Additional Notes (Optional)</label>
                            <textarea id="paymentNotes" rows="2" placeholder="Any additional information about your payment..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="order-summary" id="orderSummary">
            <!-- Dynamic content will be loaded here -->
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 FreshTable. All rights reserved.</p>
    </div>
</footer>

<script>
    let cart = <?php echo json_encode($_SESSION['cart'] ?? []); ?>;
    let selectedPayment = 'cash';
    let selectedPaymentData = null;
    
    // Payment method configurations
    const paymentConfigs = {
        cash: {
            title: 'Cash on Delivery',
            instructions: 'Pay with cash when your food arrives at your doorstep. No advance payment required.',
            requiresProof: false,
            accountDetails: ''
        },
        card: {
            title: 'Card Payment',
            instructions: 'Complete your payment securely using our payment gateway. Click "Place Order" to proceed to the secure payment page.',
            requiresProof: false,
            accountDetails: 'You will be redirected to the secure payment page after placing your order.'
        },
        telebirr: {
            title: 'TeleBirr Payment',
            instructions: 'Send the payment to the official TeleBirr account below. Then upload your payment screenshot for verification.',
            requiresProof: true,
            accountDetails: '📱 TeleBirr Number: <strong>+251 911 111 111</strong><br>📌 Account Name: <strong>FreshTable Foods</strong><br>💰 Amount: Total order amount<br>📝 Reference: Use your Order Number'
        },
        cbe: {
            title: 'CBE Birr Payment',
            instructions: 'Transfer the payment to our CBE Birr account. Upload the transaction screenshot for verification.',
            requiresProof: true,
            accountDetails: '🏦 Bank: <strong>Commercial Bank of Ethiopia</strong><br>📋 Account Name: <strong>FreshTable Foods PLC</strong><br>🔢 Account Number: <strong>1000 12345678</strong><br>🏛️ Branch: <strong>Bole Branch</strong><br>📝 Reference: Use your Order Number'
        }
    };
    
    function selectPayment(el, method, name, instructions) {
        selectedPayment = method;
        selectedPaymentData = paymentConfigs[method];
        
        // Update UI
        document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
        el.classList.add('selected');
        
        // Show instructions
        const instructionsDiv = document.getElementById('paymentInstructions');
        const proofSection = document.getElementById('proofUploadSection');
        const accountDetailsDiv = document.getElementById('accountDetails');
        
        instructionsDiv.classList.add('show');
        document.getElementById('instructionTitle').innerHTML = `<i class="fas fa-info-circle"></i> ${selectedPaymentData.title} Instructions`;
        document.getElementById('instructionContent').innerHTML = selectedPaymentData.instructions;
        
        if (selectedPaymentData.accountDetails) {
            accountDetailsDiv.innerHTML = selectedPaymentData.accountDetails;
            accountDetailsDiv.style.display = 'block';
        } else {
            accountDetailsDiv.style.display = 'none';
        }
        
        if (selectedPaymentData.requiresProof) {
            proofSection.style.display = 'block';
        } else {
            proofSection.style.display = 'none';
            // Clear proof fields when hidden
            document.getElementById('proofImage').value = '';
            document.getElementById('transactionId').value = '';
            document.getElementById('paymentNotes').value = '';
            document.getElementById('imagePreview').style.display = 'none';
        }
    }
    
    function previewImage(input) {
        const preview = document.getElementById('imagePreview');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.innerHTML = `<img src="${e.target.result}" alt="Payment Proof">`;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}" style="color: ${type === 'success' ? '#22c55e' : '#ef4444'}; margin-right: 8px;"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }
    
    function renderOrderSummary() {
        let subtotal = 0;
        let itemsHtml = '';
        
        for (let key in cart) {
            const item = cart[key];
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;
            
            itemsHtml += `
                <div class="summary-item">
                    <div class="summary-item-info">
                        <div class="summary-item-name">${escapeHtml(item.name)}</div>
                        <div class="summary-item-meta">${item.emoji || '🍽️'} • Quantity: ${item.quantity}</div>
                    </div>
                    <div class="summary-item-price">${itemTotal.toFixed(2)} ETB</div>
                </div>
            `;
        }
        
        const deliveryFee = 50;
        const serviceFee = 30;
        const smallOrderFee = subtotal < 200 ? 40 : 0;
        const discount = subtotal > 500 ? 50 : (subtotal > 300 ? 25 : 0);
        const tax = (subtotal * 0.05);
        const total = subtotal + deliveryFee + serviceFee + smallOrderFee + tax - discount;
        
        const summaryHtml = `
            <div class="summary-header">
                <h3><i class="fas fa-receipt"></i> Order Summary</h3>
                <p>${Object.keys(cart).length} item(s) in your cart</p>
            </div>
            <div class="summary-items">
                ${itemsHtml}
            </div>
            <div class="summary-details">
                <div class="summary-row"><span class="label"><i class="fas fa-shopping-bag"></i> Subtotal</span><span class="value">${subtotal.toFixed(2)} ETB</span></div>
                <div class="summary-row"><span class="label"><i class="fas fa-motorcycle"></i> Delivery Fee</span><span class="value">${deliveryFee} ETB</span></div>
                <div class="summary-row"><span class="label"><i class="fas fa-concierge-bell"></i> Service Fee</span><span class="value">${serviceFee} ETB</span></div>
                ${smallOrderFee > 0 ? `<div class="summary-row"><span class="label"><i class="fas fa-exclamation-triangle"></i> Small Order Fee</span><span class="value">${smallOrderFee} ETB</span></div>` : ''}
                <div class="summary-row"><span class="label"><i class="fas fa-chart-line"></i> Tax (5%)</span><span class="value">${tax.toFixed(2)} ETB</span></div>
                ${discount > 0 ? `<div class="discount-row"><span class="label"><i class="fas fa-tag"></i> Discount Applied!</span><span class="value">- ${discount} ETB</span></div>` : ''}
                <div class="summary-total"><span><i class="fas fa-credit-card"></i> Total Amount</span><span>${total.toFixed(2)} ETB</span></div>
                <button class="place-order-btn" onclick="placeOrder()"><i class="fas fa-check-circle"></i> Place Order</button>
                <div class="secure-badge"><i class="fas fa-lock"></i> Secure Transaction <i class="fas fa-history"></i> 24/7 Support</div>
            </div>
        `;
        
        document.getElementById('orderSummary').innerHTML = summaryHtml;
    }
    
    async function placeOrder() {
        const name = document.getElementById('fullName').value;
        const phone = document.getElementById('phone').value;
        const email = document.getElementById('email').value;
        const address = document.getElementById('address').value;
        const city = document.getElementById('city').value;
        const area = document.getElementById('area').value;
        
        if (!name || !phone || !email || !address) {
            showToast('Please fill in all required fields', 'error');
            return;
        }
        
        if (!selectedPayment) {
            showToast('Please select a payment method', 'error');
            return;
        }
        
        // For non-cash payments, validate proof upload
        if (selectedPayment !== 'cash' && paymentConfigs[selectedPayment]?.requiresProof) {
            const proofFile = document.getElementById('proofImage').files[0];
            const transactionId = document.getElementById('transactionId').value;
            
            if (!proofFile) {
                showToast('Please upload payment proof/screenshot', 'error');
                return;
            }
            
            if (!transactionId) {
                showToast('Please enter transaction ID/reference number', 'error');
                return;
            }
            
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/heic'];
            if (!allowedTypes.includes(proofFile.type)) {
                showToast('Invalid file type. Please upload JPEG or PNG image', 'error');
                return;
            }
            
            // Validate file size (max 5MB)
            if (proofFile.size > 5 * 1024 * 1024) {
                showToast('File too large. Maximum size is 5MB', 'error');
                return;
            }
        }
        
        // Calculate totals
        let subtotal = 0;
        for (let key in cart) {
            subtotal += cart[key].price * cart[key].quantity;
        }
        const deliveryFee = 50;
        const serviceFee = 30;
        const smallOrderFee = subtotal < 200 ? 40 : 0;
        const discount = subtotal > 500 ? 50 : (subtotal > 300 ? 25 : 0);
        const tax = (subtotal * 0.05);
        const total = subtotal + deliveryFee + serviceFee + smallOrderFee + tax - discount;
        
        const itemsSummary = Object.values(cart).map(item => `${item.name} x${item.quantity}`).join(', ');
        const orderNumber = 'QB-' + Math.floor(Math.random() * 9000 + 1000);
        
        // Prepare form data for API
        const formData = new FormData();
        formData.append('order_number', orderNumber);
        formData.append('customer_name', name);
        formData.append('customer_phone', phone);
        formData.append('customer_email', email);
        formData.append('delivery_address', address + ', ' + city + ', ' + area);
        formData.append('items_summary', itemsSummary);
        formData.append('total_price', total);
        formData.append('payment_method', selectedPayment);
        
        // For non-cash payments, include proof
        if (selectedPayment !== 'cash') {
            const proofFile = document.getElementById('proofImage').files[0];
            const transactionId = document.getElementById('transactionId').value;
            const paymentNotes = document.getElementById('paymentNotes').value;
            
            formData.append('proof_image', proofFile);
            formData.append('transaction_id', transactionId);
            formData.append('payment_notes', paymentNotes);
            formData.append('payment_status', 'pending');
            formData.append('status', 'pending');
        } else {
            formData.append('payment_status', 'cash_on_delivery');
            formData.append('status', 'pending');
        }
        
        formData.append('eta_minutes', Math.floor(Math.random() * 30 + 20));
        
        // Show loading state
        const btn = document.querySelector('.place-order-btn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btn.disabled = true;
        
        try {
            const response = await fetch('../backend/process_payment.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.success) {
                // Clear cart
                cart = {};
                await fetch('../backend/update_cart_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ cart: cart })
                });
                
                showToast(result.message, 'success');
                
                if (selectedPayment === 'card') {
                    // Simulate redirect to payment gateway
                    setTimeout(() => {
                        window.location.href = `order_tracking.php?order_id=${orderNumber}`;
                    }, 2000);
                } else {
                    setTimeout(() => {
                        window.location.href = `order_tracking.php?order_id=${orderNumber}`;
                    }, 1500);
                }
            } else {
                showToast(result.message || 'Error placing order', 'error');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            showToast('Failed to place order. Please try again.', 'error');
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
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
    
    // Initialize default selection (Cash on Delivery)
    selectPayment(document.querySelector('.payment-option'), 'cash', 'Cash on Delivery', 'Pay when your food arrives. No advance payment needed.');
    renderOrderSummary();
</script>
</body>
</html>