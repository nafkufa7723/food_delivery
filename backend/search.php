<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

// Get search term from URL query parameter
$searchTerm = trim($_GET['query'] ?? '');
if ($searchTerm !== '') {
    if (isset($_GET['ajax'])) {
        header('Content-Type: application/json');
        $restaurants = searchRestaurants($searchTerm);
        $items = searchMenuItems($searchTerm);
        
        // Enhance results with paths and formatting for JS
        foreach($restaurants as &$r) $r['image_path'] = getImagePath($r['image'], 'restaurants');
        foreach($items as &$i) {
            $i['image_path'] = getImagePath($i['image'], 'dishes');
            $i['price_label'] = formatPrice($i['price']);
        }
        
        echo json_encode(['restaurants' => $restaurants, 'items' => $items]);
        exit;
    }
}
?>

<div class="container search-results-container">
    <div class="search-summary">
        <h1>Search results for "<?php echo htmlspecialchars($searchTerm); ?>"</h1>
        <p id="result-count">Searching for the best flavors...</p>
    </div>

    <div id="search-skeleton" class="results-group">
        <h2>Restaurants</h2>
        <div class="restaurant-grid">
            <?php for($i=0; $i<3; $i++): ?>
                <div class="skeleton-card">
                    <div class="skeleton skeleton-img"></div>
                    <div class="skeleton skeleton-title"></div>
                    <div class="skeleton skeleton-text"></div>
                    <div class="skeleton-footer">
                        <div class="skeleton" style="width: 80px; height: 20px;"></div>
                        <div class="skeleton" style="width: 100px; height: 35px; border-radius: 20px;"></div>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <div id="search-content" style="display: none;">
        <!-- Content injected by JS -->
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    const urlParams = new URLSearchParams(window.location.search);
    const query = urlParams.get('query');
    if (!query) return;

    try {
        const response = await fetch(`search.php?query=${encodeURIComponent(query)}&ajax=1`);
        const data = await response.json();
        
        const content = document.getElementById('search-content');
        const skeleton = document.getElementById('search-skeleton');
        const countText = document.getElementById('result-count');
        
        let html = '';
        const total = data.restaurants.length + data.items.length;
        countText.textContent = `${total} matches found.`;

        if (total === 0) {
            html = `<div class="no-results"><p>No matches found for "${query}".</p><a href="index.php" class="button">Back to Home</a></div>`;
        } else {
            if (data.restaurants.length > 0) {
                html += `<section class="results-group"><h2>Restaurants</h2><div class="restaurant-grid">`;
                data.restaurants.forEach(r => {
                    html += `
                        <div class="restaurant-card">
                            <div class="restaurant-image" style="background-image: url('${r.image_path}')">
                                <div class="card-badges"><span class="badge badge-rating"><i class="fas fa-star"></i> 4.8</span></div>
                            </div>
                            <div class="restaurant-card-body">
                                <h3>${r.name}</h3>
                                <p>${r.description}</p>
                                <div class="item-footer">
                                    <span class="delivery-time"><i class="far fa-clock"></i> 20-30 min</span>
                                    <a href="menu.php?restaurant=${r.slug}" class="button button-outline button-sm">Browse Menu</a>
                                </div>
                            </div>
                        </div>`;
                });
                html += `</div></section>`;
            }

            if (data.items.length > 0) {
                html += `<section class="results-group"><h2>Dishes & Menu Items</h2><div class="menu-grid">`;
                data.items.forEach(i => {
                    html += `
                        <div class="menu-item search-item">
                            <div class="item-image-wrapper">
                                <img src="${i.image_path}" class="item-image" onerror="this.src='../frontend/assets/img/dishes/food-placeholder.jpg'">
                            </div>
                            <h3>${i.name}</h3>
                            <p>${i.description}</p>
                            <div class="item-meta-row">
                                <span class="restaurant-tag">from ${i.restaurant_name}</span>
                                <span class="item-rating"><i class="fas fa-star"></i> 4.5</span>
                            </div>
                            <div class="item-footer">
                                <span class="price">${i.price_label}</span>
                                <a href="menu.php?restaurant=${i.restaurant_slug}" class="button button-sm"><i class="fas fa-plus"></i> Add</a>
                            </div>
                        </div>`;
                });
                html += `</div></section>`;
            }
        }

        content.innerHTML = html;
        skeleton.style.display = 'none';
        content.style.display = 'block';
    } catch (err) {
        console.error('Search failed', err);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>