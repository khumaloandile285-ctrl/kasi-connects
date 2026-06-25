<?php
require_once 'includes/config.php';

if (!isLoggedIn()) redirect('login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reporterId = (int)$_SESSION['userId'];
    $vendorId   = (int)$_POST['vendor_id'];
    $productId  = (int)($_POST['product_id'] ?? 0);
    $reason     = clean($conn, $_POST['reason']  ?? '');
    $details    = clean($conn, $_POST['details'] ?? '');

    if ($vendorId > 0 && !empty($reason)) {
        // Check it's not self-reporting
        if ($vendorId !== $reporterId) {
            $stmt = $conn->prepare(
                "INSERT INTO vendor_reports (reporterId, vendorId, productId, reason, details, reportedAt)
                 VALUES (?,?,?,?,?,NOW())"
            );
            $stmt->bind_param("iiiss", $reporterId, $vendorId, $productId, $reason, $details);
            $stmt->execute();
        }
    }
}

// Redirect back to the product page
$pid = (int)($_POST['product_id'] ?? 0);
redirect($pid ? 'product.php?id='.$pid.'&reported=1' : 'products.php');
?>