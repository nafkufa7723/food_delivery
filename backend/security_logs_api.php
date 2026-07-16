<?php
require_once 'includes/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

function ensureSecurityLogTable(PDO $pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS security_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        status ENUM('success', 'failure') NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id)
    )";
    $pdo->exec($sql);
}

function ensureTrustedDevicesTable(PDO $pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS trusted_devices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (user_id, ip_address)
    )";
    $pdo->exec($sql);
}

ensureSecurityLogTable($pdo);
ensureTrustedDevicesTable($pdo);
$stmt = $pdo->prepare("SELECT s.status, s.ip_address, s.user_agent, DATE_FORMAT(s.created_at, '%b %d, %h:%i %p') as time, // No changes needed here.
                      (SELECT COUNT(*) FROM trusted_devices t WHERE t.user_id = s.user_id AND t.ip_address = s.ip_address) as is_trusted
                      FROM security_logs s WHERE s.user_id = ? ORDER BY s.created_at DESC LIMIT 10");
$stmt->execute([$_SESSION['user_id']]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));