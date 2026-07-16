<?php
require_once 'includes/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Support both JWT (API) and Session (Web) authentication
$user = null;

// Try JWT authentication first (for API calls)
if (isset(getallheaders()['Authorization']) || isset(getallheaders()['authorization'])) {
    $user = verifyJWT();
}

// If JWT fails, try session authentication (for web admin)
if (!$user && isset($_SESSION['user_id'])) {
    $user = [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? $_SESSION['user'],
        'email' => $_SESSION['user'],
        'role' => $_SESSION['user_role']
    ];
    
    // Add restaurant_id for restaurant owners
    if ($user['role'] === 'restaurant_owner' && isset($_SESSION['restaurant_id'])) {
        $user['restaurant_id'] = $_SESSION['restaurant_id'];
    }
    
    // Add driver_id for drivers
    if ($user['role'] === 'driver' && isset($_SESSION['driver_id'])) {
        $user['driver_id'] = $_SESSION['driver_id'];
    }
}

// If still no user, return unauthorized
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized - Please login']);
    exit;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'POST') {
        // Update order status - requires admin, restaurant_owner, or driver
        if (!in_array($user['role'], ['admin', 'restaurant_owner', 'driver'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Only authorized staff can update status']);
            exit;
        }
        
        $orderId = $_POST['order_id'] ?? '';
        $status = strtolower($_POST['status'] ?? '');

        if ($orderId && $status) {
            // Security Check: Verify authority
            if ($user['role'] !== 'admin') {
                $checkStmt = $pdo->prepare("SELECT restaurant_id, assigned_driver_id FROM orders WHERE order_number = ? OR id = ?");
                $checkStmt->execute([$orderId, $orderId]);
                $order = $checkStmt->fetch();

                if (!$order) {
                    echo json_encode(['success' => false, 'error' => 'Order not found']);
                    exit;
                }

                if ($user['role'] === 'restaurant_owner') {
                    if (!isset($user['restaurant_id']) || (int)$order['restaurant_id'] !== (int)$user['restaurant_id']) {
                        http_response_code(403);
                        echo json_encode(['success' => false, 'error' => 'Unauthorized: You can only manage orders for your own restaurant.']);
                        exit;
                    }
                } elseif ($user['role'] === 'driver') {
                    if (!isset($user['driver_id']) || (int)$order['assigned_driver_id'] !== (int)$user['driver_id']) {
                        http_response_code(403);
                        echo json_encode(['success' => false, 'error' => 'Unauthorized: You can only update orders assigned to you.']);
                        exit;
                    }
                }
            }

            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_number = ? OR id = ?");
            $stmt->execute([$status, $orderId, $orderId]);
            
            echo json_encode(['success' => true, 'message' => "Order $orderId updated to $status"]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid data provided']);
        }
        exit;
    } 
    elseif ($method === 'GET') {
        // Build query based on user role
        $sql = "SELECT o.*, r.name as restaurant_name 
                FROM orders o 
                LEFT JOIN restaurants r ON o.restaurant_id = r.id";
        $params = [];
        $filters = [];

        // Apply filters based on user role
        if (isset($_GET['my_orders'])) {
            $filters[] = "o.customer_name = ?";
            $params[] = $user['name'];
        } elseif (isset($_GET['order_id'])) {
            $filters[] = "o.order_number = ?";
            $params[] = $_GET['order_id'];
        } elseif ($user['role'] === 'admin') {
            // Admin sees all orders - no filter
        } elseif ($user['role'] === 'restaurant_owner' && isset($user['restaurant_id'])) {
            $filters[] = "o.restaurant_id = ?";
            $params[] = $user['restaurant_id'];
        } elseif ($user['role'] === 'driver' && isset($user['driver_id'])) {
            $filters[] = "o.assigned_driver_id = ?";
            $params[] = $user['driver_id'];
        } elseif ($user['role'] === 'customer') {
            $filters[] = "o.customer_name = ?";
            $params[] = $user['name'];
        }
        
        if (!empty($filters)) {
            $sql .= " WHERE " . implode(" AND ", $filters);
        }
        $sql .= " ORDER BY o.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        $results = [];
        foreach ($orders as $order) {
            $results[] = [
                'id' => $order['order_number'],
                'customer' => $order['customer_name'] ?? 'Guest',
                'items' => $order['items_summary'] ?? 'N/A',
                'total' => floatval($order['total_price'] ?? 0),
                'status' => ucfirst(str_replace('_', ' ', $order['status'] ?? 'pending')),
                'time' => date('h:i A, M d', strtotime($order['created_at'] ?? 'now')),
                'restaurant' => $order['restaurant_name'] ?? 'Unknown',
                'payment_method' => $order['payment_method'] ?? 'cash',
                'payment_status' => $order['payment_status'] ?? 'pending'
            ];
        }
        
        echo json_encode($results);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>