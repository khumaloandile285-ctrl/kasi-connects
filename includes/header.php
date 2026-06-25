<?php
if (!isset($conn)) require_once __DIR__ . '/config.php';

$currentCity  = getCurrentCity();
$cities       = CITIES;
$userLoggedIn = isLoggedIn();

if ($userLoggedIn) {
    checkSuspensionLive($conn);
}

$cookieSecure = (strpos(SITE_URL, 'https://') === 0);

if ($userLoggedIn) {
    setcookie('kc_logged_in', '1', [
        'expires'  => time() + 14400,
        'path'     => '/',
        'secure'   => $cookieSecure,
        'httponly' => false,
        'samesite' => 'Lax'
    ]);
} else {
    setcookie('kc_logged_in', '0', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => $cookieSecure,
        'httponly' => false,
        'samesite' => 'Lax'
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle).' — '.SITE_NAME : SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="container">
        <div class="nav-inner">

            <a href="<?php echo SITE_URL; ?>/index.php" class="nav-logo">
                <span class="logo-icon">🏪</span>
                <div>
                    <strong>Kasi Connect</strong>
                    <small>Thenga. Thengisa. Lokishini.</small>
                </div>
            </a>

            <?php if ($userLoggedIn): ?>
            <div class="city-pill" title="Your registered city — change it in your profile">
                <?php echo $cities[$currentCity]['emoji']; ?>
                <span><?php echo $cities[$currentCity]['name']; ?></span>
                <span style="font-size:.65rem;opacity:.6">📍</span>
            </div>
            <?php else: ?>
            <div class="city-pill" onclick="showCityPicker()" style="cursor:pointer">
                <?php echo $cities[$currentCity]['emoji']; ?>
                <span id="cityLabel"><?php echo $cities[$currentCity]['name']; ?></span>
                <span>▾</span>
            </div>
            <?php endif; ?>

            <form class="nav-search" action="<?php echo SITE_URL; ?>/products.php" method="GET">
                <input type="hidden" name="city" value="<?php echo htmlspecialchars($currentCity); ?>">
                <input type="text" name="search"
                       placeholder="Search in <?php echo $cities[$currentCity]['name']; ?>..."
                       value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                       autocomplete="off">
                <button type="submit">🔍</button>
            </form>

            <div class="nav-icons">
                <a href="<?php echo SITE_URL; ?>/wishlist.php" class="icon-btn" title="Wishlist">🤍</a>
                <a href="<?php echo SITE_URL; ?>/cart.php" class="icon-btn" title="Cart">
                    🛒<span class="cart-badge" style="display:none">0</span>
                </a>

                <?php if ($userLoggedIn): ?>
                <div class="user-menu-wrapper">
                    <button class="icon-btn" onclick="toggleUserMenu()"
                            style="font-size:.875rem;padding:8px 12px;border-radius:50px;border:1px solid var(--border);background:var(--light)">
                        👤 <?php echo htmlspecialchars($_SESSION['userName'] ?? 'Account'); ?> ▾
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <a href="<?php echo SITE_URL; ?>/profile.php">My Profile</a>
                        <a href="<?php echo SITE_URL; ?>/orders.php">My Orders</a>
                        <a href="<?php echo SITE_URL; ?>/wishlist.php">Wishlist</a>
                        <a href="<?php echo SITE_URL; ?>/messages.php">💬 Messages</a>
                        <?php if (isVendor()): ?>
                        <a href="<?php echo SITE_URL; ?>/dashboard.php">Vendor Dashboard</a>
                        <a href="<?php echo SITE_URL; ?>/sell.php">+ Add Product</a>
                        <?php else: ?>
                        <a href="<?php echo SITE_URL; ?>/register.php?upgrade=vendor">Become a Vendor</a>
                        <?php endif; ?>
                        <hr>
                        <a href="<?php echo SITE_URL; ?>/logout.php" style="color:#EF4444">Logout</a>
                    </div>
                </div>
                <?php else: ?>
                <a href="<?php echo SITE_URL; ?>/login.php"    class="btn-outline-sm">Login</a>
                <a href="<?php echo SITE_URL; ?>/register.php" class="btn-primary-sm">Register</a>
                <?php endif; ?>

                <button class="mobile-toggle" onclick="toggleMobileNav()" id="mobileToggle">☰</button>
            </div>
        </div>

        <div class="mobile-nav" id="mobileNav">
            <a href="<?php echo SITE_URL; ?>/index.php">🏠 Home</a>
            <a href="<?php echo SITE_URL; ?>/products.php">📦 Browse</a>
            <?php if ($userLoggedIn): ?>
            <a href="<?php echo SITE_URL; ?>/profile.php">👤 My Profile</a>
            <a href="<?php echo SITE_URL; ?>/orders.php">📋 My Orders</a>
            <a href="<?php echo SITE_URL; ?>/messages.php">💬 Messages</a>
            <?php if (isVendor()): ?>
            <a href="<?php echo SITE_URL; ?>/dashboard.php">📊 Dashboard</a>
            <a href="<?php echo SITE_URL; ?>/sell.php">+ Add Product</a>
            <?php endif; ?>
            <a href="<?php echo SITE_URL; ?>/logout.php" style="color:#EF4444">🚪 Logout</a>
            <?php else: ?>
            <a href="<?php echo SITE_URL; ?>/login.php">Login</a>
            <a href="<?php echo SITE_URL; ?>/register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php if (!$userLoggedIn): ?>
<div class="modal-bg" id="cityPickerBg" onclick="hideCityPicker()" style="display:none">
    <div class="modal-box" onclick="event.stopPropagation()">
        <h3>📍 Browse by City</h3>
        <p>Select a city to see local listings. Register to shop and sell in your city.</p>
        <div class="city-grid">
            <?php foreach ($cities as $key => $city): ?>
            <button class="city-option <?php echo $key===$currentCity?'active':''; ?>"
                    onclick="setCity('<?php echo $key; ?>')">
                <span class="city-emoji"><?php echo $city['emoji']; ?></span>
                <strong><?php echo $city['name']; ?></strong>
                <small><?php echo $city['province']; ?></small>
            </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>