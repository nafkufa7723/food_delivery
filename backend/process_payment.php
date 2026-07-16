<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$order_number = $_POST['order_number'] ?? 'QB-' . rand(1000, 9999);
$customer_name = $_POST['customer_name'] ?? '';
$customer_phone = $_POST['customer_phone'] ?? '';
$customer_email = $_POST['customer_email'] ?? '';
$delivery_address = $_POST['delivery_address'] ?? '';
$items_summary = $_POST['items_summary'] ?? '';
$total_price = $_POST['total_price'] ?? 0;
$payment_method = $_POST['payment_method'] ?? 'cash';
$payment_status = $_POST['payment_status'] ?? 'pending';
$status = $_POST['status'] ?? 'pending';
$eta_minutes = $_POST['eta_minutes'] ?? 30;

// Validate required fields
if (empty($customer_name) || empty($customer_phone) || empty($delivery_address) || empty($items_summary) || $total_price <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    // Begin transaction
    $pdo->beginTransaction();
    
    // Insert order
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_number, customer_name, customer_phone, customer_email, 
            delivery_address, items_summary, total_price, payment_method, 
            payment_status, status, eta_minutes, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $order_number, $customer_name, $customer_phone, $customer_email,
        $delivery_address, $items_summary, $total_price, $payment_method,
        $payment_status, $status, $eta_minutes
    ]);
    
    // Handle payment proof upload for non-cash payments
    if ($payment_method !== 'cash' && isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
        $proof_image = $_FILES['proof_image'];
        $transaction_id = $_POST['transaction_id'] ?? '';
        $payment_notes = $_POST['payment_notes'] ?? '';
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $image_info = getimagesize($proof_image['tmp_name']);
        
        if (!$image_info) {
            throw new Exception('Invalid image file. Please upload a valid image.');
        }
        
        if ($proof_image['size'] > 5 * 1024 * 1024) { // 5MB limit
            throw new Exception('File too large. Maximum size is 5MB.');
        }
        
        // Create upload directory if not exists
        $upload_dir = __DIR__ . '/../uploads/payment_proofs/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate unique filename
        $file_extension = strtolower(pathinfo($proof_image['name'], PATHINFO_EXTENSION));
        if (!in_array($file_extension, ['jpg', 'jpeg', 'png', 'webp'])) {
            $file_extension = 'jpg';
        }
        $filename = 'proof_' . $order_number . '_' . time() . '.' . $file_extension;
        $filepath = $upload_dir . $filename;
        
        // Move uploaded file
        if (move_uploaded_file($proof_image['tmp_name'], $filepath)) {
            // Store correct relative path - CRITICAL: Use forward slashes for web
            $relative_path = 'uploads/payment_proofs/' . $filename;
            
            // Insert payment proof record
            $stmt = $pdo->prepare("
                INSERT INTO payment_proofs (
                    order_number, payment_method, amount, proof_image, 
                    transaction_id, customer_name, customer_phone, notes, status, submitted_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([
                $order_number, $payment_method, $total_price, $relative_path,
                $transaction_id, $customer_name, $customer_phone, $payment_notes
            ]);
            
        } else {
            throw new Exception('Failed to upload payment proof. Please check folder permissions.');
        }
    } elseif ($payment_method !== 'cash' && (!isset($_FILES['proof_image']) || $_FILES['proof_image']['error'] !== UPLOAD_ERR_OK)) {
        // For card payments, don't require proof
        if ($payment_method !== 'card') {
            throw new Exception('Payment proof is required for this payment method.');
        }
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Store order number in session
    $_SESSION['last_order_number'] = $order_number;
    
    $response_message = '';
    if ($payment_method === 'cash') {
        $response_message = '✅ Order placed successfully! Pay on delivery.';
    } elseif ($payment_method === 'card') {
        $response_message = '✅ Order placed successfully! You will be redirected to payment gateway.';
    } else {
        $response_message = '✅ Order placed successfully! Your payment proof has been submitted and is pending verification.';
    }
    
    echo json_encode([
        'success' => true,
        'order_number' => $order_number,
        'eta_minutes' => $eta_minutes,
        'message' => $response_message
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>