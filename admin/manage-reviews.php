<?php
require_once '../includes/config.php';

if (!isAdminLoggedIn()) redirect('../admin/login.php');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_review'])) {
    $reviewId = (int)$_POST['reviewId'];
    $conn->query("DELETE FROM reviews WHERE reviewId=$reviewId");
    $message = 'Review deleted.';
}

$reviews = mysqli_query($conn, "
    SELECT r.*, u.name AS reviewerName, s.name AS sellerName, p.title AS productTitle
    FROM reviews r
    JOIN users u ON r.reviewerId = u.userId
    JOIN users s ON r.sellerId = s.userId
    LEFT JOIN products p ON r.productId = p.productId
    ORDER BY r.datePosted DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reviews - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-brand"><h2>🏪 Kasi Connect</h2><p>Admin Panel</p></div>
        <nav class="sidebar-nav">
            <a href="index.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="manage-users.php"><span class="nav-icon">👥</span> Manage Users</a>
            <a href="manage-vendors.php"><span class="nav-icon">🏪</span> Manage Vendors</a>
            <a href="manage-products.php"><span class="nav-icon">📦</span> Manage Products</a>
            <a href="manage-reviews.php" class="active"><span class="nav-icon">⭐</span> Manage Reviews</a>
            <a href="../index.php" target="_blank"><span class="nav-icon">🌐</span> View Site</a>
            <a href="logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="admin-content">
        <div class="admin-page-header"><h1>Manage Reviews</h1></div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>

        <div class="data-table-wrap">
            <table>
                <thead><tr><th>#</th><th>Reviewer</th><th>Seller</th><th>Product</th><th>Rating</th><th>Comment</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                    <?php while ($r = mysqli_fetch_assoc($reviews)): ?>
                    <tr>
                        <td><?php echo $r['reviewId']; ?></td>
                        <td><?php echo htmlspecialchars($r['reviewerName']); ?></td>
                        <td><?php echo htmlspecialchars($r['sellerName']); ?></td>
                        <td style="font-size:.8rem"><?php echo htmlspecialchars(mb_substr($r['productTitle'] ?? 'N/A', 0, 25)); ?></td>
                        <td><span style="color:#f59e0b"><?php echo str_repeat('⭐', $r['rating']); ?></span> <?php echo $r['rating']; ?>/5</td>
                        <td style="max-width:200px;font-size:.82rem"><?php echo htmlspecialchars(mb_substr($r['comment'], 0, 80)); ?>...</td>
                        <td><?php echo formatDate($r['datePosted']); ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Delete this review?')" style="display:inline">
                                <input type="hidden" name="reviewId" value="<?php echo $r['reviewId']; ?>">
                                <button name="delete_review" class="btn btn-danger btn-xs">Delete</button>
                            </form>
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