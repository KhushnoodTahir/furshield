<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Destroy session and redirect
session_destroy();
header('Location: ' . SITE_URL . '/index.php?message=logged_out');
exit();
?>
