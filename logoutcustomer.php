<?php
// Start the session
session_start();

// Destroy the session to log the user out
session_destroy();

// Optionally, you can unset individual session variables if you don't want to destroy the entire session
// unset($_SESSION['user_id']);
// unset($_SESSION['first_name']);
// unset($_SESSION['last_name']);

// Redirect the user to the homepage or login page
header("Location: index.php"); // You can change this to login.php or any other page
exit();
?>
