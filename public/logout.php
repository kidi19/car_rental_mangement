<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

// Unset all of the session variables
$_SESSION = array();

// Destroy the session.
session_destroy();

// Redirect to login page using BASE_URL
header("location: " . BASE_URL . "index.php?page=login");
exit;
?>