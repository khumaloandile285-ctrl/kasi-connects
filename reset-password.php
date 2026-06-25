<?php
require_once 'includes/config.php';

if (isLoggedIn()) redirect('index.php');

$pageTitle = 'Reset Password';
$token     = $_GET['token'] ?? '';
$success   = '';
$error     = '';

// Validate token
$validToken = (
    isset($_SESSION['reset_token']) &&
    isset($_SESSION['reset_userId']) &&
    isset($_SESSION['reset_expiry']) &&
    $token === $_SESSION['reset_token'] &&
    time() < $_SESSION['reset_expiry']
);

if (!$validToken) {
    $error = 'This reset link is invalid or has expired. Please <a href="forgot-password.php">request a new one</a>.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $newPass     = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (strlen($newPass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'Passwords do not match.';
    } else {
        $hashed  = password_hash($newPass, PASSWORD_DEFAULT);
        $resetId = $_SESSION['reset_userId'];
        $conn->prepare("UPDATE users SET password=? WHERE userId=?")->bind_param("si", $hashed, $resetId);

        // Clear reset session
        unset($_SESSION['reset_token'], $_SESSION['reset_userId'], $_SESSION['reset_expiry']);

        $success = 'Password changed! <a href="login.php">Login now</a>';
    }
}

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container"><h1>🔑 Reset Password</h1></div>
</div>

<div class="container" style="max-width:460px;padding:40px 20px">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:28px;box-shadow:0 1px 6px rgba(0,0,0,.07)">
        <h2 style="margin-bottom:24px">Create New Password</h2>

        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php elseif ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php else: ?>

        <form method="POST" class="validate">
            <div class="form-group">
                <label>New Password *</label>
                <input type="password" name="new_password" class="form-control" required
                       placeholder="Minimum 6 characters" data-label="New Password">
            </div>
            <div class="form-group">
                <label>Confirm New Password *</label>
                <input type="password" name="confirm_password" class="form-control" required
                       placeholder="Repeat your password" data-label="Confirm Password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
        </form>

        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>