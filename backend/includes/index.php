<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';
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
        
        .header { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .header .container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo { font-size: 24px; font-weight: bold; color: #ff6b35; text-decoration: none; }
        .nav a { margin-left: 25px; text-decoration: none; color: #333; font-weight: 500; transition: color 0.3s; }
        .nav a:hover { color: #ff6b35; }
        .btn-outline { border: 1px solid #ff6b35; color: #ff6b35 !important; padding: 8px 20px; border-radius: 25px; text-decoration: none; }
        .btn-outline:hover { background: #ff6b35; color: white !important; }
        
        .hero { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 80px 0; text-align: center; }
        .hero h1 { font-size: 52px; margin-bottom: 20px; }
        .hero p { font-size: 20px; margin-bottom: 30px; }
        .btn-primary { display: inline-block; padding: 14px 35px; background: #ff6b35; color: white; text-decoration: none; border-radius: 50px; font-weight: 600; transition: all 0.3s; }
        .btn-primary:hover { background: #e55a2b; transform: translateY(-2px); }
        
        .search-section { margin-top: -30px; margin-bottom: 50px; }
        .search-box { max-width: 600px; margin: 0 auto; background: white; border-radius: 50px; padding: 5px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); display: flex; }
        .search-box input { flex: 1; padding: 18px 25px; border: none; background: transparent; font-size: 16px; outline: none; }
        .search-box button { padding: 12px 30px; background: #ff6b35; color: white; border: none; border-radius: 50px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .search-box button:hover { background: #e55a2b; }
        
        .section-title { font-size: 32px; margin: 40px 0 30px; }
        .restaurant-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px; margin-bottom: 60px; }
        .restaurant-card { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 15px rgba(0,0,0,0.08); cursor: pointer; transition: all 0.3s; }
        .restaurant-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .restaurant-image { height: 200px; background-size: cover; background-position: center; background-color: #e0e0e0; }
        .restaurant-info { padding: 20px; }
        .restaurant-info h3 { margin-bottom: 8px; font-size: 20px; }
        .restaurant-info p { color: #666; margin-bottom: 12px; line-height: 1.5; }
        .restaurant-meta { display: flex; gap: 15px; color: #888; font-size: 14px; margin-bottom: 15px; }
        .restaurant-meta span { display: flex; align-items: center; gap: 5px; }
        .btn-sm { padding: 8px 20px; background: #ff6b35; color: white; text-decoration: none; border-radius: 25px; display: inline-block; font-size: 14px; transition: all 0.3s; }
        .btn-sm:hover { background: #e55a2b; }
        
        .categories { display: flex; gap: 15px; overflow-x: auto; margin-bottom: 40px; padding-bottom: 10px; }
        .category-chip { padding: 10px 25px; background: white; border: 1px solid #e0e0e0; border-radius: 50px; cursor: pointer; white-space: nowrap; transition: all 0.3s; display: flex; align-items: center; gap: 8px; }
        .category-chip:hover, .category-chip.active { background: #ff6b35; color: white; border-color: #ff6b35; }
        
        .featured-banner { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 60px; }
        .featured-card { background: linear-gradient(135deg, #ff6b35, #ff8c5a); border-radius: 20px; padding: 30px; color: white; position: relative; overflow: hidden; cursor: pointer; transition: all 0.3s; }
        .featured-card:hover { transform: translateY(-5px); }
        .featured-card h3 { font-size: 28px; margin-bottom: 10px; }
        .featured-card p { opacity: 0.9; margin-bottom: 20px; }
        .featured-card .btn-white { background: white; color: #ff6b35; padding: 10px 25px; border-radius: 25px; text-decoration: none; display: inline-block; font-weight: 600; }
        .featured-img { position: absolute; right: -20px; bottom: -20px; width: 150px; height: 150px; opacity: 0.3; font-size: 120px; }
        
        .footer { background: #1a1a1a; color: #888; padding: 50px 0 20px; margin-top: 60px; }
        .footer-content { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px; margin-bottom: 30px; }
        .footer h4 { color: white; margin-bottom: 15px; }
        .footer a { color: #888; text-decoration: none; display: block; margin-bottom: 10px; transition: color 0.3s; }
        .footer a:hover { color: #ff6b35; }
        .footer-bottom { text-align: center; padding-top: 20px; border-top: 1px solid #333; }
        
        .skeleton { background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; }
        @keyframes loading { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
        .skeleton-img { height: 200px; border-radius: 16px 16px 0 0; }
        .skeleton-text { height: 20px; margin: 10px 0; border-radius: 5px; }
        .skeleton-title { height: 24px; width: 70%; border-radius: 5px; }
        
        @media (max-width: 768px) {
            .hero h1 { font-size: 32px; }
            .featured-banner { grid-template-columns: 1fr; }
            .header .container { flex-direction: column; height: auto; padding: 15px 20px; gap: 15px; }
            .nav a { margin: 0 12px; }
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
            <a href="orders.php">Track Order</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <span style="color: #666;">Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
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
        <input type="text" id="searchInput" placeholder="Search for restaurants or dishes..." onkeyup="if(event.key==='Enter') searchRestaurants()">
        <button onclick="searchRestaurants()">Search</button>
    </div>
</div>

<div class="container">
    <!-- Categories -->
    <div class="categories" id="categories">
        <div class="category-chip active" data-category="all" onclick="filterCategory('all', this)">
            🍽️ All
        </div>
        <div class="category-chip" data-category="pizza" onclick="filterCategory('pizza', this)">
            🍕 Pizza
        </div>
        <div class="category-chip" data-category="burger" onclick="filterCategory('burger', this)">
            🍔 Burgers
        </div>
        <div class="category-chip" data-category="sushi" onclick="filterCategory('sushi', this)">
            🍣 Sushi
        </div>
        <div class="category-chip" data-category="tacos" onclick="filterCategory('tacos', this)">
            🌮 Tacos
        </div>
        <div class="category-chip" data-category="pasta" onclick="filterCategory('pasta', this)">
            🍝 Pasta
        </div>
    </div>
    
    <!-- Featured Banner -->
    <div class="featured-banner">
        <div class="featured-card" onclick="location.href='restaurants.php'">
            <h3>🔥 50% OFF</h3>
            <p>On your first order</p>
            <span class="btn-white">Order Now</span>
            <div class="featured-img">🍕</div>
        </div>
        <div class="featured-card" style="background: linear-gradient(135deg, #4a90e2, #357abd);" onclick="location.href='restaurants.php'">
            <h3>🚚 Free Delivery</h3>
            <p>On orders above 500 ETB</p>
            <span class="btn-white">Explore</span>
            <div class="featured-img">🚚</div>
        </div>
    </div>
    
    <h2 class="section-title">Featured Restaurants</h2>
    <div class="restaurant-grid" id="restaurantsGrid">
        <div class="restaurant-card"><div class="skeleton-img skeleton"></div><div class="restaurant-info"><div class="skeleton-title skeleton"></div><div class="skeleton-text skeleton"></div><div class="skeleton-text skeleton" style="width: 60%;"></div></div></div>
        <div class="restaurant-card"><div class="skeleton-img skeleton"></div><div class="restaurant-info"><div class="skeleton-title skeleton"></div><div class="skeleton-text skeleton"></div><div class="skeleton-text skeleton" style="width: 60%;"></div></div></div>
        <div class="restaurant-card"><div class="skeleton-img skeleton"></div><div class="restaurant-info"><div class="skeleton-title skeleton"></div><div class="skeleton-text skeleton"></div><div class="skeleton-text skeleton" style="width: 60%;"></div></div></div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div>
                <h4>FreshTable</h4>
                <p>Fast, fresh food delivery<br>from your favorite restaurants.</p>
            </div>
            <div>
                <h4>Quick Links</h4>
                <a href="index.php">Home</a>
                <a href="restaurants.php">Restaurants</a>
                <a href="cart.php">Cart</a>
            </div>
            <div>
                <h4>Support</h4>
                <a href="#">Help Center</a>
                <a href="#">Contact Us</a>
                <a href="#">Privacy Policy</a>
            </div>
        </div>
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
            console.error('Error:', error);
            document.getElementById('restaurantsGrid').innerHTML = '<div style="text-align:center; padding:50px;">❌ Failed to load restaurants. Please check your database.</div>';
        }
    }
    
    function displayRestaurants() {
        let filtered = allRestaurants;
        if (currentCategory !== 'all') {
            filtered = allRestaurants.filter(r => r.category === currentCategory);
        }
        
        const grid = document.getElementById('restaurantsGrid');
        if (filtered.length === 0) {
            grid.innerHTML = '<div style="text-align:center; padding:50px;">No restaurants found.</div>';
            return;
        }
        
        grid.innerHTML = filtered.map(r => `
            <div class="restaurant-card" onclick="viewRestaurant(${r.id})">
                <div class="restaurant-image" style="background-image: url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=400'); background-size: cover; background-position: center;">
                </div>
                <div class="restaurant-info">
                    <h3>${r.name}</h3>
                    <p>${r.desc || 'Delicious food prepared fresh daily'}</p>
                    <div class="restaurant-meta">
                        <span>⭐ ${r.rating}</span>
                        <span>🚚 ${r.delivery} min</span>
                        <span>💰 Min ${r.minOrder} ETB</span>
                    </div>
                    <a href="menu.php?restaurant_id=${r.id}" class="btn-sm">View Menu →</a>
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
    
    function searchRestaurants() {
        const query = document.getElementById('searchInput').value.toLowerCase();
        if (!query) {
            displayRestaurants();
            return;
        }
        const filtered = allRestaurants.filter(r => r.name.toLowerCase().includes(query));
        const grid = document.getElementById('restaurantsGrid');
        if (filtered.length === 0) {
            grid.innerHTML = '<div style="text-align:center; padding:50px;">No restaurants found matching "' + query + '"</div>';
        } else {
            grid.innerHTML = filtered.map(r => `
                <div class="restaurant-card" onclick="viewRestaurant(${r.id})">
                    <div class="restaurant-image" style="background-image: url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=400');">
                    </div>
                    <div class="restaurant-info">
                        <h3>${r.name}</h3>
                        <p>${r.desc || 'Delicious food prepared fresh daily'}</p>
                        <div class="restaurant-meta">
                            <span>⭐ ${r.rating}</span>
                            <span>🚚 ${r.delivery} min</span>
                        </div>
                        <a href="menu.php?restaurant_id=${r.id}" class="btn-sm">View Menu →</a>
                    </div>
                </div>
            `).join('');
        }
    }
    
    function viewRestaurant(id) {
        window.location.href = `menu.php?restaurant_id=${id}`;
    }
    
    loadRestaurants();
</script>

</body>
</html>