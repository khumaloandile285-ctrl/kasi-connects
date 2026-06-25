<?php
require_once 'includes/config.php';

if (!isLoggedIn()) redirect('login.php');

$pageTitle = 'My Orders';
$userId    = (int)$_SESSION['userId'];
$message   = '';
$msgType   = 'success';

// Buyer confirms they have paid
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $orderId = (int)$_POST['order_id'];
    $check   = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT orderId, sellerId, referenceNumber FROM orders WHERE orderId=$orderId AND buyerId=$userId AND buyerPaidConfirmed=0"));
    if ($check) {
        $now = date('Y-m-d H:i:s');
        $conn->query("UPDATE orders SET buyerPaidConfirmed=1, buyerPaidAt='$now', paymentStatus='paid' WHERE orderId=$orderId");
        // Notify vendor
        $sid = (int)$check['sellerId'];
        $ref = $check['referenceNumber'];
        $msg = clean($conn, "✅ Payment confirmed by buyer for order $ref. Please proceed with processing the order.");
        $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp) VALUES ($userId,$sid,'$msg',NOW())");
        $message = 'Payment confirmed. The seller has been notified.';
    }
}

// Buyer confirms they received the item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_received'])) {
    $orderId = (int)$_POST['order_id'];
    $check   = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT orderId, sellerId, referenceNumber FROM orders WHERE orderId=$orderId AND buyerId=$userId AND buyerReceivedConfirmed=0"));
    if ($check) {
        $now = date('Y-m-d H:i:s');
        $conn->query("UPDATE orders SET buyerReceivedConfirmed=1, buyerReceivedAt='$now', orderStatus='delivered' WHERE orderId=$orderId");
        $sid = (int)$check['sellerId'];
        $ref = $check['referenceNumber'];
        $msg = clean($conn, "📦 Delivery confirmed by buyer for order $ref. Thank you for your business!");
        $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp) VALUES ($userId,$sid,'$msg',NOW())");
        $message = 'Delivery confirmed. You can now leave a review for the items.';
    }
}

// Refund request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_refund'])) {
    $orderId      = (int)$_POST['order_id'];
    $refundReason = clean($conn, $_POST['refund_reason'] ?? '');
    $check        = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT orderId, sellerId, referenceNumber, refundStatus FROM orders WHERE orderId=$orderId AND buyerId=$userId"));
    if ($check && $check['refundStatus'] === 'none' && !empty($refundReason)) {
        $now = date('Y-m-d H:i:s');
        $conn->query("UPDATE orders SET refundRequested=1, refundReason='$refundReason', refundStatus='requested', refundRequestedAt='$now' WHERE orderId=$orderId");
        $sid = (int)$check['sellerId'];
        $ref = $check['referenceNumber'];
        $msg = clean($conn, "💰 Refund requested for order $ref. Reason: $refundReason. Please respond within 48 hours.");
        $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp) VALUES ($userId,$sid,'$msg',NOW())");
        $message = 'Refund request submitted. The seller has been notified and has 48 hours to respond.';
    }
}

// Cancel order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $orderId = (int)$_POST['order_id'];
    $reason  = clean($conn, $_POST['cancel_reason'] ?? 'No reason given');
    $check   = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT orderId, orderStatus, sellerId, referenceNumber FROM orders WHERE orderId=$orderId AND buyerId=$userId"));
    if (!$check) {
        $message = 'Order not found.'; $msgType = 'error';
    } elseif ($check['orderStatus'] !== 'pending') {
        $message = 'This order cannot be cancelled — it is already ' . $check['orderStatus'] . '.';
        $msgType = 'error';
    } else {
        $conn->query("UPDATE orders SET orderStatus='cancelled', cancelledBy='buyer', cancellationReason='$reason' WHERE orderId=$orderId AND buyerId=$userId");
        $sid = (int)$check['sellerId'];
        $ref = $check['referenceNumber'];
        $msg = clean($conn, "Order $ref has been cancelled by the buyer. Reason: $reason");
        $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp) VALUES ($userId,$sid,'$msg',NOW())");
        $message = 'Order cancelled. The seller has been notified.';
    }
}

