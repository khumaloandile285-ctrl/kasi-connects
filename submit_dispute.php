<?php
require_once 'includes/config.php';
if (!isLoggedIn()) redirect('login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)$_POST['order_id'];
    $userId = $_SESSION['userId'];

    // Verify order belongs to this buyer
    $check = $conn->query("SELECT buyerId FROM orders WHERE orderId = $orderId");
    $order = $check->fetch_assoc();
    if (!$order || $order['buyerId'] != $userId) {
        $_SESSION['error'] = "Invalid order.";
        header("Location: my_orders.php");
        exit;
    }

    $reason = $conn->real_escape_string($_POST['dispute_reason']);
    $comment = $conn->real_escape_string($_POST['dispute_comment'] ?? '');
    $fullReason = $reason . ($comment ? ": " . $comment : "");

    $stmt = $conn->prepare("UPDATE orders SET disputeStatus='open', disputeReason=?, disputeDate=NOW() WHERE orderId=?");
    $stmt->bind_param("si", $fullReason, $orderId);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Dispute opened. The seller will be notified.";
    } else {
        $_SESSION['error'] = "Failed to open dispute.";
    }
    header("Location: my_orders.php");
    exit;
}
?>