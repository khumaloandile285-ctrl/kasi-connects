<?php
/**
 * admin/view_site.php
 * Clears the regular user session before redirecting to the main site.
 * This ensures the admin sees the site as a guest — no user logged in.
 */

// Load admin config (one level up)
require_once '../includes/config.php';

// Only admins can use this
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Clear the regular user session variables only
// (keep the admin session intact so they can come back to admin panel)
unset($_SESSION['userId']);
unset($_SESSION['userName']);
unset($_SESSION['userRole']);
unset($_SESSION['userCity']);
unset($_SESSION['selectedCity']);

// Clear the login cookie so JS knows no user is logged in
setcookie('kc_logged_in', '0', time() - 3600, '/');

// Redirect to the main site homepage as a guest
header('Location: ' . SITE_URL . '/index.php');
exit();
?>