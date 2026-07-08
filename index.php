<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Shop';
$category  = $_GET['category'] ?? null;
$products  = getAllProducts($pdo, $category);
$categories = getCategories($pdo);

if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>What's on the farm today</h1>

<?php if (!empty($flash)): ?>
    <div class="flash"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<div class="filters">
    <a href="index.php" class="<?= !$category ? 'active' : '' ?>">All</a>
    <?php foreach ($categories as $cat): ?>
        <a href="index.php?category=<?= urlencode($cat) ?>" class="<?= $category === $cat ? 'active' : '' ?>">
            <?= htmlspecialchars($cat) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="product-grid">
    <?php if (empty($products)): ?>
        <p>Nothing in this category right now — check back soon.</p>
    <?php endif; ?>

    <?php foreach ($products as $product): ?>
        <div class="product-card">
            <div class="product-image">
                <?php if ($product['image_url']): ?>
                    <img src="assets/<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" onerror="this.style.display='none'">
                <?php else: ?>
                    <div class="placeholder">🌱</div>
                <?php endif; ?>
            </div>
            <h3><?= htmlspecialchars($product['name']) ?></h3>
            <p class="category-tag"><?= htmlspecialchars($product['category']) ?></p>
            <p class="description"><?= htmlspecialchars($product['description']) ?></p>
            <p class="price">₦<?= number_format($product['price'], 2) ?> / <?= htmlspecialchars($product['unit']) ?></p>

            <?php if ($product['quantity_available'] > 0): ?>
                <p class="stock">In stock: <?= (int)$product['quantity_available'] ?> <?= htmlspecialchars($product['unit']) ?></p>
                <form action="add-to-cart.php" method="POST" class="add-form">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <input type="number" name="qty" value="1" min="1" max="<?= (int)$product['quantity_available'] ?>">
                    <button type="submit">Add to order</button>
                </form>
            <?php else: ?>
                <p class="out-of-stock">Out of stock</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
