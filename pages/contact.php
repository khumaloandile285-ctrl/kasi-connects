<?php
require_once '../includes/config.php';
$pageTitle = 'Contact Us';

$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = clean($conn, $_POST['name']    ?? '');
    $phone   = clean($conn, $_POST['phone']   ?? '');
    $subject = clean($conn, $_POST['subject'] ?? 'General Inquiry');
    $message = clean($conn, $_POST['message'] ?? '');
    $userId  = isLoggedIn() ? (int)$_SESSION['userId'] : 'NULL';

    if (!empty($name) && !empty($message)) {
        $conn->query("INSERT INTO contact_messages (userId, name, phone, subject, message, status, submittedAt)
            VALUES ($userId, '$name', '$phone', '$subject', '$message', 'new', NOW())");
        $submitted = true;
    }
}
include '../includes/header.php';
?>
<div class="page-banner"><div class="container"><h1>Contact Us</h1></div></div>
<div class="container" style="max-width:600px;padding:40px 20px">

    <?php if ($submitted): ?>
    <div class="alert alert-success">
        ✅ Thank you! Your message has been received. Our support team will get back to you within 24 hours.
    </div>
    <?php endif; ?>

    <div style="background:#fff;border-radius:var(--radius-lg);padding:28px;box-shadow:0 1px 6px rgba(0,0,0,.07)">
        <form method="POST" class="validate">
            <div class="form-group"><label>Your Name *</label><input type="text" name="name" class="form-control" required data-label="Name"></div>
            <div class="form-group"><label>Phone Number *</label><input type="tel" name="phone" class="form-control" required data-label="Phone"></div>
            <div class="form-group"><label>Subject *</label>
                <select name="subject" class="form-control" required>
                    <option value="">Select...</option>
                    <option>Account Issue</option>
                    <option>Product Report</option>
                    <option>Payment Issue</option>
                    <option>General Enquiry</option>
                </select>
            </div>
            <div class="form-group"><label>Message *</label><textarea name="message" class="form-control" rows="5" required data-label="Message"></textarea></div>
            <button type="submit" class="btn btn-primary btn-block">Send Message</button>
        </form>
    </div>

</div>
<?php include '../includes/footer.php'; ?>