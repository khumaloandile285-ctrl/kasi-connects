<?php
require_once 'includes/config.php';

if (!isLoggedIn())  redirect('login.php?redirect=sell.php');
if (!isVendor())    redirect('register.php?upgrade=vendor');

// Block suspended vendors
if (!isActiveVendor($conn)) {
    include 'includes/header.php';
    echo '<div class="container" style="padding:60px 20px;text-align:center">
        <h2 style="color:var(--danger)">⊘ Account Suspended</h2>
        <p style="color:var(--muted);margin-top:12px">Your vendor account has been suspended. You cannot list or edit products.</p>
        <p style="margin-top:8px;color:var(--muted)">Please contact admin via the <a href="pages/contact.php">Help Centre</a>.</p>
    </div>';
    include 'includes/footer.php';
    exit();
}

$pageTitle = 'List a Product';
$errors    = [];
$success   = '';

// Check if editing an existing product
$editId   = (int)($_GET['edit'] ?? 0);
$editData = null;

if ($editId > 0) {
    $userId = (int)$_SESSION['userId'];
    $es = $conn->prepare("SELECT * FROM products WHERE productId = ? AND userId = ?");
    $es->bind_param("ii", $editId, $userId);
    $es->execute();
    $editData = $es->get_result()->fetch_assoc();
    if (!$editData) redirect('dashboard.php');
}

