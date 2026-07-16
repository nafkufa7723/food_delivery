<?php
session_start();
header('Content-Type: application/json');
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Get form data
$order_number = $_POST['order_number'] ?? 'QB-' . rand(1000, 9999);
$customer_name = $_POST['customer_name'] ?? '';
$customer_phone = $_POST['customer_phone'] ?? '';
$customer_email = $_POST['customer_email'] ?? '';
$delivery_address = $_POST['delivery_address'] ?? '';
$items_summary = $_POST['items_summary'] ?? '';
$total_price = $_POST['total_price'] ?? 0;
$payment_method = $_POST['payment_method'] ?? 'cash';
$payment_status = $_POST['payment_status'] ?? ($payment_method === 'cash' ? 'cash_on_delivery' : 'pending');
$status = $_POST['status'] ?? 'pending';
$eta_minutes = $_POST['eta_minutes'] ?? rand(20, 40);

// Validate required fields
if (empty($customer_name) || empty($customer_phone) || empty($delivery_address) || empty($items_summary) || $total_price <= 0) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

try {
    // Insert order into database
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_number, 
            customer_name, 
            customer_phone, 
            customer_email, 
            delivery_address, 
            items_summary, 
            total_price, 
            payment_method, 
            payment_status, 
            status, 
            eta_minutes,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $order_number,
        $customer_name,
        $customer_phone,
        $customer_email,
        $delivery_address,
        $items_summary,
        $total_price,
        $payment_method,
        $payment_status,
        $status,
        $eta_minutes
    ]);
    
    // Store order number in session for tracking
    $_SESSION['last_order_number'] = $order_number;
    
    echo json_encode([
        'success' => true,
        'order_number' => $order_number,
        'eta_minutes' => $eta_minutes,
        'message' => 'Order placed successfully'
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>