<?php
require_once 'includes/config.php';

if (!isLoggedIn()) redirect('login.php');

$pageTitle = 'My Profile';
$userId    = (int)$_SESSION['userId'];
$success   = '';
$error     = '';

$stmt = $conn->prepare("SELECT * FROM users WHERE userId=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $newName     = clean($conn, $_POST['name']      ?? '');
    $newEmail    = clean($conn, $_POST['email']     ?? '');
    $newArea     = clean($conn, $_POST['area']      ?? '');
    $newShopName = clean($conn, $_POST['shop_name'] ?? '');
	$newAddress  = clean($conn, $_POST['business_address'] ?? '');

    if (empty($newName)) {
        $error = 'Name cannot be empty.';
    } else {
        $photoPath = $user['profilePhoto'] ?? null;

        // Handle profile photo upload
        if (!empty($_FILES['profile_photo']['name']) && $_FILES['profile_photo']['error'] === 0) {
            $allowed   = ['image/jpeg','image/jpg','image/png','image/webp'];
            $mime      = mime_content_type($_FILES['profile_photo']['tmp_name']);
            $uploadDir = __DIR__ . '/uploads/profiles/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if (!in_array($mime, $allowed)) {
                $error = 'Profile photo must be JPG, PNG or WEBP.';
            } else {
                $ext      = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
                $filename = 'profile_' . $userId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadDir . $filename)) {
                    $photoPath = 'uploads/profiles/' . $filename;
                } else {
                    $error = 'Could not save photo. Check that uploads/profiles/ folder exists and is writable.';
                }
            }
        }

        if (empty($error)) {
            if ($photoPath && $photoPath !== ($user['profilePhoto'] ?? null)) {
    $us = $conn->prepare("UPDATE users SET name=?, email=?, area=?, shop_name=?, business_address=?, profilePhoto=? WHERE userId=?");
    $us->bind_param("ssssssi", $newName, $newEmail, $newArea, $newShopName, $newAddress, $photoPath, $userId);
} else {
    $us = $conn->prepare("UPDATE users SET name=?, email=?, area=?, shop_name=?, business_address=? WHERE userId=?");
    $us->bind_param("sssssi", $newName, $newEmail, $newArea, $newShopName, $newAddress, $userId);
}

            if ($us->execute()) {
                $_SESSION['userName'] = $newName;
                $success = 'Profile updated successfully!';
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
            } else {
                $error = 'Failed to update. Please try again.';
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass     = $_POST['new_password']     ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (!password_verify($currentPass, $user['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($newPass) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'New passwords do not match.';
    } else {
        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $ps = $conn->prepare("UPDATE users SET password=? WHERE userId=?");
        $ps->bind_param("si", $hashed, $userId);
        $success = $ps->execute() ? 'Password changed successfully!' : 'Failed to update password.';
    }
}

// Handle switch back to buyer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['switch_to_buyer'])) {
    $conn->query("UPDATE users SET role='buyer' WHERE userId=$userId");
    $conn->query("UPDATE products SET status='inactive' WHERE userId=$userId");
    $_SESSION['userRole'] = 'buyer';
    $success = 'You are now a buyer account. Your previous listings have been deactivated.';
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}

// Recent orders
$ordersResult = mysqli_query($conn, "
    SELECT orderId, totalAmount, orderStatus, paymentMethod, orderDate, referenceNumber
    FROM orders WHERE buyerId=$userId ORDER BY orderDate DESC LIMIT 5
");

$profilePhoto = $user['profilePhoto'] ?? null;
$cities       = CITIES;
$userCity     = $user['city'] ?? 'johannesburg';

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>👤 My Profile</h1>
    </div>
</div>

<div class="container" style="padding:32px 20px">
    <div class="profile-layout">

        <!-- Sidebar -->
        <aside class="profile-sidebar">
            <div class="profile-avatar" style="text-align:center;padding:20px 0 10px">

                <?php if ($profilePhoto && file_exists(__DIR__ . '/' . $profilePhoto)): ?>
                <div style="margin-bottom:12px">
                    <img src="<?php echo htmlspecialchars($profilePhoto); ?>?v=<?php echo time(); ?>"
                         style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);display:block;margin:0 auto"
                         onerror="this.style.display='none';document.getElementById('fallbackAvatar').style.display='flex'">
                    <div id="fallbackAvatar"
                         style="display:none;width:90px;height:90px;border-radius:50%;background:var(--primary);color:#fff;font-size:2rem;font-weight:700;align-items:center;justify-content:center;margin:0 auto;border:3px solid var(--primary)">
                        <?php echo mb_strtoupper(mb_substr($user['name'],0,1)); ?>
                    </div>
                </div>
                <?php else: ?>
                <div style="width:90px;height:90px;border-radius:50%;background:var(--primary);color:#fff;font-size:2rem;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;border:3px solid var(--primary)">
                    <?php echo mb_strtoupper(mb_substr($user['name'],0,1)); ?>
                </div>
                <?php endif; ?>

                <strong style="display:block;font-size:1rem"><?php echo htmlspecialchars($user['name']); ?></strong>
                <p style="font-size:.8rem;color:var(--muted);margin-top:4px"><?php echo htmlspecialchars($user['phone']); ?></p>

                <div style="margin-top:8px;display:flex;flex-direction:column;align-items:center;gap:4px">
                    <span style="padding:3px 12px;border-radius:50px;font-size:.75rem;font-weight:600;background:<?php echo ($user['verificationStatus']??'pending')==='verified'?'#D1FAE5':'#FEF3C7'; ?>;color:<?php echo ($user['verificationStatus']??'pending')==='verified'?'#065F46':'#92400E'; ?>">
                        <?php echo ucfirst($user['verificationStatus']??'pending'); ?>
                    </span>
                    <?php if (($user['role']??'buyer')==='vendor'): ?>
                    <span style="padding:3px 12px;border-radius:50px;font-size:.75rem;font-weight:600;background:#EFF6FF;color:#1E40AF">
                        🏪 Vendor
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <nav class="profile-nav">
                <a href="profile.php" class="active">👤 My Profile</a>
                <a href="orders.php">📦 My Orders</a>
                <a href="wishlist.php">❤️ Wishlist</a>
                <a href="messages.php">💬 Messages</a>
                <?php if (isVendor()): ?>
                <a href="dashboard.php">🏪 Vendor Dashboard</a>
                <a href="sell.php">+ Add Product</a>
                <?php else: ?>
                <a href="register.php?upgrade=vendor">🏪 Become a Vendor</a>
                <?php endif; ?>
                <hr style="border:none;border-top:1px solid var(--border);margin:10px 0">
                <a href="logout.php" style="color:var(--danger)">🚪 Logout</a>
            </nav>
        </aside>

        <!-- Main content -->
        <div class="profile-main">

            <?php if ($success): ?><div class="alert alert-success" style="margin-bottom:20px"><?php echo $success; ?></div><?php endif; ?>
            <?php if ($error):   ?><div class="alert alert-error"   style="margin-bottom:20px"><?php echo $error; ?></div><?php endif; ?>

            <!-- Edit Profile form -->
            <h3 style="margin-bottom:20px">Edit Profile</h3>
            <form method="POST" enctype="multipart/form-data">

                <?php if (isVendor()): ?>
                <!-- Shop Name — vendors only -->
                <div class="form-group">
                    <label style="font-weight:600">Shop / Business Name *</label>
                    <p style="font-size:.82rem;color:var(--muted);margin-bottom:10px">
                        This is the name buyers will see on your listings and profile.
                    </p>
                    <input type="text" name="shop_name" class="form-control"
                           value="<?php echo htmlspecialchars($user['shop_name'] ?? ''); ?>"
                           placeholder="e.g. Thabo's Electronics">
                </div>
				
				<div class="form-group">
    <label style="font-weight:600">Business / Pickup Address <span style="color:var(--muted);font-weight:400">(Optional but recommended)</span></label>
    <p style="font-size:.82rem;color:var(--muted);margin-bottom:10px">
        Shown to buyers for collection orders, adding transparency and trust.
    </p>
    <input type="text" name="business_address" class="form-control"
           value="<?php echo htmlspecialchars($user['business_address'] ?? ''); ?>"
           placeholder="e.g. 14 Vilakazi Street, Soweto">
</div>

                <!-- Profile photo upload — vendors only -->
                <div class="form-group">
                    <label style="font-weight:600">Profile Photo *</label>
                    <p style="font-size:.82rem;color:var(--muted);margin-bottom:10px">
                        Your photo appears to buyers when they arrange collection or delivery.
                        Required before you can list products.
                    </p>

                    <?php if ($profilePhoto && file_exists(__DIR__ . '/' . $profilePhoto)): ?>
                    <div style="display:flex;align-items:center;gap:14px;margin-bottom:12px;padding:12px;background:var(--light);border-radius:var(--radius)">
                        <img src="<?php echo htmlspecialchars($profilePhoto); ?>?v=<?php echo time(); ?>"
                             style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid var(--primary);flex-shrink:0"
                             onerror="this.style.display='none'">
                        <div>
                            <p style="font-weight:600;font-size:.875rem;margin-bottom:2px">Current profile photo</p>
                            <p style="font-size:.75rem;color:var(--muted)">Upload a new image below to replace it.</p>
                        </div>
                    </div>
                    <?php else: ?>
                    <div style="background:#FFF7ED;border:2px dashed var(--primary);border-radius:var(--radius);padding:16px;text-align:center;margin-bottom:12px">
                        <p style="color:var(--primary);font-size:.875rem;margin-bottom:4px">📷 No profile photo yet</p>
                        <p style="color:var(--muted);font-size:.78rem">Upload a clear photo of yourself — buyers will see this when collecting orders</p>
                    </div>
                    <?php endif; ?>

                    <input type="file" name="profile_photo" class="form-control" accept="image/jpeg,image/png,image/webp"
                           id="profilePhotoInput">
                    <span class="form-help">JPG, PNG or WEBP. Max 2MB. Square photos work best.</span>

                    <div id="photoPreview" style="display:none;margin-top:12px">
                        <p style="font-size:.78rem;color:var(--muted);margin-bottom:6px">Preview of new photo:</p>
                        <img id="photoPreviewImg"
                             style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--primary)">
                    </div>
                </div>
                <?php endif; ?>

                <!-- Full name -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?php echo htmlspecialchars($user['name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" class="form-control"
                               value="<?php echo htmlspecialchars($user['phone']); ?>"
                               disabled
                               style="background:var(--light);cursor:not-allowed;opacity:.7">
                        <span class="form-help">Phone cannot be changed. Contact support if needed.</span>
                    </div>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label>Email Address <span style="font-weight:400;color:var(--muted)">(Optional)</span></label>
                    <input type="email" name="email" class="form-control"
                           value="<?php echo htmlspecialchars($user['email']??''); ?>"
                           placeholder="your@email.com">
                </div>

                <!-- City (read-only) and Area -->
                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <div style="padding:10px 14px;background:var(--light);border-radius:var(--radius);border:2px solid var(--border);font-size:.9rem">
                            <?php echo ($cities[$userCity]['emoji']??'').' '.($cities[$userCity]['name']??ucfirst($userCity)); ?>
                            <span style="font-size:.72rem;color:var(--muted);display:block;margin-top:2px">
                                City is set at registration and cannot be changed here.
                            </span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Area / Township <span style="font-weight:400;color:var(--muted)">(Optional)</span></label>
                        <input type="text" name="area" class="form-control"
                               value="<?php echo htmlspecialchars($user['area']??''); ?>"
                               placeholder="e.g. Soweto, Umlazi">
                    </div>
                </div>

                <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
            </form>

            <?php if (isVendor()): ?>
            <hr style="border:none;border-top:1px solid var(--border);margin:32px 0">
            <div style="padding:18px;background:#FEF3C7;border-radius:var(--radius);border:1px solid #FDE68A">
                <h4 style="color:#92400E;margin-bottom:8px">Switch Back to Buyer Account</h4>
                <p style="font-size:.85rem;color:#78350F;margin-bottom:12px">
                    This will deactivate all your current product listings and remove your vendor dashboard access.
                    You can become a vendor again at any time from your profile.
                </p>
                <form method="POST" onsubmit="return confirm('Are you sure? This will deactivate all your current listings.')">
                    <button type="submit" name="switch_to_buyer" class="btn btn-sm" style="background:#F59E0B;color:#fff;border:none">
                        Switch to Buyer Account
                    </button>
                </form>
            </div>
            <?php endif; ?>

            <hr style="border:none;border-top:1px solid var(--border);margin:32px 0">

            <!-- Change Password -->
            <h3 style="margin-bottom:20px">Change Password</h3>
            <form method="POST" style="max-width:420px">
                <div class="form-group">
                    <label>Current Password *</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" name="new_password" class="form-control" required>
                    <span class="form-help">Minimum 6 characters.</span>
                </div>
                <div class="form-group">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-dark">Update Password</button>
            </form>

            <hr style="border:none;border-top:1px solid var(--border);margin:32px 0">

            <!-- Recent Orders -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                <h3>Recent Orders</h3>
                <a href="orders.php" class="btn btn-secondary btn-sm">View All</a>
            </div>

            <?php if ($ordersResult && mysqli_num_rows($ordersResult) > 0):
                while ($order = mysqli_fetch_assoc($ordersResult)): ?>
            <div style="background:var(--light);border-radius:var(--radius);padding:14px;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;gap:12px">
                <div>
                    <strong style="font-size:.875rem"><?php echo htmlspecialchars(substr($order['referenceNumber']??'N/A',0,20)); ?></strong>
                    <p style="font-size:.75rem;color:var(--muted);margin-top:3px"><?php echo formatDate($order['orderDate']); ?></p>
                </div>
                <div style="text-align:right">
                    <strong style="color:var(--primary)"><?php echo formatPrice($order['totalAmount']); ?></strong>
                    <br>
                    <span style="font-size:.75rem;padding:2px 10px;border-radius:50px;display:inline-block;margin-top:4px;background:<?php echo $order['orderStatus']==='delivered'?'#D1FAE5':($order['orderStatus']==='cancelled'?'#FEF2F2':'#FEF3C7'); ?>;color:<?php echo $order['orderStatus']==='delivered'?'#065F46':($order['orderStatus']==='cancelled'?'#991B1B':'#92400E'); ?>">
                        <?php echo ucfirst($order['orderStatus']); ?>
                    </span>
                </div>
            </div>
            <?php endwhile;
            else: ?>
            <p style="color:var(--muted);font-size:.9rem">No orders yet. <a href="products.php">Start shopping!</a></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
var photoInput = document.getElementById('profilePhotoInput');
if (photoInput) {
    photoInput.addEventListener('change', function() {
        var file = this.files[0];
        if (!file) return;
        var preview = document.getElementById('photoPreview');
        var previewImg = document.getElementById('photoPreviewImg');
        var reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    });
}
</script>

<?php include 'includes/footer.php'; ?>