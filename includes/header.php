<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) $cartCount += $item['qty'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?>Mr Soft's Farm</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="index.php" class="logo">🌾 Mr Soft's Farm</a>
        <nav>
            <a href="index.php">Shop</a>
            <a href="cart.php">Cart (<?= (int)$cartCount ?>)</a>
            <?php if (!empty($_SESSION['customer_id'])): ?>
                <a href="my-orders.php">My Orders</a>
                <span class="nav-user">Hi, <?= htmlspecialchars(explode(' ', $_SESSION['customer_name'])[0]) ?></span>
                <a href="logout.php">Log Out</a>
            <?php else: ?>
                <a href="login.php">Log In</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
