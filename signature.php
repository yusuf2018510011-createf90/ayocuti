<?php
/**
 * Quick Access - Signature Settings
 * Direct link to signature page for all roles
 */
session_start();
require_once 'config/database.php';

// Check if logged in
if (!isset($_SESSION['user'])) {
    die("Please login first");
}

$role = $_SESSION['user']['role'];

// Redirect based on role
if ($role == 'admin') {
    header("Location: index.php?page=admin-settings");
} else {
    header("Location: index.php?page=settings");
}
exit;
?>
