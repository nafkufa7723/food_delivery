<?php
require_once 'includes/db.php';

// Only start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = '';
$messageType = '';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if request is AJAX/JSON or normal form submission
    $isAjax = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
    
    if (!$isAjax) {
        // For normal form submission (browser login)
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = trim($_POST['password'] ?? '');
        $remember = isset($_POST['remember']) ? true : false;

        $stmt = $pdo->prepare("SELECT id, name, email, password, role, google_id, two_factor_enabled FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Set session variables for normal login
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user'] = $user['email'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            // Fetch and store restaurant_id for restaurant owners
            if ($user['role'] === 'restaurant_owner') {
                $stmt_rest = $pdo->prepare("SELECT id FROM restaurants WHERE owner_user_id = ?");
                $stmt_rest->execute([$user['id']]);
                $restaurant = $stmt_rest->fetch();
                if ($restaurant) {
                    $_SESSION['restaurant_id'] = $restaurant['id'];
                }
            }
            
            // ============ ADDED: Fetch chef details for chefs ============
            if ($user['role'] === 'chef') {
                $stmt_chef = $pdo->prepare("SELECT id, restaurant_id, chef_name FROM chefs WHERE user_id = ?");
                $stmt_chef->execute([$user['id']]);
                $chef = $stmt_chef->fetch();
                if ($chef) {
                    $_SESSION['chef_id'] = $chef['id'];
                    $_SESSION['chef_name'] = $chef['chef_name'];
                    $_SESSION['restaurant_id'] = $chef['restaurant_id'];
                }
            }
            
            // Fetch and store driver_id for drivers
            if ($user['role'] === 'driver') {
                $stmt_driver = $pdo->prepare("SELECT id FROM delivery_drivers WHERE user_id = ?");
                $stmt_driver->execute([$user['id']]);
                $driver = $stmt_driver->fetch();
                if ($driver) {
                    $_SESSION['driver_id'] = $driver['id'];
                }
            }

            if ($remember) {
                // Set cookie for 30 days
                setcookie('user_email', $email, time() + (86400 * 30), "/");
                setcookie('user_remember', 'true', time() + (86400 * 30), "/");
            }

            // ============ UPDATED: Role-based redirection with Chef support ============
            // Redirect based on role
            if ($user['role'] === 'admin') {
                header('Location: admin_dashboard.php');
            } elseif ($user['role'] === 'chef') {
                header('Location: chef_dashboard.php');
            } elseif ($user['role'] === 'restaurant_owner') {
                header('Location: restaurant_owner_dashboard.php');
            } elseif ($user['role'] === 'driver') {
                header('Location: driver_dashboard.php');
            } else {
                header('Location: ../frontend/index.php');
            }
            exit;
        }
        
        $message = 'Invalid email or password. Please try again.';
        $messageType = 'error';
    } else {
        // AJAX/JSON request - for mobile app or API
        header('Content-Type: application/json');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = trim($_POST['password'] ?? '');
        $remember = isset($_POST['remember']) ? true : false;

        $stmt = $pdo->prepare("SELECT id, name, email, password, role, google_id, two_factor_enabled FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Also set session for consistency
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user'] = $user['email'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            // Generate JWT using the function from db.php
            $tokenData = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            $token = generateJWT($tokenData);

            // Fetch and store restaurant_id for restaurant owners
            if ($user['role'] === 'restaurant_owner') {
                $stmt_rest = $pdo->prepare("SELECT id FROM restaurants WHERE owner_user_id = ?");
                $stmt_rest->execute([$user['id']]);
                $restaurant = $stmt_rest->fetch();
                if ($restaurant) {
                    $_SESSION['restaurant_id'] = $restaurant['id'];
                }
            }
            
            // ============ ADDED: Fetch chef details for chefs ============
            if ($user['role'] === 'chef') {
                $stmt_chef = $pdo->prepare("SELECT id, restaurant_id, chef_name FROM chefs WHERE user_id = ?");
                $stmt_chef->execute([$user['id']]);
                $chef = $stmt_chef->fetch();
                if ($chef) {
                    $_SESSION['chef_id'] = $chef['id'];
                    $_SESSION['chef_name'] = $chef['chef_name'];
                    $_SESSION['restaurant_id'] = $chef['restaurant_id'];
                }
            }
            
            // Fetch and store driver_id for drivers
            if ($user['role'] === 'driver') {
                $stmt_driver = $pdo->prepare("SELECT id FROM delivery_drivers WHERE user_id = ?");
                $stmt_driver->execute([$user['id']]);
                $driver = $stmt_driver->fetch();
                if ($driver) {
                    $_SESSION['driver_id'] = $driver['id'];
                }
            }

            if ($remember) {
                setcookie('user_email', $email, time() + (86400 * 30), "/");
                setcookie('user_remember', 'true', time() + (86400 * 30), "/");
            }

            // ============ UPDATED: Add redirect URL in JSON response ============
            $redirectUrl = '../frontend/index.php';
            if ($user['role'] === 'admin') {
                $redirectUrl = 'admin_dashboard.php';
            } elseif ($user['role'] === 'chef') {
                $redirectUrl = 'chef_dashboard.php';
            } elseif ($user['role'] === 'restaurant_owner') {
                $redirectUrl = 'restaurant_owner_dashboard.php';
            } elseif ($user['role'] === 'driver') {
                $redirectUrl = 'driver_dashboard.php';
            }

            echo json_encode([
                'success' => true,
                'token' => $token,
                'user' => $tokenData,
                'redirect' => $redirectUrl
            ]);
            exit;
        }
        
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FreshTable Food Delivery</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a090971 0%, #650c65 100%);
            min-height: 100vh;
            
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background food icons */
        .bg-food {
            position: fixed;
            font-size: 40px;
            opacity: 0.1;
            pointer-events: none;
            animation: float 20s infinite linear;
        }

        @keyframes float {
            0% { transform: translateY(100vh) rotate(0deg); }
            100% { transform: translateY(-20vh) rotate(360deg); }
        }

        .login-container {
            width: 100%;
            max-width: 460px;
            padding: 20px;
            z-index: 10;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 32px;
            padding: 48px 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(10px);
            transition: transform 0.3s ease;
        }

        .login-card:hover {
            transform: translateY(-5px);
        }

        .logo {
            text-align: center;
            margin-bottom: 32px;
        }

        .logo a {
            font-size: 32px;
            font-weight: 800;
            text-decoration: none;
            background: linear-gradient(135deg, #ff6b35 0%, #ff8c5a 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
        }

        .logo i {
            font-size: 36px;
            background: linear-gradient(135deg, #ff6b35 0%, #ff8c5a 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-right: 8px;
        }

        .welcome-text {
            text-align: center;
            margin-bottom: 32px;
        }

        .welcome-text h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .welcome-text p {
            color: #666;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i {
            position: absolute;
            left: 16px;
            color: #999;
            font-size: 18px;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border: 2px solid #e0e0e0;
            border-radius: 16px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #ff6b35;
            background: white;
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
        }

        .password-toggle {
            position: absolute;
            right: 16px;
            left: auto !important;
            cursor: pointer;
            color: #999;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox input {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #ff6b35;
        }

        .checkbox span {
            font-size: 14px;
            color: #666;
        }

        .forgot-link {
            font-size: 14px;
            color: #ff6b35;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-link:hover {
            color: #e55a2b;
            text-decoration: underline;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #ff6b35 0%, #ff8c5a 100%);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-bottom: 20px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 107, 53, 0.3);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .divider {
            text-align: center;
            position: relative;
            margin: 24px 0;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e0e0e0;
        }

        .divider span {
            background: white;
            padding: 0 16px;
            position: relative;
            color: #999;
            font-size: 13px;
        }

        .social-login {
            display: flex;
            gap: 16px;
            margin-bottom: 28px;
        }

        .social-btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 16px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 500;
            color: #333;
            text-decoration: none;
        }

        .social-btn:hover {
            border-color: #ff6b35;
            background: #fff5f0;
            transform: translateY(-2px);
        }

        .social-btn i {
            font-size: 20px;
        }

        .social-btn.google i {
            color: #db4437;
        }

        .signup-link {
            text-align: center;
            font-size: 14px;
            color: #666;
        }

        .signup-link a {
            color: #ff6b35;
            text-decoration: none;
            font-weight: 600;
        }

        .signup-link a:hover {
            text-decoration: underline;
        }

        .alert {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }

        .alert-success {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #16a34a;
        }

        .alert i {
            font-size: 18px;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 32px 24px;
            }
            
            .welcome-text h1 {
                font-size: 24px;
            }
            
            .social-login {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<!-- Animated background food icons -->
<div class="bg-food" style="left: 5%; animation-duration: 25s;">🍕</div>
<div class="bg-food" style="left: 15%; animation-duration: 30s; animation-delay: -5s;">🍔</div>
<div class="bg-food" style="left: 25%; animation-duration: 22s; animation-delay: -10s;">🍣</div>
<div class="bg-food" style="left: 35%; animation-duration: 28s;">🌮</div>
<div class="bg-food" style="left: 45%; animation-duration: 35s; animation-delay: -3s;">🍝</div>
<div class="bg-food" style="left: 55%; animation-duration: 26s; animation-delay: -7s;">🥗</div>
<div class="bg-food" style="left: 65%; animation-duration: 32s;">🍹</div>
<div class="bg-food" style="left: 75%; animation-duration: 24s; animation-delay: -2s;">🍦</div>
<div class="bg-food" style="left: 85%; animation-duration: 29s; animation-delay: -8s;">🍪</div>
<div class="bg-food" style="left: 95%; animation-duration: 33s;">🥘</div>

<div class="login-container">
    <div class="login-card">
        <div class="logo">
            <a href="../frontend/index.php">
                <i class="fas fa-utensils"></i> FreshTable
            </a>
        </div>
        
        <div class="welcome-text">
            <h1>Welcome back! 👋</h1>
            <p>Sign in to continue your food journey</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType === 'error' ? 'exclamation-circle' : 'check-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="you@example.com" required 
                           value="<?php echo isset($_COOKIE['user_email']) ? htmlspecialchars($_COOKIE['user_email']) : ''; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="Enter your password" required>
                    <i class="fas fa-eye-slash password-toggle" onclick="togglePassword()" style="cursor: pointer;"></i>
                </div>
            </div>

            <div class="form-options">
                <label class="checkbox">
                    <input type="checkbox" name="remember" <?php echo isset($_COOKIE['user_remember']) ? 'checked' : ''; ?>>
                    <span>Remember me</span>
                </label>
                <a href="#" class="forgot-link">Forgot password?</a>
            </div>

            <button type="submit" class="login-btn">
                <i class="fas fa-arrow-right-to-bracket"></i> Sign In
            </button>
        </form>

        <div class="divider">
            <span>Or continue with</span>
        </div>

        <div class="social-login">
            <button class="social-btn google" onclick="alert('Google login coming soon!')">
                <i class="fab fa-google"></i> Google
            </button>
            <button class="social-btn" onclick="alert('Facebook login coming soon!')">
                <i class="fab fa-facebook"></i> Facebook
            </button>
        </div>

        <div class="signup-link">
            New to FreshTable? <a href="register.php">Create an account</a>
        </div>
    </div>
</div>

<script>
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.querySelector('.password-toggle');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
        } else {
            passwordInput.type = 'password';
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
        }
    }

    // Add floating animation to background icons
    document.querySelectorAll('.bg-food').forEach((el, index) => {
        el.style.left = Math.random() * 100 + '%';
        el.style.animationDuration = (20 + Math.random() * 20) + 's';
        el.style.animationDelay = (Math.random() * -20) + 's';
    });
</script>

</body>
</html>