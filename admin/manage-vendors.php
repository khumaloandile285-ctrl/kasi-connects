<?php
require_once '../includes/config.php';

if (!isAdminLoggedIn()) redirect('../admin/login.php');

$message = '';
$adminRole = $_SESSION['adminRole'] ?? 'support';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $vendorId = (int)$_POST['vendorId'];
    $action   = $_POST['action'];

    if ($action === 'verify') {
        $conn->query("UPDATE users SET verificationStatus='verified' WHERE userId=$vendorId AND role='vendor'");
        $message = 'Vendor verified successfully.';
    } elseif ($action === 'suspend' && $adminRole !== 'support') {
        $conn->query("UPDATE users SET verificationStatus='suspended' WHERE userId=$vendorId");
        $message = 'Vendor suspended.';
    }
}

$vendors = mysqli_query($conn, "
    SELECT u.*, COUNT(p.productId) AS productCount, COALESCE(SUM(o.totalAmount),0) AS revenue
    FROM users u
    LEFT JOIN products p ON u.userId = p.userId AND p.status = 'active'
    LEFT JOIN orders o ON u.userId = o.sellerId AND o.paymentStatus = 'paid'
    WHERE u.role = 'vendor'
    GROUP BY u.userId
    ORDER BY u.dateRegistered DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Vendors - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-brand"><h2>🏪 Kasi Connect</h2><p>Admin Panel</p></div>
        <nav class="sidebar-nav">
            <a href="index.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="manage-users.php"><span class="nav-icon">👥</span> Manage Users</a>
            <a href="manage-vendors.php" class="active"><span class="nav-icon">🏪</span> Manage Vendors</a>
            <a href="manage-products.php"><span class="nav-icon">📦</span> Manage Products</a>
            <a href="manage-reviews.php"><span class="nav-icon">⭐</span> Manage Reviews</a>
            <a href="../index.php" target="_blank"><span class="nav-icon">🌐</span> View Site</a>
            <a href="logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="admin-content">
        <div class="admin-page-header"><h1>Manage Vendors</h1></div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>

        <div class="data-table-wrap">
            <table>
                <thead>
    <tr><th>#</th><th>Vendor Name</th><th>Shop Name</th><th>Profile Photo</th><th>Phone</th><th>City</th><th>Products</th><th>Revenue</th><th>Rating</th><th>Status</th><th>Actions</th></tr>
</thead>
                <tbody>
                    <?php while ($v = mysqli_fetch_assoc($vendors)): ?>
                    <tr>
                        <td><?php echo $v['userId']; ?></td>
                        <td><strong><?php echo htmlspecialchars($v['name']); ?></strong><br><small style="color:var(--muted)"><?php echo formatDate($v['dateRegistered']); ?></small></td>
                        <td><?php echo htmlspecialchars($v['shop_name'] ?: '—'); ?></td>
						<td><?php echo !empty($v['profilePhoto']) ? '✅ Yes' : '❌ No'; ?></td>
                        <td><?php echo htmlspecialchars($v['phone']); ?></td>
                        <td><?php echo getCityName($v['city']); ?></td>
                        <td><?php echo $v['productCount']; ?></td>
                        <td><?php echo formatPrice($v['revenue']); ?></td>
                        <td>⭐ <?php echo number_format($v['rating'], 1); ?></td>
                        <td><span class="badge badge-<?php echo $v['verificationStatus']; ?>"><?php echo ucfirst($v['verificationStatus']); ?></span></td>
                        <td>
                            <div style="display:flex;gap:4px">
                                <?php if ($v['verificationStatus'] !== 'verified'): ?>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="vendorId" value="<?php echo $v['userId']; ?>">
                                    <input type="hidden" name="action" value="verify">
                                    <button class="btn btn-success btn-xs">✓ Verify</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($adminRole !== 'support' && $v['verificationStatus'] !== 'suspended'): ?>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Suspend this vendor?')">
                                    <input type="hidden" name="vendorId" value="<?php echo $v['userId']; ?>">
                                    <input type="hidden" name="action" value="suspend">
                                    <button class="btn btn-danger btn-xs">⊘ Suspend</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<script src="../js/main.js"></script>
</body>
</html>