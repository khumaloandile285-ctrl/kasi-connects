<?php
require_once '../includes/config.php';

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

$adminRole = $_SESSION['adminRole'] ?? 'support';
$adminName = $_SESSION['adminName'] ?? 'Admin';

// Handle dispute resolution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_dispute'])) {
    $resolveId = (int)$_POST['resolve_order_id'];
    $conn->query("UPDATE orders SET disputeStatus='resolved' WHERE orderId=$resolveId");
}

// Stats
$totalUsers    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM users"))['n'];
$totalVendors  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM users WHERE role='vendor'"))['n'];
$totalProducts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM products WHERE status='active'"))['n'];
$totalOrders   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM orders"))['n'];
$openDisputes  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM orders WHERE disputeStatus='open'"))['n'];
$totalRevenue  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(totalAmount),0) as n FROM orders WHERE orderStatus NOT IN ('cancelled','pending')"))['n'];
$pendingOrders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM orders WHERE orderStatus='pending'"))['n'];
$pendingRefunds= mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM orders WHERE refundStatus='requested'"))['n'];
$openReports   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM vendor_reports WHERE status='open'"))['n'] ?? 0;
$newContactMessages = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM contact_messages WHERE status='new'"))['n'] ?? 0;

$recentContactMessages = mysqli_query($conn, "
    SELECT messageId, name, phone, subject, message, submittedAt
    FROM contact_messages
    WHERE status='new'
    ORDER BY submittedAt DESC
    LIMIT 5
");
$recentRefunds = mysqli_query($conn, "
    SELECT o.orderId, o.referenceNumber, o.refundReason, o.refundRequestedAt,
           b.name AS buyerName, s.name AS sellerName
    FROM orders o
    JOIN users b ON o.buyerId = b.userId
    LEFT JOIN users s ON o.sellerId = s.userId
    WHERE o.refundStatus = 'requested'
    ORDER BY o.refundRequestedAt DESC
    LIMIT 5
");

// Recent data
$recentUsers = mysqli_query($conn, "
    SELECT userId, name, phone, role, city, verificationStatus, dateRegistered
    FROM users ORDER BY dateRegistered DESC LIMIT 5
");

$recentProducts = mysqli_query($conn, "
    SELECT p.productId, p.title, p.price, p.status, p.images, u.name AS sellerName
    FROM products p JOIN users u ON p.userId=u.userId
    ORDER BY p.datePosted DESC LIMIT 5
");

$recentOrders = mysqli_query($conn, "
    SELECT o.orderId, o.referenceNumber, o.totalAmount, o.orderStatus,
           o.paymentMethod, o.orderDate, o.disputeStatus,
           b.name AS buyerName, s.name AS sellerName
    FROM orders o
    JOIN users b ON o.buyerId=b.userId
    LEFT JOIN users s ON o.sellerId=s.userId
    ORDER BY o.orderDate DESC LIMIT 6
");

$recentDisputes = mysqli_query($conn, "
    SELECT o.orderId, o.referenceNumber, o.disputeReason, o.disputeDate,
           b.name AS buyerName, s.name AS sellerName
    FROM orders o
    JOIN users b ON o.buyerId=b.userId
    LEFT JOIN users s ON o.sellerId=s.userId
    WHERE o.disputeStatus='open'
    ORDER BY o.disputeDate DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Dashboard — Kasi Connect</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { margin:0; font-family:Calibri,sans-serif; background:#F1F5F9; }
        .admin-wrap { display:flex; min-height:100vh; }

        /* ── Sidebar ── */
        .admin-sidebar {
            width:240px; background:#1A1A2E; color:#fff;
            display:flex; flex-direction:column;
            position:fixed; top:0; left:0; bottom:0; z-index:100;
            overflow-y:auto;
        }
        .admin-logo {
            padding:24px 20px 20px; border-bottom:1px solid rgba(255,255,255,.1);
        }
        .admin-logo h2 { font-size:1.1rem; margin:0 0 2px; color:#FF6B35; }
        .admin-logo p  { font-size:.72rem; opacity:.6; margin:0; }
        .admin-nav { padding:16px 0; flex:1; }
        .admin-nav a {
            display:flex; align-items:center; gap:10px;
            padding:10px 20px; color:rgba(255,255,255,.75);
            text-decoration:none; font-size:.875rem; transition:.2s;
        }
        .admin-nav a:hover, .admin-nav a.active { background:rgba(255,255,255,.08); color:#fff; }
        .admin-nav .nav-section {
            font-size:.65rem; text-transform:uppercase; letter-spacing:.08em;
            opacity:.45; padding:16px 20px 6px; font-weight:700;
        }
        .admin-nav hr { border:none; border-top:1px solid rgba(255,255,255,.08); margin:8px 20px; }
        .admin-sidebar-footer {
            padding:16px 20px; border-top:1px solid rgba(255,255,255,.1);
            font-size:.78rem; opacity:.6;
        }

        /* ── Main area ── */
        .admin-main { margin-left:240px; flex:1; padding:28px; }
        .admin-topbar {
            display:flex; justify-content:space-between; align-items:center;
            margin-bottom:28px; background:#fff;
            border-radius:12px; padding:16px 22px;
            box-shadow:0 1px 4px rgba(0,0,0,.06);
        }
        .admin-topbar h1 { font-size:1.3rem; margin:0; color:#1A1A2E; }

        /* ── Stats grid ── */
        .stats-grid {
            display:grid;
            grid-template-columns:repeat(4,1fr);
            gap:16px; margin-bottom:20px;
        }
        .stat-card {
            background:#fff; border-radius:12px; padding:20px;
            box-shadow:0 1px 4px rgba(0,0,0,.06);
            border-top:4px solid var(--border-color, #FF6B35);
        }
        .stat-card .stat-icon { font-size:1.8rem; margin-bottom:8px; display:block; }
        .stat-card .stat-num  { font-size:1.8rem; font-weight:800; color:#1A1A2E; display:block; }
        .stat-card .stat-lbl  { font-size:.78rem; color:#6B7280; }

        /* ── Alert banners ── */
        .alert-banners { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px; }
        .alert-banner {
            flex:1; min-width:180px; border-radius:10px;
            padding:12px 16px; display:flex; align-items:center; gap:12px;
        }
        .alert-banner .ab-icon { font-size:1.6rem; flex-shrink:0; }
        .alert-banner strong  { display:block; font-size:.9rem; }
        .alert-banner small   { font-size:.75rem; opacity:.8; }

        /* ── Data tables ── */
        .data-section { background:#fff; border-radius:12px; padding:20px; margin-bottom:20px; box-shadow:0 1px 4px rgba(0,0,0,.06); }
        .data-section h3 { font-size:1rem; margin:0 0 16px; color:#1A1A2E; }
        .data-section table { width:100%; border-collapse:collapse; font-size:.82rem; }
        .data-section th  { background:#F8FAFC; padding:10px 12px; text-align:left; font-weight:600; color:#374151; border-bottom:2px solid #E5E7EB; }
        .data-section td  { padding:10px 12px; border-bottom:1px solid #F1F5F9; color:#374151; }
        .data-section tr:last-child td { border-bottom:none; }
        .data-section tr:hover td { background:#F9FAFB; }

        .badge-pill {
            display:inline-block; padding:2px 10px; border-radius:50px;
            font-size:.72rem; font-weight:700;
        }

        /* Two-column layout for tables */
        .tables-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px; }

        @media(max-width:1100px) { .stats-grid { grid-template-columns:repeat(2,1fr); } .tables-grid { grid-template-columns:1fr; } }
        @media(max-width:768px)  { .admin-sidebar { width:200px; } .admin-main { margin-left:200px; } .stats-grid { grid-template-columns:1fr 1fr; } }
    </style>
</head>
<body>

<div class="admin-wrap">

    <!-- Sidebar -->
    <aside class="admin-sidebar">
        <div class="admin-logo">
            <h2>🏪 Kasi Connect</h2>
            <p>Admin Dashboard</p>
        </div>
        <nav class="admin-nav">
            <span class="nav-section">Main</span>
            <a href="index.php" class="active">📊 Dashboard</a>
            <a href="view_site.php">🌍 View Site</a>
			<a href="manage-orders.php">🛒 All Orders</a>
            <hr>
            <span class="nav-section">Management</span>
            <a href="manage-users.php">👥 Manage Users</a>
            <a href="manage-vendors.php">🏪 Manage Vendors</a>
            <a href="manage-products.php">📦 Manage Products</a>
            <a href="manage-reviews.php">⭐ Manage Reviews</a>
            <hr>
            <span class="nav-section">Account</span>
            <a href="logout.php" style="color:#EF4444">🚪 Logout</a>
        </nav>
        <div class="admin-sidebar-footer">
            Logged in as <strong><?php echo htmlspecialchars($adminName); ?></strong><br>
            Role: <?php echo ucfirst($adminRole); ?>
        </div>
    </aside>

    <!-- Main -->
    <main class="admin-main">

        <!-- Top bar -->
        <div class="admin-topbar">
            <h1>Dashboard Overview</h1>
            <div style="display:flex;align-items:center;gap:12px">
                <span style="font-size:.82rem;color:#6B7280"><?php echo date('l, d F Y'); ?></span>
                <a href="view_site.php" class="btn btn-secondary btn-sm" style="font-size:.78rem">🌍 View Site</a>
            </div>
        </div>

        <!-- Stats grid — 4 cards -->
        <div class="stats-grid">
            <div class="stat-card" style="--border-color:#FF6B35">
                <span class="stat-icon">👥</span>
                <span class="stat-num"><?php echo number_format($totalUsers); ?></span>
                <span class="stat-lbl">Total Users</span>
            </div>
            <div class="stat-card" style="--border-color:#16C172">
                <span class="stat-icon">📦</span>
                <span class="stat-num"><?php echo number_format($totalProducts); ?></span>
                <span class="stat-lbl">Active Listings</span>
            </div>
            <div class="stat-card" style="--border-color:#3B82F6">
                <span class="stat-icon">🛒</span>
                <span class="stat-num"><?php echo number_format($totalOrders); ?></span>
                <span class="stat-lbl">Total Orders</span>
            </div>
            <div class="stat-card" style="--border-color:#F7B731">
                <span class="stat-icon">💰</span>
                <span class="stat-num">R<?php echo number_format($totalRevenue, 0); ?></span>
                <span class="stat-lbl">Platform Revenue</span>
            </div>
        </div>

        <!-- Alert banners (only shown when there is something to act on) -->
        <?php if ($openDisputes > 0 || $pendingRefunds > 0 || $openReports > 0 || $pendingOrders > 0): ?>
        <div class="alert-banners">
            <?php if ($pendingOrders > 0): ?>
            <div class="alert-banner" style="background:#FEF3C7">
                <span class="ab-icon">🛒</span>
                <div>
                    <strong style="color:#92400E"><?php echo $pendingOrders; ?> Pending Order<?php echo $pendingOrders!==1?'s':''; ?></strong>
                    <small style="color:#78350F">Awaiting vendor confirmation</small>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($openDisputes > 0): ?>
            <div class="alert-banner" style="background:#FEF3C7">
                <span class="ab-icon">⚠️</span>
                <div>
                    <strong style="color:#92400E"><?php echo $openDisputes; ?> Open Dispute<?php echo $openDisputes!==1?'s':''; ?></strong>
                    <small style="color:#78350F">Requires admin review</small>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($pendingRefunds > 0): ?>
            <div class="alert-banner" style="background:#EFF6FF">
                <span class="ab-icon">💰</span>
                <div>
                    <strong style="color:#1E40AF"><?php echo $pendingRefunds; ?> Refund Request<?php echo $pendingRefunds!==1?'s':''; ?></strong>
                    <small style="color:#1E3A8A">Pending resolution</small>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($openReports > 0): ?>
            <div class="alert-banner" style="background:#FEF2F2">
                <span class="ab-icon">🚩</span>
                <div>
                    <strong style="color:#991B1B"><?php echo $openReports; ?> Vendor Report<?php echo $openReports!==1?'s':''; ?></strong>
                    <small style="color:#7F1D1D">Awaiting review</small>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($newContactMessages > 0): ?>
            <div class="alert-banner" style="background:#EFF6FF">
                <span class="ab-icon">📩</span>
                <div>
                    <strong style="color:#1E40AF"><?php echo $newContactMessages; ?> New Contact Message<?php echo $newContactMessages!==1?'s':''; ?></strong>
                    <small style="color:#1E3A8A">Awaiting response</small>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Two-column: Recent Users + Recent Products -->
        <div class="tables-grid">

            <!-- Recent Users -->
            <div class="data-section">
                <h3>👥 Recent Users</h3>
                <table>
                    <thead>
                        <tr><th>Name</th><th>Phone</th><th>City</th><th>Role</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($recentUsers && mysqli_num_rows($recentUsers) > 0):
                            while ($u = mysqli_fetch_assoc($recentUsers)):
                                $statusBg    = $u['verificationStatus']==='verified'?'#D1FAE5':($u['verificationStatus']==='suspended'?'#FEF2F2':'#FEF3C7');
                                $statusColor = $u['verificationStatus']==='verified'?'#065F46':($u['verificationStatus']==='suspended'?'#991B1B':'#92400E');
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars(mb_substr($u['name'],0,16)); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['phone']); ?></td>
                            <td><?php echo getCityName($u['city']); ?></td>
                            <td><?php echo ucfirst($u['role']); ?></td>
                            <td>
                                <span class="badge-pill" style="background:<?php echo $statusBg; ?>;color:<?php echo $statusColor; ?>">
                                    <?php echo ucfirst($u['verificationStatus']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile;
                        else: ?>
                        <tr><td colspan="5" style="text-align:center;color:#9CA3AF;padding:20px">No users yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div style="margin-top:12px">
                    <a href="manage-users.php" style="font-size:.78rem;color:var(--primary)">View all users →</a>
                </div>
            </div>

            <!-- Recent Products -->
            <div class="data-section">
                <h3>📦 Recent Listings</h3>
                <table>
                    <thead>
                        <tr><th>Product</th><th>Seller</th><th>Price</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($recentProducts && mysqli_num_rows($recentProducts) > 0):
                            while ($p = mysqli_fetch_assoc($recentProducts)):
                                $imgs   = json_decode($p['images']??'[]',true);
                                if (!is_array($imgs)) $imgs=[];
                                $rawImg = !empty($imgs) ? $imgs[0] : '';

if (!$rawImg) {
    $img = '../assets/images/placeholder.jpg';
} elseif (strpos($rawImg, 'http') === 0) {
    // It's already a full Cloudinary URL — use it exactly as is
    $img = $rawImg;
} else {
    // It's a local path — prepend ../ to navigate up from /admin/
    $img = '../' . ltrim($rawImg, '/');
}
                        ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px">
                                    <img src="<?php echo htmlspecialchars($img); ?>"
                                         style="width:34px;height:34px;border-radius:6px;object-fit:cover;flex-shrink:0"
                                         onerror="this.onerror=null;this.src='../assets/images/placeholder.jpg'">
                                    <span style="font-size:.8rem"><?php echo htmlspecialchars(mb_substr($p['title'],0,22)); ?></span>
                                </div>
                            </td>
                            <td style="font-size:.8rem"><?php echo htmlspecialchars(mb_substr($p['sellerName'],0,14)); ?></td>
                            <td><strong><?php echo formatPrice($p['price']); ?></strong></td>
                            <td>
                                <span class="badge-pill" style="background:<?php echo $p['status']==='active'?'#D1FAE5':'#FEF2F2'; ?>;color:<?php echo $p['status']==='active'?'#065F46':'#991B1B'; ?>">
                                    <?php echo ucfirst($p['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile;
                        else: ?>
                        <tr><td colspan="4" style="text-align:center;color:#9CA3AF;padding:20px">No listings yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div style="margin-top:12px">
                    <a href="manage-products.php" style="font-size:.78rem;color:var(--primary)">View all products →</a>
                </div>
            </div>
        </div>

        <!-- Recent Orders (full width) -->
        <div class="data-section">
            <h3>🛒 Recent Orders</h3>
            <table>
                <thead>
                    <tr><th>Reference</th><th>Buyer</th><th>Seller</th><th>Total</th><th>Payment</th><th>Status</th><th>Dispute</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php
                    $statusColMap = [
                        'pending'    => ['bg'=>'#FEF3C7','color'=>'#92400E'],
                        'confirmed'  => ['bg'=>'#DBEAFE','color'=>'#1E40AF'],
                        'processing' => ['bg'=>'#EDE9FE','color'=>'#5B21B6'],
                        'shipped'    => ['bg'=>'#FFEDD5','color'=>'#C2410C'],
                        'delivered'  => ['bg'=>'#D1FAE5','color'=>'#065F46'],
                        'cancelled'  => ['bg'=>'#FEF2F2','color'=>'#991B1B'],
                    ];
                    if ($recentOrders && mysqli_num_rows($recentOrders) > 0):
                        while ($o = mysqli_fetch_assoc($recentOrders)):
                            $sc = $statusColMap[$o['orderStatus']] ?? ['bg'=>'#F3F4F6','color'=>'#374151'];
                    ?>
                    <tr>
                        <td><strong style="font-size:.78rem"><?php echo htmlspecialchars(substr($o['referenceNumber']??'N/A',0,16)); ?></strong></td>
                        <td style="font-size:.82rem"><?php echo htmlspecialchars(mb_substr($o['buyerName'],0,14)); ?></td>
                        <td style="font-size:.82rem"><?php echo htmlspecialchars(mb_substr($o['sellerName']??'N/A',0,14)); ?></td>
                        <td><strong><?php echo formatPrice($o['totalAmount']); ?></strong></td>
                        <td style="font-size:.8rem"><?php echo ucfirst(str_replace('_',' ',$o['paymentMethod']??'cash')); ?></td>
                        <td>
                            <span class="badge-pill" style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>">
                                <?php echo ucfirst($o['orderStatus']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (($o['disputeStatus']??'none')==='open'): ?>
                            <span style="color:#EF4444;font-weight:700;font-size:.78rem">⚠️ Open</span>
                            <?php elseif (($o['disputeStatus']??'none')==='resolved'): ?>
                            <span style="color:#16C172;font-size:.78rem">✓ Resolved</span>
                            <?php else: ?>
                            <span style="color:#9CA3AF;font-size:.78rem">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:.78rem"><?php echo formatDate($o['orderDate']); ?></td>
                    </tr>
                    <?php endwhile;
                    else: ?>
                    <tr><td colspan="8" style="text-align:center;color:#9CA3AF;padding:24px">No orders yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Open Disputes (full width, only if any) -->
        <?php if ($recentDisputes && mysqli_num_rows($recentDisputes) > 0): ?>
        <div class="data-section" id="disputesTable">
            <h3>⚠️ Open Disputes — Require Attention</h3>
            <table>
                <thead>
                    <tr><th>Reference</th><th>Buyer</th><th>Seller</th><th>Reason</th><th>Date</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php while ($d = mysqli_fetch_assoc($recentDisputes)): ?>
                    <tr>
                        <td><strong style="font-size:.78rem"><?php echo htmlspecialchars(substr($d['referenceNumber']??'N/A',0,16)); ?></strong></td>
                        <td style="font-size:.82rem"><?php echo htmlspecialchars($d['buyerName']); ?></td>
                        <td style="font-size:.82rem"><?php echo htmlspecialchars($d['sellerName']??'N/A'); ?></td>
                        <td style="font-size:.8rem"><?php echo htmlspecialchars(mb_substr($d['disputeReason']??'',0,40)); ?></td>
                        <td style="font-size:.78rem"><?php echo formatDate($d['disputeDate']??''); ?></td>
                        <td>
    <a href="manage-disputes.php?view=<?php echo $d['orderId']; ?>" 
       class="btn btn-sm" 
       style="background:#3B82F6;color:#fff;font-size:.72rem;padding:4px 10px;margin-right:4px">
        👁 View
    </a>
    <form method="POST" style="display:inline">
        <input type="hidden" name="resolve_order_id" value="<?php echo $d['orderId']; ?>">
        <button name="resolve_dispute" class="btn btn-sm" style="background:#16C172;color:#fff;border-color:#16C172;font-size:.72rem;padding:4px 10px">✓ Resolve</button>
    </form>
</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
		
		<!-- Pending Refund Requests -->
        <?php if ($recentRefunds && mysqli_num_rows($recentRefunds) > 0): ?>
        <div class="data-section" id="refundsTable">
            <h3>💰 Pending Refund Requests — Require Action</h3>
            <table>
                <thead>
                    <tr><th>Reference</th><th>Buyer</th><th>Seller</th><th>Reason</th><th>Date</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php while ($r = mysqli_fetch_assoc($recentRefunds)): ?>
                    <tr>
                        <td><strong style="font-size:.78rem"><?php echo htmlspecialchars(substr($r['referenceNumber']??'N/A',0,16)); ?></strong></td>
                        <td style="font-size:.82rem"><?php echo htmlspecialchars($r['buyerName']); ?></td>
                        <td style="font-size:.82rem"><?php echo htmlspecialchars($r['sellerName']??'N/A'); ?></td>
                        <td style="font-size:.8rem"><?php echo htmlspecialchars(mb_substr($r['refundReason']??'',0,40)); ?></td>
                        <td style="font-size:.78rem"><?php echo formatDate($r['refundRequestedAt']??''); ?></td>
                        <td>
                            <a href="manage-refunds.php?view=<?php echo $r['orderId']; ?>"
                               class="btn btn-sm"
                               style="background:#3B82F6;color:#fff;font-size:.72rem;padding:4px 10px">
                                👁 View & Decide
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Recent Contact Messages -->
        <?php if ($recentContactMessages && mysqli_num_rows($recentContactMessages) > 0): ?>
        <div class="data-section">
            <h3>📩 Recent Contact Messages</h3>
            <table>
                <thead>
                    <tr><th>Name</th><th>Phone</th><th>Subject</th><th>Message</th><th>Date</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php while ($m = mysqli_fetch_assoc($recentContactMessages)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($m['name']); ?></td>
                        <td><?php echo htmlspecialchars($m['phone']); ?></td>
                        <td><?php echo htmlspecialchars($m['subject']); ?></td>
                        <td style="font-size:.8rem"><?php echo htmlspecialchars(mb_substr($m['message'],0,60)); ?>...</td>
                        <td style="font-size:.78rem"><?php echo formatDate($m['submittedAt']); ?></td>
                        <td>
                            <a href="manage-messages.php?view=<?php echo $m['messageId']; ?>"
                               class="btn btn-sm"
                               style="background:#3B82F6;color:#fff;font-size:.72rem;padding:4px 10px">
                                👁 View & Reply
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

    </main>
</div>

</body>
</html>