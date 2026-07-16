<?php
require_once 'includes/db.php';

$email = 'huze@gmail.com';
$password = 'huze123';

// Generate new hash
$new_hash = password_hash($password, PASSWORD_DEFAULT);

echo "Email: " . $email . "<br>";
echo "Password: " . $password . "<br>";
echo "New Hash: " . $new_hash . "<br><br>";

// Update the password
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
$result = $stmt->execute([$new_hash, $email]);

if ($result) {
    echo "✅ Password updated successfully!<br><br>";
    echo "<strong>Try logging in now:</strong><br>";
    echo "URL: <a href='login.php'>http://localhost/food_delivery/backend/login.php</a><br>";
    echo "Email: huze@gmail.com<br>";
    echo "Password: huze123<br>";
    
    // Test the password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (password_verify($password, $user['password'])) {
        echo "<br>✅✅✅ Password verification SUCCESSFUL! You can login now. ✅✅✅";
    } else {
        echo "<br>❌ Password verification FAILED!";
    }
} else {
    echo "❌ Failed to update password";
}
?>