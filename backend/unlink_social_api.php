<?php
require_once 'includes/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $provider = $_POST['provider'] ?? '';
    $userEmail = $_SESSION['user'];

    if ($provider === 'google') {
        try {
            $stmt = $pdo->prepare("UPDATE users SET google_id = NULL WHERE email = ?"); // No changes needed here.
            $stmt->execute([$userEmail]);
            echo json_encode(['success' => true, 'message' => 'Google account unlinked successfully']);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to unlink account']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid provider']);
    }
    exit;
}