<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';

$restaurant_id = $_GET['id'] ?? 1;

// Fetch restaurant details
$stmt = $pdo->prepare("SELECT * FROM restaurants WHERE id = ?");
$stmt->execute([$restaurant_id]);
$restaurant = $stmt->fetch();

if (!$restaurant) {
    header('Location: restaurants.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($restaurant['name']); ?> - Location Map</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ff6b35;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            margin: 20px 0;
        }
        .back-btn:hover {
            background: #e55a2b;
            transform: translateX(-5px);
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
            flex-wrap: wrap;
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
        
        .map-container {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        #restaurant-map {
            height: 500px;
            width: 100%;
        }
        
        .nearby-places {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
        }
        .nearby-places h3 {
            margin-bottom: 20px;
            color: #333;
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
            transition: all 0.3s;
        }
        .place-item:hover {
            background: #fff5f0;
            transform: translateX(5px);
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
            .directions-btn { justify-content: center; }
            .place-list { grid-template-columns: 1fr; }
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
    <a href="javascript:history.back()" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Restaurants
    </a>
    
    <div class="restaurant-info-card">
        <div class="restaurant-details">
            <h1><i class="fas fa-store"></i> <?php echo htmlspecialchars($restaurant['name']); ?></h1>
            <div class="address">
                <i class="fas fa-map-marker-alt" style="color: #ff6b35;"></i>
                <span><?php echo htmlspecialchars($restaurant['address'] ?? 'Bole Road, Addis Ababa, Ethiopia'); ?></span>
            </div>
            <div class="meta">
                <span><i class="fas fa-star" style="color: #fbbf24;"></i> <?php echo $restaurant['rating'] ?? '4.5'; ?></span>
                <span><i class="fas fa-clock"></i> <?php echo $restaurant['delivery_time'] ?? '30-40 min'; ?></span>
                <span><i class="fas fa-tag"></i> <?php echo $restaurant['cuisine'] ?? 'Various'; ?></span>
                <span><i class="fas fa-phone"></i> <?php echo $restaurant['phone'] ?? '+251 911 234 567'; ?></span>
            </div>
            <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($restaurant['latitude'] ?? 9.012) . ',' . urlencode($restaurant['longitude'] ?? 38.752); ?>" 
               target="_blank" class="directions-btn">
                <i class="fas fa-directions"></i> Get Directions (Google Maps)
            </a>
        </div>
        <div style="text-align: center;">
            <div style="background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 16px; padding: 15px 25px; color: white;">
                <i class="fas fa-map-pin" style="font-size: 30px;"></i>
                <p style="font-size: 12px; margin-top: 5px;">Live Location</p>
            </div>
        </div>
    </div>
    
    <div class="map-container">
        <div id="restaurant-map"></div>
    </div>
    
    <div class="nearby-places">
        <h3><i class="fas fa-building"></i> Nearby Landmarks & Places</h3>
        <div class="place-list" id="nearbyPlaces">
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-bus"></i></div>
                <div>
                    <strong>Bole Medhanialem</strong>
                    <p style="font-size: 12px; color: #888;">~0.3 km away</p>
                </div>
            </div>
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-hotel"></i></div>
                <div>
                    <strong>Skylight Hotel</strong>
                    <p style="font-size: 12px; color: #888;">~0.5 km away</p>
                </div>
            </div>
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-shopping-mall"></i></div>
                <div>
                    <strong>Edna Mall</strong>
                    <p style="font-size: 12px; color: #888;">~0.8 km away</p>
                </div>
            </div>
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-park"></i></div>
                <div>
                    <strong>Friendship Park</strong>
                    <p style="font-size: 12px; color: #888;">~1.2 km away</p>
                </div>
            </div>
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-train"></i></div>
                <div>
                    <strong>Lebu Station</strong>
                    <p style="font-size: 12px; color: #888;">~1.5 km away</p>
                </div>
            </div>
            <div class="place-item">
                <div class="place-icon"><i class="fas fa-utensils"></i></div>
                <div>
                    <strong>Bole Nightlife District</strong>
                    <p style="font-size: 12px; color: #888;">~0.4 km away</p>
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
    // Restaurant coordinates from database
    const restaurantLat = <?php echo $restaurant['latitude'] ?? 9.012; ?>;
    const restaurantLng = <?php echo $restaurant['longitude'] ?? 38.752; ?>;
    const restaurantName = "<?php echo htmlspecialchars($restaurant['name']); ?>";
    const restaurantAddress = "<?php echo htmlspecialchars($restaurant['address'] ?? 'Bole Road, Addis Ababa'); ?>";
    
    // Initialize map
    const map = L.map('restaurant-map').setView([restaurantLat, restaurantLng], 16);
    
    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    // Custom restaurant icon
    const restaurantIcon = L.divIcon({
        html: '<div style="background: #ff6b35; width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 4px 15px rgba(0,0,0,0.3); border: 3px solid white;"><i class="fas fa-store" style="color: white;"></i></div>',
        className: 'custom-div-icon',
        iconSize: [45, 45],
        popupAnchor: [0, -22]
    });
    
    // Add restaurant marker
    const marker = L.marker([restaurantLat, restaurantLng], { icon: restaurantIcon }).addTo(map);
    marker.bindPopup(`
        <div style="text-align: center; min-width: 200px;">
            <b style="font-size: 16px; color: #ff6b35;">${restaurantName}</b><br>
            <i class="fas fa-map-marker-alt" style="color: #666; font-size: 12px;"></i> ${restaurantAddress}<br>
            <hr style="margin: 8px 0;">
            <a href="https://www.google.com/maps/dir/?api=1&destination=${restaurantLat},${restaurantLng}" target="_blank" style="background: #22c55e; color: white; padding: 5px 12px; border-radius: 20px; text-decoration: none; font-size: 12px; display: inline-block; margin-top: 5px;">
                <i class="fas fa-directions"></i> Get Directions
            </a>
        </div>
    `).openPopup();
    
    // Add delivery radius circle (3km radius)
    const circle = L.circle([restaurantLat, restaurantLng], {
        color: '#ff6b35',
        fillColor: '#ff6b35',
        fillOpacity: 0.1,
        radius: 3000,
        weight: 2,
        dashArray: '5, 10'
    }).addTo(map);
    
    // Add circle label
    circle.bindTooltip('<i class="fas fa-motorcycle"></i> 3km Delivery Radius', { permanent: false, direction: 'center' });
    
    // Try to get user's location
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            const userLat = position.coords.latitude;
            const userLng = position.coords.longitude;
            
            // Custom user icon
            const userIcon = L.divIcon({
                html: '<div style="background: #22c55e; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; box-shadow: 0 2px 10px rgba(0,0,0,0.2); border: 3px solid white;"><i class="fas fa-user" style="color: white;"></i></div>',
                className: 'custom-div-icon',
                iconSize: [35, 35]
            });
            
            L.marker([userLat, userLng], { icon: userIcon }).addTo(map)
                .bindPopup('<b>Your Location</b><br>You are here!');
            
            // Draw route line between user and restaurant
            const latlngs = [[userLat, userLng], [restaurantLat, restaurantLng]];
            const polyline = L.polyline(latlngs, { 
                color: '#ff6b35', 
                weight: 4, 
                opacity: 0.7,
                dashArray: '10, 10'
            }).addTo(map);
            
            // Calculate distance
            function calculateDistance(lat1, lon1, lat2, lon2) {
                const R = 6371;
                const dLat = (lat2 - lat1) * Math.PI / 180;
                const dLon = (lon2 - lon1) * Math.PI / 180;
                const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                          Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                          Math.sin(dLon/2) * Math.sin(dLon/2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                return R * c;
            }
            
            const distance = calculateDistance(userLat, userLng, restaurantLat, restaurantLng);
            
            // Add distance tooltip
            const distanceControl = L.control({ position: 'bottomleft' });
            distanceControl.onAdd = function() {
                const div = L.DomUtil.create('div', 'info');
                div.innerHTML = `<div style="background: white; padding: 8px 15px; border-radius: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); font-size: 14px; font-weight: 600;">
                                    <i class="fas fa-route" style="color: #ff6b35;"></i> ${distance.toFixed(1)} km from your location
                                </div>`;
                return div;
            };
            distanceControl.addTo(map);
            
            // Fit bounds to show both markers
            const bounds = L.latLngBounds(latlngs);
            map.fitBounds(bounds.pad(0.2));
        }, function() {
            console.log('Geolocation failed or denied');
            // Show message that location is not available
            const control = L.control({ position: 'bottomleft' });
            control.onAdd = function() {
                const div = L.DomUtil.create('div', 'info');
                div.innerHTML = `<div style="background: white; padding: 8px 15px; border-radius: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); font-size: 13px;">
                                    <i class="fas fa-map-marker-alt"></i> Enable location to see distance
                                </div>`;
                return div;
            };
            control.addTo(map);
        });
    } else {
        console.log('Geolocation not supported');
    }
    
    // Add scale bar
    L.control.scale({ imperial: false, metric: true }).addTo(map);
</script>
</body>
</html>