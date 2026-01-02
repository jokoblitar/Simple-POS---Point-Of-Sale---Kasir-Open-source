<?php
session_start();
// No need to include auth_check.php as we just want to destroy the session
// require_once 'auth_check.php';

session_unset();    // Unset all session variables
session_destroy();  // Destroy the session

header('Location: ../index.php'); // Redirect to the login page
exit();
?>