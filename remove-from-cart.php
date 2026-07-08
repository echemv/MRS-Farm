<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$productId = (int)($_POST['product_id'] ?? 0);
if (isset($_SESSION['cart'][$productId])) {
    unset($_SESSION['cart'][$productId]);
}

header('Location: cart.php');
exit;
