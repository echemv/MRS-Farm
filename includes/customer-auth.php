<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['customer_id'])) {
    // Remember where they were headed so login.php can send them back after signing in
    $redirect = basename($_SERVER['PHP_SELF']);
    header('Location: login.php?redirect=' . urlencode($redirect));
    exit;
}
