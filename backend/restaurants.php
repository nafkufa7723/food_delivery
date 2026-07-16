<?php
require_once 'includes/db.php';
include 'includes/header.php';
$query = strtolower(trim($_GET['q'] ?? ''));

$stmt = $pdo->query("SELECT * FROM restaurants");
$restaurants = $stmt->fetchAll();

$filteredRestaurants = array_filter($restaurants, function ($restaurant) use ($query) {
    if (!$query) {
        return true;
    }
    return str_contains(strtolower($restaurant['name']), $query)
        || str_contains(strtolower($restaurant['cuisine']), $query)
        || str_contains(strtolower($restaurant['description']), $query);
});
?>
<section class="section restaurant-listing bg-soft">
    <div class="container">
        <div class="section-heading">
            <div>
                <span class="eyebrow">Explore restaurants</span>
                <h2>Find your next meal</h2>
            </div>
        </div>
        <form class="search-card" action="restaurants.php" method="get">
            <input type="search" name="q" placeholder="Search cuisine, restaurant, or dish" value="<?php echo htmlspecialchars($query); ?>">
            <button type="submit">Search</button>
        </form>
        <div class="restaurant-list">
            <?php foreach ($filteredRestaurants as $restaurant): ?>
                <article class="restaurant-list-card">
                    <div class="restaurant-list-image" style="background-image: url('<?php echo getImagePath($restaurant['image'] ?? '', 'restaurants'); ?>');"></div>
                    <div class="restaurant-list-content">
                        <h3><?php echo htmlspecialchars($restaurant['name']); ?></h3>
                        <p><?php echo htmlspecialchars($restaurant['description']); ?></p>
                        <div class="restaurant-meta">
                            <span><?php echo htmlspecialchars($restaurant['cuisine']); ?></span>
                            <span><?php echo htmlspecialchars($restaurant['delivery_time'] ?? '30 min'); ?></span>
                            <span><?php echo htmlspecialchars($restaurant['rating']); ?> ★</span>
                        </div>
                        <a class="button button-sm" href="menu.php?restaurant=<?php echo $restaurant['slug']; ?>">View menu</a>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (empty($filteredRestaurants)): ?>
                <p class="empty-state">No restaurants matched your search. Try a different keyword.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>