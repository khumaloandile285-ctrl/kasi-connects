<?php
require_once '../includes/config.php';
if (!isAdminLoggedIn()) { header('Location: login.php'); exit(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_refund'])) {
        $orderId = (int)$_POST['order_id'];
        $conn->query("UPDATE orders SET refundStatus='approved' WHERE orderId=$orderId");
        $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT buyerId, sellerId, referenceNumber FROM orders WHERE orderId=$orderId"));
        if ($order) {
            $msg = "✅ Your refund request for order {$order['referenceNumber']} has been approved by admin. The seller will process your refund directly.";
            $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp) VALUES (" . SYSTEM_USER_ID . ",{$order['buyerId']},'$msg',NOW())");
        }
    }
    if (isset($_POST['reject_refund'])) {
        $orderId = (int)$_POST['order_id'];
        $reason  = clean($conn, $_POST['reject_reason'] ?? '');
        $conn->query("UPDATE orders SET refundStatus='rejected' WHERE orderId=$orderId");
        $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT buyerId, referenceNumber FROM orders WHERE orderId=$orderId"));
        if ($order) {
            $msg = "Your refund request for order {$order['referenceNumber']} was not approved. Reason: $reason";
            $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp) VALUES (" . SYSTEM_USER_ID . ",{$order['buyerId']},'$msg',NOW())");
        }
    }
}

$refundId = (int)($_GET['view'] ?? 0);
$refundDetail = $refundId ? mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT o.*, b.name AS buyerName, b.phone AS buyerPhone, s.name AS sellerName
    FROM orders o JOIN users b ON o.buyerId=b.userId LEFT JOIN users s ON o.sellerId=s.userId
    WHERE o.orderId=$refundId
")) : null;

$allRefunds = mysqli_query($conn, "
    SELECT o.orderId, o.referenceNumber, o.refundReason, o.refundStatus, o.refundRequestedAt,
           b.name AS buyerName, s.name AS sellerName
    FROM orders o JOIN users b ON o.buyerId=b.userId LEFT JOIN users s ON o.sellerId=s.userId
    WHERE o.refundStatus != 'none'
    ORDER BY o.refundRequestedAt DESC
");
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Manage Refunds</title><link rel="stylesheet" href="../css/style.css">
<style>body{margin:0;font-family:Calibri;background:#F1F5F9}.main{padding:28px;max-width:1000px}
.card{background:#fff;border-radius:12px;padding:22px;margin-bottom:18px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
table{width:100%;border-collapse:collapse;font-size:.85rem}th{background:#F8FAFC;padding:10px;text-align:left;border-bottom:2px solid #E5E7EB}
td{padding:10px;border-bottom:1px solid #F1F5F9}</style></head>
<body><div class="main">
<a href="index.php" style="color:#FF6B35;font-size:.85rem">← Back to Dashboard</a>
<h1 style="color:#1A1A2E">💰 Manage Refunds</h1>

<?php if ($refundDetail): ?>
<div class="card">
    <h3>Refund Request — Order <?php echo htmlspecialchars($refundDetail['referenceNumber']); ?></h3>
    <table>
        <tr><td><strong>Buyer</strong></td><td><?php echo htmlspecialchars($refundDetail['buyerName']); ?> — <?php echo htmlspecialchars($refundDetail['buyerPhone']); ?></td></tr>
        <tr><td><strong>Seller</strong></td><td><?php echo htmlspecialchars($refundDetail['sellerName']??'N/A'); ?></td></tr>
        <tr><td><strong>Order Total</strong></td><td><?php echo formatPrice($refundDetail['totalAmount']); ?></td></tr>
        <tr><td><strong>Refund Reason</strong></td><td><?php echo htmlspecialchars($refundDetail['refundReason']); ?></td></tr>
        <tr><td><strong>Requested On</strong></td><td><?php echo formatDate($refundDetail['refundRequestedAt']); ?></td></tr>
        <tr><td><strong>Status</strong></td><td><?php echo ucfirst($refundDetail['refundStatus']); ?></td></tr>
    </table>
</div>
<?php if ($refundDetail['refundStatus']==='requested'): ?>
<div class="card">
    <form method="POST" style="margin-bottom:14px">
        <input type="hidden" name="order_id" value="<?php echo $refundDetail['orderId']; ?>">
        <button name="approve_refund" class="btn" style="background:#16C172;color:#fff;border:none;padding:10px 18px;border-radius:8px">✓ Approve Refund</button>
    </form>
    <form method="POST">
        <input type="hidden" name="order_id" value="<?php echo $refundDetail['orderId']; ?>">
        <input type="text" name="reject_reason" placeholder="Reason for rejection..." class="form-control" style="margin-bottom:8px;width:100%">
        <button name="reject_refund" class="btn" style="background:#EF4444;color:#fff;border:none;padding:10px 18px;border-radius:8px">✗ Reject Refund</button>
    </form>
</div>
<?php endif; ?>
<a href="manage-refunds.php" style="color:#6B7280">← Back to all refunds</a>
<?php else: ?>
<div class="card">
<table><thead><tr><th>Reference</th><th>Buyer</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php if ($allRefunds && mysqli_num_rows($allRefunds)>0): while($r=mysqli_fetch_assoc($allRefunds)): ?>
<tr>
<td><?php echo htmlspecialchars($r['referenceNumber']); ?></td>
<td><?php echo htmlspecialchars($r['buyerName']); ?></td>
<td><?php echo htmlspecialchars(mb_substr($r['refundReason'],0,40)); ?></td>
<td><?php echo ucfirst($r['refundStatus']); ?></td>
<td><a href="manage-refunds.php?view=<?php echo $r['orderId']; ?>" style="color:#3B82F6">View →</a></td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="5" style="text-align:center;color:#9CA3AF;padding:20px">No refund requests.</td></tr>
<?php endif; ?>
</tbody></table>
</div>
<?php endif; ?>
</div></body></html>