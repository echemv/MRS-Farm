<?php
// Every page that touches the cart or flash messages goes through this file
// (via includes/functions.php), so starting the session here — before
// anything else — guarantees $_SESSION works no matter which file is the
// entry point (add-to-cart.php, checkout.php, cart.php, index.php, etc).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Customer session timeout -------------------------------------------
// Log a customer out after 30 minutes of inactivity. This only clears their
// login state, not the cart — an idle shopper shouldn't lose what they'd
// picked out, just their signed-in status.
define('CUSTOMER_SESSION_TIMEOUT', 30 * 60); // seconds

if (!empty($_SESSION['customer_id'])) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > CUSTOMER_SESSION_TIMEOUT)) {
        unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['last_activity']);
        $_SESSION['flash'] = 'You were logged out after being inactive. Please log in again.';
    } else {
        $_SESSION['last_activity'] = time();
    }
}
// --------------------------------------------------------------------------

// Database connection settings — edit these to match your server
$host = 'localhost';
$db   = 'mr_soft_farm';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw exceptions on SQL errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // rows come back as assoc arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                   // use REAL prepared statements
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}
