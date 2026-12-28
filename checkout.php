<?php
/**
 * Checkout Processing Page — LUXE SHOP
 */
require_once __DIR__ . '/config/config.php';

// ── BUY NOW: inject product directly into cart ────────────────────────────────
if (isset($_GET['buynow']) && intval($_GET['buynow']) > 0) {
    $bn_id  = intval($_GET['buynow']);
    $bn_qty = max(1, intval($_GET['qty'] ?? 1));
    // Clear cart and set only this product
    $_SESSION['cart'] = [$bn_id => $bn_qty];
}

// Redirect if cart is empty and not viewing a successful order
$cart_is_empty = !isset($_SESSION['cart']) || empty($_SESSION['cart']);
if ($cart_is_empty && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit;
}


$cart_items = [];
$subtotal = 0.00;

// Grab cart contents safely (prevents empty IN () SQL error)
if (!empty($_SESSION['cart'])) {
    $ids = array_values(array_filter(array_map('intval', array_keys($_SESSION['cart']))));
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND status = 'active'");
        $stmt->execute($ids);
        $products = $stmt->fetchAll();

        foreach ($products as $prod) {
            $qty = max(1, intval($_SESSION['cart'][$prod['id']] ?? 1));
            $price = $prod['sale_price'] ?: $prod['price'];
            $subtotal += ($price * $qty);
            $cart_items[] = [
                'id' => $prod['id'],
                'name' => $prod['name'],
                'price' => $price,
                'qty' => $qty
            ];
        }
    }
}

// Calculate coupon discount (enforces min_spend)
$applied_coupon = $_SESSION['coupon'] ?? null;
$discount_amount = 0.00;
if ($applied_coupon) {
    $min_spend = floatval($applied_coupon['min_spend'] ?? 0);
    if ($min_spend <= 0 || $subtotal >= $min_spend) {
        if (!empty($applied_coupon['discount_type']) && $applied_coupon['discount_type'] === 'fixed') {
            $discount_amount = min($subtotal, floatval($applied_coupon['discount_value'] ?? 0));
        } elseif (!empty($applied_coupon['discount_percent'])) {
            $discount_amount = ($subtotal * floatval($applied_coupon['discount_percent'])) / 100;
        } elseif (!empty($applied_coupon['discount_value'])) {
            $discount_amount = ($subtotal * floatval($applied_coupon['discount_value'])) / 100;
        }
    }
}
$grand_total = max(0, $subtotal - $discount_amount);

$order_success = false;
$placed_order_id = null;
$error_message = '';

// Handle Checkout Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    // CSRF Check
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $error_message = 'Security authentication token expired. Please try again.';
    } else {
        $customer_name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        $country = sanitize($_POST['country'] ?? '');
        $payment_method = sanitize($_POST['payment_method'] ?? 'COD');

        if (empty($cart_items)) {
            $error_message = 'Your shopping bag is empty.';
        } elseif (empty($customer_name) || empty($email) || empty($phone) || empty($address) || empty($city) || empty($country)) {
            $error_message = 'Please complete all customer details.';
        } elseif (!filter_var(html_entity_decode($email, ENT_QUOTES, 'UTF-8'), FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Double check stock availability before executing transactions
                foreach ($cart_items as $item) {
                    $stock_check = $pdo->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
                    $stock_check->execute([$item['id']]);
                    $prod_stock = $stock_check->fetchColumn();

                    if ($prod_stock < $item['qty']) {
                        throw new \Exception("Product '{$item['name']}' has insufficient stock. Only {$prod_stock} left.");
                    }
                }

                // 2. Insert order header
                $user_id = $_SESSION['user_id'] ?? null;
                // Payment status is paid if Stripe/PayPal is mock completed, COD/wallets are pending
                $payment_status = ($payment_method === 'Stripe' || $payment_method === 'PayPal') ? 'paid' : 'pending';

                $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, email, phone, address, city, country, total_price, payment_method, payment_status, order_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$user_id, $customer_name, $email, $phone, $address, $city, $country, $grand_total, $payment_method, $payment_status]);
                $placed_order_id = $pdo->lastInsertId();

                // 3. Insert order items & reduce stock
                $item_insert = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
                $stock_deduct = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

                foreach ($cart_items as $item) {
                    $item_insert->execute([$placed_order_id, $item['id'], $item['name'], $item['price'], $item['qty']]);
                    $stock_deduct->execute([$item['qty'], $item['id']]);
                }

                // 4. Record dynamic Checkout Funnel completed stage
                track_checkout_stage($pdo, 'completed', $customer_name, $email, $phone, $placed_order_id);

                // 5. Record multi-touch marketing attribution
                record_order_attribution($pdo, $placed_order_id, $customer_name, $grand_total, $user_id);

                $pdo->commit();
                
                // Clear cart and coupon session
                $_SESSION['cart'] = [];
                unset($_SESSION['coupon']);
                $order_success = true;

            } catch (\Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Checkout error: ' . $e->getMessage());
                $error_message = $e->getMessage();
            }
        }
    }
}

