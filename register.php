<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Create Account';

if (!empty($_SESSION['customer_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$input = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => ''];
$redirect = $_GET['redirect'] ?? ($_POST['redirect'] ?? 'index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'phone'     => trim($_POST['phone'] ?? ''),
        'address'   => trim($_POST['address'] ?? ''),
    ];
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    if ($input['full_name'] === '') $errors[] = 'Name is required.';
    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($input['phone'] === '') $errors[] = 'Phone number is required.';
    if ($input['address'] === '') $errors[] = 'Address is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        try {
            $customerId = registerCustomer($pdo, $input + ['password' => $password]);
            $_SESSION['customer_id']   = $customerId;
            $_SESSION['customer_name'] = $input['full_name'];

            header('Location: ' . basename($redirect));
            exit;
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<h1>Create an Account</h1>
<p>Register once to check out faster and see your order history.</p>

<?php if (!empty($errors)): ?>
    <div class="flash error">
        <ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="POST" class="checkout-form">
    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
    <label>Full Name
        <input type="text" name="full_name" value="<?= htmlspecialchars($input['full_name']) ?>" required>
    </label>
    <label>Email
        <input type="email" name="email" value="<?= htmlspecialchars($input['email']) ?>" required>
    </label>
    <label>Phone
        <input type="text" name="phone" value="<?= htmlspecialchars($input['phone']) ?>" required>
    </label>
    <label>Address
        <textarea name="address" required><?= htmlspecialchars($input['address']) ?></textarea>
    </label>
    <label>Password
        <input type="password" name="password" required minlength="6">
    </label>
    <label>Confirm Password
        <input type="password" name="password_confirm" required minlength="6">
    </label>
    <button type="submit" class="btn">Create Account</button>
</form>

<p>Already have an account? <a href="login.php">Log in</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
