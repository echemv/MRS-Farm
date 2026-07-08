<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/customer-auth.php'; // must be logged in
$pageTitle = 'My Orders';

$orders = getOrdersByCustomer($pdo, (int)$_SESSION['customer_id']);

require_once __DIR__ . '/includes/header.php';
?>

<h1>My Orders</h1>

<?php if (empty($orders)): ?>
    <p>You haven't placed any orders yet. <a href="index.php">Start shopping →</a></p>
<?php else: ?>
    <table class="cart-table">
        <thead>
            <tr><th>Order</th><th>Placed</th><th>Total</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td>#<?= (int)$o['id'] ?></td>
                <td><?= htmlspecialchars(date('M j, Y', strtotime($o['created_at']))) ?></td>
                <td>₦<?= number_format($o['total_amount'], 2) ?></td>
                <td><?= ucfirst(htmlspecialchars($o['status'])) ?></td>
                <td><a href="my-order-detail.php?id=<?= (int)$o['id'] ?>">View →</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
