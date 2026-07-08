<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Log In';

if (!empty($_SESSION['customer_id'])) {
    header('Location: index.php');
    exit;
}

$redirect = $_GET['redirect'] ?? 'index.php';
$error = null;

if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $redirect = $_POST['redirect'] ?? 'index.php';

    $customer = authenticateCustomer($pdo, $email, $password);
    if ($customer) {
        $_SESSION['customer_id']   = $customer['id'];
        $_SESSION['customer_name'] = $customer['full_name'];
        header('Location: ' . basename($redirect));
        exit;
    }
    $error = 'Incorrect email or password.';
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Log In</h1>
<?php if (basename($redirect) === 'checkout.php'): ?>
    <p>Log in to complete your order.</p>
<?php endif; ?>

<?php if (!empty($flash)): ?>
    <div class="flash"><?= htmlspecialchars($flash) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="flash error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" class="checkout-form">
    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
    <label>Email
        <input type="email" name="email" required autofocus>
    </label>
    <label>Password
        <input type="password" name="password" required>
    </label>
    <button type="submit" class="btn">Log In</button>
</form>

<p>Don't have an account? <a href="register.php?redirect=<?= urlencode($redirect) ?>">Create one</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
