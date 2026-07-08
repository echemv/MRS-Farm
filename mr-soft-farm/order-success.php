<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Order Placed';

$orderId = (int)($_GET['order_id'] ?? 0);

require_once __DIR__ . '/includes/header.php';
?>

<div class="success-box">
    <h1>✅ Order Received!</h1>
    <p>Thank you — your order <strong>#<?= $orderId ?></strong> has been placed.</p>
    <p>Mr Soft's Farm will contact you shortly to confirm delivery.</p>
    <a href="index.php" class="btn">Continue Shopping</a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
