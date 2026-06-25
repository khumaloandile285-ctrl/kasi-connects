<?php
require_once 'includes/config.php';

// Redirect to products.php with search parameter
$query = trim($_GET['q'] ?? '');
redirect('products.php?search=' . urlencode($query));
?>