<?php
require_once 'includes/config.php';

$pageTitle   = 'Township C2C Marketplace';
$currentCity = getCurrentCity();
$cities      = CITIES;

$featuredSQL = "
    SELECT p.productId, p.title, p.price, p.images, p.city,
           p.productCondition, p.stock_quantity,
           c.categoryName, c.categoryIcon, c.isLocationRestricted,
           u.name AS sellerName, u.rating AS sellerRating,
           u.userId AS sellerId
    FROM products p
    JOIN categories c ON p.categoryId = c.categoryId
    JOIN users u ON p.userId = u.userId
    WHERE p.status = 'active'
      AND p.city = '$currentCity'
      AND u.verificationStatus != 'suspended'
    ORDER BY p.datePosted DESC LIMIT 8
";
$featuredResult = mysqli_query($conn, $featuredSQL);

$catSQL = "
    SELECT c.*, COUNT(p.productId) as count
    FROM categories c
    LEFT JOIN products p ON c.categoryId=p.categoryId
        AND p.status='active'
        AND p.city='$currentCity'
    GROUP BY c.categoryId
    ORDER BY count DESC
";
$catResult = mysqli_query($conn, $catSQL);

$userCount    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as n FROM users"))['n'];
$productCount = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as n FROM products WHERE status='active'"))['n'];

include 'includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="hero-content">
            <div class="hero-text">
                <div class="hero-badge">🇿🇦 Built for SA Township Economy · R900B Market</div>
                <h1>Buy &amp; Sell in<br><span>Your Township</span></h1>
                <p class="hero-sub">
                    No business registration required. Connect with buyers and sellers in
                    <?php echo $cities[$currentCity]['name']; ?>.
                    Cash, EFT and mobile money accepted.
                </p>
                <form class="hero-search-bar" action="products.php" method="GET">
                    <input type="hidden" name="city" value="<?php echo $currentCity; ?>">
                    <input type="text" name="search"
                           placeholder="Search in <?php echo $cities[$currentCity]['name']; ?>...">
                    <button type="submit">🔍 Search</button>
                </form>
                <div class="hero-stats">
                    <div class="hero-stat"><span class="num"><?php echo number_format($userCount); ?>+</span><span class="lbl">Active Traders</span></div>
                    <div class="hero-stat"><span class="num"><?php echo number_format($productCount); ?>+</span><span class="lbl">Live Listings</span></div>
                    <div class="hero-stat"><span class="num">R900B</span><span class="lbl">Township Market</span></div>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:16px">
                <div style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);border-radius:var(--radius-lg);padding:24px">
                    <h3 style="color:#fff;margin-bottom:16px;font-size:1.1rem">🇿🇦 Why Kasi Connect?</h3>
                    <div style="display:flex;flex-direction:column;gap:12px">
                        <?php
                        $points = [
                            ['✅','No business registration required'],
                            ['💰','Cash, EFT and mobile money accepted'],
                            ['📍','Shop locally in your registered city'],
                            ['🔒','Verified sellers and buyer protection'],
                            ['📱','Works on any phone or laptop'],
                        ];
                        foreach ($points as $pt): ?>
                        <div style="display:flex;align-items:center;gap:12px;color:rgba(255,255,255,.9)">
                            <span style="font-size:1.4rem"><?php echo $pt[0]; ?></span>
                            <span><?php echo $pt[1]; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div style="background:rgba(247,183,49,.15);border:1px solid rgba(247,183,49,.3);border-radius:var(--radius-lg);padding:18px;text-align:center">
                    <strong style="color:var(--gold);font-size:1.4rem;display:block">R900 Billion</strong>
                    <span style="color:rgba(255,255,255,.8);font-size:.875rem">SA Township Economy</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories -->
<section class="section section-white">
    <div class="container">
        <div class="section-head">
            <div class="section-label">Browse by Category</div>
            <h2>What are you looking for?</h2>
            <p>Products available in <?php echo $cities[$currentCity]['name']; ?></p>
        </div>
        <div class="cat-grid">
            <?php while ($cat = mysqli_fetch_assoc($catResult)): ?>
            <a href="products.php?category=<?php echo $cat['categoryId']; ?>&city=<?php echo $currentCity; ?>"
               class="cat-card">
                <span class="icon"><?php echo $cat['categoryIcon']; ?></span>
                <h4><?php echo htmlspecialchars($cat['categoryName']); ?></h4>
                <small><?php echo $cat['count']; ?> listings</small>
            </a>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="section">
    <div class="container">
        <div class="section-head">
            <div class="section-label"><?php echo $cities[$currentCity]['emoji'].' '.$cities[$currentCity]['name']; ?></div>
            <h2>Latest Products Near You</h2>
            <p>Fresh listings from verified sellers in <?php echo $cities[$currentCity]['name']; ?></p>
        </div>
        <div class="products-grid">
            <?php
            if ($featuredResult && mysqli_num_rows($featuredResult) > 0):
                while ($p = mysqli_fetch_assoc($featuredResult)):
                    $imgs       = json_decode($p['images'], true);
                    if (!is_array($imgs)) $imgs = [];
                    $img        = !empty($imgs) ? $imgs[0] : 'assets/images/placeholder.jpg';
                    $outOfStock = (int)($p['stock_quantity'] ?? 1) === 0;
                    $isOwnItem  = isLoggedIn() && (int)($_SESSION['userId']??0) === (int)$p['sellerId'];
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
                                data-stock="<?php echo (int)($p['stock_quantity'] ?? 99); ?>">
                            🛒 Add
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile;
            else: ?>
            <div style="grid-column:1/-1" class="empty-state">
                <span class="empty-icon">📦</span>
                <h3>No products in <?php echo $cities[$currentCity]['name']; ?> yet</h3>
                <p>Be the first to list a product here!</p>
                <a href="<?php echo isLoggedIn()?'sell.php':'register.php'; ?>" class="btn btn-primary" style="margin-top:16px">Start Selling</a>
            </div>
            <?php endif; ?>
        </div>
        <div class="text-center" style="margin-top:32px">
            <a href="products.php?city=<?php echo $currentCity; ?>" class="btn btn-secondary btn-lg">View All Products</a>
        </div>
    </div>
