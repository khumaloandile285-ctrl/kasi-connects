<?php
require_once 'includes/config.php';

// Handle upgrade to vendor for already-logged-in users
if (isLoggedIn() && isset($_GET['upgrade']) && $_GET['upgrade'] === 'vendor') {
    $uid = (int)$_SESSION['userId'];
    $conn->query("UPDATE users SET role='vendor' WHERE userId=$uid");
    $_SESSION['userRole'] = 'vendor';
    redirect('sell.php');
}
if (isLoggedIn() && !isset($_GET['upgrade'])) redirect('index.php');

$pageTitle = 'Register';
$errors    = [];
$success   = '';
$formData  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name     = mysqli_real_escape_string($conn, trim($_POST['name']     ?? ''));
    $phone    = mysqli_real_escape_string($conn, trim($_POST['phone']    ?? ''));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']    ?? ''));
    $password = $_POST['password'] ?? '';
    $city     = mysqli_real_escape_string($conn, trim($_POST['city']     ?? 'johannesburg'));
    $area     = mysqli_real_escape_string($conn, trim($_POST['area']     ?? ''));
    $role     = mysqli_real_escape_string($conn, trim($_POST['role']     ?? 'buyer'));
    $shopName = mysqli_real_escape_string($conn, trim($_POST['shop_name']?? ''));

    $formData = compact('name','phone','email','city','area','role','shopName');

    if (empty($name))                              $errors[] = 'Full name is required.';
    if (!preg_match('/^0[0-9]{9}$/', $phone))      $errors[] = 'Phone must be 10 digits starting with 0 (e.g. 0812345678).';
    if (strlen($password) < 6)                     $errors[] = 'Password must be at least 6 characters.';
    if ($role === 'vendor' && empty($shopName))    $errors[] = 'Shop name is required for vendors.';

    // Check phone not already taken
    $chk = $conn->prepare("SELECT userId FROM users WHERE phone = ?");
    $chk->bind_param("s", $phone);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        $errors[] = 'This phone number is already registered. Try logging in.';
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt   = $conn->prepare("
            INSERT INTO users (name, phone, email, password, city, area, role, shop_name, verificationStatus, dateRegistered)
            VALUES (?,?,?,?,?,?,?,?,'verified',NOW())
        ");
        $stmt->bind_param("ssssssss", $name, $phone, $email, $hashed, $city, $area, $role, $shopName);

        if ($stmt->execute()) {
            $_SESSION['userId']   = $conn->insert_id;
            $_SESSION['userName'] = $name;
            $_SESSION['userRole'] = $role;
            $_SESSION['userCity'] = $city;
            $_SESSION['selectedCity'] = $city;
            redirect($role === 'vendor' ? 'dashboard.php' : 'index.php');
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="auth-layout">

    <!-- Left branding panel -->
    <div class="auth-left">
        <h2>🏪 Kasi Connect</h2>
        <p>Join thousands of township traders buying and selling every day.</p>
        <div class="auth-perks">
            <div class="perk-item"><span class="perk-icon">✅</span><span>No business registration required</span></div>
            <div class="perk-item"><span class="perk-icon">💰</span><span>Cash, EFT and mobile money accepted</span></div>
            <div class="perk-item"><span class="perk-icon">📍</span><span>Connect with buyers in your city</span></div>
            <div class="perk-item"><span class="perk-icon">📱</span><span>Works on any phone or laptop</span></div>
            <div class="perk-item"><span class="perk-icon">🔒</span><span>Secure and verified platform</span></div>
        </div>
    </div>

    <!-- Right form panel -->
    <div class="auth-right">
        <h2>Create Your Account</h2>
        <p class="auth-subtitle">Join the R900 billion township economy</p>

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

        <form method="POST" action="register.php" class="validate">

            <!-- Buyer or Vendor selection -->
            <p style="font-weight:600;margin-bottom:10px;font-size:.9rem;color:var(--secondary)">
                I want to:
            </p>
            <div class="register-type">
                <label class="type-option <?php echo ($formData['role'] ?? 'buyer') === 'buyer' ? 'selected' : ''; ?>">
                    <input type="radio" name="role" value="buyer"
                           <?php echo ($formData['role'] ?? 'buyer') === 'buyer' ? 'checked' : ''; ?>>
                    <span class="type-icon">🛒</span>
                    <span class="type-name">Buy Products</span>
                    <span class="type-desc">Shop from township vendors</span>
                </label>
                <label class="type-option <?php echo ($formData['role'] ?? '') === 'vendor' ? 'selected' : ''; ?>">
                    <input type="radio" name="role" value="vendor"
                           <?php echo ($formData['role'] ?? '') === 'vendor' ? 'checked' : ''; ?>>
                    <span class="type-icon">🏪</span>
                    <span class="type-name">Sell Products</span>
                    <span class="type-desc">List your items for sale</span>
                </label>
            </div>

            <!-- Shop name (vendor only) -->
            <div id="vendorFields"
                 style="display:<?php echo ($formData['role'] ?? '') === 'vendor' ? 'block' : 'none'; ?>">
                <div class="form-group">
                    <label for="shop_name">Shop / Business Name *</label>
                    <input type="text" id="shop_name" name="shop_name" class="form-control"
                           value="<?php echo htmlspecialchars($formData['shopName'] ?? ''); ?>"
                           placeholder="e.g. Thabo's Electronics">
                </div>
            </div>

            <!-- Full name -->
            <div class="form-group">
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" class="form-control" required
                       value="<?php echo htmlspecialchars($formData['name'] ?? ''); ?>"
                       placeholder="Enter your full name"
                       data-label="Full Name">
            </div>

            <!-- Phone number -->
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="tel" id="phone" name="phone" class="form-control" required
                       value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>"
                       placeholder="0812345678"
                       data-label="Phone Number">
                <span class="form-help">
                    10 digits starting with 0. This is your login username.
                </span>
            </div>

            <!-- Email (optional) -->
            <div class="form-group">
                <label for="email">Email Address <span style="color:var(--muted);font-weight:400">(Optional)</span></label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>"
                       placeholder="your@email.com">
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-control" required
                       placeholder="Minimum 6 characters"
                       data-label="Password">
            </div>

            <!-- City -->
            <div class="form-group">
                <label for="city">Your City *</label>
                <select id="city" name="city" class="form-control" required>
                    <?php foreach (CITIES as $key => $cityData): ?>
                    <option value="<?php echo $key; ?>"
                            <?php echo ($formData['city'] ?? 'johannesburg') === $key ? 'selected' : ''; ?>>
                        <?php echo $cityData['emoji'] . ' ' . $cityData['name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Area -->
            <div class="form-group">
                <label for="area">Township / Area <span style="color:var(--muted);font-weight:400">(Optional)</span></label>
                <input type="text" id="area" name="area" class="form-control"
                       value="<?php echo htmlspecialchars($formData['area'] ?? ''); ?>"
                       placeholder="e.g. Soweto, Umlazi, Khayelitsha">
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">
                Create Account
            </button>

            <div class="auth-divider">or</div>
            <p class="auth-footer-link">
                Already have an account? <a href="login.php">Login here</a>
            </p>

        </form>
    </div>
</div>

<script>
// Show/hide vendor shop name field based on role selection
document.querySelectorAll('.type-option').forEach(function(option) {
    option.addEventListener('click', function() {
        document.querySelectorAll('.type-option').forEach(function(o) {
            o.classList.remove('selected');
        });
        option.classList.add('selected');

        var radio = option.querySelector('input[type=radio]');
        if (radio) radio.checked = true;

        var vendorFields = document.getElementById('vendorFields');
        if (vendorFields) {
            vendorFields.style.display = radio && radio.value === 'vendor' ? 'block' : 'none';
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>