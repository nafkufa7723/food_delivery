<?php
require_once 'includes/db.php';
// No changes needed here.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update' && isset($_POST['quantities']) && is_array($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $key => $quantity) {
            $quantity = max(1, intval($quantity));
            if (isset($_SESSION['cart'][$key])) {
                $_SESSION['cart'][$key]['quantity'] = $quantity;
            }
        }
    }
    if ($action === 'remove' && isset($_POST['key'])) {
        unset($_SESSION['cart'][$_POST['key']]);
    }
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
    }
    header('Location: cart.php');
    exit;
}

include 'includes/header.php';
?>
<section class="section container cart-page">
    <div class="section-heading">
        <div>
            <span class="eyebrow">Your order</span>
            <h2>Shopping cart</h2>
        </div>
    </div>

    <?php if (empty($_SESSION['cart'])): ?>
        <div class="empty-state-card">
            <p>Your cart is empty. Pick a restaurant and add your favorite dishes.</p>
            <a class="button button-full" href="restaurants.php">Browse restaurants</a>
        </div>
    <?php else: ?>
        <form method="post" class="cart-table">
            <input type="hidden" name="action" value="update">
            <div class="cart-table-header">
                <span>Item</span>
                <span>Quantity</span>
                <span>Price</span>
            </div>
            <?php foreach ($_SESSION['cart'] as $key => $item): ?>
                <div class="cart-table-row">
                    <div>
                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                        <p><?php echo htmlspecialchars($item['restaurant']); ?></p>
                    </div>
                    <div>
                        <input type="number" name="quantities[<?php echo $key; ?>]" value="<?php echo $item['quantity']; ?>" min="1">
                    </div>
                    <div>
                        <span><?php echo formatPrice($item['price'] * $item['quantity']); ?></span>
                        <button class="link-button" type="submit">Update</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </form>

        <div class="cart-summary-panel">
            <div>
                <p>Subtotal</p>
                <strong><?php echo formatPrice(cartTotal()); ?></strong>
            </div>
            <div class="cart-panel-actions">
                <form method="post" class="inline-form">
                    <input type="hidden" name="action" value="clear">
                    <button class="button button-outline" type="submit">Clear cart</button>
                </form>
                <a class="button button-full" href="checkout.php">Proceed to checkout</a>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php include 'includes/footer.php'; ?>