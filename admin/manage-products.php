<?php
require_once '../includes/config.php';

if (!isAdminLoggedIn()) redirect('../admin/login.php');

$adminRole = $_SESSION['adminRole'] ?? 'support';
$message   = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action    = $_POST['action'];
    $productId = (int)$_POST['productId'];

    if ($action === 'activate') {
        $conn->query("UPDATE products SET status='active' WHERE productId=$productId");
        $message = 'Product activated.';
    } elseif ($action === 'deactivate') {
        $conn->query("UPDATE products SET status='inactive' WHERE productId=$productId");
        $message = 'Product deactivated.';
    } elseif ($action === 'delete' && $adminRole === 'superadmin') {
        $conn->query("DELETE FROM products WHERE productId=$productId");
        $message = 'Product deleted.';
    }
}

$search     = clean($conn, $_GET['search'] ?? '');
$cityFilter = clean($conn, $_GET['city'] ?? '');
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = 15;
$offset     = ($page - 1) * $perPage;

$where = ["1=1"];
if ($search)     $where[] = "(p.title LIKE '%$search%' OR u.name LIKE '%$search%')";
if ($cityFilter) $where[] = "p.city = '$cityFilter'";
$whereStr = 'WHERE ' . implode(' AND ', $where);

$total      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM products p JOIN users u ON p.userId=u.userId $whereStr"))['n'];
$totalPages = ceil($total / $perPage);

$products = mysqli_query($conn, "
    SELECT p.*, c.categoryName, u.name AS sellerName
    FROM products p
    JOIN categories c ON p.categoryId = c.categoryId
    JOIN users u ON p.userId = u.userId
    $whereStr
    ORDER BY p.datePosted DESC
    LIMIT $perPage OFFSET $offset
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Admin</title>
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
            <a href="manage-products.php" class="active"><span class="nav-icon">📦</span> Manage Products</a>
            <a href="manage-reviews.php"><span class="nav-icon">⭐</span> Manage Reviews</a>
            <a href="../index.php" target="_blank"><span class="nav-icon">🌐</span> View Site</a>
            <a href="logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>
    <main class="admin-content">
        <div class="admin-page-header">
            <h1>Manage Products</h1>
            <span style="color:var(--muted);font-size:.875rem"><?php echo number_format($total); ?> total products</span>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>

        <!-- Filter Form -->
        <form method="GET" style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap">
            <input type="text" name="search" class="form-control" placeholder="Search by title or seller..."
                   value="<?php echo htmlspecialchars($search); ?>" style="flex:1;min-width:200px">
            <select name="city" class="form-control" style="width:180px">
                <option value="">All Cities</option>
                <?php foreach (CITIES as $key => $city): ?>
                <option value="<?php echo $key; ?>" <?php echo $cityFilter === $key ? 'selected' : ''; ?>>
                    <?php echo $city['name']; ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <a href="manage-products.php" class="btn btn-ghost btn-sm">Clear</a>
        </form>

        <!-- Products Table -->
        <div class="data-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Product</th><th>Category</th><th>Seller</th>
                        <th>Price</th><th>City</th><th>Stock</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($p = mysqli_fetch_assoc($products)):
                        $imgs = json_decode($p['images'], true) ?? [];
$rawImg = !empty($imgs) ? $imgs[0] : '';

if (!$rawImg) {
    $img = '../assets/images/placeholder.jpg';
} elseif (strpos($rawImg, 'http') === 0) {
    // It's already a full Cloudinary URL — use it exactly as is
    $img = $rawImg;
} else {
    // It's a local path — prepend ../ to navigate up from /admin/
    $img = '../' . ltrim($rawImg, '/');
};                    ?>
                    <tr>
                        <td><?php echo $p['productId']; ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px">
                                <img src="<?php echo htmlspecialchars($img); ?>"
                                     style="width:40px;height:40px;border-radius:6px;object-fit:cover;background:var(--light)"
                                     onerror="this.onerror=null;this.src='../assets/images/placeholder.jpg'">
                                <span style="font-size:.82rem;font-weight:600"><?php echo htmlspecialchars(mb_substr($p['title'],0,35)); ?></span>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($p['categoryName']); ?></td>
                        <td><?php echo htmlspecialchars($p['sellerName']); ?></td>
                        <td><?php echo formatPrice($p['price']); ?></td>
                        <td><?php echo getCityName($p['city']); ?></td>
                        <td><?php echo $p['stock_quantity'] ?? 1; ?></td>
                        <td><span class="badge badge-<?php echo $p['status'] === 'active' ? 'active' : 'suspended'; ?>"><?php echo ucfirst($p['status']); ?></span></td>
                        <td>
                            <div style="display:flex;gap:4px;flex-wrap:wrap">
                                <a href="../product.php?id=<?php echo $p['productId']; ?>" target="_blank" class="btn btn-ghost btn-xs">View</a>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="productId" value="<?php echo $p['productId']; ?>">
                                    <?php if ($p['status'] === 'active'): ?>
                                    <input type="hidden" name="action" value="deactivate">
                                    <button type="submit" class="btn btn-xs btn-danger">Deactivate</button>
                                    <?php else: ?>
                                    <input type="hidden" name="action" value="activate">
                                    <button type="submit" class="btn btn-xs btn-success">Activate</button>
                                    <?php endif; ?>
                                </form>
                                <?php if ($adminRole === 'superadmin'): ?>
                                <form method="POST" onsubmit="return confirm('Permanently delete this product?')" style="display:inline">
                                    <input type="hidden" name="productId" value="<?php echo $p['productId']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page'=>$i])); ?>"
               class="page-btn <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

    </main>
</div>
<script src="../js/main.js"></script>
</body>
</html>