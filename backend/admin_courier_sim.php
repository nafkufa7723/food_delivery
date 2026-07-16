<?php
require_once 'includes/db.php';
include 'includes/header.php';

// Ensure only admins can access this tool
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    echo "<div class='container section'><div class='alert alert-error'>Access Denied: Admin privileges required.</div></div>";
    include 'includes/footer.php';
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['driver_id'])) {
    $lat = (float)$_POST['latitude'];
    $lng = (float)$_POST['longitude'];
    $id = (int)$_POST['driver_id'];
    
    if (updateCourierLocation($id, $lat, $lng)) {
        $message = "Driver location updated successfully!";
    }
}

// Fetch all drivers for the dropdown
$stmt = $pdo->query("SELECT id, name, latitude, longitude FROM delivery_drivers"); // No changes needed here.
$drivers = $stmt->fetchAll();

// Determine which driver's history to show (persisting selection after POST)
$selectedDriverId = $_POST['driver_id'] ?? ($drivers[0]['id'] ?? 0);
$history = $selectedDriverId ? getCourierHistory($selectedDriverId) : [];
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="container section">
    <div class="section-heading">
        <div>
            <span class="eyebrow">Admin Tools</span>
            <h2>Courier Position Simulator</h2>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success" style="background: #dcfce7; color: #166534; padding: 1rem; border-radius: 12px; margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="tracking-grid">
        <div class="tracking-main">
            <p style="margin-bottom: 15px; color: var(--muted);">Click anywhere on the map to set the new coordinates for the selected driver.</p>
            <div id="sim-map" style="height: 500px; border-radius: 24px; border: 4px solid #fff; box-shadow: var(--shadow);"></div>
        </div>

        <aside class="tracking-sidebar">
            <form method="POST" class="auth-card" style="margin:0;">
                <h3>Update Coordinates</h3>
                <div style="display: grid; gap: 20px; margin-top: 20px;">
                    <label>
                        Select Driver
                        <select name="driver_id" id="driver_id" required style="width:100%; padding:12px; border-radius:12px; border:1px solid #ddd; margin-top:8px;">
                            <?php foreach($drivers as $d): ?>
                                <option value="<?php echo $d['id']; ?>" 
                                        data-lat="<?php echo $d['latitude'] ?? 9.012; ?>" 
                                        data-lng="<?php echo $d['longitude'] ?? 38.752; ?>"
                                        <?php echo ($selectedDriverId == $d['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($d['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Latitude
                        <input type="text" name="latitude" id="lat_input" readonly style="background:#f9fafb;">
                    </label>
                    <label>
                        Longitude
                        <input type="text" name="longitude" id="lng_input" readonly style="background:#f9fafb;">
                    </label>
                    <button type="submit" class="button button-full">Save New Location</button>
                </div>
            </form>
        </aside>
    </div>

    <div class="results-group" style="margin-top: 48px;">
        <h2>Location History (Driver ID: <?php echo $selectedDriverId; ?>)</h2>
        <div class="cart-table">
            <div class="cart-table-header" style="grid-template-columns: 1fr 1fr 1fr;">
                <span>Latitude</span>
                <span>Longitude</span>
                <span>Time Logged</span>
            </div>
            <?php if (empty($history)): ?>
                <div class="cart-table-row" style="grid-template-columns: 1fr;">
                    <p style="text-align: center; padding: 20px; color: var(--muted);">No movement history found for this driver. Click the map and save to create logs.</p>
                </div>
            <?php else: ?>
                <?php foreach ($history as $entry): ?>
                    <div class="cart-table-row" style="grid-template-columns: 1fr 1fr 1fr;">
                        <span><?php echo htmlspecialchars($entry['latitude']); ?></span>
                        <span><?php echo htmlspecialchars($entry['longitude']); ?></span>
                        <span style="color: var(--muted);"><?php echo htmlspecialchars($entry['time']); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const driverSelect = document.getElementById('driver_id');
    const latInput = document.getElementById('lat_input');
    const lngInput = document.getElementById('lng_input');

    // Initial Coords from first driver
    const firstOpt = driverSelect.options[driverSelect.selectedIndex];
    const initialPos = [parseFloat(firstOpt.dataset.lat), parseFloat(firstOpt.dataset.lng)];

    const map = L.map('sim-map').setView(initialPos, 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

    let marker = L.marker(initialPos, {draggable: true}).addTo(map);
    
    function updateUI(latlng) {
        marker.setLatLng(latlng);
        latInput.value = latlng.lat.toFixed(6);
        lngInput.value = latlng.lng.toFixed(6);
    }

    updateUI({lat: initialPos[0], lng: initialPos[1]});

    map.on('click', (e) => updateUI(e.latlng));
    marker.on('dragend', (e) => updateUI(e.target.getLatLng()));

    driverSelect.addEventListener('change', () => {
        const opt = driverSelect.options[driverSelect.selectedIndex];
        const pos = {lat: parseFloat(opt.dataset.lat), lng: parseFloat(opt.dataset.lng)};
        map.panTo(pos);
        updateUI(pos);
    });
});
</script>

<?php include 'includes/footer.php'; ?>