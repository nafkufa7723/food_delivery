<?php
require_once 'includes/db.php';
$orderSuccess = false; // No changes needed here.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderName = trim($_POST['name'] ?? '');
    $orderEmail = trim($_POST['email'] ?? '');
    $orderAddress = trim($_POST['address'] ?? '');
    if ($orderName && $orderEmail && $orderAddress && !empty($_SESSION['cart'])) {
        $_SESSION['order_complete'] = true;
        $_SESSION['cart'] = [];
        $orderSuccess = true;
    }
}
include 'includes/header.php';
?>
<section class="section container checkout-page">
    <div class="section-heading">
        <div>
            <span class="eyebrow">Secure checkout</span>
            <h2>Complete your order</h2>
        </div>
    </div>

    <?php if ($orderSuccess): ?>
        <div class="success-card">
            <h3>Thanks for your order!</h3>
            <p>Your delivery is being prepared and will arrive soon.</p>
            <a class="button button-full" href="index.php">Back to home</a>
        </div>
    <?php elseif (empty($_SESSION['cart'])): ?>
        <div class="empty-state-card">
            <p>Your cart is empty. Add meals before checking out.</p>
            <a class="button button-full" href="restaurants.php">Browse restaurants</a>
        </div>
    <?php else: ?>
        <div class="checkout-grid">
            <div class="checkout-form-card">
                <h3>Delivery details</h3>
                <form method="post" class="checkout-form">
                    <label>
                        Full name
                        <input type="text" name="name" required>
                    </label>
                    <label>
                        Email address
                        <input type="email" name="email" required>
                    </label>
                    <label>
                        Delivery address
                        <textarea name="address" rows="4" required></textarea>
                    </label>
                    <button class="button button-full" type="submit">Place order</button>
                </form>
            </div>
            <aside class="checkout-summary-card">
                <h3>Order summary</h3>
                <?php foreach ($_SESSION['cart'] as $item): ?>
                    <div class="summary-item">
                        <div>
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            <p><?php echo htmlspecialchars($item['restaurant']); ?></p>
                        </div>
                        <span><?php echo formatPrice($item['price'] * $item['quantity']); ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="summary-total">
                    <span>Total</span>
                    <strong><?php echo formatPrice(cartTotal()); ?></strong>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</section>
<?php include 'includes/footer.php'; ?>