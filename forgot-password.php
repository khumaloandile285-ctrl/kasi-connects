<?php
require_once 'includes/config.php';

if (isLoggedIn()) redirect('index.php');

$pageTitle = 'Forgot Password';
$message   = '';
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = clean($conn, $_POST['phone'] ?? '');

    // Check if phone exists
    $stmt = $conn->prepare("SELECT userId, name FROM users WHERE phone = ?");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {
        // In a real app you'd send an SMS with a reset code
        // For now, we'll store a temporary reset token in session
        $resetToken = bin2hex(random_bytes(16));
        $_SESSION['reset_token']  = $resetToken;
        $_SESSION['reset_userId'] = $user['userId'];
        $_SESSION['reset_expiry'] = time() + 14400; 

        $message = 'A reset link has been created. <a href="reset-password.php?token=' . $resetToken . '">Click here to reset your password</a>.';
    } else {
        $error = 'No account found with that phone number.';
    }
}

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>🔑 Forgot Password</h1>
    </div>
</div>

<div class="container" style="max-width:480px;padding:40px 20px">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:28px;box-shadow:0 1px 6px rgba(0,0,0,.07)">
        <h2 style="margin-bottom:8px">Reset Your Password</h2>
        <p style="color:var(--muted);margin-bottom:24px;font-size:.9rem">Enter your registered phone number to get a reset link.</p>

        <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" class="validate">
            <div class="form-group">
                <label>Phone Number *</label>
                <input type="tel" name="phone" class="form-control" required
                       placeholder="0812345678" data-label="Phone Number">
                <span class="form-help">Enter the phone number you registered with</span>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Get Reset Link</button>
        </form>

        <p style="text-align:center;margin-top:20px;font-size:.875rem">
            Remember your password? <a href="login.php">Login here</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>