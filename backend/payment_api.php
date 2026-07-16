<?php
require_once 'includes/db.php';
$user = requireAuth();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderNumber = $_POST['order_number'] ?? '';
    $method = $_POST['payment_method'] ?? 'cash';
    $amount = $_POST['amount'] ?? 0;

    try {
        switch ($method) {
            case 'stripe':
                // Stripe Global Integration (Example)
                // \Stripe\Stripe::setApiKey('sk_test_...');
                echo json_encode(['success' => true, 'message' => 'Stripe Session Created', 'url' => 'https://checkout.stripe.com/pay/...']);
                break;

            case 'telebirr':
                // Telebirr Ethiopia Integration
                // In a real app, you would generate a H5/App link here
                $pdo->prepare("UPDATE orders SET payment_status = 'telebirr_pending' WHERE order_number = ?")->execute([$orderNumber]);
                echo json_encode([
                    'success' => true,
                    'instructions' => "Please open Telebirr app and pay $amount ETB to Merchant ID 123456.",
                    'payment_status' => 'telebirr_pending'
                ]);
                break;

            case 'cbe':
                // CBE Birr Integration
                $pdo->prepare("UPDATE orders SET payment_status = 'cbe_pending' WHERE order_number = ?")->execute([$orderNumber]);
                echo json_encode([
                    'success' => true,
                    'instructions' => "Transfer $amount ETB to CBE Account 1000... with Ref: $orderNumber",
                    'payment_status' => 'cbe_pending'
                ]);
                break;

            default:
                echo json_encode(['success' => true, 'message' => 'Cash on delivery selected']);
        }
        
        // Security Log
        $pdo->prepare("INSERT INTO security_logs (user_id, ip_address, status) VALUES (?, ?, 'success')")
            ->execute([$user['id'], $_SERVER['REMOTE_ADDR']]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>