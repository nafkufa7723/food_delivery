<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';

// Get order ID from URL or session
$order_id = $_GET['order_id'] ?? $_SESSION['last_order_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order - FreshTable</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .header { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .container { max-width: 800px; margin: 0 auto; padding: 0 20px; }
        .header .container { display: flex; justify-content: space-between; align-items: center; height: 70px; max-width: 1200px; }
        .logo { font-size: 24px; font-weight: bold; color: #ff6b35; text-decoration: none; }
        .nav a { margin-left: 25px; text-decoration: none; color: #333; font-weight: 500; }
        .nav a:hover { color: #ff6b35; }
        .btn-outline { border: 1px solid #ff6b35; color: #ff6b35 !important; padding: 8px 20px; border-radius: 25px; text-decoration: none; }
        
        .tracking-container {
            background: white;
            border-radius: 30px;
            padding: 40px;
            margin: 40px 0;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        }
        
        .order-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .order-id {
            background: #f8f9fa;
            display: inline-block;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 14px;
            color: #666;
            margin-top: 10px;
        }
        
        .track-input {
            margin: 30px 0;
            display: flex;
            gap: 10px;
        }
        
        .track-input input {
            flex: 1;
            padding: 14px 18px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 14px;
            outline: none;
        }
        
        .track-input input:focus {
            border-color: #ff6b35;
        }
        
        .track-input button {
            padding: 14px 28px;
            background: #ff6b35;
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .track-input button:hover {
            background: #e55a2b;
            transform: translateY(-2px);
        }
        
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin: 50px 0;
            position: relative;
        }
        
        .progress-steps::before {
            content: '';
            position: absolute;
            top: 30px;
            left: 10%;
            right: 10%;
            height: 4px;
            background: #e5e7eb;
            z-index: 1;
        }
        
        .step {
            text-align: center;
            flex: 1;
            position: relative;
            z-index: 2;
        }
        
        .step-icon {
            width: 60px;
            height: 60px;
            background: white;
            border: 3px solid #e5e7eb;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 24px;
            transition: all 0.3s;
        }
        
        .step.completed .step-icon {
            border-color: #22c55e;
            background: #22c55e;
            color: white;
        }
        
        .step.active .step-icon {
            border-color: #ff6b35;
            background: #ff6b35;
            color: white;
            animation: pulse 1.5s ease infinite;
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255,107,53,0.4); }
            50% { box-shadow: 0 0 0 10px rgba(255,107,53,0); }
        }
        
        .step-label {
            font-size: 12px;
            font-weight: 600;
            color: #9ca3af;
        }
        
        .step.completed .step-label,
        .step.active .step-label {
            color: #374151;
        }
        
        .step.active .step-label {
            color: #ff6b35;
        }
        
        .eta-box {
            background: #f8f9fa;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }
        
        .eta-time {
            font-size: 32px;
            font-weight: 700;
            color: #ff6b35;
        }
        
        .delivery-info {
            background: linear-gradient(135deg, #ff6b35, #ff8c5a);
            border-radius: 20px;
            padding: 20px;
            margin: 20px 0;
            color: white;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .driver-avatar {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        
        .driver-info {
            flex: 1;
        }
        
        .driver-info h4 {
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        .call-btn {
            background: white;
            color: #ff6b35;
            padding: 8px 16px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        
        .back-btn {
            display: inline-block;
            padding: 12px 30px;
            background: #374151;
            color: white;
            text-decoration: none;
            border-radius: 25px;
            margin-top: 20px;
        }
        
        .footer { background: #1a1a1a; color: #888; padding: 40px 0 20px; margin-top: 40px; text-align: center; }
        
        @media (max-width: 600px) {
            .tracking-container { padding: 25px; }
            .step-icon { width: 45px; height: 45px; font-size: 18px; }
            .step-label { font-size: 9px; }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="container" style="max-width: 1200px;">
        <a href="index.php" class="logo">🍔 FreshTable</a>
        <div class="nav">
            <a href="index.php">Home</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="restaurant_directory.php">All Restaurants</a>
            <a href="cart.php">Cart</a>
            <a href="order_tracking.php">Track Order</a>
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="../backend/admin_dashboard.php" style="background: #ff6b35; color: white; padding: 8px 15px; border-radius: 25px;">
                    <i class="fas fa-crown"></i> Admin Panel
                </a>
            <?php endif; ?>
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
    <div class="tracking-container">
        <div class="order-header">
            <h1><i class="fas fa-scooter"></i> Track Your Order</h1>
            <p>Enter your order number to see real-time status</p>
        </div>
        
        <div class="track-input">
            <input type="text" id="orderNumberInput" placeholder="Enter Order Number (e.g., QB-1234)" value="<?php echo htmlspecialchars($order_id ?? ''); ?>">
            <button onclick="trackOrder()">Track Order →</button>
        </div>
        
        <div id="trackingResult" style="display: none;"></div>
        
        <div id="noOrderMessage" style="text-align: center; padding: 40px; <?php echo $order_id ? 'display: none;' : ''; ?>">
            <i class="fas fa-search" style="font-size: 64px; color: #ddd; margin-bottom: 20px; display: block;"></i>
            <h3>No order to track</h3>
            <p>Enter an order number above to see its status</p>
            <a href="restaurants.php" class="back-btn" style="background: #ff6b35;">Browse Restaurants →</a>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 FreshTable. All rights reserved.</p>
    </div>
</footer>

<script>
    let statusInterval = null;
    
    async function trackOrder() {
        const orderNumber = document.getElementById('orderNumberInput').value.trim();
        if (!orderNumber) {
            alert('Please enter an order number');
            return;
        }
        
        const resultDiv = document.getElementById('trackingResult');
        resultDiv.style.display = 'block';
        resultDiv.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin"></i> Loading order details...</div>';
        document.getElementById('noOrderMessage').style.display = 'none';
        
        await fetchOrderStatus(orderNumber);
        
        if (statusInterval) clearInterval(statusInterval);
        statusInterval = setInterval(() => fetchOrderStatus(orderNumber), 10000);
    }
    
    async function fetchOrderStatus(orderNumber) {
        try {
            const response = await fetch(`../backend/order_status_api.php?order_number=${orderNumber}`);
            const data = await response.json();
            
            if (data.error || data.status === 'Not Found') {
                document.getElementById('trackingResult').innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #f59e0b; margin-bottom: 20px;"></i>
                        <h3>Order Not Found</h3>
                        <p>No order found with number: ${orderNumber}</p>
                    </div>
                `;
                if (statusInterval) clearInterval(statusInterval);
                return;
            }
            
            renderTrackingResult(data, orderNumber);
            
            if (data.status === 'Delivered' && statusInterval) {
                clearInterval(statusInterval);
                statusInterval = null;
            }
        } catch (error) {
            console.error('Error:', error);
            document.getElementById('trackingResult').innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-exclamation-circle" style="font-size: 48px; color: #dc2626; margin-bottom: 20px;"></i>
                    <h3>Error Loading Order</h3>
                    <p>Could not fetch order details.</p>
                </div>
            `;
        }
    }
    
    function renderTrackingResult(data, orderNumber) {
        const status = data.status || 'Pending';
        const steps = ['Pending', 'Preparing', 'Out for delivery', 'Delivered'];
        let currentStep = steps.indexOf(status);
        if (currentStep === -1) currentStep = 0;
        
        const stepsHtml = steps.map((step, index) => {
            let stepClass = '';
            if (index < currentStep) stepClass = 'completed';
            if (index === currentStep) stepClass = 'active';
            
            let icon = step === 'Pending' ? '📋' : step === 'Preparing' ? '🍳' : step === 'Out for delivery' ? '🛵' : '✅';
            
            return `<div class="step ${stepClass}"><div class="step-icon">${icon}</div><div class="step-label">${step}</div></div>`;
        }).join('');
        
        document.getElementById('trackingResult').innerHTML = `
            <div class="order-header">
                <h2>Order #${orderNumber}</h2>
                <span class="order-id">Status: ${status}</span>
            </div>
            <div class="progress-steps">${stepsHtml}</div>
            <div class="eta-box"><div class="eta-time">${data.eta_minutes || '20-30'} min</div><div>Estimated Delivery</div></div>
            <div class="delivery-info">
                <div class="driver-avatar"><i class="fas fa-motorcycle"></i></div>
                <div class="driver-info"><h4>${data.driver?.name || 'Assigning driver...'}</h4><p>Delivery Partner</p></div>
                ${data.driver?.phone ? `<a href="tel:${data.driver.phone}" class="call-btn"><i class="fas fa-phone-alt"></i> Call</a>` : ''}
            </div>
            <div style="text-align: center;"><a href="restaurants.php" class="back-btn" style="background: #ff6b35;">Order Again →</a></div>
        `;
    }
    
    if (document.getElementById('orderNumberInput').value) trackOrder();
</script>
</body>
</html>