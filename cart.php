<?php
require_once 'includes/config.php';
checkSuspensionLive($conn);
$pageTitle = 'Shopping Cart';
include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>🛒 Shopping Cart</h1>
        <p id="cartItemCount" style="opacity:.8;margin-top:4px">Loading...</p>
    </div>
</div>

<div class="container">
    <div class="cart-layout">
        <!-- Cart Items -->
        <div class="cart-items-section">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
                <h3>Your Items</h3>
                <button onclick="Cart.clear()" class="btn btn-ghost btn-sm">Clear Cart</button>
            </div>
            <div id="cartItemsWrap">
                <div class="empty-state">
                    <span class="empty-icon">🛒</span>
                    <p>Loading cart...</p>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary-box">
            <h3>Order Summary</h3>
            <div class="summary-row"><span>Subtotal</span><span class="summary-val" id="cartSubtotal">R 0.00</span></div>
            <div class="summary-row"><span>Delivery</span><span style="color:var(--accent);font-weight:600">FREE (Local)</span></div>
            <div class="summary-row total"><span>Total</span><span class="summary-val" id="cartTotal">R 0.00</span></div>

            <a href="checkout.php" class="btn btn-primary btn-block btn-lg" style="margin-top:16px">
                Proceed to Checkout →
            </a>
            <a href="products.php" class="btn btn-ghost btn-block btn-sm" style="margin-top:10px">
                Continue Shopping
            </a>
        </div>
    </div>
</div>

<script>
// Render cart immediately after page loads
document.addEventListener('DOMContentLoaded', () => Cart.renderCartPage());
</script>

<?php include 'includes/footer.php'; ?>