<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/customer-auth.php'; // must be logged in
$pageTitle = 'Order Detail';

$id = (int)($_GET['id'] ?? 0);
// getCustomerOrder only returns a row if this order belongs to the logged-in
// customer — this stops one customer from viewing another's order by
// guessing an id in the URL.
$order = getCustomerOrder($pdo, (int)$_SESSION['customer_id'], $id);

if (!$order) {
    $_SESSION['flash'] = 'Order not found.';
    header('Location: my-orders.php');
    exit;
}

$items = getOrderItems($pdo, $id);

require_once __DIR__ . '/includes/header.php';
?>

<p><a href="my-orders.php">← Back to My Orders</a></p>
<h1>Order #<?= (int)$order['id'] ?></h1>
<p>Placed <?= htmlspecialchars(date('F j, Y g:ia', strtotime($order['created_at']))) ?></p>
<p>Status: <strong><?= ucfirst(htmlspecialchars($order['status'])) ?></strong></p>
<p>Delivering to: <?= nl2br(htmlspecialchars($order['delivery_address'])) ?></p>

<table class="cart-table">
    <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
        <tr>
            <td><?= htmlspecialchars($item['product_name']) ?></td>
            <td><?= (int)$item['quantity'] ?> <?= htmlspecialchars($item['unit']) ?></td>
            <td>₦<?= number_format($item['price_at_order'], 2) ?></td>
            <td>₦<?= number_format($item['price_at_order'] * $item['quantity'], 2) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="order-total">Total: ₦<?= number_format($order['total_amount'], 2) ?></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
