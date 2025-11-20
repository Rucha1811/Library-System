<?php
require_once 'config.php';
startSecureSession();

// Delete remember me token
if (isset($_COOKIE['remember_me'])) {
    deleteRememberMeToken($_COOKIE['remember_me']);
}

// Destroy session
$_SESSION = array();
session_destroy();

header("Location: login.php");
exit();
?>



