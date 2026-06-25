<?php
require_once 'includes/config.php';

if (!isLoggedIn())  redirect('login.php');
if (!isVendor())    redirect('register.php?upgrade=vendor');
// Block suspended vendors from accessing dashboard
if (!isActiveVendor($conn)) {
    include 'includes/header.php';
    echo '<div class="container" style="padding:60px 20px;text-align:center">
        <h2 style="color:var(--danger)">⊘ Account Suspended</h2>
        <p style="color:var(--muted);margin-top:12px">Your vendor account has been suspended and your listings have been deactivated.</p>
        <p style="margin-top:8px;color:var(--muted)">Contact admin via the <a href="pages/contact.php">Help Centre</a> to appeal.</p>
    </div>';
    include 'includes/footer.php';
    exit();
}

$pageTitle = 'Vendor Dashboard';
$userId    = $_SESSION['userId'];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['delete_product'])) {
        $deleteId = (int)$_POST['product_id'];
        $conn->query("UPDATE products SET status='inactive' WHERE productId=$deleteId AND userId=$userId");
        $deleteSuccess = 'Product removed successfully.';
    }

    if (isset($_POST['update_stock'])) {
        $stockId  = (int)$_POST['product_id'];
        $newStock = max(0, (int)$_POST['new_stock']);
        $conn->query("UPDATE products SET stock_quantity=$newStock WHERE productId=$stockId AND userId=$userId");
        $stockSuccess = 'Stock updated.';
    }

    if (isset($_POST['update_order_status'])) {
        $orderId   = (int)$_POST['order_id'];
        $newStatus = clean($conn, $_POST['new_status'] ?? '');
        $valid     = ['pending','confirmed','processing','shipped','delivered','cancelled'];
        if (in_array($newStatus, $valid)) {
            $conn->query("UPDATE orders SET orderStatus='$newStatus' WHERE orderId=$orderId AND sellerId=$userId");
        }
    }
	    if (isset($_POST['resolve_dispute'])) {
        $resolveId = (int)$_POST['order_id'];
        // Ensure the order belongs to this seller
        $check = $conn->query("SELECT orderId FROM orders WHERE orderId=$resolveId AND sellerId=$userId");
        if ($check->num_rows) {
            $conn->query("UPDATE orders SET disputeStatus='resolved' WHERE orderId=$resolveId");
            $_SESSION['message'] = "Dispute marked as resolved.";
        } else {
            $_SESSION['error'] = "Unauthorized.";
        }
        // Redirect to refresh the page
        header("Location: dashboard.php");
        exit;
    }
}

// Stats - all safe queries with no missing columns
$totalListings = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM products WHERE userId=$userId AND status='active'"))['n'];

$totalOrders = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM orders WHERE sellerId=$userId"))['n'];

// Revenue - only from orders table, safe
$revenueRow = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(totalAmount),0) as n FROM orders WHERE sellerId=$userId"));
$totalRevenue = $revenueRow['n'] ?? 0;

$avgRatingRow = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(AVG(rating),0) as n FROM reviews WHERE sellerId=$userId"));
$avgRating = $avgRatingRow['n'] ?? 0;

