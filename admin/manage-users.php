<?php
require_once '../includes/config.php';

if (!isAdminLoggedIn()) redirect('../admin/login.php');

$adminRole = $_SESSION['adminRole'] ?? 'support';
$message   = '';
$msgType   = 'success';

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action   = $_POST['action'];
    $targetId = (int)$_POST['userId'];

    switch ($action) {

    case 'verify':
        $conn->query("UPDATE users SET verificationStatus='verified' WHERE userId=$targetId");
        $message = 'User verified successfully.';
        break;

    case 'suspend':
        if ($adminRole === 'support') {
            $message = 'You do not have permission to suspend users.';
            $msgType = 'error';
            break;
        }
        $conn->query("UPDATE users SET verificationStatus='suspended' WHERE userId=$targetId");
        $conn->query("UPDATE products SET status='inactive' WHERE userId=$targetId");
        $message = 'User suspended and their listings have been hidden from buyers.';
        break;

    case 'activate':
        if ($adminRole === 'support') {
            $message = 'You do not have permission to reactivate users.';
            $msgType = 'error';
            break;
        }
        $conn->query("UPDATE users SET verificationStatus='verified' WHERE userId=$targetId");
        $conn->query("UPDATE products SET status='active' WHERE userId=$targetId");

        $reactivateMsg = "✅ Good news — your account has been reactivated by admin. Any previous concerns have been resolved, and you now have full access to buy and sell on Kasi Connect again.";
        $conn->query("INSERT INTO messages (senderId, receiverId, content, timestamp)
            VALUES (" . SYSTEM_USER_ID . ", $targetId, '$reactivateMsg', NOW())");

        $message = 'User reactivated and notified. Their listings are now visible again.';
        break;

    case 'update_details':
        $newName  = clean($conn, $_POST['edit_name']  ?? '');
        $newPhone = clean($conn, $_POST['edit_phone'] ?? '');
        $newCity  = clean($conn, $_POST['edit_city']  ?? '');
        if (!empty($newName) && !empty($newPhone)) {
            $conn->query("UPDATE users SET name='$newName', phone='$newPhone', city='$newCity' WHERE userId=$targetId");
            $message = 'User details updated successfully.';
        } else {
            $message = 'Name and Phone are required.';
            $msgType = 'error';
        }
        break;

    case 'delete':
        if ($adminRole !== 'superadmin') {
            $message = 'Only superadmins can delete accounts.';
            $msgType = 'error';
            break;
        }
        $conn->query("DELETE FROM messages WHERE senderId=$targetId OR receiverId=$targetId");
        $conn->query("DELETE FROM reviews WHERE reviewerId=$targetId OR sellerId=$targetId");
        $conn->query("DELETE FROM wishlist WHERE userId=$targetId");
        $conn->query("DELETE FROM cart WHERE userId=$targetId");
        $conn->query("DELETE oi FROM order_items oi INNER JOIN orders o ON oi.orderId=o.orderId WHERE o.buyerId=$targetId OR o.sellerId=$targetId");
        $conn->query("DELETE FROM orders WHERE buyerId=$targetId OR sellerId=$targetId");
        $conn->query("UPDATE products SET status='inactive' WHERE userId=$targetId");
        $stmt2 = $conn->prepare("DELETE FROM users WHERE userId=?");
        $stmt2->bind_param("i", $targetId);
        if ($stmt2->execute()) {
            $message = 'User permanently deleted.';
        } else {
            $message = 'Could not delete. Try suspending instead.';
            $msgType = 'error';
        }
        break;
}
}

// Filters from URL
$filterStatus = clean($conn, $_GET['filter']  ?? 'all');
$filterRole   = clean($conn, $_GET['role']    ?? 'all');
$searchQuery  = clean($conn, $_GET['search']  ?? '');
$page         = max(1, (int)($_GET['page']    ?? 1));
$perPage      = 15;
$offset       = ($page - 1) * $perPage;

// Build WHERE clause
$conditions = ['1=1'];
if ($filterStatus !== 'all') $conditions[] = "verificationStatus = '$filterStatus'";
if ($filterRole   !== 'all') $conditions[] = "role = '$filterRole'";
if ($searchQuery)             $conditions[] = "(name LIKE '%$searchQuery%' OR phone LIKE '%$searchQuery%')";
$whereStr = 'WHERE ' . implode(' AND ', $conditions);

