<?php
require_once 'includes/db.php';
header('Content-Type: application/json');

// Ensure session is started if not handled by db.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$id_token = $_POST['credential'] ?? '';

if (empty($id_token)) {
    echo json_encode(['success' => false, 'message' => 'No credential provided']);
    exit;
}

/**
 * For this stub, we verify the token via Google's tokeninfo API endpoint.
 * In a high-traffic production environment, you should use the 
 * Google API Client Library for PHP to perform local verification:
 * https://github.com/googleapis/google-api-php-client
 */
$url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($id_token);

try {
    // Fetch token details from Google
    $response = file_get_contents($url);
    if ($response === false) {
        throw new Exception("Failed to connect to Google verification server");
    }
    
    $payload = json_decode($response, true);

    if (!$payload || isset($payload['error'])) {
        $errorMsg = $payload['error_description'] ?? 'Unknown error';
        echo json_encode(['success' => false, 'message' => 'Invalid Google token: ' . $errorMsg]);
        exit;
    }

    // Optional: Verify that the 'aud' (audience) matches your Google Client ID
    // $my_client_id = "YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com";
    // if ($payload['aud'] !== $my_client_id) {
    //     echo json_encode(['success' => false, 'message' => 'Token audience mismatch']);
    //     exit;
    // }

    $google_id = $payload['sub'];
    $email = $payload['email'];
    $name = $payload['name'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ?");
    $stmt->execute([$google_id]);
    $user = $stmt->fetch();

    if (!$user) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $stmt = $pdo->prepare("UPDATE users SET google_id = ? WHERE id = ?");
            $stmt->execute([$google_id, $user['id']]);
            $user['google_id'] = $google_id;
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, role, google_id) VALUES (?, ?, 'customer', ?)");
            $stmt->execute([$name, $email, $google_id]);
            
            $user = [
                'id' => $pdo->lastInsertId(),
                'name' => $name,
                'email' => $email,
                'role' => 'customer',
                'google_id' => $google_id
            ];
        }
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = $user['email'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
    
    // The user['id'] is already correctly set from the database fetch/insert.
    // No need for $user['_id'] conversion.
    echo json_encode(['success' => true, 'user' => $user]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Authentication error: ' . $e->getMessage()]);
}