<?php
require_once 'includes/config.php';

$pageTitle   = 'Browse Products';
$currentCity = getCurrentCity();
$cities      = CITIES;

// Force city to user's registered city — ignore URL city param for logged-in users
$cityFilter = $currentCity;

$search     = clean($conn, $_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);
$minPrice   = (float)($_GET['min_price'] ?? 0);
$maxPrice   = (float)($_GET['max_price'] ?? 999999);
$condition  = clean($conn, $_GET['condition'] ?? '');
$sortBy     = clean($conn, $_GET['sort'] ?? 'newest');
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = 12;
$offset     = ($page - 1) * $perPage;

$where = [
    "p.status = 'active'",
    "p.city = '$cityFilter'",
    "u.verificationStatus != 'suspended'",
];
if ($search)           $where[] = "(p.title LIKE '%$search%' OR p.description LIKE '%$search%')";
if ($categoryId)       $where[] = "p.categoryId = $categoryId";
if ($condition)        $where[] = "p.productCondition = '$condition'";
if ($minPrice > 0)     $where[] = "p.price >= $minPrice";
if ($maxPrice < 999999)$where[] = "p.price <= $maxPrice";
$whereStr = 'WHERE ' . implode(' AND ', $where);

$orderBy = match($sortBy) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'popular'    => 'p.views DESC',
    default      => 'p.datePosted DESC'
};

$total      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as n FROM products p JOIN users u ON p.userId=u.userId $whereStr"))['n'];
$totalPages = ceil($total / $perPage);

