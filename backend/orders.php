<?php
require_once 'includes/db.php';
include 'includes/header.php';

// Ensure user is logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

// In a real app, you'd pass an order ID. We'll use a dummy ID for the demo.
$orderId = 1024; // No changes needed here.
$tracking = getOrderTracking($orderId);

// Handle AJAX request for real-time location updates
if (isset($_GET['ajax']) && isset($_GET['order_id'])) {
    header('Content-Type: application/json');
    $currentTracking = getOrderTracking($_GET['order_id']);
    echo json_encode($currentTracking['locations']['courier']);
    exit;
}
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="container tracking-page">
    <div class="tracking-grid">
        <div class="tracking-main">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">Order #<?php echo $tracking['order_id']; ?></span>
                    <h2>Track your delivery</h2>
                </div>
                <span class="badge badge-promo"><?php echo $tracking['status']; ?></span>
            </div>
            
            <!-- Map Container -->
            <div id="tracking-map"></div>
        </div>

        <div class="tracking-sidebar">
            <div class="tracking-card-info">
                <h3>Delivery Details</h3>
                <div class="info-row">
                    <i class="fas fa-motorcycle"></i>
                    <div>
                        <strong><?php echo $tracking['courier_name']; ?></strong>
                        <p>Your Delivery Partner</p>
                    </div>
                </div>
                <div class="info-row">
                    <i class="far fa-clock"></i>
                    <div>
                        <strong><?php echo $tracking['estimated_arrival']; ?></strong>
                        <p>Estimated Arrival</p>
                    </div>
                </div>
                <hr>
                <a href="tel:<?php echo $tracking['courier_phone']; ?>" class="button button-full">
                    <i class="fas fa-phone-alt"></i> Call Courier
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const data = <?php echo json_encode($tracking['locations']); ?>;
    const orderId = <?php echo $orderId; ?>;
    
    // Initialize the map centered between courier and user
    const map = L.map('tracking-map').setView(data.courier, 14);

    // Load OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    // Custom Icons (Optional)
    const restaurantIcon = L.divIcon({ html: '<i class="fas fa-utensils map-icon-rest"></i>', className: 'custom-map-icon' });
    const userIcon = L.divIcon({ html: '<i class="fas fa-home map-icon-user"></i>', className: 'custom-map-icon' });
    const courierIcon = L.divIcon({ html: '<i class="fas fa-biking map-icon-bike"></i>', className: 'custom-map-icon' });

    // Add Markers
    L.marker(data.restaurant, {icon: restaurantIcon}).addTo(map).bindPopup("Restaurant");
    L.marker(data.user, {icon: userIcon}).addTo(map).bindPopup("Your Home");
    const courierMarker = L.marker(data.courier, {icon: courierIcon}).addTo(map).bindPopup("Courier is here");

    // Fit map to show all initial markers
    const group = new L.featureGroup([
        L.marker(data.restaurant), L.marker(data.user), L.marker(data.courier)
    ]);
    map.fitBounds(group.getBounds().pad(0.1));

    // Real-time Polling Logic
    setInterval(async () => {
        try {
            const response = await fetch(`orders.php?order_id=${orderId}&ajax=1`);
            const newPos = await response.json(); // Returns [lat, lng]
            
            if (newPos) {
                courierMarker.setLatLng(newPos);
                
                // Optional: Smoothly pan map to follow courier
                if (!map.getBounds().contains(newPos)) {
                    map.panTo(newPos);
                }
            }
        } catch (error) {
            console.error("Failed to update courier location:", error);
        }
    }, 5000); // Poll every 5 seconds
});
</script>

<?php include 'includes/footer.php'; ?>