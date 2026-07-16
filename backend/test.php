<?php
echo "<h1>System Check</h1>";

// Check paths
echo "<h2>Path Check:</h2>";
echo "Current directory: " . __DIR__ . "<br>";
echo "Document root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";

// Check if backend exists
$backend_exists = file_exists(__DIR__ . '/backend/includes/db.php');
echo "Backend exists: " . ($backend_exists ? '✅ YES' : '❌ NO') . "<br>";

// Check if frontend exists
$frontend_exists = file_exists(__DIR__ . '/frontend/index.php');
echo "Frontend exists: " . ($frontend_exists ? '✅ YES' : '❌ NO') . "<br>";

// Try to connect to database
if ($backend_exists) {
    echo "<h2>Database Check:</h2>";
    try {
        require_once __DIR__ . '/backend/includes/db.php';
        
        // Test query
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll();
        echo "✅ Database connected! Found " . count($tables) . " tables.<br>";
        
        // Check specific tables
        $required_tables = ['users', 'restaurants', 'orders', 'menu_items'];
        foreach ($required_tables as $table) {
            $check = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($check->rowCount() > 0) {
                echo "✅ Table '$table' exists<br>";
            } else {
                echo "❌ Table '$table' is MISSING<br>";
            }
        }
    } catch (Exception $e) {
        echo "❌ Database error: " . $e->getMessage() . "<br>";
    }
}

echo "<h2>Next Steps:</h2>";
echo "1. Access your site at: <a href='/food%20delivery/frontend/index.php'>http://localhost/food%20delivery/frontend/index.php</a><br>";
echo "2. If you see errors, check the Apache error logs<br>";
?>