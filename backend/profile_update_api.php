<?php
require_once 'includes/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $twoFactor = isset($_POST['two_factor']) ? (int)$_POST['two_factor'] : 0;
    $currentEmail = $_SESSION['user'];

    try {
        $updateData = [
            'name' => $name,
            'email' => $email,
            'two_factor_enabled' => $twoFactor
        ];

        if (!empty($password)) {
            $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $setParts = [];
        foreach ($updateData as $key => $value) {
            $setParts[] = "$key = :$key";
        }
        $sql = "UPDATE users SET " . implode(', ', $setParts) . " WHERE email = :currentEmail";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($updateData, ['currentEmail' => $currentEmail]));

        $_SESSION['user'] = $email;
        $_SESSION['user_name'] = $name;

        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error or email already in use: ' . $e->getMessage()]);
    }
}
?>