<?php

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax'
]);

session_start();

// Session timeout: 30 minutes
$timeout = 1800;

if (isset($_SESSION['user_id'])) {

    if (
        isset($_SESSION['last_activity']) &&
        time() - $_SESSION['last_activity'] > $timeout
    ) {

        // Clear expired session
        $_SESSION = [];
        session_regenerate_id(true);

    } else {

        // Update last activity
        $_SESSION['last_activity'] = time();
    }
}

// Generate CSRF security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}