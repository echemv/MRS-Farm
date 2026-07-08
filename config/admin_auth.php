<?php
// Admin login credentials.
//
// This ships with a plaintext password for simplicity, since it can't be
// hashed inside this sandbox (no PHP CLI available here to run password_hash()).
// Before you deploy this for real, switch to a hashed password:
//
//   1. On your own server, run:
//      php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT);"
//   2. Paste the result into $ADMIN_PASSWORD_HASH below
//   3. In admin/login.php, swap the plaintext check for password_verify()
//      (the alternate line is already there, commented out)

$ADMIN_USERNAME = 'admin';
$ADMIN_PASSWORD = 'farm123'; // CHANGE THIS before going live

// Once you've generated a real hash, use this instead of the plaintext password above:
// $ADMIN_PASSWORD_HASH = '$2y$10$replace-with-your-own-generated-hash';