// Count total for pagination
$total      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM users $whereStr"))['n'];
$totalPages = ceil($total / $perPage);

// Fetch users
$users = mysqli_query($conn, "
    SELECT userId, name, phone, email, city, area, role, shop_name,
           verificationStatus, rating, totalReviews, language, dateRegistered
    FROM users
    $whereStr
    ORDER BY dateRegistered DESC
    LIMIT $perPage OFFSET $offset
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="admin-layout">

    <!-- SIDEBAR -->
    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <h2>🏪 Kasi Connect</h2>
            <p>Admin Panel</p>
        </div>
        <nav class="sidebar-nav">
            <span class="sidebar-section-title">Main</span>
            <a href="index.php"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="manage-users.php" class="active"><span class="nav-icon">👥</span> Manage Users</a>
            <a href="manage-vendors.php"><span class="nav-icon">🏪</span> Manage Vendors</a>
            <a href="manage-products.php"><span class="nav-icon">📦</span> Manage Products</a>
            <a href="manage-reviews.php"><span class="nav-icon">⭐</span> Manage Reviews</a>
            <span class="sidebar-section-title">System</span>
            <a href="../index.php" target="_blank"><span class="nav-icon">🌐</span> View Site</a>
            <a href="logout.php"><span class="nav-icon">🚪</span> Logout</a>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="admin-content">

        <!-- Page Header -->
        <div class="admin-page-header">
            <div>
                <h1>Manage Users</h1>
                <p style="color:var(--muted);font-size:.875rem">
                    <?php echo number_format($total); ?> users found
                </p>
            </div>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $msgType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Filters -->
        <form method="GET" action="manage-users.php"
              style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;align-items:center">

            <!-- Status filter tabs -->
            <div style="display:flex;gap:6px">
                <?php
                $filterTabs = ['all'=>'All', 'pending'=>'Pending', 'verified'=>'Verified', 'suspended'=>'Suspended'];
                foreach ($filterTabs as $val => $label):
                ?>
                <a href="manage-users.php?filter=<?php echo $val; ?>&role=<?php echo $filterRole; ?>&search=<?php echo urlencode($searchQuery); ?>"
                   class="btn btn-sm <?php echo $filterStatus === $val ? 'btn-primary' : 'btn-ghost'; ?>">
                    <?php echo $label; ?>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- Role filter -->
            <select name="role" class="form-control"
                    style="width:140px"
                    onchange="this.form.submit()">
                <option value="all" <?php echo $filterRole === 'all' ? 'selected' : ''; ?>>All Roles</option>
                <option value="buyer"  <?php echo $filterRole === 'buyer'  ? 'selected' : ''; ?>>Buyers</option>
                <option value="vendor" <?php echo $filterRole === 'vendor' ? 'selected' : ''; ?>>Vendors</option>
            </select>
            <input type="hidden" name="filter" value="<?php echo $filterStatus; ?>">

            <!-- Search box -->
            <input type="text" name="search" class="form-control"
                   placeholder="Search name or phone..."
                   value="<?php echo htmlspecialchars($searchQuery); ?>"
                   style="flex:1;min-width:200px">

            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <a href="manage-users.php" class="btn btn-ghost btn-sm">Clear</a>
        </form>

        <!-- Users Table -->
        <div class="data-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>City</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (mysqli_num_rows($users) > 0):
                        while ($user = mysqli_fetch_assoc($users)):
                    ?>
                    <tr>
                        <td style="color:var(--muted);font-size:.82rem">
                            <?php echo $user['userId']; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                            <?php if ($user['shop_name']): ?>
                                <br><small style="color:var(--primary)">🏪 <?php echo htmlspecialchars($user['shop_name']); ?></small>
                            <?php endif; ?>
                            <?php if ($user['email']): ?>
                                <br><small style="color:var(--muted)"><?php echo htmlspecialchars($user['email']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($user['phone']); ?></td>
                        <td>
                            <span class="badge <?php echo $user['role'] === 'vendor' ? 'badge-active' : 'badge-pending'; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo getCityName($user['city']); ?></td>
                        <td>
                            <?php if ($user['totalReviews'] > 0): ?>
                                ⭐ <?php echo number_format($user['rating'], 1); ?>
                                <small style="color:var(--muted)">(<?php echo $user['totalReviews']; ?>)</small>
                            <?php else: ?>
                                <span style="color:var(--muted);font-size:.8rem">No reviews</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $user['verificationStatus']; ?>">
                                <?php echo ucfirst($user['verificationStatus']); ?>
                            </span>
                        </td>
                        <td style="font-size:.8rem">
                            <?php echo formatDate($user['dateRegistered']); ?>
                        </td>
                        <td>
    <div style="display:flex;gap:4px;flex-wrap:wrap">

        <!-- VERIFY button -->
        <?php if ($user['verificationStatus'] !== 'verified'): ?>
        <form method="POST" style="display:inline">
            <input type="hidden" name="userId" value="<?php echo $user['userId']; ?>">
            <input type="hidden" name="action" value="verify">
            <button type="submit" class="btn btn-success btn-xs">✓ Verify</button>
        </form>
        <?php endif; ?>

        <!-- SUSPEND button -->
        <?php if ($adminRole !== 'support' && $user['verificationStatus'] !== 'suspended'): ?>
        <form method="POST" style="display:inline" onsubmit="return confirm('Suspend this user?')">
            <input type="hidden" name="userId" value="<?php echo $user['userId']; ?>">
            <input type="hidden" name="action" value="suspend">
            <button type="submit" class="btn btn-danger btn-xs">⊘ Suspend</button>
        </form>
        <?php endif; ?>

        <!-- REACTIVATE button -->
        <?php if ($adminRole !== 'support' && $user['verificationStatus'] === 'suspended'): ?>
        <form method="POST" style="display:inline">
            <input type="hidden" name="userId" value="<?php echo $user['userId']; ?>">
            <input type="hidden" name="action" value="activate">
            <button type="submit" class="btn btn-secondary btn-xs">↺ Reactivate</button>
        </form>
        <?php endif; ?>

        <!-- DELETE button (superadmin only) -->
        <?php if ($adminRole === 'superadmin'): ?>
        <form method="POST" style="display:inline" onsubmit="return confirm('PERMANENTLY delete this user? This cannot be undone!')">
            <input type="hidden" name="userId" value="<?php echo $user['userId']; ?>">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="btn btn-danger btn-xs">🗑 Delete</button>
        </form>
        <?php endif; ?>

        <!-- EDIT button -->
        <button class="btn btn-ghost btn-xs" onclick="toggleEditForm(<?php echo $user['userId']; ?>)">✏️ Edit</button>
    </div>

    <!-- Inline edit form (hidden by default) -->
    <div id="editForm_<?php echo $user['userId']; ?>" style="display:none; margin-top:10px; padding:12px; background:var(--light); border-radius:8px;">
        <form method="POST">
            <input type="hidden" name="userId" value="<?php echo $user['userId']; ?>">
            <input type="hidden" name="action" value="update_details">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <input type="text" name="edit_name" class="form-control" placeholder="Name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                <input type="text" name="edit_phone" class="form-control" placeholder="Phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                <select name="edit_city" class="form-control">
                    <?php foreach (CITIES as $key => $city): ?>
                    <option value="<?php echo $key; ?>" <?php echo ($user['city']??'')===$key?'selected':''; ?>><?php echo $city['name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" style="margin-top:8px;">Save Changes</button>
            <button type="button" class="btn btn-ghost btn-sm" onclick="toggleEditForm(<?php echo $user['userId']; ?>)">Cancel</button>
        </form>
    </div>
</td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="9" style="text-align:center;padding:40px;color:var(--muted)">
                            No users found matching your filters.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"
               class="page-btn <?php echo $i === $page ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

    </main>
</div>

<script>
function toggleEditForm(id) {
    var form = document.getElementById('editForm_' + id);
    if (form) {
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
    }
}
</script>
<script src="../js/main.js"></script>
</body>
</html>