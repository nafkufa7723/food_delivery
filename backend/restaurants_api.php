<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

try {
    // Check if pdo exists
    if (!isset($pdo)) {
        throw new Exception('Database connection not established');
    }
    
    // Query restaurants
    $stmt = $pdo->query("SELECT id, name, rating, delivery_time, cuisine as category, description, image, is_featured FROM restaurants");
    $results = $stmt->fetchAll();
    
    // Check if we got results
    if (empty($results)) {
        echo json_encode(['message' => 'No restaurants found', 'count' => 0]);
        exit;
    }
    
    $restaurants = [];
    foreach ($results as $r) {
        // Extract numeric delivery time
        $delivery_min = 30;
        if (preg_match('/\d+/', $r['delivery_time'], $matches)) {
            $delivery_min = (int)$matches[0];
        }
        
        $restaurants[] = [
            'id' => $r['id'],
            'name' => $r['name'],
            'rating' => (float)$r['rating'],
            'delivery' => $delivery_min,
            'minOrder' => 150,
            'category' => strtolower($r['category'] ?? 'general'),
            'desc' => $r['description'] ?? 'Delicious food prepared fresh daily',
            'image' => $r['image'] ?? null,
            'tags' => [
                strtolower($r['category'] ?? 'general'),
                $r['rating'] > 4.7 ? 'popular' : null,
                $delivery_min < 25 ? 'express' : null
            ],
            'is_featured' => (bool)($r['is_featured'] ?? 0),
            // STEP 8: RECOMMENDATION SCORE
            'recommendation_score' => ($r['rating'] * 10) + ($r['is_featured'] ? 20 : 0)
        ];
    }
    
    // Sort by recommendation score descending
    usort($restaurants, fn($a, $b) => $b['recommendation_score'] <=> $a['recommendation_score']);
    
    echo json_encode($restaurants);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>