// Open dispute
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['open_dispute'])) {
    $orderId      = (int)$_POST['order_id'];
    $dreason      = clean($conn, $_POST['dispute_reason'] ?? '');
    $customReason = clean($conn, $_POST['custom_reason']  ?? '');
    if ($dreason === 'Other' && !empty($customReason)) $dreason = $customReason;

    $check = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT orderId, sellerId, referenceNumber, disputeStatus FROM orders WHERE orderId=$orderId AND buyerId=$userId"));
    if (!$check) {
        $message = 'Order not found.'; $msgType = 'error';
    } elseif (($check['disputeStatus']??'none') === 'open') {
        $message = 'A dispute is already open for this order.'; $msgType = 'error';
    } elseif (empty($dreason)) {
        $message = 'Please describe the problem.'; $msgType = 'error';
    } else {
        $now = date('Y-m-d H:i:s');
        $conn->query("UPDATE orders SET disputeStatus='open', disputeReason='$dreason', disputeDate='$now' WHERE orderId=$orderId AND buyerId=$userId");
        $sid  = (int)$check['sellerId'];
        $ref  = $check['referenceNumber'];
        $dmsg = clean($conn, "⚠️ Dispute opened on order $ref. Reason: $dreason. Please respond within 48 hours or admin will intervene.");
        $conn->query("INSERT INTO messages (senderId,receiverId,content,timestamp) VALUES ($userId,$sid,'$dmsg',NOW())");
        $message = 'Dispute opened. The seller has been notified and has 48 hours to respond.';
    }
}

// Review from orders page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $productId  = (int)$_POST['product_id'];
    $sellerId   = (int)$_POST['seller_id'];
    $rating     = (int)$_POST['rating'];
    $comment    = clean($conn, $_POST['comment']    ?? '');
    $suggestion = clean($conn, $_POST['suggestion'] ?? '');
    if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
        $fullComment = $comment;
        if ($rating <= 3 && !empty($suggestion)) $fullComment .= ' | Suggestion: ' . $suggestion;
        $rs = $conn->prepare("INSERT INTO reviews (reviewerId,sellerId,productId,rating,comment,datePosted) VALUES (?,?,?,?,?,NOW())");
        $rs->bind_param("iiiis", $userId, $sellerId, $productId, $rating, $fullComment);
        if ($rs->execute()) {
            $conn->query("UPDATE users SET rating=(SELECT AVG(rating) FROM reviews WHERE sellerId=$sellerId), totalReviews=(SELECT COUNT(*) FROM reviews WHERE sellerId=$sellerId) WHERE userId=$sellerId");
            $message = 'Review submitted!';
        } else {
            $message = 'Could not submit review.'; $msgType = 'error';
        }
    } else {
        $message = 'Please select a rating and write a comment.'; $msgType = 'error';
    }
}

