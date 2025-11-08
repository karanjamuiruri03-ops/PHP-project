<?php
require_once 'config.php';

// Destroy the session
session_unset();
session_destroy();

// Clear any remember me cookies if they exist
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirect to homepage
header('Location: index.php');
exit();
?>