$seo_title = 'Checkout — ' . ($site_name ?? 'Rabbani Zone');
$seo_description = 'Complete your order securely with SSL encrypted payment options and free insured delivery.';
$seo_robots = 'noindex, nofollow';
$seo_breadcrumbs = [['name' => 'Cart', 'url' => 'cart.php'], ['name' => 'Checkout', 'url' => 'checkout.php']];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding: 60px 20px; min-height: 70vh;">
    <!-- Title -->
    <div class="section-title" style="margin-top: 20px;">
        <h2>Checkout Securely</h2>
        <p>Finalize your selection by providing delivery details and choosing a payment gateway.</p>
    </div>

    <?php if ($order_success): ?>
        <!-- Order Confirmed Box -->
        <div style="background:var(--card-bg); border: 1px solid var(--gold); padding: 80px 20px; text-align:center; max-width:600px; margin: 0 auto 80px;">
            <i class="fa-regular fa-circle-check" style="font-size: 4rem; color: var(--gold); margin-bottom: 25px;"></i>
            <h3 style="text-transform: uppercase;">Order Confirmed</h3>
            <p style="color:var(--text-secondary); margin-bottom: 15px; font-size: 0.9rem;">Thank you for acquiring from AURA.</p>
            <p style="font-size:1.1rem; color:var(--gold); font-weight:600; margin-bottom:30px;">Your Order Reference is: #<?php echo str_pad($placed_order_id, 8, '0', STR_PAD_LEFT); ?></p>
            <a href="shop.php" class="btn btn-solid">Continue Collection</a>
        </div>
    <?php else: ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <form class="checkout-form" action="checkout.php" method="POST">
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

            <div class="checkout-grid">
                
                <!-- Shipping Address Form -->
                <div>
                    <h3 style="font-size: 1.1rem; text-transform: uppercase; margin-bottom: 25px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">Bespoke Delivery Details</h3>
                    
                    <div class="form-group">
                        <label for="co_name">Full Name</label>
                        <input type="text" id="co_name" name="name" required autocomplete="name" placeholder="e.g. Eleanor Vance">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="co_email">Email Address</label>
                            <input type="email" id="co_email" name="email" required autocomplete="email" placeholder="e.g. customer@luxury.com">
                        </div>
                        <div class="form-group">
                            <label for="co_phone">Phone Number</label>
                            <input type="tel" id="co_phone" name="phone" required autocomplete="tel" placeholder="e.g. +92 3XX XXXXXXX">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="co_address">Delivery Address</label>
                        <textarea id="co_address" name="address" rows="3" required autocomplete="street-address" placeholder="Street address, apartment, suite"></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="co_city">City</label>
                            <input type="text" id="co_city" name="city" required autocomplete="address-level2" placeholder="e.g. Islamabad">
                        </div>
                        <div class="form-group">
                            <label for="co_country">Country</label>
                            <input type="text" id="co_country" name="country" required autocomplete="country-name" placeholder="e.g. Pakistan">
                        </div>
                    </div>
                </div>

                <!-- Order Recap & Payment Methods -->
                <div>
                    <!-- Order Items Summary -->
                    <h3 style="font-size: 1.1rem; text-transform: uppercase; margin-bottom: 25px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">Selection Recap</h3>
                    <div style="background: #111; padding: 20px; border: 1px solid var(--border-color); margin-bottom: 30px;">
                        <?php foreach ($cart_items as $item): ?>
                            <div style="display:flex; justify-content:space-between; margin-bottom: 12px; font-size: 0.85rem;">
                                <span style="color:var(--text-secondary);"><?php echo htmlspecialchars($item['name']); ?> <strong style="color:#fff;">x<?php echo $item['qty']; ?></strong></span>
                                <span style="color:var(--gold);"><?php echo $currency . ' ' . number_format($item['price'] * $item['qty'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>

                        <div style="display:flex; justify-content:space-between; border-top: 1px solid var(--border-color); padding-top: 12px; margin-top: 12px; font-size: 0.85rem;">
                            <span style="color:var(--text-secondary);">Subtotal</span>
                            <span style="color:#fff;"><?php echo $currency . ' ' . number_format($subtotal, 2); ?></span>
                        </div>

                        <?php if ($discount_amount > 0 && $applied_coupon): ?>
                        <?php
                            $cLabel = (!empty($applied_coupon['discount_type']) && $applied_coupon['discount_type'] === 'fixed')
                                ? ($currency . ' ' . number_format(floatval($applied_coupon['discount_value']), 0) . ' off')
                                : (floatval($applied_coupon['discount_percent'] ?? $applied_coupon['discount_value'] ?? 0) . '%');
                        ?>
                        <div style="display:flex; justify-content:space-between; margin-top: 8px; font-size: 0.85rem; color:var(--gold);">
                            <span>Coupon (<?php echo htmlspecialchars($applied_coupon['code']); ?> - <?php echo htmlspecialchars($cLabel); ?>)</span>
                            <span>-<?php echo $currency . ' ' . number_format($discount_amount, 2); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div style="display:flex; justify-content:space-between; border-top: 1px solid var(--border-color); padding-top: 15px; margin-top: 15px; font-weight:600;">
                            <span>Total Acquisition Price</span>
                            <span style="color:var(--gold);"><?php echo $currency . ' ' . number_format($grand_total, 2); ?></span>
                        </div>
                    </div>

                    <!-- Payment Toggles -->
                    <h3 style="font-size: 1.1rem; text-transform: uppercase; margin-bottom: 20px; border-bottom:1px solid var(--border-color); padding-bottom:10px;">Payment Gateway</h3>
                    <div class="payment-options">
                        
                        <!-- COD -->
                        <div class="payment-method active">
                            <input type="radio" name="payment_method" value="COD" checked id="pay-cod">
                            <label for="pay-cod" style="display:inline; margin-bottom:0; cursor:pointer; font-weight:500;">
                                <i class="fa-solid fa-hand-holding-dollar" style="color:var(--gold); margin-right:10px;"></i> Cash on Delivery (COD)
                            </label>
                        </div>
                        <div id="cod-ui" class="payment-gateway-ui">
                            <p style="font-size:0.8rem; color:var(--text-secondary); padding:12px 0;">Pay with cash upon delivery. No additional fees.</p>
                        </div>

                        <!-- Credit Card (Stripe UI) -->
                        <div class="payment-method">
                            <input type="radio" name="payment_method" value="Stripe" id="pay-stripe">
                            <label for="pay-stripe" style="display:inline; margin-bottom:0; cursor:pointer; font-weight:500;">
                                <i class="fa-brands fa-cc-stripe" style="color:var(--gold); margin-right:10px;"></i> Credit Card (Stripe UI)
                            </label>
                        </div>
                        <div id="stripe-ui" class="payment-gateway-ui">
                            <div class="form-group">
                                <label>Card Number</label>
                                <input type="text" placeholder="•••• •••• •••• ••••" maxlength="19">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Expiry Date</label>
                                    <input type="text" placeholder="MM / YY" maxlength="5">
                                </div>
                                <div class="form-group">
                                    <label>CVC Security Code</label>
                                    <input type="text" placeholder="•••" maxlength="4">
                                </div>
                            </div>
                        </div>

                        <!-- PayPal UI -->
                        <div class="payment-method">
                            <input type="radio" name="payment_method" value="PayPal" id="pay-paypal">
                            <label for="pay-paypal" style="display:inline; margin-bottom:0; cursor:pointer; font-weight:500;">
                                <i class="fa-brands fa-paypal" style="color:var(--gold); margin-right:10px;"></i> PayPal Gateway
                            </label>
                        </div>
                        <div id="paypal-ui" class="payment-gateway-ui" style="text-align:center;">
                            <p style="font-size:0.8rem; color:var(--text-secondary); margin-bottom:15px;">Authorize acquisition via secure PayPal checkout popup.</p>
                            <button type="button" class="btn" style="background:#ffc439; color:#000; font-weight:bold; border:0; padding:10px 40px; display:inline-flex; align-items:center; gap:8px;">
                                <i class="fa-brands fa-paypal"></i> PayPal Checkout
                            </button>
                        </div>

                        <!-- JazzCash Wallet -->
                        <div class="payment-method">
                            <input type="radio" name="payment_method" value="JazzCash" id="pay-jazzcash">
                            <label for="pay-jazzcash" style="display:inline; margin-bottom:0; cursor:pointer; font-weight:500;">
                                <i class="fa-solid fa-wallet" style="color:var(--gold); margin-right:10px;"></i> JazzCash Mobile Wallet
                            </label>
                        </div>
                        <div id="jazzcash-ui" class="payment-gateway-ui">
                            <div class="form-group">
                                <label>JazzCash Account Number (Mobile)</label>
                                <input type="tel" placeholder="03xx xxxxxxx" maxlength="11">
                            </div>
                            <p style="font-size:0.75rem; color:var(--text-secondary);">You will receive a prompt on your phone to input your MPIN and confirm payment.</p>
                        </div>

                        <!-- EasyPaisa Wallet -->
                        <div class="payment-method">
                            <input type="radio" name="payment_method" value="EasyPaisa" id="pay-easypaisa">
                            <label for="pay-easypaisa" style="display:inline; margin-bottom:0; cursor:pointer; font-weight:500;">
                                <i class="fa-solid fa-mobile-screen-button" style="color:var(--gold); margin-right:10px;"></i> EasyPaisa Wallet
                            </label>
                        </div>
                        <div id="easypaisa-ui" class="payment-gateway-ui">
                            <div class="form-group">
                                <label>EasyPaisa Account Number (Mobile)</label>
                                <input type="tel" placeholder="03xx xxxxxxx" maxlength="11">
                            </div>
                            <p style="font-size:0.75rem; color:var(--text-secondary);">Confirm the notification on your EasyPaisa application to authorize processing.</p>
                        </div>

                    </div>

                    <!-- Submit -->
                    <button type="submit" name="place_order" class="btn btn-solid" style="width: 100%; margin-top: 30px; padding: 15px; font-size: 1rem;">Complete Acquisition</button>
                </div>

            </div>
        </form>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
