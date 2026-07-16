<?php
require_once 'includes/db.php';

$email = 'huze@gmail.com';
$password = 'huze123';

echo "<h1>Testing Login for Chef</h1>";
echo "Email: " . $email . "<br>";
echo "Password: " . $password . "<br><br>";

// Check if user exists
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "✅ User found in database<br>";
    echo "Name: " . $user['name'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Stored Hash: " . $user['password'] . "<br><br>";
    
    // Verify password
    if (password_verify($password, $user['password'])) {
        echo "✅✅✅ PASSWORD IS CORRECT! You can login now. ✅✅✅<br>";
        echo "<a href='login.php'>Go to Login Page</a>";
    } else {
        echo "❌ PASSWORD IS INCORRECT!<br>";
        echo "Please update the password using the hash generator above.<br>";
        
        // Generate correct hash
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        echo "<br>Use this SQL to update the password:<br>";
        echo "<textarea rows='2' cols='80'>UPDATE users SET password = '$new_hash' WHERE email = '$email';</textarea>";
    }
} else {
    echo "❌ User not found! Please create the user first.";
}
?>