<?php
require_once '../includes/config.php';

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

$adminRole = $_SESSION['adminRole'] ?? 'support';
$adminName = $_SESSION['adminName'] ?? 'Admin';

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['resolve_dispute'])) {
        $orderId = (int)$_POST['order_id'];
        $conn->query("UPDATE orders SET disputeStatus='resolved' WHERE orderId=$orderId");

        // Notify both buyer and seller that admin resolved it
        $order = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT buyerId, sellerId, referenceNumber FROM orders WHERE orderId=$orderId"));
        if ($order) {
            $ref = $order['referenceNumber'];
            $msg = "✅ Admin has reviewed and resolved the dispute on order $ref. Thank you for your patience.";
            $conn->query("INSERT INTO messages (senderId, receiverId, content, timestamp)
                VALUES (" . SYSTEM_USER_ID . ", {$order['buyerId']}, '$msg', NOW())");
            $conn->query("INSERT INTO messages (senderId, receiverId, content, timestamp)
                VALUES (" . SYSTEM_USER_ID . ", {$order['sellerId']}, '$msg', NOW())");
        }
    }

    if (isset($_POST['send_admin_note'])) {
        $orderId = (int)$_POST['order_id'];
        $note    = clean($conn, $_POST['admin_note'] ?? '');
        $order   = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT buyerId, sellerId, referenceNumber FROM orders WHERE orderId=$orderId"));
        if ($order && !empty($note)) {
            $ref = $order['referenceNumber'];
            $msg = "📋 Admin update on order $ref: $note";
            $conn->query("INSERT INTO messages (senderId, receiverId, content, timestamp)
                VALUES (" . SYSTEM_USER_ID . ", {$order['buyerId']}, '$msg', NOW())");
            $conn->query("INSERT INTO messages (senderId, receiverId, content, timestamp)
                VALUES (" . SYSTEM_USER_ID . ", {$order['sellerId']}, '$msg', NOW())");
        }
    }
}

// Fetch full dispute details with complete conversation history
$disputeId = (int)($_GET['view'] ?? 0);
$disputeDetail = null;
$conversationHistory = null;

if ($disputeId > 0) {
    $disputeDetail = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT o.*, b.name AS buyerName, b.phone AS buyerPhone,
               s.name AS sellerName, s.phone AS sellerPhone
        FROM orders o
        JOIN users b ON o.buyerId = b.userId
        LEFT JOIN users s ON o.sellerId = s.userId
        WHERE o.orderId = $disputeId
    "));

    if ($disputeDetail) {
        // Pull every message between this specific buyer and seller
        $bId = (int)$disputeDetail['buyerId'];
        $sId = (int)$disputeDetail['sellerId'];
        $conversationHistory = mysqli_query($conn, "
            SELECT content, senderId, timestamp
            FROM messages
            WHERE (senderId=$bId AND receiverId=$sId) OR (senderId=$sId AND receiverId=$bId)
            ORDER BY timestamp ASC
        ");
    }
}

// All open disputes list
$allDisputes = mysqli_query($conn, "
    SELECT o.orderId, o.referenceNumber, o.disputeReason, o.disputeDate, o.disputeStatus,
           b.name AS buyerName, s.name AS sellerName
    FROM orders o
    JOIN users b ON o.buyerId = b.userId
    LEFT JOIN users s ON o.sellerId = s.userId
    WHERE o.disputeStatus IN ('open','resolved')
    ORDER BY o.disputeDate DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Disputes — Kasi Connect Admin</title>
<link rel="stylesheet" href="../css/style.css">
<style>
body{margin:0;font-family:Calibri,sans-serif;background:#F1F5F9}
.wrap{display:flex;min-height:100vh}
.main{margin-left:0;flex:1;padding:28px;max-width:1100px}
.card{background:#fff;border-radius:12px;padding:22px;margin-bottom:18px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
table{width:100%;border-collapse:collapse;font-size:.85rem}
th{background:#F8FAFC;padding:10px;text-align:left;border-bottom:2px solid #E5E7EB}
td{padding:10px;border-bottom:1px solid #F1F5F9}
.msg-bubble{padding:10px 14px;border-radius:10px;margin-bottom:8px;max-width:70%;font-size:.85rem}
.msg-buyer{background:#EFF6FF;margin-right:auto}
.msg-seller{background:#F0FDF4;margin-left:auto;text-align:right}
</style>
</head>
<body>
<div class="wrap">
<div class="main">
<a href="index.php" style="color:#FF6B35;font-size:.85rem">← Back to Dashboard</a>
<h1 style="color:#1A1A2E">⚠️ Manage Disputes</h1>

<?php if ($disputeDetail): ?>
<!-- DETAILED VIEW OF ONE DISPUTE -->
<div class="card">
    <h3>Dispute Detail — Order <?php echo htmlspecialchars($disputeDetail['referenceNumber']); ?></h3>
    <table>
        <tr><td><strong>Buyer</strong></td><td><?php echo htmlspecialchars($disputeDetail['buyerName']); ?> — <?php echo htmlspecialchars($disputeDetail['buyerPhone']); ?></td></tr>
        <tr><td><strong>Seller</strong></td><td><?php echo htmlspecialchars($disputeDetail['sellerName'] ?? 'N/A'); ?> — <?php echo htmlspecialchars($disputeDetail['sellerPhone'] ?? ''); ?></td></tr>
        <tr><td><strong>Order Total</strong></td><td><?php echo formatPrice($disputeDetail['totalAmount']); ?></td></tr>
        <tr><td><strong>Dispute Reason</strong></td><td><?php echo htmlspecialchars($disputeDetail['disputeReason']); ?></td></tr>
        <tr><td><strong>Date Opened</strong></td><td><?php echo formatDate($disputeDetail['disputeDate']); ?></td></tr>
        <tr><td><strong>Status</strong></td><td><?php echo ucfirst($disputeDetail['disputeStatus']); ?></td></tr>
    </table>
</div>

<div class="card">
    <h3>💬 Full Conversation History (Investigation)</h3>
    <p style="font-size:.8rem;color:#6B7280;margin-bottom:14px">This is the complete message history between the buyer and seller — review this to understand what happened before deciding on a resolution.</p>
    <?php if ($conversationHistory && mysqli_num_rows($conversationHistory) > 0): ?>
        <?php while ($m = mysqli_fetch_assoc($conversationHistory)): ?>
        <div class="msg-bubble <?php echo $m['senderId']==$disputeDetail['buyerId'] ? 'msg-buyer' : 'msg-seller'; ?>">
            <strong style="font-size:.75rem"><?php echo $m['senderId']==$disputeDetail['buyerId'] ? 'Buyer' : 'Seller'; ?></strong>
            <p style="margin:4px 0 0"><?php echo htmlspecialchars($m['content']); ?></p>
            <small style="color:#9CA3AF;font-size:.7rem"><?php echo formatDate($m['timestamp']); ?></small>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="color:#9CA3AF">No messages found between these two users.</p>
    <?php endif; ?>
</div>

<div class="card">
    <h3>📋 Send Update to Both Parties</h3>
    <p style="font-size:.8rem;color:#6B7280;margin-bottom:10px">This sends a one-way notification to both the buyer and seller — they will not be able to reply to admin directly, avoiding back-and-forth.</p>
    <form method="POST">
        <input type="hidden" name="order_id" value="<?php echo $disputeDetail['orderId']; ?>">
        <textarea name="admin_note" rows="3" class="form-control" style="width:100%;margin-bottom:10px" placeholder="e.g. We have reviewed your case and are awaiting the seller's response..."></textarea>
        <button type="submit" name="send_admin_note" class="btn" style="background:#3B82F6;color:#fff;border:none;padding:8px 16px;border-radius:8px">Send Update</button>
    </form>
</div>

<?php if ($disputeDetail['disputeStatus'] === 'open'): ?>
<div class="card">
    <form method="POST">
        <input type="hidden" name="order_id" value="<?php echo $disputeDetail['orderId']; ?>">
        <button type="submit" name="resolve_dispute" class="btn" style="background:#16C172;color:#fff;border:none;padding:10px 20px;border-radius:8px">
            ✓ Mark Dispute as Resolved
        </button>
        <p style="font-size:.78rem;color:#6B7280;margin-top:8px">This automatically notifies both buyer and seller that the dispute has been resolved.</p>
    </form>
</div>
<?php endif; ?>

<a href="manage-disputes.php" style="color:#6B7280;font-size:.85rem">← Back to all disputes</a>

<?php else: ?>
<!-- LIST OF ALL DISPUTES -->
<div class="card">
    <table>
        <thead><tr><th>Reference</th><th>Buyer</th><th>Seller</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php if ($allDisputes && mysqli_num_rows($allDisputes) > 0): while ($d = mysqli_fetch_assoc($allDisputes)): ?>
        <tr>
            <td><?php echo htmlspecialchars($d['referenceNumber']); ?></td>
            <td><?php echo htmlspecialchars($d['buyerName']); ?></td>
            <td><?php echo htmlspecialchars($d['sellerName'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars(mb_substr($d['disputeReason'],0,40)); ?></td>
            <td><?php echo ucfirst($d['disputeStatus']); ?></td>
            <td><a href="manage-disputes.php?view=<?php echo $d['orderId']; ?>" style="color:#3B82F6">View & Investigate →</a></td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="6" style="text-align:center;color:#9CA3AF;padding:20px">No disputes found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

</div>
</div>
</body>
</html>