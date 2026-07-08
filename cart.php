<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Your Order';

$cart = $_SESSION['cart'] ?? [];
$lines = [];
$total = 0;

foreach ($cart as $item) {
    $product = getProductById($pdo, $item['id']);
    if (!$product) continue;
    $lineTotal = $product['price'] * $item['qty'];
    $total += $lineTotal;
    $lines[] = [
        'product' => $product,
        'qty' => $item['qty'],
        'line_total' => $lineTotal,
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Your Order</h1>

<?php if (empty($lines)): ?>
    <p>Your cart is empty. <a href="index.php">Go shopping →</a></p>
<?php else: ?>
    <table class="cart-table">
        <thead>
            <tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($lines as $line): ?>
            <tr>
                <td><?= htmlspecialchars($line['product']['name']) ?></td>
                <td><?= (int)$line['qty'] ?> <?= htmlspecialchars($line['product']['unit']) ?></td>
                <td>₦<?= number_format($line['product']['price'], 2) ?></td>
                <td>₦<?= number_format($line['line_total'], 2) ?></td>
                <td>
                    <form action="remove-from-cart.php" method="POST">
                        <input type="hidden" name="product_id" value="<?= (int)$line['product']['id'] ?>">
                        <button type="submit" class="link-btn">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p class="order-total">Total: ₦<?= number_format($total, 2) ?></p>
    <a href="checkout.php" class="btn">Proceed to Checkout</a>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
