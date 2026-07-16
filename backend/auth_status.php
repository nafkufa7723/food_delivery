<?php
require_once 'includes/db.php';
header('Content-Type: application/json'); // No changes needed here.

if (isset($_SESSION['user'])) {
    // Fetch fresh user data to include social linking status
    $stmt = $pdo->prepare("SELECT id, name, email, role, google_id, two_factor_enabled FROM users WHERE email = ?");
    $stmt->execute([$_SESSION['user']]);
    $user = $stmt->fetch();

    echo json_encode([
        'loggedIn' => true,
        'user' => [
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'google_id' => $user['google_id'],
            'two_factor_enabled' => (int)($user['two_factor_enabled'] ?? 0)
        ]
    ]);
} else {
    echo json_encode(['loggedIn' => false]);
}