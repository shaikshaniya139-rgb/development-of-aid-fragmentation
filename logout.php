<?php
session_start();
require_once 'db.php';

// Clear remember me token from database if exists
if (isset($_SESSION['user_id'])) {
    $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
}

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Clear remember me cookies
setcookie('remember_token', '', time() - 3600, "/");
setcookie('user_email', '', time() - 3600, "/");

// Redirect to login page
header("Location: login.php");
exit();
?>