<?php
require_once '../includes/config.php';

// Only destroy admin session data, not user session
unset($_SESSION['adminId'], $_SESSION['adminName'], $_SESSION['adminRole']);

redirect('../admin/login.php');
?>