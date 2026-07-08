<?php
require_once __DIR__ . '/../config/admin_auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = null;

if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Plaintext check for this demo build — see config/admin_auth.php for how
    // to switch to password_verify() with a proper hash for production.
    $validUser = hash_equals($ADMIN_USERNAME, $username);
    $validPass = hash_equals($ADMIN_PASSWORD, $password);
    // If you've switched to a hash, use this instead of the line above:
    // $validPass = password_verify($password, $ADMIN_PASSWORD_HASH);

    if ($validUser && $validPass) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        header('Location: index.php');
        exit;
    }
    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Mr Soft's Farm</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body class="admin-login-body">
    <div class="login-box">
        <h1>🌾 Farm Admin</h1>
        <?php if (!empty($flash)): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="flash error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="checkout-form">
            <label>Username
                <input type="text" name="username" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button type="submit" class="btn">Log In</button>
        </form>
    </div>
</body>
</html>
