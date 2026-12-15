<?php

require_once __DIR__ . '/session.php';

// Check if the user is authenticated
if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");
    exit;

}