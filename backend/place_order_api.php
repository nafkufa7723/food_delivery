<?php
require_once 'includes/db.php';

// Set response type to JSON
header('Content-Type: application/json');
$user = requireAuth(['customer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    // Generate a unique order number (e.g., FT-ABC12345)
    $orderNumber = 'FT-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    
    $userId = $user['id'];
    $restaurantId = $_POST['restaurant_id'] ?? null;
    $customerName = $_POST['name'] ?? '';
    $address = $_POST['address'] ?? '';
    $itemsSummary = $_POST['items'] ?? ''; // Kept for quick UI rendering as per schema
    $totalPrice = $_POST['total'] ?? 0;
    $paymentMethod = $_POST['payment_method'] ?? 'cash';
    
    // STEP 7: PAYMENTS - INITIAL STATUS MAPPING
    $statusMap = [
        'cash' => 'cash_on_delivery',
        'telebirr' => 'telebirr_pending',
        'cbe' => 'cbe_pending',
        'stripe' => 'stripe_pending'
    ];
    $paymentStatus = $statusMap[$paymentMethod] ?? 'pending';

    // STEP 8: SMART FEATURES - LOGISTICS (AUTO-ASSIGN DRIVER)
    $driverStmt = $pdo->query("SELECT id FROM delivery_drivers WHERE status = 'Available' LIMIT 1");
    $availableDriver = $driverStmt->fetch();
    $assignedDriverId = $availableDriver ? $availableDriver['id'] : null;

    // STEP 8: SMART FEATURES - AI ETA PREDICTION
    // Base prep (20) + Driver travel (10) + Load factor
    $loadStmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE status IN ('pending', 'preparing')");
    $loadStmt->execute();
    $currentLoad = $loadStmt->fetch()['count'];
    $etaMinutes = 25 + ($currentLoad * 2);

    // STEP 8: SMART FEATURES - SMART PRICING (RUSH HOUR)
    $hour = (int)date('H');
    $isRushHour = ($hour >= 11 && $hour <= 14) || ($hour >= 18 && $hour <= 21);
    if ($isRushHour) {
        $surgeFee = $totalPrice * 0.10;
        $totalPrice += $surgeFee;
    }

    // Begin transaction to ensure data integrity
    $pdo->beginTransaction();

    // 1. Insert the main order record
    $stmt = $pdo->prepare("INSERT INTO orders (
        order_number, user_id, restaurant_id, customer_name, delivery_address,
        items_summary, total_price, payment_method, payment_status, 
        status, eta_minutes, assigned_driver_id
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)");

    $stmt->execute([
        $orderNumber, $userId, $restaurantId, $customerName, $address,
        $itemsSummary, $totalPrice, $paymentMethod, $paymentStatus,
        $etaMinutes,
        $assignedDriverId
    ]);

    // Get the internal auto-increment ID for the new order
    $orderId = $pdo->lastInsertId();

    // 2. Insert individual items into order_items table
    if (isset($_POST['cart_items'])) {
        $cartItems = json_decode($_POST['cart_items'], true);
        if (is_array($cartItems)) {
            $itemStmt = $pdo->prepare("INSERT INTO order_items (
                order_id, menu_item_id, quantity, price_at_time
            ) VALUES (?, ?, ?, ?)");

            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['id'],
                    $item['qty'],
                    $item['price']
                ]);
            }
        }
    }

    $pdo->commit();

    echo json_encode([
        'success' => true, 
        'message' => 'Order placed successfully',
        'order_number' => $orderNumber
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}