$products = mysqli_query($conn, "
    SELECT p.productId, p.title, p.price, p.images, p.city,
           p.productCondition, p.stock_quantity, p.views,
           c.categoryName, c.categoryIcon, c.isLocationRestricted,
           u.name AS sellerName, u.rating AS sellerRating,
           u.userId AS sellerId
    FROM products p
    JOIN categories c ON p.categoryId = c.categoryId
    JOIN users u ON p.userId = u.userId
    $whereStr
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
");

$allCategories = mysqli_query($conn, "SELECT * FROM categories ORDER BY categoryName");

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>Browse Products</h1>
        <div class="breadcrumb">
            <a href="index.php">Home</a><span>›</span>
            <span>Products in <?php echo $cities[$cityFilter]['name']; ?></span>
            <?php if ($search): ?><span>›</span><span>"<?php echo htmlspecialchars($search); ?>"</span><?php endif; ?>
        </div>
    </div>
</div>

<div class="container" style="padding:32px 20px">
    <div class="products-page-layout">

        <!-- Sidebar Filters -->
        <aside class="products-filter-sidebar" style="background:#fff;border-radius:var(--radius-lg);padding:22px;box-shadow:0 1px 6px rgba(0,0,0,.07)">
            <h3 style="margin-bottom:18px;font-size:1rem">🔍 Filter Products</h3>
            <form method="GET" action="products.php">
                <!-- City is locked — pass as hidden -->
                <input type="hidden" name="city" value="<?php echo $cityFilter; ?>">
                <?php if ($search): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>

                <!-- City display only -->
                <div class="form-group">
                    <label>City</label>
                    <div style="padding:10px 14px;background:var(--light);border-radius:var(--radius);font-size:.875rem;border:2px solid var(--border)">
                        <?php echo $cities[$cityFilter]['emoji'].' '.$cities[$cityFilter]['name']; ?>
                        <?php if (isLoggedIn()): ?>
                        <span style="font-size:.72rem;color:var(--muted);display:block;margin-top:2px">Locked to your registered city</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select name="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php while ($cat = mysqli_fetch_assoc($allCategories)): ?>
                        <option value="<?php echo $cat['categoryId']; ?>"
                                <?php echo $categoryId===(int)$cat['categoryId']?'selected':''; ?>>
                            <?php echo $cat['categoryIcon'].' '.htmlspecialchars($cat['categoryName']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Price Range</label>
                    <div class="form-row">
                        <input type="number" name="min_price" class="form-control" placeholder="Min R"
                               value="<?php echo $minPrice?:'' ;?>" min="0">
                        <input type="number" name="max_price" class="form-control" placeholder="Max R"
                               value="<?php echo $maxPrice<999999?$maxPrice:'' ;?>" min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label>Condition</label>
                    <select name="condition" class="form-control">
                        <option value="">Any</option>
                        <option value="new"         <?php echo $condition==='new'?'selected':''; ?>>New</option>
                        <option value="used"        <?php echo $condition==='used'?'selected':''; ?>>Used</option>
                        <option value="refurbished" <?php echo $condition==='refurbished'?'selected':''; ?>>Refurbished</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Sort By</label>
                    <select name="sort" class="form-control">
                        <option value="newest"    <?php echo $sortBy==='newest'?'selected':''; ?>>Newest</option>
                        <option value="price_asc" <?php echo $sortBy==='price_asc'?'selected':''; ?>>Price: Low→High</option>
                        <option value="price_desc"<?php echo $sortBy==='price_desc'?'selected':''; ?>>Price: High→Low</option>
                        <option value="popular"   <?php echo $sortBy==='popular'?'selected':''; ?>>Most Popular</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
                <a href="products.php?city=<?php echo $cityFilter; ?>" class="btn btn-ghost btn-block btn-sm" style="margin-top:8px">Clear Filters</a>
            </form>
        </aside>

        <!-- Products -->
        <div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
                <p style="color:var(--muted);font-size:.9rem">
                    <strong style="color:var(--text)"><?php echo number_format($total); ?></strong> products in
                    <?php echo $cities[$cityFilter]['emoji'].' '.$cities[$cityFilter]['name']; ?>
                </p>
            </div>

            <?php if ($products && mysqli_num_rows($products) > 0): ?>
            <div class="products-grid">
                <?php while ($p = mysqli_fetch_assoc($products)):
                    $imgs       = json_decode($p['images'], true);
                    if (!is_array($imgs)) $imgs = [];
                    $img        = !empty($imgs) ? $imgs[0] : 'assets/images/placeholder.jpg';
                    $outOfStock = (int)($p['stock_quantity']??1)===0;
                    $isOwnItem  = isLoggedIn() && (int)($_SESSION['userId']??0)===(int)$p['sellerId'];
                    $safeTitle  = htmlspecialchars($p['title'], ENT_QUOTES);
                    $safeSeller = htmlspecialchars($p['sellerName'], ENT_QUOTES);
                    $safeImg    = htmlspecialchars($img, ENT_QUOTES);
                ?>
                <div class="product-card">
                    <div class="product-img-wrap">
                        <a href="product.php?id=<?php echo $p['productId']; ?>">
                            <img src="<?php echo htmlspecialchars($img); ?>"
                                 alt="<?php echo $safeTitle; ?>"
                                 loading="lazy"
                                 onerror="this.onerror=null;this.src='assets/images/placeholder.jpg'">
                        </a>
                        <span class="badge-overlay badge-<?php echo $p['productCondition']; ?>">
                            <?php echo ucfirst($p['productCondition']); ?>
                        </span>
                        <?php if ($outOfStock): ?>
                        <span class="badge-overlay badge-out-of-stock" style="bottom:10px;top:auto">Out of Stock</span>
                        <?php endif; ?>
                        <?php if ($p['isLocationRestricted']): ?>
                        <span class="badge-overlay badge-local" style="top:36px">📍 Local</span>
                        <?php endif; ?>
                        <?php if (!$isOwnItem): ?>
                        <button class="wishlist-btn" data-id="<?php echo $p['productId']; ?>">🤍</button>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <div class="product-meta">
                            <span class="product-cat"><?php echo $p['categoryIcon'].' '.htmlspecialchars($p['categoryName']); ?></span>
                            <span class="product-city">📍 <?php echo getCityName($p['city']); ?></span>
                        </div>
                        <a href="product.php?id=<?php echo $p['productId']; ?>" style="text-decoration:none">
                            <p class="product-name"><?php echo htmlspecialchars($p['title']); ?></p>
                        </a>
                        <p class="product-seller">By <?php echo htmlspecialchars($p['sellerName']); ?></p>
                        <div class="product-footer">
                            <span class="product-price"><?php echo formatPrice($p['price']); ?></span>
                            <?php if ($isOwnItem): ?>
                            <span style="font-size:.72rem;color:var(--muted);font-style:italic">Your listing</span>
                            <?php elseif ($outOfStock): ?>
                            <button class="btn-add-cart" disabled>Out of Stock</button>
                            <?php else: ?>
                            <button class="btn-add-cart"
                                    data-id="<?php echo $p['productId']; ?>"
                                    data-title="<?php echo $safeTitle; ?>"
                                    data-price="<?php echo (float)$p['price']; ?>"
                                    data-seller="<?php echo $safeSeller; ?>"
                                    data-image="<?php echo $safeImg; ?>"
                                    data-city="<?php echo $p['city']; ?>"
                                    data-stock="<?php echo (int)($p['stock_quantity']??99); ?>">
                                🛒 Add
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i=1;$i<=$totalPages;$i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET,['page'=>$i])); ?>"
                   class="page-btn <?php echo $i===$page?'active':''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">📦</span>
                <h3>No products found</h3>
                <p>Try adjusting your filters. Products shown for <?php echo $cities[$cityFilter]['name']; ?> only.</p>
                <a href="products.php?city=<?php echo $cityFilter; ?>" class="btn btn-primary" style="margin-top:16px">Clear Filters</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>