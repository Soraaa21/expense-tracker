<?php

require_once __DIR__ . '/config/session.php';

$token = $_POST['csrf_token'] ?? '';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit("Invalid logout request.");
}

// Remove session data
$_SESSION = [];

// Delete the session cookie
$params = session_get_cookie_params();

setcookie(
    session_name(),
    '',
    time() - 3600,
    $params['path'],
    $params['domain'],
    $params['secure'],
    $params['httponly']
);

// Destroy the session
session_destroy();

header("Location: login.php");
exit;