<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
$qty       = max(1, (int)($_POST['qty'] ?? 1));

$product = getProductById($pdo, $productId);

if (!$product || $qty > $product['quantity_available']) {
    $_SESSION['flash'] = 'Sorry, that item is not available in the quantity requested.';
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// If already in cart, bump the quantity instead of duplicating the line
if (isset($_SESSION['cart'][$productId])) {
    $_SESSION['cart'][$productId]['qty'] += $qty;
} else {
    $_SESSION['cart'][$productId] = ['id' => $productId, 'qty' => $qty];
}

$_SESSION['flash'] = htmlspecialchars($product['name']) . ' added to your order.';
header('Location: index.php');
exit;
