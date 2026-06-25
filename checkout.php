<?php
require_once 'includes/config.php';
checkSuspensionLive($conn);

if (!isLoggedIn()) redirect('login.php?redirect=checkout.php');

$pageTitle = 'Checkout';
$success   = false;
$error     = '';
$orderRef  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {

    $cartItems  = json_decode($_POST['cart_data'] ?? '[]', true) ?? [];
    $payMethod  = clean($conn, $_POST['payment_method']   ?? 'cash');
    $delivType  = clean($conn, $_POST['delivery_type']    ?? 'collection');
    $delivAddr  = clean($conn, $_POST['delivery_address'] ?? '');
    $contactNum = clean($conn, $_POST['contact_number']   ?? '');
    $buyerId    = (int)$_SESSION['userId'];
    $buyerCity  = clean($conn, $_SESSION['userCity']      ?? 'johannesburg');

    if (empty($cartItems)) {
        $error = 'Your cart is empty.';
    } elseif (empty($contactNum)) {
        $error = 'Please enter your contact number.';
    } else {
        // Calculate totals using VAT_RATE constant from config.php
        $subtotal  = 0;
        foreach ($cartItems as $item) {
            $subtotal += (float)($item['price'] ?? 0) * (int)($item['quantity'] ?? 1);
        }
        $vatAmount    = round($subtotal * VAT_RATE, 2);
        $totalWithVAT = round($subtotal + $vatAmount, 2);

        // Get seller from first valid product
        $sellerId = $buyerId;
        foreach ($cartItems as $item) {
            $pid = (int)($item['id'] ?? 0);
            if ($pid > 0) {
                $sRow = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT userId FROM products WHERE productId=$pid"));
                if ($sRow) { $sellerId = (int)$sRow['userId']; break; }
            }
        }

        $orderRef = makeReference('KC');
        $delivAddrSafe = $delivAddr;

        $conn->query("
            INSERT INTO orders
                (buyerId, sellerId, totalAmount, subtotalAmount, vatAmount,
                 orderStatus, paymentMethod, paymentStatus,
                 deliveryCity, deliveryAddress, referenceNumber, orderDate)
            VALUES
                ($buyerId, $sellerId, $totalWithVAT, $subtotal, $vatAmount,
                 'pending', '$payMethod', 'pending',
                 '$buyerCity', '$delivAddrSafe', '$orderRef', NOW())
        ");

        if ($conn->insert_id) {
            $orderId = $conn->insert_id;
            foreach ($cartItems as $item) {
                $pid   = (int)($item['id']       ?? 0);
                $qty   = (int)($item['quantity']  ?? 1);
                $price = (float)($item['price']   ?? 0);
                if ($pid <= 0) continue;
                $exists = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT productId FROM products WHERE productId=$pid"));
                if (!$exists) continue;
                $itemRef = makeReference('ITEM');
                $conn->query("INSERT INTO order_items (orderId,productId,quantity,priceAtPurchase,itemReference)
                              VALUES ($orderId,$pid,$qty,$price,'$itemRef')");
                $conn->query("UPDATE products SET stock_quantity=GREATEST(0,stock_quantity-$qty) WHERE productId=$pid");
            }
            $success = true;
        } else {
            $error = 'Order could not be placed. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="page-banner" style="padding:30px 0">
    <div class="container">
        <h1>Checkout</h1>
        <div class="breadcrumb">
            <a href="index.php">Home</a><span>›</span>
            <a href="cart.php">Cart</a><span>›</span>
            <span>Checkout</span>
        </div>
    </div>
</div>

<div class="container" style="padding:32px 20px">

    <?php if ($success): ?>
    <div class="alert alert-success" style="padding:28px">
        <h3 style="margin-bottom:10px">✅ Order Placed Successfully!</h3>
        <p>Order Reference: <strong style="color:var(--primary)"><?php echo htmlspecialchars($orderRef); ?></strong></p>
        <p style="margin-top:8px;color:var(--muted)">
            Contact the seller via Messages to arrange payment and collection/delivery.
        </p>
        <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
            <a href="orders.php" class="btn btn-primary">View My Orders</a>
            <a href="index.php" class="btn btn-secondary">Continue Shopping</a>
        </div>
    </div>
    <script>
        localStorage.removeItem('kc_cart');
        if(typeof Cart !== 'undefined'){ Cart.items=[]; Cart.updateBadge(); }
    </script>

    <?php elseif (!empty($error)): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST" id="checkoutForm">
        <input type="hidden" name="place_order" value="1">
        <input type="hidden" name="cart_data"   id="cartDataInput">

        <div class="checkout-layout">

            <!-- LEFT -->
            <div>

                <!-- Delivery -->
                <div class="checkout-section">
                    <h3>📦 Delivery Method</h3>
                    <div class="delivery-options">
                        <label class="delivery-opt active">
                            <input type="radio" name="delivery_type" value="collection" checked>
                            <div class="d-icon">🤝</div>
                            <div class="d-name">Collection</div>
                            <div class="d-desc">Collect from seller in your city</div>
                        </label>
                        <label class="delivery-opt">
                            <input type="radio" name="delivery_type" value="delivery">
                            <div class="d-icon">🚚</div>
                            <div class="d-name">Delivery</div>
                            <div class="d-desc">Within same city only</div>
                        </label>
                    </div>
                    <div id="addressSection" style="display:none;margin-top:14px">
                        <div class="form-group">
                            <label>Delivery Address</label>
                            <textarea name="delivery_address" class="form-control" rows="3"
                                      placeholder="Enter your full address"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Contact -->
                <div class="checkout-section">
                    <h3>👤 Your Details</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="customer_name" class="form-control" required
                                   value="<?php echo htmlspecialchars($_SESSION['userName'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Contact Number *</label>
                            <input type="tel" name="contact_number" class="form-control" required
                                   placeholder="0812345678">
                        </div>
                    </div>
                </div>

                <!-- Payment -->
                <div class="checkout-section">
                    <h3>💳 Payment Method</h3>
                    <div class="payment-methods">
                        <label class="pay-method active" onclick="selectPay(this,'cash')">
                            <input type="radio" name="payment_method" value="cash" checked>
                            <span class="pay-icon">💵</span>
                            <span class="pay-name">Cash</span>
                        </label>
                        <label class="pay-method" onclick="selectPay(this,'eft')">
                            <input type="radio" name="payment_method" value="eft">
                            <span class="pay-icon">🏦</span>
                            <span class="pay-name">EFT</span>
                        </label>
                        <label class="pay-method" onclick="selectPay(this,'mobile')">
                            <input type="radio" name="payment_method" value="mobile_money">
                            <span class="pay-icon">📱</span>
                            <span class="pay-name">Mobile</span>
                        </label>
                    </div>

                    <div id="note_cash" class="alert alert-info" style="margin-top:14px">
                        💵 <strong>Cash on Collection:</strong> Pay the seller when you meet. Agree on a safe public meeting point in your area.
                    </div>
                    <div id="note_eft" class="alert alert-info" style="display:none;margin-top:14px">
                        🏦 <strong>EFT / Bank Transfer:</strong> After ordering, the seller will message you their bank details. Use your order reference as payment reference.
                    </div>
                    <div id="note_mobile" class="alert alert-info" style="display:none;margin-top:14px">
                        📱 <strong>Mobile Money:</strong> After ordering, the seller will send their eWallet or MoMo number via Messages.
                    </div>
                </div>
            </div>

            <!-- RIGHT: Summary -->
            <div>
                <div class="order-summary-box">
                    <h3 style="margin-bottom:16px">Order Summary</h3>
                    <div id="summaryItems"></div>

                    <div style="border-top:1px solid var(--border);margin-top:14px;padding-top:14px">
                        <div class="summary-row">
                            <span>Subtotal (excl. VAT)</span>
                            <span id="summarySubtotal" class="summary-val">R 0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>VAT (15%)</span>
                            <span id="summaryVAT" class="summary-val">R 0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Delivery Fee</span>
                            <span style="color:var(--accent);font-weight:600">TBC with seller</span>
                        </div>
                        <div class="summary-row total"
                             style="border-top:2px solid var(--border);padding-top:10px;margin-top:6px">
                            <span>Total (incl. VAT)</span>
                            <span id="summaryTotal" class="summary-val">R 0.00</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:18px">
                        ✅ Place Order
                    </button>
                    <p style="font-size:.75rem;color:var(--muted);text-align:center;margin-top:10px">
                        By ordering you agree to our
                        <a href="pages/terms.php" target="_blank">Terms &amp; Conditions</a>.
                        Prices include 15% VAT.
                    </p>
                </div>
            </div>
        </div>
    </form>

    <script>
    var VAT = 0.15;

    document.addEventListener('DOMContentLoaded', function(){
        var items = JSON.parse(localStorage.getItem('kc_cart') || '[]');
        document.getElementById('cartDataInput').value = JSON.stringify(items);

        var listEl   = document.getElementById('summaryItems');
        var subtotal = 0;

        if(!items || !items.length){
            listEl.innerHTML = '<p style="color:var(--muted)">Cart is empty. <a href="products.php">Browse products</a></p>';
        } else {
            items.forEach(function(item){
                var price = parseFloat(item.price) || 0;
                var qty   = parseInt(item.quantity) || 1;
                var line  = price * qty;
                subtotal += line;
                listEl.innerHTML += '<div class="summary-row"><span style="font-size:.875rem">'
                    + (item.title||'Item') + ' × ' + qty
                    + '</span><span class="summary-val">R ' + line.toFixed(2) + '</span></div>';
            });
        }

        var vat   = subtotal * VAT;
        var total = subtotal + vat;

        document.getElementById('summarySubtotal').textContent = 'R ' + subtotal.toFixed(2);
        document.getElementById('summaryVAT').textContent      = 'R ' + vat.toFixed(2);
        document.getElementById('summaryTotal').textContent    = 'R ' + total.toFixed(2);
    });

    function selectPay(label, type){
        document.querySelectorAll('.pay-method').forEach(function(m){ m.classList.remove('active'); });
        label.classList.add('active');
        var r = label.querySelector('input[type=radio]');
        if(r) r.checked = true;
        ['cash','eft','mobile'].forEach(function(t){
            var el = document.getElementById('note_'+t);
            if(el) el.style.display = 'none';
        });
        var note = document.getElementById('note_'+type);
        if(note) note.style.display = 'block';
    }

    document.querySelectorAll('.delivery-opt').forEach(function(opt){
        opt.addEventListener('click',function(){
            document.querySelectorAll('.delivery-opt').forEach(function(o){ o.classList.remove('active'); });
            opt.classList.add('active');
            var r = opt.querySelector('input');
            if(r) r.checked = true;
            var addr = document.getElementById('addressSection');
            if(addr) addr.style.display = r && r.value==='delivery' ? 'block':'none';
        });
    });
    </script>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>