// Fetch orders
$ordersResult = mysqli_query($conn, "
    SELECT o.orderId, o.totalAmount, o.subtotalAmount, o.vatAmount,
           o.orderStatus, o.paymentMethod, o.orderDate, o.referenceNumber,
           o.cancelledBy, o.cancellationReason,
           o.disputeStatus, o.disputeReason,
           o.buyerPaidConfirmed, o.buyerReceivedConfirmed,
           o.refundStatus, o.sellerId,
           u.name AS sellerName, u.phone AS sellerPhone,
           u.profilePhoto AS sellerPhoto
    FROM orders o
    LEFT JOIN users u ON o.sellerId=u.userId
    WHERE o.buyerId=$userId
    ORDER BY o.orderDate DESC
");

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>📦 My Orders</h1>
        <div class="breadcrumb"><a href="index.php">Home</a><span>›</span><span>My Orders</span></div>
    </div>
</div>

<div class="container" style="padding:32px 20px">

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $msgType; ?>" style="margin-bottom:20px"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($ordersResult && mysqli_num_rows($ordersResult) > 0):
        while ($order = mysqli_fetch_assoc($ordersResult)):

        $itemsResult = mysqli_query($conn, "
            SELECT oi.quantity, oi.priceAtPurchase, oi.itemReference,
                   p.productId, p.title, p.images, p.userId AS sellerId
            FROM order_items oi
            JOIN products p ON oi.productId=p.productId
            WHERE oi.orderId={$order['orderId']}
        ");

        $statusColors = [
            'pending'    => '#F59E0B',
            'confirmed'  => '#3B82F6',
            'processing' => '#8B5CF6',
            'shipped'    => '#FF6B35',
            'delivered'  => '#16C172',
            'cancelled'  => '#EF4444',
        ];
        $sc         = $statusColors[$order['orderStatus']] ?? '#6B7280';
        $canCancel  = $order['orderStatus'] === 'pending';
        $canDispute = in_array($order['orderStatus'], ['confirmed','processing','shipped','delivered'])
                      && ($order['disputeStatus']??'none') === 'none';
        $canConfirmPayment  = !$order['buyerPaidConfirmed']
                              && in_array($order['orderStatus'], ['pending','confirmed','processing']);
        $canConfirmReceived = $order['buyerPaidConfirmed']
                              && !$order['buyerReceivedConfirmed']
                              && $order['orderStatus'] === 'shipped';
        $canRefund  = $order['buyerPaidConfirmed']
                      && ($order['refundStatus']??'none') === 'none'
                      && $order['orderStatus'] !== 'cancelled';
        $isDelivered = $order['orderStatus'] === 'delivered'
                       || (bool)$order['buyerReceivedConfirmed'];

        $subtotal = (float)($order['subtotalAmount'] ?? $order['totalAmount'] / 1.15);
        $vat      = (float)($order['vatAmount']      ?? $order['totalAmount'] - $subtotal);
        $total    = (float)$order['totalAmount'];
    ?>

    <div style="background:#fff;border-radius:var(--radius-lg);padding:24px;box-shadow:0 1px 6px rgba(0,0,0,.07);margin-bottom:24px">

        <!-- Header -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:10px">
            <div>
                <p style="font-size:.75rem;color:var(--muted);margin-bottom:2px">Reference</p>
                <strong style="font-size:.9rem"><?php echo htmlspecialchars($order['referenceNumber']??'N/A'); ?></strong>
            </div>
            <div>
                <p style="font-size:.75rem;color:var(--muted);margin-bottom:2px">Date</p>
                <strong style="font-size:.875rem"><?php echo formatDate($order['orderDate']); ?></strong>
            </div>
            <div>
                <p style="font-size:.75rem;color:var(--muted);margin-bottom:2px">Payment</p>
                <span style="font-size:.85rem;font-weight:600"><?php echo ucfirst(str_replace('_',' ',$order['paymentMethod']??'cash')); ?></span>
            </div>
            <div>
                <span style="padding:6px 16px;background:<?php echo $sc; ?>;color:#fff;border-radius:50px;font-size:.8rem;font-weight:700">
                    <?php echo ucfirst($order['orderStatus']); ?>
                </span>
            </div>
        </div>

        <!-- Buyer status indicators -->
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
            <span style="font-size:.78rem;padding:4px 12px;border-radius:50px;background:<?php echo $order['buyerPaidConfirmed']?'#D1FAE5':'#F3F4F6'; ?>;color:<?php echo $order['buyerPaidConfirmed']?'#065F46':'#6B7280'; ?>;font-weight:600">
                <?php echo $order['buyerPaidConfirmed']?'✅ You confirmed payment':'⏳ Payment not yet confirmed by you'; ?>
            </span>
            <span style="font-size:.78rem;padding:4px 12px;border-radius:50px;background:<?php echo $order['buyerReceivedConfirmed']?'#D1FAE5':'#F3F4F6'; ?>;color:<?php echo $order['buyerReceivedConfirmed']?'#065F46':'#6B7280'; ?>;font-weight:600">
                <?php echo $order['buyerReceivedConfirmed']?'✅ You confirmed delivery':'⏳ Delivery not yet confirmed by you'; ?>
            </span>
            <?php if (($order['refundStatus']??'none') !== 'none'): ?>
            <span style="font-size:.78rem;padding:4px 12px;border-radius:50px;background:#FEF3C7;color:#92400E;font-weight:600">
                💰 Refund: <?php echo ucfirst($order['refundStatus']); ?>
            </span>
            <?php endif; ?>
        </div>

        <!-- Items -->
        <?php if ($itemsResult && mysqli_num_rows($itemsResult) > 0): ?>
        <div style="margin-bottom:16px">
            <p style="font-weight:600;font-size:.875rem;margin-bottom:10px;color:var(--secondary)">Items Ordered:</p>
            <?php while ($item = mysqli_fetch_assoc($itemsResult)):
                $iImgs  = json_decode($item['images'],true);
                if (!is_array($iImgs)) $iImgs=[];
                $iImg   = !empty($iImgs)?$iImgs[0]:'assets/images/placeholder.jpg';
                $iTotal = (float)$item['priceAtPurchase'] * (int)$item['quantity'];
                $alreadyReviewed = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT reviewId FROM reviews WHERE reviewerId=$userId AND productId={$item['productId']} LIMIT 1"));
            ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)">
                <img src="<?php echo htmlspecialchars($iImg); ?>"
                     style="width:52px;height:52px;border-radius:8px;object-fit:cover;flex-shrink:0;background:var(--light)"
                     onerror="this.onerror=null;this.src='assets/images/placeholder.jpg'">
                <div style="flex:1">
                    <p style="font-weight:600;font-size:.875rem;margin-bottom:2px">
                        <a href="product.php?id=<?php echo $item['productId']; ?>" style="color:var(--secondary);text-decoration:none">
                            <?php echo htmlspecialchars($item['title']); ?>
                        </a>
                    </p>
                    <p style="font-size:.78rem;color:var(--muted)">
                        Qty: <?php echo $item['quantity']; ?> ×
                        R<?php echo number_format((float)$item['priceAtPurchase'],2); ?>
                    </p>
                </div>
                <div style="text-align:right">
                    <strong style="color:var(--primary)">R<?php echo number_format($iTotal,2); ?></strong>
                    <?php if ($isDelivered && !$alreadyReviewed): ?>
                    <br>
                    <button onclick="showReviewForm(<?php echo $item['productId']; ?>,<?php echo $item['sellerId']; ?>)"
                            class="btn btn-xs btn-ghost" style="margin-top:6px;font-size:.72rem">⭐ Review</button>
                    <?php elseif ($alreadyReviewed): ?>
                    <br><span style="font-size:.72rem;color:var(--accent);margin-top:6px;display:block">✓ Reviewed</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>

        <!-- VAT Breakdown -->
        <div style="background:var(--light);border-radius:var(--radius);padding:12px 16px;margin-bottom:14px">
            <div style="display:flex;justify-content:space-between;font-size:.82rem;color:var(--muted);margin-bottom:4px">
                <span>Subtotal (excl. VAT)</span><span>R<?php echo number_format($subtotal,2); ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.82rem;color:var(--muted);margin-bottom:4px">
                <span>VAT (15%)</span><span>R<?php echo number_format($vat,2); ?></span>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:.95rem;font-weight:700;color:var(--primary);border-top:1px solid var(--border);padding-top:6px;margin-top:4px">
                <span>Total (incl. VAT)</span><span>R<?php echo number_format($total,2); ?></span>
            </div>
        </div>

        <!-- Seller info with photo -->
        <div style="display:flex;align-items:center;gap:10px;font-size:.82rem;color:var(--muted);margin-bottom:12px">
            <?php if (!empty($order['sellerPhoto'])): ?>
            <img src="<?php echo htmlspecialchars($order['sellerPhoto']); ?>"
                 style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid var(--border)"
                 onerror="this.style.display='none'">
            <?php endif; ?>
            <span>Seller: <strong style="color:var(--text)"><?php echo htmlspecialchars($order['sellerName']??'Unknown'); ?></strong>
            <?php if ($order['sellerPhone']): ?> · <?php echo htmlspecialchars($order['sellerPhone']); ?><?php endif; ?></span>
        </div>

        <!-- Status notices -->
        <?php if ($order['orderStatus']==='cancelled' && $order['cancellationReason']): ?>
        <div class="alert alert-error" style="font-size:.82rem;padding:10px 14px;margin-bottom:12px">
            ❌ Cancelled by <?php echo $order['cancelledBy']; ?> — <?php echo htmlspecialchars($order['cancellationReason']); ?>
        </div>
        <?php endif; ?>
        <?php if (($order['disputeStatus']??'none')==='open'): ?>
        <div class="alert alert-warning" style="font-size:.82rem;padding:10px 14px;margin-bottom:12px">
            ⚠️ <strong>Dispute Open</strong> — <?php echo htmlspecialchars($order['disputeReason']??''); ?>
            <br><small>If unresolved within 48 hours, contact admin via <a href="pages/help.php">Help Centre</a>.</small>
        </div>
        <?php elseif (($order['disputeStatus']??'none')==='resolved'): ?>
        <div class="alert alert-success" style="font-size:.82rem;padding:10px 14px;margin-bottom:12px">✅ Dispute resolved.</div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px">
            <?php if ($order['sellerId']): ?>
            <a href="messages.php?with=<?php echo $order['sellerId']; ?>" class="btn btn-ghost btn-sm">💬 Message Seller</a>
            <?php endif; ?>
            <?php if ($canConfirmPayment): ?>
            <button onclick="showPaymentConfirm(<?php echo $order['orderId']; ?>)" class="btn btn-success btn-sm">✅ Confirm I Have Paid</button>
            <?php endif; ?>
            <?php if ($canConfirmReceived): ?>
            <button onclick="showReceivedConfirm(<?php echo $order['orderId']; ?>)" class="btn btn-success btn-sm">📦 Confirm Received</button>
            <?php endif; ?>
            <?php if ($canCancel): ?>
            <button onclick="showCancelForm(<?php echo $order['orderId']; ?>)" class="btn btn-danger btn-sm">❌ Cancel Order</button>
            <?php endif; ?>
            <?php if ($canDispute): ?>
            <button onclick="showDisputeForm(<?php echo $order['orderId']; ?>)" class="btn btn-sm" style="background:#F59E0B;color:#fff;border-color:#F59E0B">⚠️ Open Dispute</button>
            <?php endif; ?>
            <?php if ($canRefund): ?>
            <button onclick="showRefundForm(<?php echo $order['orderId']; ?>)" class="btn btn-sm" style="background:#6B7280;color:#fff;border-color:#6B7280">💰 Request Refund</button>
            <?php endif; ?>
        </div>

        <!-- Payment Confirm Form -->
        <div id="paymentConfirm_<?php echo $order['orderId']; ?>" style="display:none;margin-top:14px;background:#ECFDF5;border-radius:var(--radius);padding:14px;border:1px solid #6EE7B7">
            <p style="font-weight:600;margin-bottom:8px;font-size:.9rem;color:#065F46">✅ Confirm Payment</p>
            <p style="font-size:.82rem;color:#047857;margin-bottom:12px">Confirming payment notifies the seller to proceed with your order.</p>
            <form method="POST" style="display:flex;gap:8px">
                <input type="hidden" name="order_id" value="<?php echo $order['orderId']; ?>">
                <button type="submit" name="confirm_payment" class="btn btn-success btn-sm">Confirm</button>
                <button type="button" onclick="hidePaymentConfirm(<?php echo $order['orderId']; ?>)" class="btn btn-ghost btn-sm">Cancel</button>
            </form>
        </div>

        <!-- Received Confirm Form -->
        <div id="receivedConfirm_<?php echo $order['orderId']; ?>" style="display:none;margin-top:14px;background:#ECFDF5;border-radius:var(--radius);padding:14px;border:1px solid #6EE7B7">
            <p style="font-weight:600;margin-bottom:8px;font-size:.9rem;color:#065F46">📦 Confirm Delivery</p>
            <p style="font-size:.82rem;color:#047857;margin-bottom:12px">Confirming delivery marks the order as complete and unlocks the review option.</p>
            <form method="POST" style="display:flex;gap:8px">
                <input type="hidden" name="order_id" value="<?php echo $order['orderId']; ?>">
                <button type="submit" name="confirm_received" class="btn btn-success btn-sm">Confirm Received</button>
                <button type="button" onclick="hideReceivedConfirm(<?php echo $order['orderId']; ?>)" class="btn btn-ghost btn-sm">Cancel</button>
            </form>
        </div>

        <!-- Cancel Form -->
        <?php if ($canCancel): ?>
        <div id="cancelForm_<?php echo $order['orderId']; ?>" style="display:none;margin-top:14px;background:var(--light);border-radius:var(--radius);padding:14px">
            <p style="font-weight:600;margin-bottom:8px;font-size:.9rem">Why are you cancelling?</p>
            <form method="POST">
                <input type="hidden" name="order_id" value="<?php echo $order['orderId']; ?>">
                <select name="cancel_reason" class="form-control" style="margin-bottom:10px">
                    <option>Changed my mind</option>
                    <option>Found a better price elsewhere</option>
                    <option>Ordered by mistake</option>
                    <option>Seller not responding</option>
                    <option>Other</option>
                </select>
                <div style="display:flex;gap:8px">
                    <button type="submit" name="cancel_order" class="btn btn-danger btn-sm">Confirm Cancellation</button>
                    <button type="button" onclick="hideCancelForm(<?php echo $order['orderId']; ?>)" class="btn btn-ghost btn-sm">Keep Order</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- Dispute Form -->
        <?php if ($canDispute): ?>
        <div id="disputeForm_<?php echo $order['orderId']; ?>" style="display:none;margin-top:14px;background:#FFFBEB;border-radius:var(--radius);padding:14px;border:1px solid #FDE68A">
            <p style="font-weight:600;margin-bottom:8px;font-size:.9rem">⚠️ What is the problem?</p>
            <form method="POST">
                <input type="hidden" name="order_id" value="<?php echo $order['orderId']; ?>">
                <select name="dispute_reason" class="form-control" style="margin-bottom:8px"
                        onchange="toggleCustomReason_<?php echo $order['orderId']; ?>(this.value)">
                    <option>Item not received</option>
                    <option>Item received but damaged</option>
                    <option>Item not as described</option>
                    <option>Wrong item received</option>
                    <option>Seller not responding after payment</option>
                    <option>Refund requested but not received</option>
                    <option>Other</option>
                </select>
                <div id="customReason_<?php echo $order['orderId']; ?>" style="display:none;margin-bottom:8px">
                    <input type="text" name="custom_reason" class="form-control" placeholder="Describe your issue...">
                </div>
                <div style="display:flex;gap:8px">
                    <button type="submit" name="open_dispute" class="btn btn-sm" style="background:#F59E0B;color:#fff;border-color:#F59E0B">Submit Dispute</button>
                    <button type="button" onclick="hideDisputeForm(<?php echo $order['orderId']; ?>)" class="btn btn-ghost btn-sm">Cancel</button>
                </div>
            </form>
        </div>
        <script>
        function toggleCustomReason_<?php echo $order['orderId']; ?>(val) {
            var el = document.getElementById('customReason_<?php echo $order['orderId']; ?>');
            if (el) el.style.display = val === 'Other' ? 'block' : 'none';
        }
        </script>
        <?php endif; ?>

        <!-- Refund Form -->
        <?php if ($canRefund): ?>
        <div id="refundForm_<?php echo $order['orderId']; ?>" style="display:none;margin-top:14px;background:#EFF6FF;border-radius:var(--radius);padding:14px;border:1px solid #93C5FD">
            <p style="font-weight:600;margin-bottom:6px;font-size:.9rem;color:#1E40AF">💰 Request a Refund</p>
            <p style="font-size:.8rem;color:#1E40AF;margin-bottom:10px">
                Refunds are processed directly by the seller via the same payment method used.
                Cash refunds are collected in person. EFT refunds are transferred back to your account.
                This process typically takes 1–3 business days.
            </p>
            <form method="POST">
                <input type="hidden" name="order_id" value="<?php echo $order['orderId']; ?>">
                <textarea name="refund_reason" class="form-control" rows="2" style="margin-bottom:8px"
                          placeholder="Why are you requesting a refund?"></textarea>
                <div style="display:flex;gap:8px">
                    <button type="submit" name="request_refund" class="btn btn-sm" style="background:#3B82F6;color:#fff;border-color:#3B82F6">Submit Request</button>
                    <button type="button" onclick="hideRefundForm(<?php echo $order['orderId']; ?>)" class="btn btn-ghost btn-sm">Cancel</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

    </div>
    <?php endwhile;
    else: ?>
    <div class="empty-state">
        <span class="empty-icon">📦</span>
        <h3>No orders yet</h3>
        <p>You haven't placed any orders. Start shopping!</p>
        <a href="products.php" class="btn btn-primary" style="margin-top:16px">Browse Products</a>
    </div>
    <?php endif; ?>
</div>

<!-- Review Modal -->
<div id="reviewModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:3000;align-items:center;justify-content:center;padding:20px">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:28px;max-width:460px;width:100%;box-shadow:var(--shadow-lg);max-height:90vh;overflow-y:auto">
        <h3 style="margin-bottom:6px">Leave a Review</h3>
        <p style="color:var(--muted);font-size:.875rem;margin-bottom:20px">Share your experience with this product.</p>
        <form method="POST" id="reviewForm">
            <input type="hidden" name="product_id" id="reviewProductId">
            <input type="hidden" name="seller_id"  id="reviewSellerId">
            <input type="hidden" name="rating"      id="reviewRatingInput" value="0">
            <div style="margin-bottom:16px">
                <label style="display:block;font-weight:600;margin-bottom:8px;font-size:.9rem">Rating *</label>
                <div id="reviewStars" style="display:flex;gap:6px;font-size:2.2rem;cursor:pointer">
                    <span data-val="1" style="opacity:.3;transition:.2s">⭐</span>
                    <span data-val="2" style="opacity:.3;transition:.2s">⭐</span>
                    <span data-val="3" style="opacity:.3;transition:.2s">⭐</span>
                    <span data-val="4" style="opacity:.3;transition:.2s">⭐</span>
                    <span data-val="5" style="opacity:.3;transition:.2s">⭐</span>
                </div>
                <small style="color:var(--muted)">Click to rate</small>
            </div>
            <div style="margin-bottom:16px">
                <label style="display:block;font-weight:600;margin-bottom:8px;font-size:.9rem">Comment *</label>
                <textarea name="comment" class="form-control" rows="3" placeholder="How was this product?"></textarea>
            </div>
            <div id="suggestionBox" style="display:none;margin-bottom:16px;background:#FEF3C7;border-radius:var(--radius);padding:14px;border-left:4px solid #F59E0B">
                <label style="display:block;font-weight:600;margin-bottom:6px;font-size:.875rem;color:#92400E">💡 What could the seller do better?</label>
                <textarea name="suggestion" class="form-control" rows="2" placeholder="e.g. Better packaging, faster response..."></textarea>
            </div>
            <div style="display:flex;gap:10px">
                <button type="submit" name="submit_review" class="btn btn-primary" style="flex:1">Submit Review</button>
                <button type="button" onclick="closeReviewModal()" class="btn btn-ghost">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function showPaymentConfirm(id)  { document.getElementById('paymentConfirm_'+id).style.display='block'; }
function hidePaymentConfirm(id)  { document.getElementById('paymentConfirm_'+id).style.display='none'; }
function showReceivedConfirm(id) { document.getElementById('receivedConfirm_'+id).style.display='block'; }
function hideReceivedConfirm(id) { document.getElementById('receivedConfirm_'+id).style.display='none'; }
function showCancelForm(id)      { document.getElementById('cancelForm_'+id).style.display='block'; }
function hideCancelForm(id)      { document.getElementById('cancelForm_'+id).style.display='none'; }
function showDisputeForm(id)     { document.getElementById('disputeForm_'+id).style.display='block'; }
function hideDisputeForm(id)     { document.getElementById('disputeForm_'+id).style.display='none'; }
function showRefundForm(id)      { document.getElementById('refundForm_'+id).style.display='block'; }
function hideRefundForm(id)      { document.getElementById('refundForm_'+id).style.display='none'; }

function showReviewForm(productId, sellerId) {
    document.getElementById('reviewProductId').value = productId;
    document.getElementById('reviewSellerId').value  = sellerId;
    document.getElementById('reviewRatingInput').value = '0';
    document.getElementById('reviewModal').style.display = 'flex';
    document.querySelectorAll('#reviewStars span').forEach(function(s){ s.style.opacity='0.3'; });
    document.getElementById('suggestionBox').style.display = 'none';
}
function closeReviewModal() { document.getElementById('reviewModal').style.display='none'; }

document.querySelectorAll('#reviewStars span').forEach(function(star,i){
    star.addEventListener('click',function(){
        var val=parseInt(star.dataset.val);
        document.getElementById('reviewRatingInput').value=val;
        document.querySelectorAll('#reviewStars span').forEach(function(s,j){ s.style.opacity=j<=i?'1':'0.3'; });
        document.getElementById('suggestionBox').style.display=val<=3?'block':'none';
    });
    star.addEventListener('mouseenter',function(){
        document.querySelectorAll('#reviewStars span').forEach(function(s,j){ s.style.opacity=j<=i?'1':'0.3'; });
    });
});
document.getElementById('reviewStars').addEventListener('mouseleave',function(){
    var v=parseInt(document.getElementById('reviewRatingInput').value)||0;
    document.querySelectorAll('#reviewStars span').forEach(function(s,j){ s.style.opacity=j<v?'1':'0.3'; });
});
document.getElementById('reviewModal').addEventListener('click',function(e){
    if(e.target===this) closeReviewModal();
});
</script>

<?php include 'includes/footer.php'; ?>