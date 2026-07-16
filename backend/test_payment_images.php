<?php
session_start();
require_once 'includes/db.php';

echo "<h1>Payment Image Debug</h1>";

// Check if directory exists
$upload_dir = __DIR__ . '/../uploads/payment_proofs/';
echo "<h3>Upload Directory: " . $upload_dir . "</h3>";
echo "<p>Directory exists: " . (file_exists($upload_dir) ? '✅ YES' : '❌ NO') . "</p>";
echo "<p>Directory writable: " . (is_writable($upload_dir) ? '✅ YES' : '❌ NO') . "</p>";

// List files in directory
echo "<h3>Files in upload directory:</h3>";
if (file_exists($upload_dir)) {
    $files = scandir($upload_dir);
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $filepath = $upload_dir . $file;
            echo "<li>$file - " . round(filesize($filepath) / 1024, 2) . " KB</li>";
        }
    }
    echo "</ul>";
}

// Get payment proofs from database
$stmt = $pdo->query("SELECT id, order_number, proof_image FROM payment_proofs ORDER BY id DESC LIMIT 5");
$proofs = $stmt->fetchAll();

echo "<h3>Payment Proofs in Database:</h3>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Order #</th><th>Stored Path</th><th>Full URL</th><th>File Exists?</th><th>Preview</th></tr>";

foreach ($proofs as $proof) {
    $full_path = $_SERVER['DOCUMENT_ROOT'] . '/food_delivery/' . $proof['proof_image'];
    $url = "http://localhost/food_delivery/" . $proof['proof_image'];
    $exists = file_exists($full_path);
    
    echo "<tr>";
    echo "<td>{$proof['id']}</td>";
    echo "<td>{$proof['order_number']}</td>";
    echo "<td>{$proof['proof_image']}</td>";
    echo "<td><a href='$url' target='_blank'>$url</a></td>";
    echo "<td>" . ($exists ? '✅ YES' : '❌ NO') . "</td>";
    echo "<td>";
    if ($exists) {
        echo "<img src='$url' width='100' style='border:1px solid #ddd; border-radius:4px;'>";
    } else {
        echo "❌ File missing";
    }
    echo "</td>";
    echo "</tr>";
}
echo "</table>";
?>