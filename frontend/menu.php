<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';

$restaurant_id = $_GET['restaurant_id'] ?? 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - FreshTable</title>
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
        .btn-outline { border: 1px solid #ff6b35; color: #ff6b35 !important; padding: 8px 20px; border-radius: 25px; text-decoration: none; }
        .cart-badge { background: #ff6b35; color: white; border-radius: 50%; padding: 2px 8px; font-size: 12px; margin-left: 5px; }
        
        .btn-location {
            background: #22c55e;
            color: white;
            padding: 10px 25px;
            border-radius: 30px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 20px;
        }
        .btn-location:hover {
            background: #16a34a;
            transform: translateY(-2px);
        }
        
        .restaurant-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        .restaurant-name { font-size: 48px; margin-bottom: 15px; font-weight: 700; }
        .restaurant-meta { display: flex; justify-content: center; gap: 30px; font-size: 16px; margin-top: 15px; }
        .restaurant-meta span { display: flex; align-items: center; gap: 8px; }
        
        .menu-container { display: grid; grid-template-columns: 280px 1fr; gap: 30px; margin: 40px 0; }
        .categories-sidebar { position: sticky; top: 100px; height: fit-content; background: white; border-radius: 20px; padding: 20px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .categories-sidebar h3 { margin-bottom: 20px; color: #333; }
        .category-item { padding: 12px 16px; margin-bottom: 8px; border-radius: 12px; cursor: pointer; transition: all 0.3s; color: #666; }
        .category-item:hover { background: #fff5f0; color: #ff6b35; }
        .category-item.active { background: #ff6b35; color: white; }
        
        .menu-items { display: flex; flex-direction: column; gap: 16px; }
        .menu-item { 
            background: white; 
            border-radius: 16px; 
            padding: 20px; 
            display: flex; 
            gap: 20px; 
            transition: all 0.3s; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            cursor: pointer;
        }
        .menu-item:hover { 
            transform: translateX(5px); 
            box-shadow: 0 5px 20px rgba(0,0,0,0.1); 
        }
        .item-image {
            width: 100px;
            height: 100px;
            border-radius: 12px;
            object-fit: cover;
            background-size: cover;
            background-position: center;
            background-color: #f0f0f0;
        }
        .item-details { flex: 1; }
        .item-name { font-size: 18px; font-weight: 700; margin-bottom: 8px; color: #333; }
        .item-desc { color: #888; font-size: 14px; margin-bottom: 10px; }
        .item-price { color: #ff6b35; font-weight: 700; font-size: 20px; }
        .add-to-cart { 
            background: #ff6b35; 
            color: white; 
            border: none; 
            padding: 10px 25px; 
            border-radius: 30px; 
            cursor: pointer; 
            font-weight: 600; 
            transition: all 0.3s;
            align-self: center;
        }
        .add-to-cart:hover { background: #e55a2b; transform: scale(1.05); }
        
        /* Image Modal */
        .image-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            cursor: pointer;
            align-items: center;
            justify-content: center;
        }
        .image-modal img {
            max-width: 90%;
            max-height: 90%;
            border-radius: 20px;
        }
        .image-modal .close-modal {
            position: absolute;
            top: 20px;
            right: 40px;
            color: white;
            font-size: 40px;
            cursor: pointer;
        }
        
        .cart-floating {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: white;
            border-radius: 50px;
            padding: 12px 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 15px;
            z-index: 1000;
            cursor: pointer;
        }
        .cart-icon { background: #ff6b35; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        
        .loading, .error { text-align: center; padding: 50px; font-size: 18px; }
        .error { color: #dc2626; }
        .footer { background: #1a1a1a; color: #888; padding: 50px 0 20px; margin-top: 60px; text-align: center; }
        
        @media (max-width: 768px) {
            .menu-container { grid-template-columns: 1fr; }
            .categories-sidebar { position: static; overflow-x: auto; display: flex; gap: 10px; }
            .category-item { white-space: nowrap; }
            .restaurant-name { font-size: 32px; }
            .menu-item { flex-direction: column; text-align: center; }
            .item-image { margin: 0 auto; }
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
            <a href="cart.php">Cart <span class="cart-badge" id="headerCartCount">0</span></a>
            <a href="order_tracking.php">Track Order</a>
            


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

<section class="restaurant-header">
    <div class="container">
        <div class="restaurant-name" id="restaurantName">Loading...</div>
        <div class="restaurant-meta" id="restaurantMeta"></div>
        <a href="restaurant_location.php?id=<?php echo $restaurant_id; ?>" class="btn-location" id="locationBtn">
            <i class="fas fa-map-marker-alt"></i> View Restaurant Location
        </a>
    </div>
</section>

<div class="container">
    <div class="menu-container">
        <div class="categories-sidebar" id="categoriesSidebar">
            <h3><i class="fas fa-list"></i> Categories</h3>
            <div class="loading">Loading categories...</div>
        </div>
        <div class="menu-items" id="menuItems">
            <div class="loading">Loading menu items...</div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div id="imageModal" class="image-modal" onclick="closeImageModal()">
    <span class="close-modal">&times;</span>
    <img id="modalImage" src="" alt="Food Image">
</div>

<div class="cart-floating" id="cartFloating" style="display: none;" onclick="location.href='cart.php'">
    <div class="cart-icon"><i class="fas fa-shopping-cart"></i></div>
    <div><span id="cartItemCount">0</span> items</div>
    <div><strong><span id="cartTotal">0</span> ETB</strong></div>
</div>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 FreshTable. All rights reserved.</p>
    </div>
</footer>

<script>
    let menuData = [];
    let categories = [];
    let currentCategory = '';
    let cart = {};
    let restaurantInfo = {};
    const restaurantId = <?php echo $restaurant_id; ?>;
    
    // Food image mapping based on item name and category
    function getFoodImage(itemName, category) {
        const name = itemName.toLowerCase();
        const images = {
            // Pizza
            'margherita': 'https://images.unsplash.com/photo-1604382355076-af4b0eb60143?w=200',
            'pepperoni': 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=200',
            'hawaiian': 'https://images.unsplash.com/photo-1539158958988-3e9d02a7b102?w=200',
            'bbq chicken': 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=200',
            // Burgers
            'cheeseburger': 'https://images.unsplash.com/photo-1553979459-d2229ba7433b?w=200',
            'double smash': 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=200',
            'bacon burger': 'https://images.unsplash.com/photo-1551782450-17144efb9c50?w=200',
            // Sushi
            'california roll': 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=200',
            'dragon roll': 'https://images.unsplash.com/photo-1617196035154-1e7e6e28b0db?w=200',
            'spicy tuna': 'https://images.unsplash.com/photo-1617196034796-73dfa7b1fd2f?w=200',
            'salmon roll': 'https://images.unsplash.com/photo-1580822184713-fc5400e7fe10?w=200',
            // Ethiopian
            'doro wat': 'https://images.unsplash.com/photo-1548767795-d8c844737c75?w=200',
            'kitfo': 'https://images.unsplash.com/photo-1548767795-d8c844737c75?w=200',
            'tibs': 'https://images.unsplash.com/photo-1548767795-d8c844737c75?w=200',
            'shiro': 'https://images.unsplash.com/photo-1548767795-d8c844737c75?w=200',
            // Pasta
            'carbonara': 'https://images.unsplash.com/photo-1612874742237-6526221588e3?w=200',
            'alfredo': 'https://images.unsplash.com/photo-1645112411344-311ba0340f8e?w=200',
            'arrabbiata': 'https://images.unsplash.com/photo-1563379926898-05f4575a45d8?w=200',
            'lasagna': 'https://images.unsplash.com/photo-1574894709920-11b28e7367c3?w=200',
            // Tacos
            'chicken tacos': 'https://images.unsplash.com/photo-1551504734-5ee1c4a1479b?w=200',
            'beef tacos': 'https://images.unsplash.com/photo-1551504734-5ee1c4a1479b?w=200',
            'fish tacos': 'https://images.unsplash.com/photo-1551504734-5ee1c4a1479b?w=200',
            // Salads
            'caesar salad': 'https://images.unsplash.com/photo-1550304943-4f24f54dd7c9?w=200',
            'greek salad': 'https://images.unsplash.com/photo-1540189549336-e6e99c3679fe?w=200',
            // Drinks
            'coffee': 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?w=200',
            'latte': 'https://images.unsplash.com/photo-1534778101976-62847782c213?w=200',
            'smoothie': 'https://images.unsplash.com/photo-1505252585461-04db1eb84625?w=200',
            // Sides
            'fries': 'https://images.unsplash.com/photo-1630384060421-cb20d0e0649d?w=200',
            'garlic bread': 'https://images.unsplash.com/photo-1573140247632-f8fd74997d5c?w=200',
            'onion rings': 'https://images.unsplash.com/photo-1639024471283-035188835e3a?w=200'
        };
        
        // Check for keyword matches
        for (let [key, url] of Object.entries(images)) {
            if (name.includes(key)) return url;
        }
        
        // Category-based fallback images
        const categoryImages = {
            'Pizza': 'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=200',
            'Burger': 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=200',
            'Burgers': 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=200',
            'Sushi': 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=200',
            'Ethiopian': 'https://images.unsplash.com/photo-1548767795-d8c844737c75?w=200',
            'Pasta': 'https://images.unsplash.com/photo-1473093226795-af9932fe5856?w=200',
            'Tacos': 'https://images.unsplash.com/photo-1551504734-5ee1c4a1479b?w=200',
            'Salads': 'https://images.unsplash.com/photo-1550304943-4f24f54dd7c9?w=200',
            'Drinks': 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?w=200',
            'Coffee': 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?w=200',
            'Sides': 'https://images.unsplash.com/photo-1630384060421-cb20d0e0649d?w=200',
            'Curry': 'https://images.unsplash.com/photo-1585937421612-70a008356fbe?w=200',
            'Chinese': 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=200',
            'Noodles': 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=200',
            'Grill': 'https://images.unsplash.com/photo-1544025162-d76694265947?w=200',
            'Seafood': 'https://images.unsplash.com/photo-1615141982883-c7ad0e69fd62?w=200'
        };
        
        return categoryImages[category] || 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=200';
    }
    
    // Open image modal
    function openImageModal(imageUrl) {
        const modal = document.getElementById('imageModal');
        const modalImg = document.getElementById('modalImage');
        modal.style.display = 'flex';
        modalImg.src = imageUrl;
    }
    
    function closeImageModal() {
        document.getElementById('imageModal').style.display = 'none';
    }
    
    // Load cart from server
    async function loadCart() {
        try {
            const response = await fetch('../backend/get_cart_api.php');
            const data = await response.json();
            cart = data.cart || {};
            updateCartDisplay();
            updateHeaderCartCount();
        } catch (error) {
            console.error('Error loading cart:', error);
            cart = {};
        }
    }
    
    async function saveCart() {
        try {
            const response = await fetch('../backend/update_cart_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart: cart })
            });
            const result = await response.json();
            if (result.success) {
                updateCartDisplay();
                updateHeaderCartCount();
            }
            return result;
        } catch (error) {
            console.error('Error saving cart:', error);
        }
    }
    
    function updateCartDisplay() {
        const itemCount = Object.values(cart).reduce((sum, item) => sum + item.quantity, 0);
        const total = Object.values(cart).reduce((sum, item) => sum + (item.price * item.quantity), 0);
        
        const floatingCart = document.getElementById('cartFloating');
        if (itemCount > 0) {
            floatingCart.style.display = 'flex';
            document.getElementById('cartItemCount').textContent = itemCount;
            document.getElementById('cartTotal').textContent = total.toFixed(2);
        } else {
            floatingCart.style.display = 'none';
        }
    }
    
    async function updateHeaderCartCount() {
        try {
            const response = await fetch('../backend/get_cart_api.php');
            const data = await response.json();
            const cartData = data.cart || {};
            const count = Object.values(cartData).reduce((sum, item) => sum + item.quantity, 0);
            const cartCountElement = document.getElementById('headerCartCount');
            if (cartCountElement) {
                cartCountElement.textContent = count;
            }
        } catch (error) {
            console.error('Error updating header cart count:', error);
        }
    }
    
    async function addToCart(id, name, price, emoji, imageUrl) {
        const key = id;
        if (cart[key]) {
            cart[key].quantity++;
        } else {
            cart[key] = { id: id, name: name, price: price, quantity: 1, emoji: emoji, image: imageUrl };
        }
        
        await saveCart();
        updateCartDisplay();
        
        const btn = event.target.closest('.add-to-cart');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Added!';
        setTimeout(() => {
            btn.innerHTML = originalText;
        }, 1000);
    }
    
    async function loadRestaurantData() {
        try {
            const restResponse = await fetch('../backend/restaurants_api.php');
            const restaurants = await restResponse.json();
            restaurantInfo = restaurants.find(r => r.id == restaurantId) || {};
            
            document.getElementById('restaurantName').textContent = restaurantInfo.name || 'Restaurant';
            document.getElementById('restaurantMeta').innerHTML = `
                <span><i class="fas fa-star"></i> ${restaurantInfo.rating || '4.5'}</span>
                <span><i class="fas fa-clock"></i> ${restaurantInfo.delivery || '30'} min</span>
                <span><i class="fas fa-tag"></i> Min ${restaurantInfo.minOrder || 150} ETB</span>
            `;
            
            const menuResponse = await fetch(`../backend/menu_management.php?restaurant_id=${restaurantId}`);
            menuData = await menuResponse.json();
            
            if (menuData && menuData.length > 0) {
                categories = [...new Set(menuData.map(item => item.category))];
                renderCategories();
                currentCategory = categories[0];
                renderMenuItems(currentCategory);
            } else {
                document.getElementById('menuItems').innerHTML = '<div class="error">No menu items available for this restaurant.</div>';
                document.getElementById('categoriesSidebar').innerHTML = '<h3>Categories</h3><div class="error">No categories found</div>';
            }
        } catch (error) {
            console.error('Error loading menu:', error);
            document.getElementById('menuItems').innerHTML = `<div class="error">Failed to load menu. Please check that your database has menu items.</div>`;
            document.getElementById('categoriesSidebar').innerHTML = '<h3>Categories</h3><div class="error">Error loading</div>';
        }
    }
    
    function renderCategories() {
        const container = document.getElementById('categoriesSidebar');
        if (!categories || categories.length === 0) {
            container.innerHTML = '<h3>Categories</h3><div class="error">No categories</div>';
            return;
        }
        
        const categoriesHtml = categories.map(cat => {
            const itemCount = menuData.filter(item => item.category === cat).length;
            return `
                <div class="category-item ${currentCategory === cat ? 'active' : ''}" onclick="selectCategory('${cat}', this)">
                    ${cat}
                    <span style="float: right; font-size: 12px;">(${itemCount})</span>
                </div>
            `;
        }).join('');
        
        container.innerHTML = `<h3><i class="fas fa-list"></i> Categories</h3>${categoriesHtml}`;
    }
    
    function selectCategory(category, element) {
        currentCategory = category;
        document.querySelectorAll('.category-item').forEach(el => el.classList.remove('active'));
        element.classList.add('active');
        renderMenuItems(category);
    }
    
    function renderMenuItems(category) {
        const items = menuData.filter(item => item.category === category);
        
        if (!items || items.length === 0) {
            document.getElementById('menuItems').innerHTML = '<div class="error">No items in this category</div>';
            return;
        }
        
        const itemsHtml = items.map(item => {
            const imageUrl = getFoodImage(item.name, item.category);
            return `
                <div class="menu-item">
                    <img src="${imageUrl}" class="item-image" onclick="event.stopPropagation(); openImageModal('${imageUrl}')" style="cursor: pointer;">
                    <div class="item-details">
                        <div class="item-name">${escapeHtml(item.name)}</div>
                        <div class="item-desc">${escapeHtml(item.description || 'Delicious meal prepared fresh')}</div>
                        <div class="item-price">${parseFloat(item.price).toFixed(2)} ETB</div>
                    </div>
                    <button class="add-to-cart" onclick="addToCart(${item.id}, '${escapeHtml(item.name)}', ${item.price}, '${item.emoji || '🍽️'}', '${imageUrl}')">
                        <i class="fas fa-plus"></i> Add to Cart
                    </button>
                </div>
            `;
        }).join('');
        
        document.getElementById('menuItems').innerHTML = itemsHtml;
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    // Initialize
    loadCart();
    loadRestaurantData();
</script>
</body>
</html>