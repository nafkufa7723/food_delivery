<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FreshTable Delivery</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Simple fallback styles if CSS file is missing */
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f5f5f5; }
        .site-header { background: #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); padding: 15px 0; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .nav-wrap { display: flex; justify-content: space-between; align-items: center; }
        .brand { font-size: 24px; font-weight: bold; color: #ff6b35; text-decoration: none; }
        .nav-menu a, .nav-actions a { margin-left: 20px; text-decoration: none; color: #333; }
        .button { padding: 10px 20px; border-radius: 5px; text-decoration: none; display: inline-block; }
        .button-outline { border: 1px solid #ff6b35; color: #ff6b35; }
        .button-full { background: #ff6b35; color: #fff; }
    </style>
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="/food%20delivery/frontend/index.php">
            <i class="fas fa-utensils"></i> FreshTable
        </a>

        <nav class="nav-menu">
            <a href="/food%20delivery/frontend/index.php">Home</a>
            <a href="/food%20delivery/backend/restaurants.php">Restaurants</a>
            <a href="/food%20delivery/backend/orders.php">Track Order</a>
            <a href="/food%20delivery/backend/cart.php">Cart</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <a href="/food%20delivery/backend/admin_dashboard.php">Admin Panel</a>
                <?php else: ?>
                    <a href="/food%20delivery/backend/customer_dashboard.php">My Profile</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                <a class="button button-outline" href="/food%20delivery/backend/login.php?logout=1">Logout</a>
            <?php else: ?>
                <a class="button button-outline" href="/food%20delivery/backend/login.php">Login</a>
                <a class="button button-full" href="/food%20delivery/backend/register.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main>