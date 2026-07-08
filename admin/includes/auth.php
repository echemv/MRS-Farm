<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Admin sessions time out faster than customer ones and log out completely —
// there's no cart or shopping state to preserve here, and it's the more
// sensitive area of the site.
define('ADMIN_SESSION_TIMEOUT', 20 * 60); // seconds

if (!empty($_SESSION['admin_logged_in'])) {
    if (isset($_SESSION['admin_last_activity']) && (time() - $_SESSION['admin_last_activity'] > ADMIN_SESSION_TIMEOUT)) {
        $_SESSION = [];
        session_destroy();
        session_start();
        $_SESSION['flash'] = 'You were logged out after being inactive.';
        header('Location: login.php');
        exit;
    }
    $_SESSION['admin_last_activity'] = time();
}

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}
