<?php
require_once '../includes/config.php';

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit();
}

$adminRole = $_SESSION['adminRole'] ?? 'support';
$adminName = $_SESSION['adminName'] ?? 'Admin';

// Filters
$filterStatus = clean($conn, $_GET['status'] ?? 'all');
$searchQuery  = clean($conn, $_GET['search'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 20;
$offset       = ($page - 1) * $perPage;

$conditions = ['1=1'];
if ($filterStatus !== 'all') $conditions[] = "o.orderStatus = '$filterStatus'";
if ($searchQuery)            $conditions[] = "(o.referenceNumber LIKE '%$searchQuery%' OR b.name LIKE '%$searchQuery%' OR s.name LIKE '%$searchQuery%')";
$whereStr = 'WHERE ' . implode(' AND ', $conditions);

$total = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as n FROM orders o
    JOIN users b ON o.buyerId=b.userId
    LEFT JOIN users s ON o.sellerId=s.userId
    $whereStr
"))['n'];
$totalPages = ceil($total / $perPage);

$orders = mysqli_query($conn, "
    SELECT o.orderId, o.referenceNumber, o.totalAmount, o.subtotalAmount, o.vatAmount,
           o.orderStatus, o.paymentMethod, o.orderDate, o.disputeStatus, o.refundStatus,
           b.name AS buyerName, b.phone AS buyerPhone,
           s.name AS sellerName, s.phone AS sellerPhone
    FROM orders o
    JOIN users b ON o.buyerId=b.userId
    LEFT JOIN users s ON o.sellerId=s.userId
    $whereStr
    ORDER BY o.orderDate DESC
    LIMIT $perPage OFFSET $offset
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>All Orders — Kasi Connect Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { margin:0; font-family:Calibri,sans-serif; background:#F1F5F9; }
        .admin-wrap { display:flex; min-height:100vh; }
        .admin-sidebar {
            width:240px; background:#1A1A2E; color:#fff;
            display:flex; flex-direction:column;
            position:fixed; top:0; left:0; bottom:0; z-index:100;
            overflow-y:auto;
        }
        .admin-logo { padding:24px 20px 20px; border-bottom:1px solid rgba(255,255,255,.1); }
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
        .admin-main { margin-left:240px; flex:1; padding:28px; }
        .admin-topbar {
            display:flex; justify-content:space-between; align-items:center;
            margin-bottom:28px; background:#fff;
            border-radius:12px; padding:16px 22px;
            box-shadow:0 1px 4px rgba(0,0,0,.06);
        }
        .admin-topbar h1 { font-size:1.3rem; margin:0; color:#1A1A2E; }
        .data-section { background:#fff; border-radius:12px; padding:20px; margin-bottom:20px; box-shadow:0 1px 4px rgba(0,0,0,.06); }
        table { width:100%; border-collapse:collapse; font-size:.82rem; }
        th  { background:#F8FAFC; padding:10px 12px; text-align:left; font-weight:600; color:#374151; border-bottom:2px solid #E5E7EB; }
        td  { padding:10px 12px; border-bottom:1px solid #F1F5F9; color:#374151; }
        tr:hover td { background:#F9FAFB; }
        .badge-pill { display:inline-block; padding:2px 10px; border-radius:50px; font-size:.72rem; font-weight:700; }
        .filter-bar { display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap; align-items:center; }
        .filter-tab {
            padding:6px 14px; border-radius:50px; font-size:.8rem; font-weight:600;
            text-decoration:none; border:1px solid #E5E7EB; color:#374151;
        }
        .filter-tab.active { background:#FF6B35; color:#fff; border-color:#FF6B35; }
        .pagination { display:flex; gap:6px; margin-top:16px; justify-content:center; }
        .page-link {
            padding:6px 12px; border:1px solid #E5E7EB; border-radius:6px;
            text-decoration:none; color:#374151; font-size:.82rem;
        }
        .page-link.active { background:#FF6B35; color:#fff; border-color:#FF6B35; }
    </style>
</head>
<body>

<div class="admin-wrap">
    <aside class="admin-sidebar">
        <div class="admin-logo">
            <h2>🏪 Kasi Connect</h2>
            <p>Admin Dashboard</p>
        </div>
        <nav class="admin-nav">
            <span class="nav-section">Main</span>
            <a href="index.php">📊 Dashboard</a>
            <a href="view_site.php">🌍 View Site</a>
            <hr>
            <span class="nav-section">Management</span>
            <a href="manage-users.php">👥 Manage Users</a>
            <a href="manage-vendors.php">🏪 Manage Vendors</a>
            <a href="manage-products.php">📦 Manage Products</a>
            <a href="manage-orders.php" class="active">🛒 All Orders</a>
            <a href="manage-disputes.php">⚠️ Disputes</a>
            <a href="manage-refunds.php">💰 Refunds</a>
            <a href="manage-messages.php">📩 Contact Messages</a>
            <a href="manage-reviews.php">⭐ Manage Reviews</a>
            <hr>
            <span class="nav-section">Account</span>
            <a href="logout.php" style="color:#EF4444">🚪 Logout</a>
        </nav>
    </aside>

    <main class="admin-main">
        <div class="admin-topbar">
            <h1>All Orders</h1>
            <span style="font-size:.82rem;color:#6B7280"><?php echo number_format($total); ?> total orders</span>
        </div>

        <div class="data-section">
            <!-- Status filter tabs -->
            <div class="filter-bar">
                <?php
                $tabs = ['all'=>'All', 'pending'=>'Pending', 'confirmed'=>'Confirmed', 'processing'=>'Processing', 'shipped'=>'Shipped', 'delivered'=>'Delivered', 'cancelled'=>'Cancelled'];
                foreach ($tabs as $val => $label):
                ?>
                <a href="manage-orders.php?status=<?php echo $val; ?>" class="filter-tab <?php echo $filterStatus===$val?'active':''; ?>">
                    <?php echo $label; ?>
                </a>
                <?php endforeach; ?>

                <form method="GET" style="margin-left:auto;display:flex;gap:6px">
                    <input type="hidden" name="status" value="<?php echo $filterStatus; ?>">
                    <input type="text" name="search" placeholder="Search reference, buyer, seller..."
                           value="<?php echo htmlspecialchars($searchQuery); ?>"
                           style="padding:6px 12px;border:1px solid #E5E7EB;border-radius:6px;font-size:.82rem;width:240px">
                    <button type="submit" style="padding:6px 14px;background:#1A1A2E;color:#fff;border:none;border-radius:6px;font-size:.8rem;cursor:pointer">Search</button>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Reference</th><th>Buyer</th><th>Seller</th><th>Subtotal</th>
                        <th>VAT</th><th>Total</th><th>Payment</th><th>Status</th>
                        <th>Dispute</th><th>Refund</th><th>Date</th>
                    </tr>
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
                    if ($orders && mysqli_num_rows($orders) > 0):
                        while ($o = mysqli_fetch_assoc($orders)):
                            $sc = $statusColMap[$o['orderStatus']] ?? ['bg'=>'#F3F4F6','color'=>'#374151'];
                    ?>
                    <tr>
                        <td><strong style="font-size:.78rem"><?php echo htmlspecialchars(substr($o['referenceNumber']??'N/A',0,16)); ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($o['buyerName']); ?><br>
                            <small style="color:#9CA3AF"><?php echo htmlspecialchars($o['buyerPhone']??''); ?></small>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($o['sellerName']??'N/A'); ?><br>
                            <small style="color:#9CA3AF"><?php echo htmlspecialchars($o['sellerPhone']??''); ?></small>
                        </td>
                        <td><?php echo formatPrice($o['subtotalAmount']??0); ?></td>
                        <td><?php echo formatPrice($o['vatAmount']??0); ?></td>
                        <td><strong><?php echo formatPrice($o['totalAmount']); ?></strong></td>
                        <td><?php echo ucfirst(str_replace('_',' ',$o['paymentMethod']??'cash')); ?></td>
                        <td>
                            <span class="badge-pill" style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>">
                                <?php echo ucfirst($o['orderStatus']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (($o['disputeStatus']??'none')==='open'): ?>
                            <span style="color:#EF4444;font-weight:700">⚠️ Open</span>
                            <?php elseif (($o['disputeStatus']??'none')==='resolved'): ?>
                            <span style="color:#16C172">✓</span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <?php if (($o['refundStatus']??'none')!=='none'): ?>
                            <span style="color:#3B82F6"><?php echo ucfirst($o['refundStatus']); ?></span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td style="font-size:.78rem"><?php echo formatDate($o['orderDate']); ?></td>
                    </tr>
                    <?php endwhile;
                    else: ?>
                    <tr><td colspan="11" style="text-align:center;padding:30px;color:#9CA3AF">No orders found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i=1;$i<=$totalPages;$i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET,['page'=>$i])); ?>"
                   class="page-link <?php echo $i===$page?'active':''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>