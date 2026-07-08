<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$product = $id ? getProductById($pdo, $id) : null;
$pageTitle = $product ? 'Edit Product' : 'Add Product';

if ($id && !$product) {
    $_SESSION['flash'] = 'Product not found.';
    header('Location: products.php');
    exit;
}

$errors = [];
$input = $product ?: [
    'name' => '', 'category' => '', 'description' => '', 'price' => '',
    'unit' => '', 'quantity_available' => 0, 'image_url' => '', 'is_active' => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'name'               => trim($_POST['name'] ?? ''),
        'category'           => trim($_POST['category'] ?? ''),
        'description'        => trim($_POST['description'] ?? ''),
        'price'              => $_POST['price'] ?? '',
        'unit'               => trim($_POST['unit'] ?? ''),
        'quantity_available' => $_POST['quantity_available'] ?? '',
        'image_url'          => trim($_POST['image_url'] ?? ''),
        'is_active'          => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($input['name'] === '') $errors[] = 'Name is required.';
    if ($input['category'] === '') $errors[] = 'Category is required.';
    if (!is_numeric($input['price']) || $input['price'] < 0) $errors[] = 'Enter a valid price.';
    if ($input['unit'] === '') $errors[] = 'Unit is required (e.g. kg, crate, dozen).';
    if (!is_numeric($input['quantity_available']) || $input['quantity_available'] < 0) $errors[] = 'Enter a valid stock quantity.';

    if (empty($errors)) {
        if ($product) {
            updateProduct($pdo, $product['id'], $input);
            $_SESSION['flash'] = htmlspecialchars($input['name']) . ' updated.';
        } else {
            createProduct($pdo, $input);
            $_SESSION['flash'] = htmlspecialchars($input['name']) . ' added.';
        }
        header('Location: products.php');
        exit;
    }
}
?>

<h1><?= $product ? 'Edit Product' : 'Add Product' ?></h1>

<?php if (!empty($errors)): ?>
    <div class="flash error">
        <ul>
        <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" class="checkout-form admin-form">
    <label>Name
        <input type="text" name="name" value="<?= htmlspecialchars($input['name']) ?>" required>
    </label>
    <label>Category
        <input type="text" name="category" value="<?= htmlspecialchars($input['category']) ?>" placeholder="e.g. Vegetables, Poultry" required>
    </label>
    <label>Description
        <textarea name="description"><?= htmlspecialchars($input['description']) ?></textarea>
    </label>
    <div class="form-row">
        <label>Price (₦)
            <input type="number" step="0.01" min="0" name="price" value="<?= htmlspecialchars($input['price']) ?>" required>
        </label>
        <label>Unit
            <input type="text" name="unit" value="<?= htmlspecialchars($input['unit']) ?>" placeholder="kg, crate, dozen..." required>
        </label>
        <label>Stock Quantity
            <input type="number" min="0" name="quantity_available" value="<?= htmlspecialchars($input['quantity_available']) ?>" required>
        </label>
    </div>
    <label>Image filename (optional)
        <input type="text" name="image_url" value="<?= htmlspecialchars($input['image_url']) ?>" placeholder="tomatoes.jpg">
    </label>
    <label class="checkbox-label">
        <input type="checkbox" name="is_active" <?= $input['is_active'] ? 'checked' : '' ?>>
        Visible on the storefront
    </label>

    <div class="form-actions">
        <button type="submit" class="btn"><?= $product ? 'Save Changes' : 'Add Product' ?></button>
        <a href="products.php" class="btn-secondary">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
