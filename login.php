<?php
require_once 'includes/config.php';


if (isLoggedIn()) redirect('index.php');

$pageTitle = 'Login';
$error     = '';

// If redirected here because of a live mid-session suspension
if (isset($_GET['suspended']) && $_GET['suspended'] === '1') {
    $error = '⊘ Your session was ended because your account has been suspended. Please contact support to appeal your suspension.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone    = clean($conn, $_POST['phone']    ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($phone) || empty($password)) {
        $error = 'Please enter your phone number and password.';
    } else {
        $stmt = $conn->prepare(
            "SELECT userId, name, password, role, city, verificationStatus FROM users WHERE phone=?"
        );
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['verificationStatus'] === 'suspended') {
                $error = '⊘ Your account has been suspended. You cannot log in. Please contact support to appeal your suspension.';
            } else {
                $_SESSION['userId']   = $user['userId'];
                $_SESSION['userName'] = $user['name'];
                $_SESSION['userRole'] = $user['role'];
                $_SESSION['userCity'] = $user['city'];
                $_SESSION['selectedCity'] = $user['city'];

                $redirect = $_GET['redirect'] ?? ($user['role'] === 'vendor' ? 'dashboard.php' : 'index.php');
                redirect($redirect);
            }
        } else {
            $error = 'Incorrect phone number or password. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="auth-layout">
    <div class="auth-left">
        <h2>🏪 Welcome Back!</h2>
        <p>Log in to continue buying and selling in your township.</p>
        <div class="auth-perks">
            <div class="perk-item"><span class="perk-icon">📦</span><span>Track your orders</span></div>
            <div class="perk-item"><span class="perk-icon">💬</span><span>Message sellers and buyers</span></div>
            <div class="perk-item"><span class="perk-icon">🏪</span><span>Manage your listings</span></div>
            <div class="perk-item"><span class="perk-icon">❤️</span><span>View your wishlist</span></div>
        </div>
    </div>
    <div class="auth-right">
        <h2>Login to Your Account</h2>
        <p class="auth-subtitle">Use your phone number to sign in</p>

        <?php if (!empty($error)): ?>
        <div class="alert alert-error">
            <?php echo $error; ?>
            <?php if (strpos($error, 'suspended') !== false): ?>
            <br><a href="pages/contact.php" style="color:#991B1B;font-weight:600">Contact Support →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="validate">
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" class="form-control" required
                       placeholder="0812345678"
                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required
                       placeholder="Enter your password">
            </div>
            <div style="text-align:right;margin-bottom:18px">
                <a href="forgot-password.php" style="font-size:.85rem;color:var(--primary)">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Login</button>
            <div class="auth-divider">or</div>
            <p class="auth-footer-link">Don't have an account? <a href="register.php">Register free</a></p>
        </form>

        <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border);text-align:center">
            <p style="font-size:.82rem;color:var(--muted)">
                Account suspended?
                <a href="pages/contact.php" style="color:var(--primary)">Contact support here</a>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>