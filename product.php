<?php
require_once 'includes/config.php';
checkSuspensionLive($conn);

$productId   = (int)($_GET['id'] ?? 0);
if (!$productId) redirect('products.php');

$currentCity = getCurrentCity();

$stmt = $conn->prepare("
    SELECT p.productId, p.title, p.description, p.price, p.images,
           p.productCondition, p.stock_quantity, p.views, p.city, p.area,
           p.categoryId, p.datePosted,
           c.categoryName, c.categoryIcon, c.isLocationRestricted,
           u.userId AS sellerId, u.name AS sellerName,
           u.rating AS sellerRating, u.city AS sellerCity,
           u.shop_name AS shopName, u.dateRegistered AS sellerSince,
           u.verificationStatus AS sellerStatus
    FROM products p
    JOIN categories c ON p.categoryId = c.categoryId
    JOIN users u ON p.userId = u.userId
    WHERE p.productId = ? AND p.status = 'active'
");
$stmt->bind_param("i", $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

// Block suspended vendor products
if (!$product || $product['sellerStatus'] === 'suspended') {
    include 'includes/header.php';
    echo '<div class="container" style="padding:60px 20px;text-align:center">
        <h2>Product Unavailable</h2>
        <p style="color:var(--muted);margin-top:10px">This product is no longer available.</p>
        <a href="products.php" class="btn btn-primary" style="margin-top:16px">Browse Products</a>
    </div>';
    include 'includes/footer.php';
    exit();
}

$conn->query("UPDATE products SET views=views+1 WHERE productId=$productId");

$sellerUserId = (int)$product['sellerId'];
$isOwnProduct = isLoggedIn() && (int)$_SESSION['userId'] === $sellerUserId;

// Parse images safely
$imagesRaw = $product['images'] ?? '';
$images    = [];
if (!empty($imagesRaw)) {
    $decoded = json_decode($imagesRaw, true);
    $images  = is_array($decoded) ? $decoded : [$imagesRaw];
}
$mainImage  = !empty($images) ? $images[0] : 'assets/images/placeholder.jpg';
$stockQty   = (int)($product['stock_quantity'] ?? 1);
$outOfStock = $stockQty === 0;

// Reviews — product specific
$reviewsResult = mysqli_query($conn, "
    SELECT r.rating, r.comment, r.datePosted, u.name AS reviewerName
    FROM reviews r
    JOIN users u ON r.reviewerId = u.userId
    WHERE r.productId = $productId
    ORDER BY r.datePosted DESC
    LIMIT 10
");
$ratingRow   = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE productId=$productId"));
$avgRating   = round((float)($ratingRow['avg']??0), 1);
$reviewCount = (int)($ratingRow['cnt']??0);

// Handle review submission
$reviewError   = '';
$reviewSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn()) {
        $reviewError = 'Please login to leave a review.';
    } elseif ($isOwnProduct) {
        $reviewError = 'You cannot review your own product.';
    } else {
        $rating     = (int)($_POST['rating']     ?? 0);
        $comment    = clean($conn, $_POST['comment']    ?? '');
        $suggestion = clean($conn, $_POST['suggestion'] ?? '');
        $reviewerId = (int)$_SESSION['userId'];

        if ($rating < 1 || $rating > 5) {
            $reviewError = 'Please select a star rating.';
        } elseif (empty($comment)) {
            $reviewError = 'Please write a comment.';
        } else {
            $fullComment = $comment;
            if ($rating <= 3 && !empty($suggestion)) {
                $fullComment .= ' | Suggestion for vendor: ' . $suggestion;
            }
            $rs = $conn->prepare(
                "INSERT INTO reviews (reviewerId, sellerId, productId, rating, comment, datePosted)
                 VALUES (?,?,?,?,?,NOW())"
            );
            $rs->bind_param("iiiis", $reviewerId, $sellerUserId, $productId, $rating, $fullComment);
            if ($rs->execute()) {
                // Update seller average based on all their product reviews
                $conn->query("UPDATE users SET
                    rating=(SELECT AVG(rating) FROM reviews WHERE sellerId=$sellerUserId),
                    totalReviews=(SELECT COUNT(*) FROM reviews WHERE sellerId=$sellerUserId)
                    WHERE userId=$sellerUserId");
                $reviewSuccess = 'Review submitted!';
                $reviewsResult = mysqli_query($conn,
                    "SELECT r.rating,r.comment,r.datePosted,u.name AS reviewerName
                     FROM reviews r JOIN users u ON r.reviewerId=u.userId
                     WHERE r.productId=$productId ORDER BY r.datePosted DESC LIMIT 10");
            } else {
                $reviewError = 'Something went wrong. Please try again.';
            }
        }
    }
}

// Related products — same category, buyer's registered city only
$relatedResult = mysqli_query($conn, "
    SELECT p.productId, p.title, p.price, p.images, p.stock_quantity, u.name AS sellerName,
           u.userId AS sellerId
    FROM products p JOIN users u ON p.userId=u.userId
    WHERE p.categoryId={$product['categoryId']}
      AND p.productId!=$productId
      AND p.status='active'
      AND p.city='$currentCity'
      AND u.verificationStatus!='suspended'
    ORDER BY RAND() LIMIT 4
");

$safeTitle  = htmlspecialchars($product['title'], ENT_QUOTES);
$safeSeller = htmlspecialchars($product['sellerName'], ENT_QUOTES);
$safeImg    = htmlspecialchars($mainImage, ENT_QUOTES);
$pageTitle  = htmlspecialchars($product['title']);

include 'includes/header.php';
?>

<div class="page-banner" style="padding:20px 0">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a><span>›</span>
            <a href="products.php?city=<?php echo $currentCity; ?>">Products</a><span>›</span>
            <a href="products.php?category=<?php echo $product['categoryId']; ?>&city=<?php echo $currentCity; ?>">
                <?php echo htmlspecialchars($product['categoryName']); ?>
            </a><span>›</span>
            <span><?php echo htmlspecialchars($product['title']); ?></span>
        </div>
    </div>
</div>

<div class="container" style="padding:32px 20px">
    <div class="product-detail-layout">

        <!-- Images -->
        <div class="product-gallery">
            <div style="border-radius:var(--radius-lg);overflow:hidden;background:var(--light);aspect-ratio:4/3;margin-bottom:12px">
                <img src="<?php echo htmlspecialchars($mainImage); ?>"
                     id="mainProductImg"
                     alt="<?php echo $safeTitle; ?>"
                     style="width:100%;height:100%;object-fit:cover"
                     onerror="this.onerror=null;this.src='assets/images/placeholder.jpg'">
            </div>
            <?php if (count($images) > 1): ?>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <?php foreach ($images as $i => $src): ?>
                <img src="<?php echo htmlspecialchars($src); ?>"
                     class="thumb-img <?php echo $i===0?'active':''; ?>"
                     data-full="<?php echo htmlspecialchars($src); ?>"
                     style="width:70px;height:70px;object-fit:cover;border-radius:8px;cursor:pointer;border:2px solid <?php echo $i===0?'var(--primary)':'var(--border)'; ?>"
                     onerror="this.onerror=null;this.src='assets/images/placeholder.jpg'">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="product-detail-info">
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
                <span style="background:rgba(255,107,53,.1);color:var(--primary);padding:4px 12px;border-radius:50px;font-size:.78rem;font-weight:700">
                    <?php echo $product['categoryIcon'].' '.htmlspecialchars($product['categoryName']); ?>
                </span>
                <span style="background:var(--light);color:var(--muted);padding:4px 12px;border-radius:50px;font-size:.78rem">
                    📍 <?php echo getCityName($product['city']); ?>
                    <?php echo $product['area']?', '.htmlspecialchars($product['area']):''; ?>
                </span>
                <span style="background:var(--light);color:var(--muted);padding:4px 12px;border-radius:50px;font-size:.78rem">
                    <?php echo ucfirst($product['productCondition']); ?>
                </span>
            </div>

            <h1 style="margin-bottom:12px"><?php echo htmlspecialchars($product['title']); ?></h1>

            <div style="font-size:2rem;font-weight:800;color:var(--primary);margin-bottom:16px">
                <?php echo formatPrice($product['price']); ?>
                <?php if ($outOfStock): ?>
                <span style="font-size:1rem;color:var(--muted);font-weight:400;margin-left:10px">— Out of Stock</span>
                <?php endif; ?>
            </div>

            <?php if ($reviewCount > 0): ?>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:18px">
                <span style="color:#f59e0b"><?php echo str_repeat('⭐',(int)round($avgRating)); ?></span>
                <strong><?php echo $avgRating; ?></strong>
                <span style="color:var(--muted);font-size:.875rem">(<?php echo $reviewCount; ?> reviews for this product)</span>
            </div>
            <?php endif; ?>

            <div style="color:var(--muted);line-height:1.9;margin-bottom:22px;font-size:.95rem">
                <?php echo nl2br(htmlspecialchars($product['description']?:'No description provided.')); ?>
            </div>

            <?php if (!$outOfStock && $stockQty > 0 && $stockQty < 5): ?>
            <div class="alert alert-warning" style="margin-bottom:16px">
                ⚠️ Only <?php echo $stockQty; ?> left in stock!
            </div>
            <?php endif; ?>


<!-- Seller box -->
<?php
// Fetch seller profile photo
$sellerPhotoRow = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT profilePhoto FROM users WHERE userId=$sellerUserId"));
$sellerPhoto = $sellerPhotoRow['profilePhoto'] ?? null;
?>
<div style="background:var(--light);border-radius:var(--radius);padding:16px;margin-bottom:22px;display:flex;align-items:center;gap:14px">
    <?php if ($sellerPhoto && file_exists(__DIR__ . '/' . $sellerPhoto)): ?>
    <img src="<?php echo htmlspecialchars($sellerPhoto); ?>?v=<?php echo time(); ?>"
         style="width:52px;height:52px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid var(--primary)"
         onerror="this.onerror=null;this.style.display='none'">
    <?php else: ?>
    <div style="width:52px;height:52px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.3rem;font-weight:700;flex-shrink:0">
        <?php echo mb_strtoupper(mb_substr($product['sellerName'],0,1)); ?>
    </div>
    <?php endif; ?>
    <div style="flex:1">
        <div style="font-weight:700;margin-bottom:2px"><?php echo htmlspecialchars($product['shopName']?:$product['sellerName']); ?></div>
        <div style="font-size:.8rem;color:var(--muted)">
            ⭐ <?php echo number_format($product['sellerRating'],1); ?> overall seller rating ·
            📍 <?php echo getCityName($product['sellerCity']); ?>
        </div>
        <div style="font-size:.75rem;color:var(--muted)">Member since <?php echo formatDate($product['sellerSince']); ?></div>
        <?php if ($sellerPhoto && file_exists(__DIR__ . '/' . $sellerPhoto)): ?>
        <div style="font-size:.72rem;color:var(--accent);margin-top:2px">✅ Profile photo verified — you can identify this seller at collection</div>
        <?php endif; ?>
    </div>
    <?php if (isLoggedIn() && !$isOwnProduct): ?>
    <a href="messages.php?with=<?php echo $sellerUserId; ?>&product=<?php echo $productId; ?>"
       class="btn btn-secondary btn-sm">💬 Message</a>
    <?php endif; ?>
</div>

            <!-- Actions -->
            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:18px">
                <?php if ($isOwnProduct): ?>
                <button class="btn btn-lg" disabled style="flex:1;background:#9CA3AF;color:#fff;border-color:#9CA3AF;cursor:not-allowed">
                    This is your listing
                </button>
                <a href="sell.php?edit=<?php echo $productId; ?>" class="btn btn-secondary btn-lg">✏️ Edit</a>
                <?php elseif (!$outOfStock): ?>
                <button class="btn btn-primary btn-lg" style="flex:1"
                        data-id="<?php echo $product['productId']; ?>"
                        data-title="<?php echo $safeTitle; ?>"
                        data-price="<?php echo (float)$product['price']; ?>"
                        data-seller="<?php echo $safeSeller; ?>"
                        data-image="<?php echo $safeImg; ?>"
                        data-city="<?php echo $product['city']; ?>"
                        data-stock="<?php echo $stockQty; ?>"
                        onclick="requireLogin(function(){ Cart.add({id:'<?php echo $product['productId']; ?>',title:'<?php echo addslashes($safeTitle); ?>',price:<?php echo (float)$product['price']; ?>,seller:'<?php echo addslashes($safeSeller); ?>',image:'<?php echo addslashes($safeImg); ?>',city:'<?php echo $product['city']; ?>',quantity:1},this); }, this)">
                    🛒 Add to Cart
                </button>
                <?php else: ?>
                <button class="btn btn-lg" disabled style="flex:1;background:#9CA3AF;color:#fff;border-color:#9CA3AF">❌ Out of Stock</button>
                <?php endif; ?>

                <?php if (!$isOwnProduct): ?>
                <button class="btn btn-secondary btn-lg wishlist-btn" data-id="<?php echo $product['productId']; ?>">🤍 Save</button>
                <?php endif; ?>

                <?php if (isLoggedIn() && !$isOwnProduct): ?>
                <a href="messages.php?with=<?php echo $sellerUserId; ?>&product=<?php echo $productId; ?>" class="btn btn-dark btn-lg">💬 Ask Seller</a>
                <?php elseif (!isLoggedIn()): ?>
                <a href="login.php" class="btn btn-dark btn-lg">Login to Buy</a>
                <?php endif; ?>
            </div>

            <!-- Safety tip -->
            <?php if ($product['isLocationRestricted']): ?>
            <div style="background:#EFF6FF;border-radius:var(--radius);padding:14px;font-size:.82rem;color:#1E40AF;line-height:1.7;border-left:4px solid #3B82F6">
                📍 <strong><?php echo $product['categoryName']==='Services & Skills'?'In-Person Service':'Local Only'; ?>:</strong>
                Available in <?php echo getCityName($product['city']); ?> only.
                <?php echo $product['categoryName']==='Services & Skills'
                    ? 'The seller will contact you to arrange an appointment.'
                    : 'Arrange collection with the seller via Messages.'; ?>
            </div>
			<!-- Report Vendor (logged-in users only, not own product) -->
<?php if (isLoggedIn() && !$isOwnProduct): ?>
<div style="margin-top:10px;text-align:right">
    <button onclick="document.getElementById('reportForm').style.display=document.getElementById('reportForm').style.display==='none'?'block':'none'"
            style="background:none;border:none;color:var(--muted);font-size:.75rem;cursor:pointer;text-decoration:underline">
        🚩 Report this vendor
    </button>
</div>

<div id="reportForm" style="display:none;margin-top:10px;background:#FEF2F2;border-radius:var(--radius);padding:14px;border:1px solid #FECACA">
    <p style="font-weight:600;margin-bottom:6px;font-size:.875rem;color:#991B1B">Report Vendor</p>
    <p style="font-size:.78rem;color:#991B1B;margin-bottom:10px">
        Use this only for genuine concerns. Abuse of the report system may result in your account being reviewed.
    </p>
    <form method="POST" action="report_vendor.php">
        <input type="hidden" name="vendor_id"  value="<?php echo $sellerUserId; ?>">
        <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
        <select name="reason" class="form-control" style="margin-bottom:8px">
            <option>Product is fake or counterfeit</option>
            <option>Product description is misleading</option>
            <option>Vendor is harassing me</option>
            <option>Suspected scam</option>
            <option>Inappropriate content</option>
            <option>Other</option>
        </select>
        <textarea name="details" class="form-control" rows="2" style="margin-bottom:8px"
                  placeholder="Additional details (optional)"></textarea>
        <button type="submit" class="btn btn-danger btn-sm">Submit Report</button>
    </form>
</div>
<?php endif; ?>
            <?php else: ?>
            <div style="background:#EFF6FF;border-radius:var(--radius);padding:14px;font-size:.82rem;color:#1E40AF;line-height:1.7;border-left:4px solid #3B82F6">
                🔒 <strong>Buying Tips:</strong>
                For collection — meet in a safe public place.
                For delivery — EFT or mobile money upfront is standard.
                Confirm all details with the seller via Messages.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reviews — product specific -->
    <div style="margin-top:52px;padding-top:40px;border-top:2px solid var(--border)">
        <h2 style="margin-bottom:28px">
            Reviews for this product
            <?php if ($reviewCount > 0): ?>
            <span style="font-size:1rem;font-weight:400;color:var(--muted)">
                — <?php echo $reviewCount; ?> review<?php echo $reviewCount!==1?'s':''; ?>, average <?php echo $avgRating; ?>/5
            </span>
            <?php endif; ?>
        </h2>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:36px">
            <div>
                <?php if ($reviewsResult && mysqli_num_rows($reviewsResult) > 0):
                    while ($rev = mysqli_fetch_assoc($reviewsResult)): ?>
                <div style="background:var(--light);border-radius:var(--radius);padding:16px;margin-bottom:14px">
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px">
                        <strong style="font-size:.9rem"><?php echo htmlspecialchars($rev['reviewerName']); ?></strong>
                        <span style="font-size:.75rem;color:var(--muted)"><?php echo formatDate($rev['datePosted']); ?></span>
                    </div>
                    <div style="color:#f59e0b;margin-bottom:6px">
                        <?php echo str_repeat('⭐',(int)$rev['rating']); ?>
                        <span style="font-size:.8rem;color:var(--muted)"><?php echo $rev['rating']; ?>/5</span>
                    </div>
                    <p style="font-size:.875rem;line-height:1.6"><?php echo nl2br(htmlspecialchars($rev['comment'])); ?></p>
                </div>
                <?php endwhile;
                else: ?>
                <p style="color:var(--muted);padding:20px 0">No reviews for this product yet. Be the first!</p>
                <?php endif; ?>
            </div>
            <div>
                <h3 style="font-size:1.1rem;margin-bottom:16px">Leave a Review</h3>
                <?php if (!isLoggedIn()): ?>
                <div class="alert alert-info"><a href="login.php">Login</a> to leave a review.</div>
                <?php elseif ($isOwnProduct): ?>
                <div class="alert alert-warning">You cannot review your own product.</div>
                <?php else: ?>
                    <?php if ($reviewSuccess): ?><div class="alert alert-success"><?php echo $reviewSuccess; ?></div><?php endif; ?>
                    <?php if ($reviewError): ?><div class="alert alert-error"><?php echo $reviewError; ?></div><?php endif; ?>
                    <form method="POST" style="background:#fff;padding:24px;border-radius:var(--radius-lg);box-shadow:0 1px 6px rgba(0,0,0,.07)">
                        <div style="margin-bottom:16px">
                            <label style="display:block;font-weight:600;margin-bottom:8px;font-size:.9rem">Rating *</label>
                            <div id="starSelect" style="display:flex;gap:6px;font-size:2rem;cursor:pointer">
                                <span data-val="1" style="opacity:.3;transition:.2s">⭐</span>
                                <span data-val="2" style="opacity:.3;transition:.2s">⭐</span>
                                <span data-val="3" style="opacity:.3;transition:.2s">⭐</span>
                                <span data-val="4" style="opacity:.3;transition:.2s">⭐</span>
                                <span data-val="5" style="opacity:.3;transition:.2s">⭐</span>
                            </div>
                            <input type="hidden" name="rating" id="ratingInput" value="0">
                            <small style="color:var(--muted)">Click to rate this product</small>
                        </div>

                        <div style="margin-bottom:16px">
                            <label style="display:block;font-weight:600;margin-bottom:8px;font-size:.9rem">Your Review *</label>
                            <textarea name="comment" class="form-control" rows="3"
                                      placeholder="How was this product? Was it as described?"></textarea>
                        </div>

                        <!-- Low-star suggestion — shown via JS when ≤3 stars -->
                        <div id="suggestionBox" style="display:none;margin-bottom:16px;background:#FEF3C7;border-radius:var(--radius);padding:14px;border-left:4px solid #F59E0B">
                            <label style="display:block;font-weight:600;margin-bottom:6px;font-size:.875rem;color:#92400E">
                                💡 What could the seller do better?
                            </label>
                            <p style="font-size:.8rem;color:#78350F;margin-bottom:8px">
                                Your suggestion helps this seller improve for future buyers.
                            </p>
                            <textarea name="suggestion" class="form-control" rows="2"
                                      placeholder="e.g. Better packaging, faster response, more accurate photos..."></textarea>
                        </div>

                        <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Related products (buyer's city only) -->
    <?php if ($relatedResult && mysqli_num_rows($relatedResult) > 0): ?>
    <div style="margin-top:52px;padding-top:40px;border-top:2px solid var(--border)">
        <h2 style="margin-bottom:24px">More in <?php echo htmlspecialchars($product['categoryName']); ?> — <?php echo $cities[$currentCity]['name']; ?></h2>
        <div class="products-grid">
            <?php while ($rel = mysqli_fetch_assoc($relatedResult)):
                $ri = json_decode($rel['images'],true);
                if (!is_array($ri)) $ri=[];
                $ri    = !empty($ri)?$ri[0]:'assets/images/placeholder.jpg';
                $relOOS= (int)($rel['stock_quantity']??1)===0;
                $relOwn= isLoggedIn() && (int)($_SESSION['userId']??0)===(int)$rel['sellerId'];
                $rSafeTitle  = htmlspecialchars($rel['title'],ENT_QUOTES);
                $rSafeSeller = htmlspecialchars($rel['sellerName'],ENT_QUOTES);
                $rSafeImg    = htmlspecialchars($ri,ENT_QUOTES);
            ?>
            <div class="product-card">
                <div class="product-img-wrap">
                    <a href="product.php?id=<?php echo $rel['productId']; ?>">
                        <img src="<?php echo htmlspecialchars($ri); ?>"
                             alt="<?php echo $rSafeTitle; ?>"
                             loading="lazy"
                             onerror="this.onerror=null;this.src='assets/images/placeholder.jpg'">
                    </a>
                    <?php if ($relOOS): ?>
                    <span class="badge-overlay badge-out-of-stock">Out of Stock</span>
                    <?php endif; ?>
                </div>
                <div class="product-info">
                    <p class="product-name"><?php echo htmlspecialchars($rel['title']); ?></p>
                    <p class="product-seller">By <?php echo htmlspecialchars($rel['sellerName']); ?></p>
                    <div class="product-footer">
                        <span class="product-price"><?php echo formatPrice($rel['price']); ?></span>
                        <?php if ($relOwn): ?>
                        <span style="font-size:.72rem;color:var(--muted);font-style:italic">Your listing</span>
                        <?php elseif ($relOOS): ?>
                        <button class="btn-add-cart" disabled>Out of Stock</button>
                        <?php else: ?>
                        <button class="btn-add-cart"
                                data-id="<?php echo $rel['productId']; ?>"
                                data-title="<?php echo $rSafeTitle; ?>"
                                data-price="<?php echo (float)$rel['price']; ?>"
                                data-seller="<?php echo $rSafeSeller; ?>"
                                data-image="<?php echo $rSafeImg; ?>"
                                data-city="<?php echo $currentCity; ?>"
                                data-stock="<?php echo (int)($rel['stock_quantity']??99); ?>">
                            🛒 Add
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var stars = document.querySelectorAll('#starSelect span');
    var input = document.getElementById('ratingInput');
    if (!stars.length || !input) return;

    stars.forEach(function(star, i) {
        star.addEventListener('click', function() {
            var val = parseInt(star.dataset.val);
            input.value = val;
            stars.forEach(function(s, j) { s.style.opacity = j <= i ? '1' : '0.3'; });
            // Show suggestion box if 3 stars or fewer
            var sb = document.getElementById('suggestionBox');
            if (sb) sb.style.display = val <= 3 ? 'block' : 'none';
        });
        star.addEventListener('mouseenter', function() {
            stars.forEach(function(s, j) { s.style.opacity = j <= i ? '1' : '0.3'; });
        });
    });
    document.getElementById('starSelect').addEventListener('mouseleave', function() {
        var v = parseInt(input.value) || 0;
        stars.forEach(function(s, j) { s.style.opacity = j < v ? '1' : '0.3'; });
    });

    // Thumbnail gallery
    document.querySelectorAll('.thumb-img').forEach(function(thumb) {
        thumb.addEventListener('click', function() {
            var main = document.getElementById('mainProductImg');
            if (main) {
                main.style.opacity = '0';
                setTimeout(function() { main.src = thumb.dataset.full||thumb.src; main.style.opacity='1'; }, 180);
            }
            document.querySelectorAll('.thumb-img').forEach(function(t) { t.style.border='2px solid var(--border)'; });
            thumb.style.border = '2px solid var(--primary)';
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>