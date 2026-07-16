<?php
require_once 'includes/db.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $stmt = $pdo->query("SELECT id, name, email, role, DATE_FORMAT(created_at, '%Y-%m-%d') as created_at FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll();
    
    echo json_encode($users);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>