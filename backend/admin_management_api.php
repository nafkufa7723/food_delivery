<?php
require_once 'includes/db.php';

header('Content-Type: application/json');

// STEP 6: PROTECT ROUTE WITH JWT - Admins Only
$user = requireAuth(['admin']);

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Fetch all users with admin role
        $stmt = $pdo->query("SELECT id, name, email, created_at FROM users WHERE role = 'admin' ORDER BY created_at DESC");
        echo json_encode($stmt->fetchAll());
    } 
    elseif ($method === 'POST') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = trim($_POST['password'] ?? '');
        $passwordConfirm = trim($_POST['password_confirm'] ?? '');

        if (!$name || !$email || !$password || !$passwordConfirm) {
            echo json_encode(['success' => false, 'error' => 'All fields are required']);
            exit;
        }

        if ($password !== $passwordConfirm) {
            echo json_encode(['success' => false, 'error' => 'Passwords do not match']);
            exit;
        }

        // Check if email exists
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Email already registered']);
            exit;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$name, $email, $hashedPassword]);

        echo json_encode(['success' => true, 'message' => 'New administrator added successfully']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>