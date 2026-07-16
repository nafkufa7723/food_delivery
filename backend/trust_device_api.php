<?php
require_once 'includes/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_POST['ip_address'] ?? '';
    $trust = isset($_POST['trust']) && $_POST['trust'] == 'true';
    $userId = $_SESSION['user_id'];

    if (empty($ip)) {
        echo json_encode(['success' => false, 'message' => 'IP address missing']);
        exit;
    }

    if ($trust) {
        $stmt = $pdo->prepare("INSERT INTO trusted_devices (user_id, ip_address) VALUES (?, ?) ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP()");
        $stmt->execute([$userId, $ip]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM trusted_devices WHERE user_id = ? AND ip_address = ?");
        $stmt->execute([$userId, $ip]);
    }

    echo json_encode(['success' => true]);
    exit;
}