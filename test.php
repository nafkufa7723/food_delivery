<?php
require_once 'backend/includes/db.php';

// Test database connection
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM restaurants");
    $result = $stmt->fetch();
    echo "✅ Database connected! Found " . $result['count'] . " restaurants.<br>";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test image path
echo "Image path test: " . getImagePath('test.jpg', 'restaurants') . "<br>";
?>