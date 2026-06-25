<?php
require_once '../includes/config.php';
$pageTitle = 'Refund Policy';
include '../includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>Refund Policy</h1>
        <p style="opacity:.8">Last updated: June 2026</p>
    </div>
</div>

<div class="container" style="max-width:800px;padding:40px 20px">
    <div style="background:#fff;border-radius:var(--radius-lg);padding:36px;box-shadow:0 1px 6px rgba(0,0,0,.07)">

        <div class="alert alert-info" style="margin-bottom:28px">
            <strong>Simple summary:</strong> Because all payments on Kasi Connect go directly between buyers and sellers,
            refunds are processed directly by the seller — not by the platform. We facilitate the process and mediate
            disputes, but we do not hold or process money.
        </div>

        <h3>1. How Refunds Work</h3>
        <p style="margin:12px 0 20px;color:var(--muted);line-height:1.9">
            Kasi Connect is a Consumer-to-Consumer (C2C) marketplace. All payments are made directly from
            buyer to seller via cash, EFT, or mobile money. This means refunds are also processed directly
            from seller to buyer using the same payment method.
        </p>

        <h3 style="margin-top:24px">2. Eligible Refund Situations</h3>
        <p style="margin:12px 0 10px;color:var(--muted);line-height:1.9">You may be eligible for a refund if:</p>
        <ul style="margin:0 0 20px 20px;color:var(--muted);line-height:2">
            <li>The item received is significantly different from the description or photos</li>
            <li>The item arrived damaged and the seller was responsible for packaging</li>
            <li>The item was never received and delivery cannot be confirmed</li>
            <li>The seller agreed to a refund in the Messages system</li>
        </ul>

        <h3 style="margin-top:24px">3. How to Request a Refund</h3>
        <ol style="margin:12px 0 20px 20px;color:var(--muted);line-height:2.2">
            <li>First, contact the seller directly via <strong>Messages</strong> to explain the problem</li>
            <li>If the seller agrees, arrange the refund via the original payment method</li>
            <li>If the seller does not respond within 48 hours, use the <strong>Request Refund</strong> button in My Orders</li>
            <li>Admin will be notified and will mediate the dispute</li>
        </ol>

        <h3 style="margin-top:24px">4. Refund Timeframes</h3>
        <div style="margin:12px 0 20px">
            <div style="display:flex;justify-content:space-between;padding:10px 14px;background:var(--light);border-radius:8px;margin-bottom:8px;font-size:.875rem">
                <span style="color:var(--muted)">💵 Cash refund</span>
                <span style="font-weight:600">Immediate (in person)</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:10px 14px;background:var(--light);border-radius:8px;margin-bottom:8px;font-size:.875rem">
                <span style="color:var(--muted)">🏦 EFT refund</span>
                <span style="font-weight:600">1–3 business days</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:10px 14px;background:var(--light);border-radius:8px;font-size:.875rem">
                <span style="color:var(--muted)">📱 Mobile money refund</span>
                <span style="font-weight:600">Immediate to same day</span>
            </div>
        </div>

        <h3 style="margin-top:24px">5. Non-Refundable Situations</h3>
        <ul style="margin:12px 0 20px 20px;color:var(--muted);line-height:2">
            <li>Change of mind after collection or delivery has occurred</li>
            <li>Food and perishable items once collected</li>
            <li>Services that have already been rendered</li>
            <li>Items where the buyer did not inspect before paying (cash transactions)</li>
        </ul>

        <h3 style="margin-top:24px">6. Platform Role in Refunds</h3>
        <p style="margin:12px 0 20px;color:var(--muted);line-height:1.9">
            Kasi Connect does not hold funds and cannot issue refunds directly. Our role is to:
            provide the dispute resolution system, maintain the full message history between buyer and seller as evidence,
            mediate between parties through admin review, and suspend vendors who repeatedly refuse legitimate refunds.
        </p>

        <div style="background:var(--light);border-radius:var(--radius);padding:18px;text-align:center;margin-top:12px">
            <p style="color:var(--muted);font-size:.875rem">
                Need help with a refund?
                <a href="contact.php" style="color:var(--primary)">Contact our support team</a>
            </p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>