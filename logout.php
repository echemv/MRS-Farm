<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Only clear the customer's login state — NOT the whole session,
// so their cart survives logging out.
unset($_SESSION['customer_id'], $_SESSION['customer_name']);

header('Location: index.php');
exit;
