<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';

$restaurant_id = $_GET['id'] ?? 1;
$restaurant = null;

// Fetch restaurant details
$stmt = $pdo->prepare("SELECT * FROM restaurants WHERE id = ?");
$stmt->execute([$restaurant_id]);
$restaurant = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($restaurant['name'] ?? 'Restaurant'); ?> - Location Map</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
        
        .map-container {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin: 30px 0;
        }
        #restaurant-map {
            height: 500px;
            width: 100%;
        }
        
        .restaurant-info-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
            align-items: center;
        }
        .restaurant-details {
            flex: 1;
        }
        .restaurant-details h1 {
            font-size: 28px;
            margin-bottom: 10px;
            color: #333;
        }
        .restaurant-details .address {
            color: #666;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .restaurant-details .meta {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        .restaurant-details .meta span {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #888;
            font-size: 14px;
        }
        .directions-btn {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            padding: 12px 25px;
            border-radius: 50px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .directions-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(34,197,94,0.3);
        }
        .back-btn {
            background: #ff6b35;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .nearby-places {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-top: 30px;
        }
        .nearby-places h3 {
            margin-bottom: 20px;
        }
        .place-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
        }
        .place-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 12px;
        }
        .place-icon {
            width: 40px;
            height: 40px;
            background: #ff6b35;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .footer { background: #1a1a1a; color: #888; padding: 40px 0 20px; margin-top: 60px; text-align: center; }
        
        @media (max-width: 768px) {
            .restaurant-info-card { flex-direction: column; text-align: center; }
            .restaurant-details .meta { justify-content: center; }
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
            <?php endif; ?>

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

<div class="container">
    <div style="margin: 20px 0;">
        <a href="javascript:history.back()" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
    
    <div class="restaurant-info-card">
        <div class="restaurant-details">
            <h1><i class="fas fa-store"></i> <?php echo htmlspecialchars($restaurant['name'] ?? 'Restaurant'); ?></h1>
            <div class="address">
                <i class="fas fa-map-marker-alt" style="color: #ff6b35;"></i>
                <span><?php echo htmlspecialchars($restaurant['address'] ?? 'Bole Road, Addis Ababa'); ?></span>
            </div>
            <div class="meta">
                <span><i class="fas fa-star" style="color: #fbbf24;"></i> <?php echo $restaurant['rating'] ?? '4.5'; ?></span>
                <span><i class="fas fa-clock"></i> <?php echo $restaurant['delivery_time'] ?? '30-40 min'; ?></span>
                <span><i class="fas fa-tag"></i> <?php echo $restaurant['cuisine'] ?? 'Various'; ?></span>
            </div>
            <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($restaurant['latitude'] ?? 9.012) . ',' . urlencode($restaurant['longitude'] ?? 38.752); ?>" 
               target="_blank" class="directions-btn">
                <i class="fas fa-directions"></i> Get Directions
            </a>
        </div>
        <div style="text-align: center;">
            <img src="https://maps.googleapis.com/maps/api/staticmap?center=<?php echo ($restaurant['latitude'] ?? 9.012) . ',' . ($restaurant['longitude'] ?? 38.752); ?>&zoom=15&size=200x150&markers=color:red%7C<?php echo ($restaurant['latitude'] ?? 9.012) . ',' . ($restaurant['longitude'] ?? 38.752); ?>&key=YOUR_API_KEY" 
                 alt="Map preview" style="border-radius: 12px; width: 200px; height: 150px; object-fit: cover;">
        </div>
    </div>
    
    <div class="map-container">
        <div id="restaurant-map"></div>
    </div>
    
    <div class="nearby-places">
        <h3><i class="fas fa-building"></i> Nearby Landmarks</h3>
        <div class="place-list" id="nearbyPlaces">
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-bus"></i></div>
                <div>
                    <strong>Bole Medhanialem</strong>
                    <p style="font-size: 12px; color: #888;">0.3 km away</p>
                </div>
            </div>
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-hotel"></i></div>
                <div>
                    <strong>Skylight Hotel</strong>
                    <p style="font-size: 12px; color: #888;">0.5 km away</p>
                </div>
            </div>
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-shopping-mall"></i></div>
                <div>
                    <strong>Edna Mall</strong>
                    <p style="font-size: 12px; color: #888;">0.8 km away</p>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 FreshTable. All rights reserved.</p>
    </div>
</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Restaurant coordinates
    const restaurantLat = <?php echo $restaurant['latitude'] ?? 9.012; ?>;
    const restaurantLng = <?php echo $restaurant['longitude'] ?? 38.752; ?>;
    const restaurantName = "<?php echo htmlspecialchars($restaurant['name'] ?? 'Restaurant'); ?>";
    
    // Initialize map
    const map = L.map('restaurant-map').setView([restaurantLat, restaurantLng], 16);
    
    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    // Custom restaurant icon
    const restaurantIcon = L.divIcon({
        html: '<div style="background: #ff6b35; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.2);"><i class="fas fa-store" style="color: white;"></i></div>',
        className: 'custom-div-icon',
        iconSize: [40, 40],
        popupAnchor: [0, -20]
    });
    
    // Add restaurant marker
    const marker = L.marker([restaurantLat, restaurantLng], { icon: restaurantIcon }).addTo(map);
    marker.bindPopup(`
        <b>${restaurantName}</b><br>
        <i class="fas fa-map-marker-alt"></i> Click for directions<br>
        <a href="https://www.google.com/maps/dir/?api=1&destination=${restaurantLat},${restaurantLng}" target="_blank" style="color: #ff6b35;">Get Directions →</a>
    `).openPopup();
    
    // Add delivery radius circle (5km radius)
    const circle = L.circle([restaurantLat, restaurantLng], {
        color: '#ff6b35',
        fillColor: '#ff6b35',
        fillOpacity: 0.1,
        radius: 3000 // 3km delivery radius
    }).addTo(map);
    
    // Try to get user's location
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            const userLat = position.coords.latitude;
            const userLng = position.coords.longitude;
            
            // Add user marker
            const userIcon = L.divIcon({
                html: '<div style="background: #22c55e; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.2);"><i class="fas fa-user" style="color: white;"></i></div>',
                className: 'custom-div-icon',
                iconSize: [30, 30]
            });
            
            L.marker([userLat, userLng], { icon: userIcon }).addTo(map)
                .bindPopup('<b>Your Location</b><br>You are here!');
            
            // Draw route line between user and restaurant
            const latlngs = [[userLat, userLng], [restaurantLat, restaurantLng]];
            const polyline = L.polyline(latlngs, { color: '#ff6b35', weight: 3, opacity: 0.6 }).addTo(map);
            
            // Calculate distance
            const distance = calculateDistance(userLat, userLng, restaurantLat, restaurantLng);
            const distanceText = document.createElement('div');
            distanceText.style.cssText = 'position: absolute; bottom: 20px; left: 20px; background: white; padding: 10px 15px; border-radius: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); z-index: 1000; font-size: 14px;';
            distanceText.innerHTML = `<i class="fas fa-route"></i> ${distance.toFixed(1)} km from your location`;
            document.querySelector('.map-container').appendChild(distanceText);
            
            // Fit bounds to show both markers
            map.fitBounds([latlngs]);
        }, function() {
            console.log('Geolocation failed');
        });
    }
    
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371; // Earth's radius in km
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                  Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c;
    }
</script>
</body>
</html>