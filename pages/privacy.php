<?php
require_once '../includes/config.php';
$pageTitle = 'Privacy Policy';
include '../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <button class="back-btn" onclick="history.back()">← Back</button>
        <h1>Privacy Policy</h1>
        <p style="opacity:.8">Last updated: January 2026</p>
    </div>
</div>

<div class="container" style="max-width:800px;padding:40px 20px">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:36px;box-shadow:0 1px 6px rgba(0,0,0,.07)">

        <div class="alert alert-info" style="margin-bottom:28px">
            <strong>In simple terms:</strong> We collect only what we need, we keep it safe,
            we never sell it, and you can ask us to delete it anytime.
        </div>

        <h3>1. What Information We Collect</h3>
        <p style="margin:12px 0 20px;line-height:1.9;color:var(--muted)">
            When you register on Kasi Connect, we ask for:
        </p>
        <ul style="margin:0 0 20px 20px;color:var(--muted);line-height:2">
            <li><strong>Your name</strong> — so buyers and sellers know who they're dealing with</li>
            <li><strong>Your phone number</strong> — this is your username and how we identify you</li>
            <li><strong>Your city and township</strong> — so we can show you products near you</li>
            <li><strong>Your email address</strong> — this is optional, only if you want to provide it</li>
            <li><strong>Product photos</strong> — only when you list something for sale</li>
        </ul>
        <p style="margin:0 0 24px;line-height:1.9;color:var(--muted)">
            We do <strong>not</strong> ask for your ID number, bank account details, or any financial information.
        </p>

        <h3>2. How We Keep Your Information Safe</h3>
        <p style="margin:12px 0 20px;line-height:1.9;color:var(--muted)">
            Your safety is very important to us. Here is what we do to protect your information:
        </p>
        <ul style="margin:0 0 24px 20px;color:var(--muted);line-height:2">
            <li><strong>Your password is never stored as plain text.</strong> We scramble it using special technology so that even we cannot read it. If someone broke into our database, they would still not be able to see your password.</li>
            <li><strong>Your phone number is only shown to people you do business with.</strong> Random visitors cannot see your phone number.</li>
            <li><strong>We use a secure connection.</strong> When you use Kasi Connect, all information sent between your device and our website travels through a protected channel — like a sealed envelope rather than a postcard.</li>
            <li><strong>Our servers are protected.</strong> Only authorised Kasi Connect administrators can access the database.</li>
        </ul>

        <h3>3. How We Use Your Information</h3>
        <p style="margin:12px 0 20px;line-height:1.9;color:var(--muted)">
            We use your information <strong>only</strong> to:
        </p>
        <ul style="margin:0 0 24px 20px;color:var(--muted);line-height:2">
            <li>Show your products to buyers in your city</li>
            <li>Let buyers contact you about your listings</li>
            <li>Send you updates about your orders</li>
            <li>Help you log back into your account</li>
            <li>Show you products near you</li>
        </ul>

        <h3>4. We Will NEVER Do These Things</h3>
        <div style="background:#FEF2F2;border-radius:var(--radius);padding:18px;margin:12px 0 24px">
            <ul style="margin:0 0 0 20px;color:#991B1B;line-height:2">
                <li>❌ Sell your personal information to other companies</li>
                <li>❌ Share your details with advertisers</li>
                <li>❌ Send you spam or unwanted messages</li>
                <li>❌ Use your information for anything other than running this platform</li>
                <li>❌ Store your passwords where anyone can read them</li>
            </ul>
        </div>

        <h3>5. Your Rights — What You Can Ask Us to Do</h3>
        <p style="margin:12px 0 20px;line-height:1.9;color:var(--muted)">
            You are in control of your information. You can ask us to:
        </p>
        <ul style="margin:0 0 24px 20px;color:var(--muted);line-height:2">
            <li><strong>Update your information</strong> — change your name, city, or contact details anytime in your profile</li>
            <li><strong>Delete your account</strong> — we will remove all your personal information from our system</li>
            <li><strong>See what we have</strong> — ask us what information we hold about you</li>
        </ul>
        <p style="margin:0 0 24px;line-height:1.9;color:var(--muted)">
            To make any of these requests, contact us at:
            <a href="contact.php" style="color:var(--primary)">our contact page</a>.
        </p>

        <h3>6. Cookies and Tracking</h3>
        <p style="margin:12px 0 24px;line-height:1.9;color:var(--muted)">
            Kasi Connect uses small pieces of data called "sessions" to remember that you are logged in
            while you browse the site. Think of it like a name tag you wear while you're in a shop —
            it helps us remember who you are so you don't have to keep logging in on every page.
            We do <strong>not</strong> use advertising trackers or share your browsing behaviour with
            third parties.
        </p>

        <h3>7. Children</h3>
        <p style="margin:12px 0 24px;line-height:1.9;color:var(--muted)">
            Kasi Connect is not intended for children under the age of 13. If you are under 13,
            please ask a parent or guardian to help you.
        </p>

        <h3>8. Changes to This Policy</h3>
        <p style="margin:12px 0 0;line-height:1.9;color:var(--muted)">
            If we ever change this privacy policy in a significant way, we will let you know by
            showing a notice on the website. Your continued use of Kasi Connect means you accept
            any updated policy.
        </p>

        <div style="background:var(--light);border-radius:var(--radius);padding:18px;margin-top:28px;text-align:center">
            <p style="color:var(--muted);font-size:.875rem">
                Questions about your privacy?
                <a href="contact.php" style="color:var(--primary)">Contact our support team</a>
            </p>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>