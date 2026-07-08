<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Products';
$products = getAllProductsAdmin($pdo);

if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
?>

<div class="page-head">
    <h1>Products</h1>
    <a href="product-form.php" class="btn">+ Add Product</a>
</div>

<?php if (!empty($flash)): ?>
    <div class="flash"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<table class="admin-table full">
    <thead>
        <tr><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr class="<?= !$p['is_active'] ? 'row-inactive' : '' ?>">
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= htmlspecialchars($p['category']) ?></td>
            <td>₦<?= number_format($p['price'], 2) ?> / <?= htmlspecialchars($p['unit']) ?></td>
            <td class="<?= $p['quantity_available'] <= 5 ? 'text-warn' : '' ?>">
                <?= (int)$p['quantity_available'] ?>
            </td>
            <td>
                <?php if ($p['is_active']): ?>
                    <span class="badge badge-active">Active</span>
                <?php else: ?>
                    <span class="badge badge-inactive">Hidden</span>
                <?php endif; ?>
            </td>
            <td class="actions">
                <a href="product-form.php?id=<?= (int)$p['id'] ?>">Edit</a>
                <?php if ($p['is_active']): ?>
                    <form action="delete-product.php" method="POST" onsubmit="return confirm('Hide this product from the storefront?');">
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" class="link-btn">Hide</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
