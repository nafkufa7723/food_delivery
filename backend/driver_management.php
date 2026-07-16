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

function ensureDriverColumns(PDO $pdo) {
    $columns = [
        'latitude' => "ALTER TABLE delivery_drivers ADD COLUMN latitude DECIMAL(10,6) NULL",
        'longitude' => "ALTER TABLE delivery_drivers ADD COLUMN longitude DECIMAL(10,6) NULL"
    ];
    foreach ($columns as $column => $sql) {
        $stmt = $pdo->query("SHOW COLUMNS FROM delivery_drivers LIKE '$column'");
        if (!$stmt || !$stmt->fetch()) {
            $pdo->exec($sql);
        }
    }
}
// No changes needed here.
try {
    ensureDriverColumns($pdo);
    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $status = $_POST['status'] ?? 'Available';
        $latitude = $_POST['latitude'] ?? null;
        $longitude = $_POST['longitude'] ?? null;

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO delivery_drivers (name, phone, status, latitude, longitude) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $status, $latitude, $longitude]);
            echo json_encode(['success' => true, 'message' => 'Driver added successfully']);
        } 
        elseif ($action === 'edit') {
            $id = $_POST['id'] ?? 0;
            $stmt = $pdo->prepare("UPDATE delivery_drivers SET name = ?, phone = ?, status = ?, latitude = ?, longitude = ? WHERE id = ?");
            $stmt->execute([$name, $phone, $status, $latitude, $longitude, $id]);
            echo json_encode(['success' => true, 'message' => 'Driver updated successfully']);
        }
    } 
    elseif ($method === 'DELETE' || (isset($_GET['action']) && $_GET['action'] === 'delete')) {
        $id = $_GET['id'] ?? 0;
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM delivery_drivers WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Driver removed']);
        }
    }
    elseif ($method === 'GET') {
        $stmt = $pdo->query("SELECT id, name, phone, status, deliveries_today as deliveriesToday, rating, latitude, longitude FROM delivery_drivers ORDER BY id DESC");
        echo json_encode($stmt->fetchAll());
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>