<?php require_once __DIR__ . '/auth.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : '' ?>Farm Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<header class="site-header admin-header">
    <div class="container header-inner">
        <a href="index.php" class="logo">🌾 Farm Admin</a>
        <nav>
            <a href="index.php">Dashboard</a>
            <a href="products.php">Products</a>
            <a href="orders.php">Orders</a>
            <a href="../index.php" target="_blank">View Site ↗</a>
            <a href="logout.php">Log Out</a>
        </nav>
    </div>
</header>
<main class="container">
