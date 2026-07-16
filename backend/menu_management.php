<?php
require_once 'includes/db.php';

// Remove the authentication check for public menu viewing
// Allow anyone to view menu items

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Public access - no authentication needed
        $rest_id = $_GET['restaurant_id'] ?? 1;
        
        $stmt = $pdo->prepare("SELECT id, restaurant_id, category, name, description, price, emoji, availability FROM menu_items WHERE restaurant_id = ? AND availability = 1");
        $stmt->execute([$rest_id]);
        $items = $stmt->fetchAll();
        
        echo json_encode($items);
    } 
    elseif ($method === 'POST') {
        // For admin operations - require authentication
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized access - Admin only']);
            exit;
        }
        
        $action = $_POST['action'] ?? '';
        $name = $_POST['name'] ?? '';
        $price = $_POST['price'] ?? 0;
        $category = $_POST['category'] ?? '';
        $description = $_POST['description'] ?? '';
        $emoji = $_POST['emoji'] ?? '🍔';
        $restaurant_id = $_POST['restaurant_id'] ?? 1;
        $availability = isset($_POST['availability']) ? (int)$_POST['availability'] : 1;

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO menu_items (restaurant_id, category, name, description, price, emoji, availability) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$restaurant_id, $category, $name, $description, $price, $emoji, $availability]);
            echo json_encode(['success' => true, 'message' => 'Item added', 'id' => $pdo->lastInsertId()]);
        } 
        elseif ($action === 'edit') {
            $id = $_POST['id'] ?? '';
            $stmt = $pdo->prepare("UPDATE menu_items SET name = ?, price = ?, category = ?, description = ?, emoji = ?, availability = ? WHERE id = ?");
            $stmt->execute([$name, $price, $category, $description, $emoji, $availability, $id]);
            echo json_encode(['success' => true, 'message' => 'Item updated']);
        }
    } 
    elseif ($method === 'DELETE') {
        // For admin operations - require authentication
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized access - Admin only']);
            exit;
        }
        
        $id = $_GET['id'] ?? '';
        if ($id) {
            $id = (int)$id;
            if ($id <= 0) {
                throw new Exception("Invalid menu item ID for deletion.");
            }
            $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Item deleted']);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>