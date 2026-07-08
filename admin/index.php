<?php
require_once __DIR__ . '/includes/header.php'; // also runs the auth guard
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Dashboard';
$stats = getDashboardStats($pdo);

// pull a few things that need attention
$lowStockStmt = $pdo->query("SELECT * FROM products WHERE is_active = 1 AND quantity_available <= 5 ORDER BY quantity_available ASC LIMIT 5");
$lowStock = $lowStockStmt->fetchAll();

$pendingOrders = getAllOrders($pdo, 'pending');
$pendingOrders = array_slice($pendingOrders, 0, 5);
?>

<h1>Dashboard</h1>
<p>Welcome back, <?= htmlspecialchars($_SESSION['admin_username']) ?>.</p>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-number"><?= $stats['total_products'] ?></span>
        <span class="stat-label">Active Products</span>
    </div>
    <div class="stat-card <?= $stats['low_stock'] > 0 ? 'stat-warn' : '' ?>">
        <span class="stat-number"><?= $stats['low_stock'] ?></span>
        <span class="stat-label">Low Stock (≤5)</span>
    </div>
    <div class="stat-card <?= $stats['pending_orders'] > 0 ? 'stat-warn' : '' ?>">
        <span class="stat-number"><?= $stats['pending_orders'] ?></span>
        <span class="stat-label">Pending Orders</span>
    </div>
    <div class="stat-card">
        <span class="stat-number"><?= $stats['orders_today'] ?></span>
        <span class="stat-label">Orders Today</span>
    </div>
</div>

<div class="dash-columns">
    <section class="dash-panel">
        <h2>Needs Restocking</h2>
        <?php if (empty($lowStock)): ?>
            <p class="muted">Everything is well stocked.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead><tr><th>Product</th><th>Stock</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($lowStock as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['name']) ?></td>
                        <td><?= (int)$p['quantity_available'] ?> <?= htmlspecialchars($p['unit']) ?></td>
                        <td><a href="product-form.php?id=<?= (int)$p['id'] ?>">Update →</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="dash-panel">
        <h2>Pending Orders</h2>
        <?php if (empty($pendingOrders)): ?>
            <p class="muted">No pending orders right now.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead><tr><th>#</th><th>Customer</th><th>Total</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pendingOrders as $o): ?>
                    <tr>
                        <td>#<?= (int)$o['id'] ?></td>
                        <td><?= htmlspecialchars($o['full_name']) ?></td>
                        <td>₦<?= number_format($o['total_amount'], 2) ?></td>
                        <td><a href="order-detail.php?id=<?= (int)$o['id'] ?>">View →</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
