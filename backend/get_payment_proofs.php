<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Helper function to get correct image URL
function getImageUrl($path) {
    if (empty($path)) {
        return null;
    }
    
    // Remove any leading slashes or dots
    $cleanPath = ltrim($path, './\\');
    $cleanPath = str_replace('\\', '/', $cleanPath);
    
    // Ensure the path starts with 'uploads/'
    if (!str_starts_with($cleanPath, 'uploads/')) {
        $cleanPath = 'uploads/payment_proofs/' . basename($cleanPath);
    }
    
    return '/food_delivery/' . $cleanPath;
}

if (isset($_GET['id'])) {
    // Get single payment proof
    $stmt = $pdo->prepare("SELECT * FROM payment_proofs WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $proof = $stmt->fetch();
    
    if ($proof) {
        $proof['image_url'] = getImageUrl($proof['proof_image']);
        // Verify file exists
        $file_path = $_SERVER['DOCUMENT_ROOT'] . '/food_delivery/' . ltrim($proof['proof_image'], './');
        $proof['file_exists'] = file_exists($file_path);
    }
    
    echo json_encode($proof);
} else {
    // Get all payment proofs
    $stmt = $pdo->query("SELECT * FROM payment_proofs ORDER BY submitted_at DESC");
    $proofs = $stmt->fetchAll();
    
    foreach ($proofs as &$proof) {
        $proof['image_url'] = getImageUrl($proof['proof_image']);
        // Verify file exists for frontend
        $file_path = $_SERVER['DOCUMENT_ROOT'] . '/food_delivery/' . ltrim($proof['proof_image'], './');
        $proof['file_exists'] = file_exists($file_path);
    }
    
    echo json_encode($proofs);
}
?>