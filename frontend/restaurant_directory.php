<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Restaurants - FreshTable</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f8f9fa; }
        
        .header { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 100; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .header .container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo { font-size: 24px; font-weight: bold; color: #ff6b35; text-decoration: none; }
        .nav a { margin-left: 25px; text-decoration: none; color: #333; font-weight: 500; }
        .nav a:hover { color: #ff6b35; }
        .btn-outline { border: 1px solid #ff6b35; color: #ff6b35 !important; padding: 8px 20px; border-radius: 25px; }
        
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        .hero-section h1 { font-size: 48px; margin-bottom: 15px; }
        .hero-section p { font-size: 18px; opacity: 0.9; }
        
        .search-filter {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-top: -30px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .search-box {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        .search-box input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 50px;
            font-size: 16px;
            outline: none;
        }
        .search-box input:focus {
            border-color: #ff6b35;
        }
        .search-box button {
            padding: 12px 30px;
            background: #ff6b35;
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
        }
        .category-filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-chip {
            padding: 8px 18px;
            background: #f3f4f6;
            border-radius: 50px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        .filter-chip:hover, .filter-chip.active {
            background: #ff6b35;
            color: white;
        }
        
        .restaurants-count {
            margin: 20px 0;
            color: #666;
        }
        
        .restaurant-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 60px;
        }
        .restaurant-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }
        .restaurant-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        .restaurant-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .restaurant-cuisine {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        .restaurant-info {
            padding: 20px;
        }
        .restaurant-name {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .restaurant-desc {
            color: #666;
            font-size: 14px;
            margin-bottom: 12px;
            line-height: 1.5;
        }
        .restaurant-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        .restaurant-meta span {
            font-size: 13px;
            color: #888;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .restaurant-footer {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .btn-menu {
            flex: 1;
            background: #ff6b35;
            color: white;
            padding: 10px;
            border-radius: 25px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }
        .btn-menu:hover {
            background: #e55a2b;
        }
        .btn-location {
            flex: 1;
            background: #22c55e;
            color: white;
            padding: 10px;
            border-radius: 25px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        .btn-location:hover {
            background: #16a34a;
        }
        
        .footer { background: #1a1a1a; color: #888; padding: 50px 0 20px; margin-top: 60px; text-align: center; }
        
        @media (max-width: 768px) {
            .hero-section h1 { font-size: 32px; }
            .restaurant-grid { grid-template-columns: 1fr; }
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
                <a href="restaurant_directory.php">All Restaurants</a>
            <a href="cart.php">Cart</a>
            <a href="order_tracking.php">Track Order</a>
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="../backend/admin_dashboard.php" style="background: #ff6b35; color: white; padding: 8px 15px; border-radius: 25px;">
                    <i class="fas fa-crown"></i> Admin Panel
                </a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <span>Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                <a href="../backend/login.php?logout=1" class="btn-outline">Logout</a>
            <?php else: ?>
                <a href="../backend/login.php">Login</a>
                <a href="../backend/register.php" class="btn-outline">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<section class="hero-section">
    <div class="container">
        <h1>🍕 Find Your Favorite Restaurant</h1>
        <p>Discover hundreds of restaurants delivering to your door</p>
    </div>
</section>

<div class="container">
    <div class="search-filter">
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Search by restaurant name or cuisine...">
            <button onclick="searchRestaurants()"><i class="fas fa-search"></i> Search</button>
        </div>
        <div class="category-filters" id="categoryFilters">
            <span class="filter-chip active" data-cuisine="all" onclick="filterByCuisine('all', this)">All</span>
            <span class="filter-chip" data-cuisine="ethiopian" onclick="filterByCuisine('ethiopian', this)">🇪🇹 Ethiopian</span>
            <span class="filter-chip" data-cuisine="pizza" onclick="filterByCuisine('pizza', this)">🍕 Pizza</span>
            <span class="filter-chip" data-cuisine="burger" onclick="filterByCuisine('burger', this)">🍔 Burgers</span>
            <span class="filter-chip" data-cuisine="sushi" onclick="filterByCuisine('sushi', this)">🍣 Sushi</span>
            <span class="filter-chip" data-cuisine="pasta" onclick="filterByCuisine('pasta', this)">🍝 Pasta</span>
            <span class="filter-chip" data-cuisine="indian" onclick="filterByCuisine('indian', this)">🇮🇳 Indian</span>
            <span class="filter-chip" data-cuisine="chinese" onclick="filterByCuisine('chinese', this)">🇨🇳 Chinese</span>
            <span class="filter-chip" data-cuisine="cafe" onclick="filterByCuisine('cafe', this)">☕ Cafe</span>
            <span class="filter-chip" data-cuisine="international" onclick="filterByCuisine('international', this)">🌍 International</span>
        </div>
    </div>
    
    <div class="restaurants-count" id="restaurantsCount"></div>
    <div class="restaurant-grid" id="restaurantsGrid">
        <div style="text-align: center; padding: 50px;">Loading restaurants...</div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div><h4>FreshTable</h4><p>Fast, fresh food delivery</p></div>
            <div><h4>Quick Links</h4><a href="index.php">Home</a><a href="restaurants.php">Restaurants</a><a href="cart.php">Cart</a></div>
            <div><h4>Support</h4><a href="#">Help Center</a><a href="#">Contact Us</a></div>
        </div>
        <div class="footer-bottom"><p>&copy; 2024 FreshTable. All rights reserved.</p></div>
    </div>
</footer>

<script>
    let allRestaurants = [];
    let currentCuisine = 'all';
    let currentSearch = '';
    
    const cuisineImages = {
        'ethiopian': 'https://images.unsplash.com/photo-1548767795-d8c844737c75?w=400',
        'pizza': 'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=400',
        'burger': 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400',
        'sushi': 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=400',
        'pasta': 'https://images.unsplash.com/photo-1473093226795-af9932fe5856?w=400',
        'indian': 'https://images.unsplash.com/photo-1585937421612-70a008356fbe?w=400',
        'chinese': 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=400',
        'cafe': 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?w=400',
        'international': 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=400',
        'default': 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=400'
    };
    
    async function loadRestaurants() {
        try {
            const response = await fetch('../backend/restaurants_api.php');
            allRestaurants = await response.json();
            displayRestaurants();
        } catch (error) {
            document.getElementById('restaurantsGrid').innerHTML = '<div style="text-align:center; padding:50px;">❌ Failed to load restaurants</div>';
        }
    }
    
    function filterByCuisine(cuisine, element) {
        currentCuisine = cuisine;
        document.querySelectorAll('.filter-chip').forEach(el => el.classList.remove('active'));
        element.classList.add('active');
        displayRestaurants();
    }
    
    function searchRestaurants() {
        currentSearch = document.getElementById('searchInput').value.toLowerCase();
        displayRestaurants();
    }
    
    function displayRestaurants() {
        let filtered = allRestaurants.filter(r => {
            if (currentCuisine !== 'all' && r.category !== currentCuisine) return false;
            if (currentSearch && !r.name.toLowerCase().includes(currentSearch) && !(r.desc && r.desc.toLowerCase().includes(currentSearch))) return false;
            return true;
        });
        
        const countDiv = document.getElementById('restaurantsCount');
        countDiv.innerHTML = `<i class="fas fa-store"></i> ${filtered.length} restaurants found`;
        
        const grid = document.getElementById('restaurantsGrid');
        if (filtered.length === 0) {
            grid.innerHTML = '<div style="text-align:center; padding:50px;">No restaurants found. Try a different search or category.</div>';
            return;
        }
        
        grid.innerHTML = filtered.map(r => `
            <div class="restaurant-card">
                <div class="restaurant-image" style="background-image: url('${cuisineImages[r.category] || cuisineImages.default}');">
                    <span class="restaurant-cuisine">${r.category.charAt(0).toUpperCase() + r.category.slice(1)}</span>
                </div>
                <div class="restaurant-info">
                    <div class="restaurant-name">${r.name}</div>
                    <p class="restaurant-desc">${r.desc || 'Delicious food prepared fresh daily'}</p>
                    <div class="restaurant-meta">
                        <span><i class="fas fa-star" style="color: #fbbf24;"></i> ${r.rating}</span>
                        <span><i class="fas fa-clock"></i> ${r.delivery} min</span>
                        <span><i class="fas fa-tag"></i> Min ${r.minOrder} ETB</span>
                    </div>
                    <div class="restaurant-footer">
                        <a href="menu.php?restaurant_id=${r.id}" class="btn-menu"><i class="fas fa-utensils"></i> View Menu</a>
                        <a href="restaurant_location.php?id=${r.id}" class="btn-location"><i class="fas fa-map-marker-alt"></i> Map</a>
                    </div>
                </div>
            </div>
        `).join('');
    }
    
    loadRestaurants();
</script>
</body>
</html>