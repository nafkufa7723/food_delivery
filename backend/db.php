<?php
session_start();

$host = 'localhost';
$db_name = 'quickbite_db';
$username = 'root';
$password = '';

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

function formatPrice($amount) {
    return number_format($amount, 2) . ' ETB';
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
    return "../frontend/images/" . $img;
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

// Mock security alert
function checkNewIPAndAlert($pdo, $user) { return true; }

function updateCourierLocation($id, $lat, $lng) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE delivery_drivers SET latitude = ?, longitude = ? WHERE id = ?");
    return $stmt->execute([$lat, $lng, $id]);
}
?>