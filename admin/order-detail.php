<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Order Detail';
$id = (int)($_GET['id'] ?? 0);
$order = getOrderById($pdo, $id);

if (!$order) {
    $_SESSION['flash'] = 'Order not found.';
    header('Location: orders.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = $_POST['status'] ?? '';
    try {
        updateOrderStatus($pdo, $id, $newStatus);
        header('Location: order-detail.php?id=' . $id);
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$items = getOrderItems($pdo, $id);
$statuses = ['pending', 'confirmed', 'delivered', 'cancelled'];
?>

<p><a href="orders.php">← Back to Orders</a></p>
<h1>Order #<?= (int)$order['id'] ?></h1>

<?php if (!empty($error)): ?>
    <div class="flash error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="dash-columns">
    <section class="dash-panel">
        <h2>Customer</h2>
        <p><strong><?= htmlspecialchars($order['full_name']) ?></strong></p>
        <p><?= htmlspecialchars($order['email']) ?></p>
        <p><?= htmlspecialchars($order['phone']) ?></p>
        <p class="muted">Delivering to:</p>
        <p><?= nl2br(htmlspecialchars($order['delivery_address'])) ?></p>
        <p class="muted">Placed <?= htmlspecialchars(date('F j, Y g:ia', strtotime($order['created_at']))) ?></p>
    </section>

    <section class="dash-panel">
        <h2>Update Status</h2>
        <p>Current status: <span class="badge badge-status-<?= htmlspecialchars($order['status']) ?>"><?= ucfirst($order['status']) ?></span></p>
        <form method="POST" class="status-form">
            <select name="status">
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Update</button>
        </form>
    </section>
</div>

<h2>Items</h2>
<table class="admin-table full">
    <thead><tr><th>Product</th><th>Qty</th><th>Price at Order</th><th>Subtotal</th></tr></thead>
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
    <tfoot>
        <tr><td colspan="3" class="text-right"><strong>Total</strong></td><td><strong>₦<?= number_format($order['total_amount'], 2) ?></strong></td></tr>
    </tfoot>
</table>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
