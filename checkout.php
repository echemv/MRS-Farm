<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/customer-auth.php'; // must be logged in — redirects to login.php otherwise
$pageTitle = 'Checkout';

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

$customer = findCustomerById($pdo, (int)$_SESSION['customer_id']);
$errors = [];
$deliveryAddress = $_POST['delivery_address'] ?? $customer['address'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deliveryAddress = trim($_POST['delivery_address'] ?? '');
    if ($deliveryAddress === '') $errors[] = 'Delivery address is required.';

    if (empty($errors)) {
        try {
            $cartItems = array_values($cart); // [['id'=>.., 'qty'=>..], ...]
            $orderId = createOrder($pdo, (int)$customer['id'], $deliveryAddress, $cartItems);

            unset($_SESSION['cart']); // empty the cart now that the order is saved

            header('Location: order-success.php?order_id=' . $orderId);
            exit;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Build a quick order summary to show alongside the form
$lines = [];
$total = 0;
foreach ($cart as $item) {
    $product = getProductById($pdo, $item['id']);
    if (!$product) continue;
    $lineTotal = $product['price'] * $item['qty'];
    $total += $lineTotal;
    $lines[] = ['product' => $product, 'qty' => $item['qty'], 'line_total' => $lineTotal];
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Checkout</h1>
<p>Ordering as <strong><?= htmlspecialchars($customer['full_name']) ?></strong> (<?= htmlspecialchars($customer['email']) ?>)</p>

<?php if (!empty($errors)): ?>
    <div class="flash error">
        <ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="dash-columns">
    <section class="dash-panel">
        <h2>Order Summary</h2>
        <table class="cart-table">
            <tbody>
            <?php foreach ($lines as $line): ?>
                <tr>
                    <td><?= htmlspecialchars($line['product']['name']) ?> × <?= (int)$line['qty'] ?></td>
                    <td>₦<?= number_format($line['line_total'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="order-total">Total: ₦<?= number_format($total, 2) ?></p>
    </section>

    <section class="dash-panel">
        <h2>Delivery Address</h2>
        <form method="POST" class="checkout-form">
            <label>Deliver to
                <textarea name="delivery_address" required><?= htmlspecialchars($deliveryAddress) ?></textarea>
            </label>
            <p class="muted">Defaults to your saved address — edit it above if this order should go somewhere else.</p>
            <button type="submit" class="btn">Place Order</button>
        </form>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
