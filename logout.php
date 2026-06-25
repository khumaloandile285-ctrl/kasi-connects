<?php
require_once 'includes/config.php';
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Logging out...</title>
</head>
<body>
<script>
    localStorage.removeItem('kc_cart');
    localStorage.removeItem('kc_wishlist');
    window.location.href = 'index.php';
</script>
</body>
</html>