</section>

<!-- About -->
<section class="section section-white" id="about">
    <div class="container">
        <div class="about-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center">
            <div>
                <div class="section-label">About Us</div>
                <h2 style="margin-bottom:16px">Why We Built Kasi Connect</h2>
                <p style="color:var(--muted);line-height:1.9;margin-bottom:18px">
                    South Africa's townships are home to one of the most vibrant informal economies in the world —
                    valued at over <strong>R900 billion</strong> every year. Yet most township traders have no easy
                    way to reach customers beyond their street corner.
                </p>
                <p style="color:var(--muted);line-height:1.9;margin-bottom:28px">
                    Kasi Connect changes that. Anyone can list their products and reach buyers in their city
                    in minutes. No business registration. No complicated setup.
                </p>
                <div style="display:flex;gap:16px;flex-wrap:wrap">
                    <div style="text-align:center;padding:16px 24px;background:rgba(255,107,53,.07);border-radius:var(--radius)">
                        <strong style="font-size:1.5rem;color:var(--primary);display:block">R900B</strong>
                        <small style="color:var(--muted)">Township Economy</small>
                    </div>
                    <div style="text-align:center;padding:16px 24px;background:rgba(22,193,114,.07);border-radius:var(--radius)">
                        <strong style="font-size:1.5rem;color:var(--accent);display:block">80%</strong>
                        <small style="color:var(--muted)">Informal Businesses</small>
                    </div>
                    <div style="text-align:center;padding:16px 24px;background:rgba(247,183,49,.1);border-radius:var(--radius)">
                        <strong style="font-size:1.5rem;color:var(--gold);display:block">3 Cities</strong>
                        <small style="color:var(--muted)">JHB · DBN · CPT</small>
                    </div>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:18px">
                <?php
                $values = [
                    ['🤝','Community First','Built by township people, for township people.'],
                    ['💡','Simple by Design','No tech experience required to start selling.'],
                    ['🔒','Trust and Safety','Verified sellers, community ratings, dispute system.'],
                    ['🌍','Proudly South African','Solving local problems with local understanding.'],
                ];
                foreach ($values as $v): ?>
                <div style="display:flex;gap:16px;align-items:flex-start;padding:18px;background:var(--light);border-radius:var(--radius)">
                    <span style="font-size:1.8rem;flex-shrink:0"><?php echo $v[0]; ?></span>
                    <div>
                        <h4 style="margin-bottom:4px"><?php echo $v[1]; ?></h4>
                        <p style="color:var(--muted);font-size:.875rem;line-height:1.6"><?php echo $v[2]; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="section section-dark">
    <div class="container">
        <div class="section-head">
            <div class="section-label" style="background:rgba(255,255,255,.1);color:rgba(255,255,255,.8)">Why Kasi Connect?</div>
            <h2 style="color:#fff">Built for Township Traders</h2>
        </div>
        <div class="features-grid">
            <?php
            $features = [
                ['✅','No Registration Required','Start selling without formal documents or bank accounts.'],
                ['💰','Multiple Payment Options','Cash, EFT and mobile money supported.'],
                ['📍','City-Locked Trading','Your registered city determines where you buy and sell.'],
                ['🔒','Safe and Verified','Verified sellers with community ratings.'],
                ['⭐','Dispute Protection','Formal dispute system for buyer protection.'],
                ['📱','Mobile-First','Works perfectly on any smartphone.'],
            ];
            foreach ($features as $f): ?>
            <div class="feature-card">
                <span class="feat-icon"><?php echo $f[0]; ?></span>
                <h4><?php echo $f[1]; ?></h4>
                <p><?php echo $f[2]; ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" style="background:linear-gradient(135deg,var(--primary),var(--gold));text-align:center">
    <div class="container">
        <h2 style="color:#fff;margin-bottom:14px">Ready to Start Trading?</h2>
        <p style="color:rgba(255,255,255,.9);font-size:1.1rem;margin-bottom:32px;max-width:480px;margin-left:auto;margin-right:auto">
            Join the R900 billion township economy. Register in 2 minutes.
        </p>
        <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap">
            <a href="register.php" class="btn btn-dark btn-lg">🚀 Start Selling Free</a>
            <a href="products.php?city=<?php echo $currentCity; ?>" class="btn btn-lg" style="background:rgba(255,255,255,.2);color:#fff;border-color:rgba(255,255,255,.4)">🔍 Browse Products</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>