<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Get the JSON data from the request
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['cart'])) {
    $_SESSION['cart'] = $data['cart'];
    echo json_encode(['success' => true, 'cart' => $_SESSION['cart']]);
} else {
    echo json_encode(['success' => false, 'message' => 'No cart data received']);
}
?>