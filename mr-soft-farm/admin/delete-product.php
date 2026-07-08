<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    deactivateProduct($pdo, $id);
    $_SESSION['flash'] = 'Product hidden from the storefront.';
}

header('Location: products.php');
exit;
