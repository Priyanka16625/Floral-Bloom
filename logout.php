<?php
session_start();

// Store success message if user was logged in
if (isset($_SESSION['user_name'])) {
    $username = $_SESSION['user_name'];
}

// Destroy all session data
session_destroy();

// Set logout success message
if (isset($username)) {
    session_start();
    $_SESSION['logout_success'] = "Goodbye, $username! You have been logged out successfully.";
}

header("Location: index.php");
exit;
?>