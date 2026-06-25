<?php
require_once 'includes/config.php';

if (!isLoggedIn()) redirect('login.php');

// Only show this to suspended accounts
$uid = (int)$_SESSION['userId'];
$row = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT verificationStatus FROM users WHERE userId=$uid"));

if (!$row || $row['verificationStatus'] !== 'suspended') {
    redirect('index.php');
}

$pageTitle = 'Account Suspended';
include 'includes/header.php';
?>

<div class="container" style="max-width:600px;padding:60px 20px;text-align:center">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:40px;box-shadow:var(--shadow)">
        <span style="font-size:3rem;display:block;margin-bottom:16px">⊘</span>
        <h2 style="color:var(--danger);margin-bottom:12px">Account Suspended</h2>
        <p style="color:var(--muted);line-height:1.8;margin-bottom:24px">
            Your account has been suspended by our admin team. This may be due to a
            policy violation, a reported dispute, or suspicious activity.
        </p>
        <div class="alert alert-warning" style="text-align:left;margin-bottom:24px">
            <strong>What you can still do:</strong>
            <ul style="margin:8px 0 0 16px;line-height:2">
                <li>View your past orders</li>
                <li>Download order references</li>
                <li>Contact support to appeal</li>
            </ul>
        </div>
        <div class="alert alert-info" style="text-align:left;margin-bottom:28px">
            <strong>What happens to your listings and orders:</strong>
            <ul style="margin:8px 0 0 16px;line-height:2">
                <li>Your product listings are hidden from buyers</li>
                <li>No new orders can be placed on your products</li>
                <li>Existing pending orders remain visible to you and admin</li>
                <li>If your account is reinstated, all listings and order history are restored</li>
            </ul>
        </div>
        <p style="color:var(--muted);margin-bottom:20px">
            To appeal your suspension, contact our support team with your account details
            and a description of the situation.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
            <a href="pages/contact.php" class="btn btn-primary">Contact Support</a>
            <a href="orders.php" class="btn btn-secondary">View My Orders</a>
            <a href="logout.php" class="btn btn-ghost">Logout</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>