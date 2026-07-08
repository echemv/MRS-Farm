<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Orders';
$status = $_GET['status'] ?? null;
$orders = getAllOrders($pdo, $status);

$statuses = ['pending', 'confirmed', 'delivered', 'cancelled'];
?>

<h1>Orders</h1>

<div class="filters">
    <a href="orders.php" class="<?= !$status ? 'active' : '' ?>">All</a>
    <?php foreach ($statuses as $s): ?>
        <a href="orders.php?status=<?= urlencode($s) ?>" class="<?= $status === $s ? 'active' : '' ?>">
            <?= ucfirst($s) ?>
        </a>
    <?php endforeach; ?>
</div>

<table class="admin-table full">
    <thead>
        <tr><th>#</th><th>Customer</th><th>Phone</th><th>Total</th><th>Status</th><th>Placed</th><th></th></tr>
    </thead>
    <tbody>
    <?php if (empty($orders)): ?>
        <tr><td colspan="7">No orders found.</td></tr>
    <?php endif; ?>
    <?php foreach ($orders as $o): ?>
        <tr>
            <td>#<?= (int)$o['id'] ?></td>
            <td><?= htmlspecialchars($o['full_name']) ?></td>
            <td><?= htmlspecialchars($o['phone']) ?></td>
            <td>₦<?= number_format($o['total_amount'], 2) ?></td>
            <td><span class="badge badge-status-<?= htmlspecialchars($o['status']) ?>"><?= ucfirst($o['status']) ?></span></td>
            <td><?= htmlspecialchars(date('M j, g:ia', strtotime($o['created_at']))) ?></td>
            <td class="actions"><a href="order-detail.php?id=<?= (int)$o['id'] ?>">View →</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