// ── Handle form submission ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $userId        = (int)$_SESSION['userId'];
    $title         = mysqli_real_escape_string($conn, trim($_POST['title']            ?? ''));
    $description   = mysqli_real_escape_string($conn, trim($_POST['description']      ?? ''));
    $price         = (float)($_POST['price']                                          ?? 0);
    $categoryId    = (int)($_POST['categoryId']                                       ?? 0);
    $condition     = mysqli_real_escape_string($conn, trim($_POST['productCondition'] ?? 'used'));
    $stock         = max(0, (int)($_POST['stock_quantity']                            ?? 1));
    $city          = mysqli_real_escape_string($conn, trim($_POST['city']             ?? getCurrentCity()));
    $area          = mysqli_real_escape_string($conn, trim($_POST['area']             ?? ''));
    $currentEditId = (int)($_POST['edit_id'] ?? 0);

    // Validate
    if (empty($title)) $errors[] = 'Product title is required.';
    if ($price <= 0)   $errors[] = 'Price must be greater than R0.';
    if (!$categoryId)  $errors[] = 'Please select a category.';
	
	// Check vendor has shop_name and profilePhoto
    $vendorRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT shop_name, profilePhoto FROM users WHERE userId=$userId"));
    if (empty($vendorRow['shop_name']) || empty($vendorRow['profilePhoto'])) {
        $errors[] = 'Please add your shop name and profile photo before listing products. Go to My Profile to complete this.';
    }

    // ── Image upload — unsigned Cloudinary, local fallback ────────────────
    $uploadedImages = [];

    if (!empty($_FILES['images']['name'][0]) && $_FILES['images']['name'][0] !== '') {
        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];

        foreach ($_FILES['images']['tmp_name'] as $key => $tmpFile) {

            // Skip files with errors
            if ($_FILES['images']['error'][$key] !== 0) continue;

            // Validate MIME type
            $mime = mime_content_type($tmpFile);
            if (!in_array($mime, $allowed)) {
                $errors[] = 'Only JPG, PNG, GIF and WEBP images are allowed.';
                continue;
            }

            $cloudinaryUrl = null;

            // ── Try Cloudinary unsigned upload ────────────────────────────
            if (function_exists('curl_init')
                && defined('CLOUDINARY_CLOUD_NAME')
                && defined('CLOUDINARY_UPLOAD_PRESET')) {

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, CLOUDINARY_UPLOAD_URL);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, [
                    // For unsigned uploads: only file, upload_preset, and folder
                    // Do NOT include api_key, timestamp, or signature
                    'file'          => new CURLFile(
                                           realpath($tmpFile),
                                           $mime,
                                           'product_' . $userId . '_' . $key
                                       ),
                    'upload_preset' => CLOUDINARY_UPLOAD_PRESET,
                    'folder'        => 'kasiconnect/products',
                ]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 60);

                $response  = curl_exec($ch);
                $curlErrNo = curl_errno($ch);
                curl_close($ch);

                if ($curlErrNo === 0 && $response) {
                    $result = json_decode($response, true);
                    if (isset($result['secure_url'])) {
                        $cloudinaryUrl = $result['secure_url'];
                    }
                    // If Cloudinary returns an error, $cloudinaryUrl stays null
                    // and we fall through to local storage below
                }
            }

            // ── Use Cloudinary URL or fall back to local storage ──────────
            if ($cloudinaryUrl) {
                $uploadedImages[] = $cloudinaryUrl;
            } else {
                // Local fallback
                $ext      = strtolower(pathinfo($_FILES['images']['name'][$key], PATHINFO_EXTENSION));
                $filename = 'product_' . $userId . '_' . time() . '_' . $key . '.' . $ext;
                $uploadDir = __DIR__ . '/uploads/products/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                if (move_uploaded_file($tmpFile, $uploadDir . $filename)) {
                    $uploadedImages[] = 'uploads/products/' . $filename;
                }
            }

            if (count($uploadedImages) >= 5) break;
        }
    }

    // ── Save to database ──────────────────────────────────────────────────
    if (empty($errors)) {

        if ($currentEditId > 0) {
            // UPDATE existing product
            if (!empty($uploadedImages)) {
                $imagesJson = mysqli_real_escape_string($conn, json_encode($uploadedImages));
            } else {
                // Keep existing images
                $oldRow     = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT images FROM products WHERE productId=$currentEditId AND userId=$userId"));
                $imagesJson = mysqli_real_escape_string($conn, $oldRow['images'] ?? '[]');
            }

            $conn->query("UPDATE products SET
                title            = '$title',
                description      = '$description',
                price            = $price,
                categoryId       = $categoryId,
                productCondition = '$condition',
                stock_quantity   = $stock,
                city             = '$city',
                area             = '$area',
                images           = '$imagesJson'
                WHERE productId = $currentEditId AND userId = $userId");

            $success  = 'Product updated successfully!';
            $editData = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT * FROM products WHERE productId=$currentEditId"));

        } else {
            // INSERT new product
            $imagesJson = mysqli_real_escape_string($conn, json_encode($uploadedImages));

            $conn->query("INSERT INTO products
                (userId, categoryId, title, description, price, city, area,
                 productCondition, stock_quantity, images, status, datePosted)
                VALUES
                ($userId, $categoryId, '$title', '$description', $price,
                 '$city', '$area', '$condition', $stock, '$imagesJson', 'active', NOW())");

            $success = 'Product listed successfully!';
        }
    }
}

// Fetch categories
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY categoryName");

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>📦 <?php echo $editId ? 'Edit Product' : 'List a Product'; ?></h1>
        <p style="opacity:.8">
            <?php echo $editId ? 'Update your listing details below.' : 'Sell your items to buyers in your city.'; ?>
        </p>
    </div>
</div>

<div class="container" style="max-width:700px;padding:32px 20px">

    <?php if ($success): ?>
    <div class="alert alert-success">
        ✅ <?php echo $success; ?>
        &nbsp;—&nbsp;
        <a href="dashboard.php">View My Listings</a>
        <?php if (!$editId): ?>
        &nbsp;|&nbsp;<a href="sell.php">Add Another Product</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <strong>Please fix the following:</strong>
        <ul style="margin:8px 0 0 16px">
            <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div style="background:#fff;border-radius:var(--radius-lg);padding:28px;box-shadow:0 1px 6px rgba(0,0,0,.07)">
        <form method="POST"
              action="sell.php<?php echo $editId ? '?edit='.$editId : ''; ?>"
              enctype="multipart/form-data"
              class="validate">

            <input type="hidden" name="edit_id" value="<?php echo $editId; ?>">

            <!-- Title -->
            <div class="form-group">
                <label>Product Title *</label>
                <input type="text" name="title" class="form-control" required
                       placeholder="e.g. Samsung Galaxy A14 — Excellent Condition"
                       data-label="Product Title"
                       value="<?php echo htmlspecialchars($editData['title'] ?? ''); ?>">
            </div>

            <!-- Category and Condition -->
            <div class="form-row">
                <div class="form-group">
                    <label>Category *</label>
                    <select name="categoryId" class="form-control" required id="categorySelect">
                        <option value="">Select category...</option>
                        <?php
                        $catQ = mysqli_query($conn, "SELECT * FROM categories ORDER BY categoryName");
                        while ($cat = mysqli_fetch_assoc($catQ)):
                            $sel = ($editData['categoryId'] ?? 0) == $cat['categoryId'] ? 'selected' : '';
                        ?>
                        <option value="<?php echo $cat['categoryId']; ?>"
                                data-restricted="<?php echo $cat['isLocationRestricted']; ?>"
                                <?php echo $sel; ?>>
                            <?php echo $cat['categoryIcon'] . ' ' . htmlspecialchars($cat['categoryName']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Condition *</label>
                    <select name="productCondition" class="form-control">
                        <?php
                        $conditions = ['used' => 'Used', 'new' => 'New', 'refurbished' => 'Refurbished'];
                        foreach ($conditions as $val => $label):
                            $sel = ($editData['productCondition'] ?? 'used') === $val ? 'selected' : '';
                        ?>
                        <option value="<?php echo $val; ?>" <?php echo $sel; ?>>
                            <?php echo $label; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Local-only notice -->
            <div id="localOnlyNotice" style="display:none" class="alert alert-warning">
                📍 This category is <strong>local only</strong>. Your listing will only
                be visible to buyers in your city.
            </div>

            <!-- Price and Stock -->
            <div class="form-row">
                <div class="form-group">
                    <label>Price (R) *</label>
                    <input type="number" name="price" class="form-control" required
                           min="1" step="0.01" placeholder="0.00"
                           data-label="Price"
                           value="<?php echo $editData['price'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label>Stock Quantity</label>
                    <input type="number" name="stock_quantity" class="form-control"
                           min="0"
                           value="<?php echo $editData['stock_quantity'] ?? 1; ?>">
                    <span class="form-help">Set to 0 to mark as out of stock.</span>
                </div>
            </div>

            <!-- City and Area -->
            <div class="form-row">
                <div class="form-group">
                    <label>City *</label>
                    <select name="city" class="form-control">
                        <?php foreach (CITIES as $key => $cityData): ?>
                        <option value="<?php echo $key; ?>"
                                <?php echo ($editData['city'] ?? getCurrentCity()) === $key ? 'selected' : ''; ?>>
                            <?php echo $cityData['emoji'] . ' ' . $cityData['name']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Area / Township <span style="color:var(--muted);font-weight:400">(Optional)</span></label>
                    <input type="text" name="area" class="form-control"
                           placeholder="e.g. Soweto"
                           value="<?php echo htmlspecialchars($editData['area'] ?? ''); ?>">
                </div>
            </div>

            <!-- Description -->
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="4"
                          placeholder="Describe your product — condition, features, reason for selling..."><?php echo htmlspecialchars($editData['description'] ?? ''); ?></textarea>
            </div>

            <!-- Images -->
            <div class="form-group">
                <label>Product Photos (Max 5)</label>

                <?php
                if ($editData && !empty($editData['images'])):
                    $existingImgs = json_decode($editData['images'], true);
                    if (!is_array($existingImgs)) $existingImgs = [];
                    if (!empty($existingImgs)):
                ?>
                <div style="margin-bottom:12px">
                    <p style="font-size:.82rem;color:var(--muted);margin-bottom:6px">
                        Current photos (uploading new ones will replace these):
                    </p>
                    <div style="display:flex;gap:8px;flex-wrap:wrap">
                        <?php foreach ($existingImgs as $eImg): ?>
                        <img src="<?php echo htmlspecialchars($eImg); ?>"
                             style="width:72px;height:72px;object-fit:cover;border-radius:8px;border:2px solid var(--border)"
                             onerror="this.onerror=null;this.src='assets/images/placeholder.jpg'">
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; endif; ?>

                <input type="file" name="images[]" id="productImages"
                       class="form-control" multiple accept="image/*">
                <span class="form-help">
                    JPG, PNG or WEBP only. First image is the main photo shown on listings.
                    <?php echo $editId ? 'Leave empty to keep current photos.' : ''; ?>
                </span>
                <div id="imagePreview" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px"></div>
            </div>

            <!-- Submit -->
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">
                <?php echo $editId ? '✏️ Update Product' : '🚀 List Product'; ?>
            </button>

            <?php if ($editId): ?>
            <a href="dashboard.php" class="btn btn-ghost btn-block btn-sm" style="margin-top:10px">
                Cancel — Back to Dashboard
            </a>
            <?php endif; ?>

        </form>
    </div>
</div>

<script>
document.getElementById('categorySelect').addEventListener('change', function() {
    var opt        = this.options[this.selectedIndex];
    var restricted = opt.getAttribute('data-restricted');
    var notice     = document.getElementById('localOnlyNotice');
    if (notice) notice.style.display = restricted === '1' ? 'block' : 'none';
});

(function() {
    var sel = document.getElementById('categorySelect');
    if (sel && sel.value) {
        var opt    = sel.options[sel.selectedIndex];
        var notice = document.getElementById('localOnlyNotice');
        if (notice && opt.getAttribute('data-restricted') === '1') {
            notice.style.display = 'block';
        }
    }
})();

document.getElementById('productImages').addEventListener('change', function() {
    var preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    Array.from(this.files).slice(0, 5).forEach(function(file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:80px;height:80px;object-fit:cover;border-radius:8px;border:2px solid var(--primary)';
            preview.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
});
</script>

<?php include 'includes/footer.php'; ?>