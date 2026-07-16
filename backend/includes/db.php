<?php
// Only start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$db_name = 'quickbite_db';
$username = 'root';
$password = '';

define('JWT_SECRET', 'your_super_secret_key_12345'); // In production, move to env

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

// Helper for Auth
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// JWT Helpers
function base64UrlEncode($data) {
    return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
}

function generateJWT($payload) {
    $headers = ['alg' => 'HS256', 'typ' => 'JWT'];
    $headers_encoded = base64UrlEncode(json_encode($headers));
    
    $payload['exp'] = time() + (60 * 60 * 24); // 24 hour expiry
    $payload_encoded = base64UrlEncode(json_encode($payload));
    
    $signature = hash_hmac('SHA256', "$headers_encoded.$payload_encoded", JWT_SECRET, true);
    $signature_encoded = base64UrlEncode($signature);
    
    return "$headers_encoded.$payload_encoded.$signature_encoded";
}

function verifyJWT() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $jwt = $matches[1];
        $tokenParts = explode('.', $jwt);
        if (count($tokenParts) !== 3) return false;

        $header = base64_decode($tokenParts[0]);
        $payload = base64_decode($tokenParts[1]);
        $signature_provided = $tokenParts[2];

        $base64_url_header = base64UrlEncode($header);
        $base64_url_payload = base64UrlEncode($payload);
        $signature = hash_hmac('SHA256', "$base64_url_header.$base64_url_payload", JWT_SECRET, true);
        $base64_url_signature = base64UrlEncode($signature);

        if ($base64_url_signature === $signature_provided) {
            $data = json_decode($payload, true);
            if ($data['exp'] < time()) return false;
            return $data;
        }
    }
    return false;
}

function requireAuth($roles = []) {
    $user = verifyJWT();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token']);
        exit;
    }
    if (!empty($roles) && !in_array($user['role'], $roles)) {
        http_response_code(403);
        echo json_encode(['error' => 'Permission denied']);
        exit;
    }
    return $user;
}

function formatPrice($amount) {
    return number_format($amount, 2) . ' ETB';
}

// Cart Helper Functions
function cartCount() {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return 0;
    }
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += $item['quantity'];
    }
    return $count;
}

function cartTotal() {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return 0;
    }
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

function currentUserName() {
    return $_SESSION['user_name'] ?? $_SESSION['user'] ?? 'Guest';
}

// Shared functions used in index.php
function getFeaturedRestaurants($limit = 4) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE is_featured = 1 LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getPopularDishes($limit = 4) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT m.*, r.name as restaurant_name, r.slug as restaurant_slug FROM menu_items m JOIN restaurants r ON m.restaurant_id = r.id ORDER BY m.rating DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function searchRestaurants($query) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE name LIKE ? OR cuisine LIKE ? OR description LIKE ?");
    $term = "%$query%";
    $stmt->execute([$term, $term, $term]);
    return $stmt->fetchAll();
}

function searchMenuItems($query) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT m.*, r.name as restaurant_name, r.slug as restaurant_slug 
                           FROM menu_items m JOIN restaurants r ON m.restaurant_id = r.id 
                           WHERE m.name LIKE ? OR m.description LIKE ?");
    $term = "%$query%";
    $stmt->execute([$term, $term]);
    return $stmt->fetchAll();
}

function getCategories() {
    global $pdo;
    return $pdo->query("SELECT * FROM categories")->fetchAll();
}

function getImagePath($img, $type) {
    if (empty($img)) {
        return "../frontend/assets/images/default-" . ($type === 'restaurants' ? 'rest' : 'food') . ".jpg";
    }
    return "../frontend/assets/images/" . $img;
}

function findRestaurant($slug) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

function findMenuItem($restaurantSlug, $itemId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT m.* FROM menu_items m JOIN restaurants r ON m.restaurant_id = r.id WHERE r.slug = ? AND m.id = ?");
    $stmt->execute([$restaurantSlug, $itemId]);
    return $stmt->fetch();
}

function updateCourierLocation($id, $lat, $lng) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE delivery_drivers SET latitude = ?, longitude = ? WHERE id = ?");
    return $stmt->execute([$lat, $lng, $id]);
}

function getCourierHistory($driverId) {
    // Placeholder for tracking history if needed
    return [];
}

function checkNewIPAndAlert($pdo, $user) {
    return true; 
}

function getOrderTracking($orderId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT o.*, d.name as courier_name, d.phone as courier_phone, d.latitude as d_lat, d.longitude as d_lng, r.latitude as r_lat, r.longitude as r_lng 
                           FROM orders o 
                           LEFT JOIN delivery_drivers d ON o.assigned_driver_id = d.id 
                           JOIN restaurants r ON o.restaurant_id = r.id
                           WHERE o.order_number = ? OR o.id = ?");
    $stmt->execute([$orderId, $orderId]);
    $order = $stmt->fetch();
    if (!$order) return null;
    
    return [
        'order_id' => $order['order_number'],
        'status' => $order['status'],
        'courier_name' => $order['courier_name'] ?? 'Assigning...',
        'courier_phone' => $order['courier_phone'] ?? '',
        'estimated_arrival' => $order['eta_minutes'] . ' min',
        'locations' => [
            'restaurant' => [(float)($order['r_lat'] ?? 9.01), (float)($order['r_lng'] ?? 38.75)],
            'user' => [9.00, 38.76],
            'courier' => [(float)($order['d_lat'] ?? 9.012), (float)($order['d_lng'] ?? 38.752)]
        ]
    ];
}
?>