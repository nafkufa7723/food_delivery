<?php
session_start();
require_once '../backend/includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FreshTable - Food Delivery</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8f9fa; }
        
        /* Header Styles */
        .header { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .header .container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo { font-size: 24px; font-weight: bold; color: #ff6b35; text-decoration: none; font-family: 'Syne', sans-serif; }
        .nav a { margin-left: 25px; text-decoration: none; color: #333; font-weight: 500; transition: color 0.3s; }
        .nav a:hover { color: #ff6b35; }
        .btn-outline { border: 1px solid #ff6b35; color: #ff6b35 !important; padding: 8px 20px; border-radius: 25px; }
        .btn-outline:hover { background: #ff6b35; color: white !important; }
        
        /* Hero Section */
        .hero { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 80px 0; text-align: center; }
        .hero h1 { font-size: 52px; margin-bottom: 20px; font-weight: 800; }
        .hero p { font-size: 20px; margin-bottom: 30px; opacity: 0.9; }
        .btn-primary { display: inline-block; padding: 14px 35px; background: #ff6b35; color: white; text-decoration: none; border-radius: 50px; font-weight: 600; transition: transform 0.3s, box-shadow 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(255,107,53,0.4); }
        
        /* Search Bar */
        .search-section { margin-top: -30px; margin-bottom: 50px; }
        .search-box { max-width: 600px; margin: 0 auto; background: white; border-radius: 50px; padding: 5px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); display: flex; }
        .search-box input { flex: 1; padding: 18px 25px; border: none; background: transparent; font-size: 16px; outline: none; }
        .search-box button { padding: 12px 30px; background: #ff6b35; color: white; border: none; border-radius: 50px; cursor: pointer; font-weight: 600; }
        
        /* Restaurant Grid */
        .section-title { font-size: 32px; margin: 40px 0 30px; font-weight: 700; }
        .restaurant-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px; margin-bottom: 60px; }
        .restaurant-card { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 15px rgba(0,0,0,0.08); transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; }
        .restaurant-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .restaurant-image { height: 180px; background-size: cover; background-position: center; background-color: #e0e0e0; }
        .restaurant-info { padding: 20px; }
        .restaurant-info h3 { margin-bottom: 8px; font-size: 20px; }
        .restaurant-info p { color: #666; margin-bottom: 12px; line-height: 1.5; }
        .restaurant-meta { display: flex; gap: 15px; color: #888; font-size: 14px; margin-bottom: 15px; }
        .restaurant-meta span { display: flex; align-items: center; gap: 5px; }
        .btn-sm { padding: 8px 20px; background: #ff6b35; color: white; text-decoration: none; border-radius: 25px; display: inline-block; font-size: 14px; font-weight: 600; }
        
        /* Categories */
        .categories { display: flex; gap: 15px; overflow-x: auto; margin-bottom: 40px; padding-bottom: 10px; }
        .category-chip { padding: 10px 25px; background: white; border: 1px solid #e0e0e0; border-radius: 50px; cursor: pointer; transition: all 0.3s; white-space: nowrap; }
        .category-chip:hover, .category-chip.active { background: #ff6b35; color: white; border-color: #ff6b35; }
        
        /* Footer */
        .footer { background: #1a1a1a; color: #888; padding: 50px 0 20px; margin-top: 60px; }
        .footer-bottom { text-align: center; padding-top: 20px; border-top: 1px solid #333; }
        
        @media (max-width: 768px) {
            .hero h1 { font-size: 32px; }
            .header .container { flex-direction: column; height: auto; padding: 15px 20px; gap: 15px; }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="container">
        <a href="index.php" class="logo">🍔 FreshTable</a>
        <div class="nav">
            <a href="index.php">Home</a>
            <a href="restaurants.php">Restaurants</a>
            <a href="cart.php">Cart</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <a href="admin_dashboard.php">Admin Panel</a>
                <?php else: ?>
                    <a href="customer_dashboard.php">My Profile</a>
                <?php endif; ?>
                <span style="color: #666; font-size: 14px;">Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                <a href="../backend/login.php?logout=1" class="btn-outline">Logout</a>
            <?php else: ?>
                <a href="../backend/login.php">Login</a>
                <a href="../backend/register.php" class="btn-outline">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<section class="hero">
    <div class="container">
        <h1>Delicious Food<br>Delivered Fast</h1>
        <p>Order from the best restaurants in your area</p>
        <a href="restaurants.php" class="btn-primary">Order Now →</a>
    </div>
</section>

<div class="container search-section">
    <div class="search-box">
        <input type="text" id="searchInput" placeholder="Search for restaurants or dishes...">
        <button onclick="searchByQuery()">Search</button>
    </div>
</div>

<div class="container">
    <div class="categories" id="categories">
        <div class="category-chip active" onclick="filterCategory('all', this)">All</div>
        <div class="category-chip" onclick="filterCategory('pizza', this)">🍕 Pizza</div>
        <div class="category-chip" onclick="filterCategory('burger', this)">🍔 Burger</div>
        <div class="category-chip" onclick="filterCategory('sushi', this)">🍣 Sushi</div>
        <div class="category-chip" onclick="filterCategory('pasta', this)">🍝 Pasta</div>
    </div>
    
    <h2 class="section-title">Featured Restaurants</h2>
    <div class="restaurant-grid" id="restaurantsGrid">
        <!-- Restaurants will be loaded here via JS -->
    </div>
</div>

<footer class="footer">
    <div class="container">
        <div class="footer-bottom">
            <p>&copy; 2024 FreshTable. All rights reserved.</p>
        </div>
    </div>
</footer>

<script>
    let allRestaurants = [];
    let currentCategory = 'all';
    
    async function loadRestaurants() {
        try {
            const response = await fetch('../backend/restaurants_api.php');
            allRestaurants = await response.json();
            displayRestaurants();
        } catch (error) {
            console.error('Error loading restaurants:', error);
            document.getElementById('restaurantsGrid').innerHTML = '<div style="text-align:center; padding:50px;">❌ Failed to load restaurants. Please check your database.</div>';
        }
    }
    
    function displayRestaurants(list = null) {
        let filtered = list || allRestaurants;
        if (!list && currentCategory !== 'all') {
            filtered = allRestaurants.filter(r => r.category === currentCategory);
        }
        
        const grid = document.getElementById('restaurantsGrid');
        if (filtered.length === 0) {
            grid.innerHTML = '<div style="text-align:center; padding:50px;">No restaurants found.</div>';
            return;
        }
        
        grid.innerHTML = filtered.map(r => `
            <div class="restaurant-card" onclick="location.href='menu.php?restaurant=${r.slug || r.id}'">
                <div class="restaurant-image" style="background-image: url('https://picsum.photos/300/180?random=${r.id}')"></div>
                <div class="restaurant-info">
                    <h3>${r.name}</h3>
                    <p>${r.desc || 'Delicious food prepared fresh daily'}</p>
                    <div class="restaurant-meta">
                        <span>⭐ ${r.rating}</span>
                        <span>🚚 ${r.delivery} min</span>
                        <span>💰 Min ${r.minOrder} ETB</span>
                    </div>
                    <a href="menu.php?restaurant=${r.slug || r.id}" class="btn-sm">View Menu →</a>
                </div>
            </div>
        `).join('');
    }
    
    function filterCategory(category, element) {
        currentCategory = category;
        document.querySelectorAll('.category-chip').forEach(el => el.classList.remove('active'));
        element.classList.add('active');
        displayRestaurants();
    }
    
    function searchByQuery() {
        const query = document.getElementById('searchInput').value.toLowerCase();
        const filtered = allRestaurants.filter(r => 
            r.name.toLowerCase().includes(query) || 
            r.category.toLowerCase().includes(query)
        );
        displayRestaurants(filtered);
    }
    
    loadRestaurants();
</script>
</body>
</html>