// Products
$productsResult = mysqli_query($conn, "
    SELECT p.productId, p.title, p.price, p.images, p.productCondition,
           p.stock_quantity, p.views, p.datePosted,
           c.categoryName
    FROM products p
    JOIN categories c ON p.categoryId = c.categoryId
    WHERE p.userId = $userId AND p.status = 'active'
    ORDER BY p.datePosted DESC
");

// Orders received
$ordersResult = mysqli_query($conn, "
    SELECT o.orderId, o.totalAmount, o.orderStatus, o.paymentMethod,
           o.orderDate, o.buyerId, o.referenceNumber,
           o.disputeStatus, o.disputeReason,
           u.name AS buyerName, u.phone AS buyerPhone
    FROM orders o
    JOIN users u ON o.buyerId = u.userId
    WHERE o.sellerId = $userId
    ORDER BY o.orderDate DESC
    LIMIT 10
");

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <div>
                <h1>🏪 Vendor Dashboard</h1>
                <p style="opacity:.8">
                    Welcome back, <?php echo htmlspecialchars($_SESSION['userName']); ?>!
                </p>
            </div>
            <a href="sell.php" class="btn btn-dark btn-lg">+ Add New Product</a>
        </div>
    </div>
</div>

<div class="container" style="padding:32px 20px">

    <?php if (isset($deleteSuccess)): ?>
    <div class="alert alert-success"><?php echo $deleteSuccess; ?></div>
    <?php endif; ?>
    <?php if (isset($stockSuccess)): ?>
    <div class="alert alert-success"><?php echo $stockSuccess; ?></div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="vendor-stats">
        <div class="vstat-card c1">
            <div class="vstat-num"><?php echo $totalListings; ?></div>
            <div class="vstat-lbl">Active Listings</div>
        </div>
        <div class="vstat-card c2">
            <div class="vstat-num"><?php echo $totalOrders; ?></div>
            <div class="vstat-lbl">Total Orders</div>
        </div>
        <div class="vstat-card c3">
            <div class="vstat-num"><?php echo formatPrice($totalRevenue); ?></div>
            <div class="vstat-lbl">Total Revenue</div>
        </div>
        <div class="vstat-card c4">
            <div class="vstat-num">⭐ <?php echo number_format($avgRating, 1); ?></div>
            <div class="vstat-lbl">Seller Rating</div>
        </div>
    </div>

    <!-- Products Table -->
    <div class="data-table-wrap" style="margin-bottom:28px">
        <div class="table-top">
            <h3>📦 My Products (<?php echo $totalListings; ?>)</h3>
            <a href="sell.php" class="btn btn-primary btn-sm">+ Add Product</a>
        </div>

        <?php if ($productsResult && mysqli_num_rows($productsResult) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Views</th>
                    <th>Date Listed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p = mysqli_fetch_assoc($productsResult)):
                    $imgs = json_decode($p['images'], true) ?? [];
                    $img  = !empty($imgs) ? $imgs[0] : 'assets/images/placeholder.jpg';
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            <img src="<?php echo htmlspecialchars($img); ?>"
                                 style="width:44px;height:44px;border-radius:8px;object-fit:cover;background:var(--light)"
                                 onerror="this.src='assets/images/placeholder.jpg'">
                            <div>
                                <strong style="font-size:.875rem">
                                    <?php echo htmlspecialchars($p['title']); ?>
                                </strong>
                                <br>
                                <small style="color:var(--muted)">
                                    <?php echo ucfirst($p['productCondition']); ?>
                                </small>
                            </div>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($p['categoryName']); ?></td>
                    <td><strong><?php echo formatPrice($p['price']); ?></strong></td>
                    <td>
                        <form method="POST" style="display:flex;align-items:center;gap:6px">
                            <input type="hidden" name="product_id" value="<?php echo $p['productId']; ?>">
                            <input type="number" name="new_stock"
                                   value="<?php echo $p['stock_quantity'] ?? 1; ?>"
                                   min="0"
                                   style="width:58px;padding:4px 8px;border:1px solid var(--border);border-radius:6px;font-size:.8rem">
                            <button type="submit" name="update_stock"
                                    style="background:var(--accent);color:#fff;border:none;padding:4px 10px;border-radius:6px;font-size:.75rem;cursor:pointer">
                                Save
                            </button>
                        </form>
                        <?php if (($p['stock_quantity'] ?? 1) == 0): ?>
                        <span style="color:var(--danger);font-size:.72rem;font-weight:700;display:block;margin-top:3px">
                            OUT OF STOCK
                        </span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo number_format($p['views'] ?? 0); ?></td>
                    <td style="font-size:.82rem"><?php echo formatDate($p['datePosted']); ?></td>
                    <td>
                        <div style="display:flex;gap:6px">
                            <a href="product.php?id=<?php echo $p['productId']; ?>"
                               class="btn btn-ghost btn-xs">View</a>
                            <form method="POST"
                                  onsubmit="return confirm('Remove this listing?')">
                                <input type="hidden" name="product_id" value="<?php echo $p['productId']; ?>">
                                <button type="submit" name="delete_product"
                                        class="btn btn-danger btn-xs">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php else: ?>
        <div class="empty-state" style="padding:40px">
            <span class="empty-icon">📦</span>
            <h3>No products yet</h3>
            <p>Start listing your items to reach buyers!</p>
            <a href="sell.php" class="btn btn-primary" style="margin-top:14px">
                Add Your First Product
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Orders Table -->
    <div class="data-table-wrap">
        <div class="table-top">
            <h3>🛒 Recent Orders Received</h3>
        </div>

        <?php if ($ordersResult && mysqli_num_rows($ordersResult) > 0): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Buyer</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Dispute</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = mysqli_fetch_assoc($ordersResult)): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars(substr($order['referenceNumber'] ?? 'N/A', 0, 16)); ?></strong></td>
                    <td>
                        <?php echo htmlspecialchars($order['buyerName']); ?><br>
                        <small><?php echo htmlspecialchars($order['buyerPhone']); ?></small>
                    </td>
                    <td><strong><?php echo formatPrice($order['totalAmount']); ?></strong></td>
                    <td><?php echo ucfirst(str_replace('_', ' ', $order['paymentMethod'] ?? 'cash')); ?></td>
                    
                    <!-- Status column with dropdown -->
                    <td>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="order_id" value="<?php echo $order['orderId']; ?>">
                            <select name="new_status" onchange="this.form.submit()" style="padding:4px 8px;border:1px solid var(--border);border-radius:6px;font-size:.78rem;cursor:pointer">
                                <?php
                                $statuses = ['pending','confirmed','processing','shipped','delivered','cancelled'];
                                foreach ($statuses as $status): ?>
                                <option value="<?php echo $status; ?>" <?php echo ($order['orderStatus'] ?? 'pending') === $status ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($status); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="update_order_status" value="1">
                        </form>
                    </td>
                    
                    <!-- Dispute column -->
                    <td>
                        <?php if ($order['disputeStatus'] == 'open'): ?>
                            <div style="color:#d97706; font-size:.8rem;">
                                <strong>⚠️ Open</strong>
                                <br><small><?php echo htmlspecialchars(mb_substr($order['disputeReason'] ?? '', 0, 40)); ?></small>
                                <form method="POST" style="margin-top:5px;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['orderId']; ?>">
                                    <button type="submit" name="resolve_dispute" class="btn btn-success btn-xs">✓ Resolve</button>
                                </form>
                            </div>
                        <?php elseif ($order['disputeStatus'] == 'resolved'): ?>
                            <span style="color:#16C172;">✅ Resolved</span>
                        <?php else: ?>
                            <span style="color:#6B7280;">—</span>
                        <?php endif; ?>
                    </td>
                    
                    <td><?php echo formatDate($order['orderDate']); ?></td>
                    <td>
                        <a href="messages.php?with=<?php echo $order['buyerId']; ?>" class="btn btn-ghost btn-xs">💬 Message</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state" style="padding:30px">
            <p style="color:var(--muted)">No orders received yet. Keep your listings active!</p>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php include 'includes/footer.php'; ?>