<?php
require_once '../includes/config.php';
$pageTitle = 'Help Centre';
include '../includes/header.php';
?>
<div class="page-banner"><div class="container"><h1>Help Centre</h1></div></div>
<div class="container" style="max-width:800px;padding:40px 20px">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:32px;box-shadow:0 1px 6px rgba(0,0,0,.07)">

        <?php
        $faqs = [
            ['How do I register?', 'Click Register at the top of the page. You only need a phone number — no email required. Choose whether you want to buy or sell.'],
            ['How do I list a product for sale?', 'First register as a Vendor. Then click "Add Product" in your dashboard. Fill in the product details and upload up to 5 photos.'],
            ['How does payment work?', 'You can choose between Cash on Collection, EFT bank transfer, or Mobile Money. Arrange with the seller when meeting to collect.'],
            ['Why can\'t I buy food from another city?', 'Food and perishable items are restricted to same-city transactions for freshness and practical logistics reasons.'],
            ['How do I contact a seller?', 'On any product page, click "Message Seller" to start a chat. You\'ll receive replies in your Messages section.'],
            ['What if I have a problem with an order?', 'Contact the seller directly through Messages. If unresolved, use our Contact Us page to report the issue.'],
            ['How do I change my city?', 'Click the city button in the top navigation bar and select your city from the popup.'],
        ];
        foreach ($faqs as $faq): ?>
        <details style="margin-bottom:14px;border:1px solid var(--border);border-radius:var(--radius);overflow:hidden">
            <summary style="padding:14px 18px;cursor:pointer;font-weight:600;list-style:none;background:var(--light)">❓ <?php echo $faq[0]; ?></summary>
            <p style="padding:14px 18px;color:var(--muted);line-height:1.8"><?php echo $faq[1]; ?></p>
        </details>
        <?php endforeach; ?>

        <div style="text-align:center;margin-top:24px">
            <p style="color:var(--muted)">Still need help?</p>
            <a href="contact.php" class="btn btn-primary" style="margin-top:10px">Contact Support</a>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>