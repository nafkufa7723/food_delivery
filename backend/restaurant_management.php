<?php
require_once 'includes/db.php';

// Ensure user is Admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';
        $name = $_POST['name'] ?? '';
        $cuisine = $_POST['cuisine'] ?? '';
        $delivery_time = $_POST['delivery_time'] ?? '30 min';
        $description = $_POST['description'] ?? '';
        
        // Generate slug from name
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO restaurants (name, slug, cuisine, delivery_time, description, rating, is_featured) VALUES (?, ?, ?, ?, ?, 4.5, 0)");
            $stmt->execute([$name, $slug, $cuisine, $delivery_time, $description]);
            echo json_encode(['success' => true, 'message' => 'Restaurant added', 'id' => $pdo->lastInsertId()]);
        } 
        elseif ($action === 'edit') {
            $id = $_POST['id'] ?? '';
            $stmt = $pdo->prepare("UPDATE restaurants SET name = ?, slug = ?, cuisine = ?, delivery_time = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $cuisine, $delivery_time, $description, $id]);
            echo json_encode(['success' => true, 'message' => 'Restaurant updated']);
        }
    } 
    elseif ($method === 'DELETE' || (isset($_GET['action']) && $_GET['action'] === 'delete')) {
        $id = $_GET['id'] ?? '';
        if ($id) {
            // Ensure it's an integer ID
            $id = (int)$id;
            if ($id <= 0) {
                throw new Exception("Invalid restaurant ID for deletion.");
            }
            $stmt = $pdo->prepare("DELETE FROM restaurants WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Restaurant deleted']);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>