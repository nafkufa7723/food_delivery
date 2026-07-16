<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Unauthorized');
}

$range = $_GET['range'] ?? 'all';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Order ID', 'Customer', 'Items', 'Total Amount (ETB)', 'Status', 'Payment Method', 'Date']);

// Build query based on date range
$sql = "SELECT order_number, customer_name, items_summary, total_price, status, payment_method, created_at FROM orders";
if ($range === 'today') {
    $sql .= " WHERE DATE(created_at) = CURDATE()";
} elseif ($range === 'week') {
    $sql .= " WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($range === 'month') {
    $sql .= " WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
} elseif ($range === 'year') {
    $sql .= " WHERE created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY)";
}
$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->query($sql);
$orders = $stmt->fetchAll();

foreach ($orders as $order) {
    fputcsv($output, [
        $order['order_number'],
        $order['customer_name'],
        $order['items_summary'],
        $order['total_price'],
        $order['status'],
        $order['payment_method'],
        $order['created_at']
    ]);
}

fclose($output);
exit;
?>