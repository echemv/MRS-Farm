<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Checkout';

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer = [
        'name'    => trim($_POST['name'] ?? ''),
        'email'   => trim($_POST['email'] ?? ''),
        'phone'   => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
    ];

    if ($customer['name'] === '') $errors[] = 'Name is required.';
    if (!filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($customer['phone'] === '') $errors[] = 'Phone number is required.';
    if ($customer['address'] === '') $errors[] = 'Delivery address is required.';

    if (empty($errors)) {
        try {
            $cartItems = array_values($cart); // [['id'=>.., 'qty'=>..], ...]
            $orderId = createOrder($pdo, $customer, $cartItems);

            unset($_SESSION['cart']); // empty the cart now that the order is saved

            header('Location: order-success.php?order_id=' . $orderId);
            exit;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Checkout</h1>

<?php if (!empty($errors)): ?>
    <div class="flash error">
        <ul>
        <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="checkout.php" method="POST" class="checkout-form">
    <label>Full Name
        <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
    </label>
    <label>Email
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </label>
    <label>Phone
        <input type="text" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
    </label>
    <label>Delivery Address
        <textarea name="address" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
    </label>
    <button type="submit" class="btn">Place Order</button>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
