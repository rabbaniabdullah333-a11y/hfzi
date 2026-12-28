<?php
/**
 * Shopping Bag — AURA Luxury v3.0
 */
require_once __DIR__ . '/config/config.php';
$seo_title = 'Shopping Bag — ' . ($site_name ?? 'Rabbani Zone');
$seo_description = 'Review items in your shopping bag, apply promo codes, and proceed to secure checkout.';
$seo_robots = 'noindex, nofollow';
$seo_breadcrumbs = [['name' => 'Shopping Bag', 'url' => 'cart.php']];
require_once __DIR__ . '/includes/header.php';

$cart_items = [];
$subtotal   = 0.00;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $ids          = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND status = 'active'");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $prod) {
            $qty   = $_SESSION['cart'][$prod['id']];
            $price = $prod['sale_price'] ?: $prod['price'];
            $total = $price * $qty;
            $subtotal += $total;
            $cart_items[] = ['id'=>$prod['id'],'name'=>$prod['name'],'slug'=>$prod['slug'],'price'=>$price,'image_path'=>$prod['image_path'],'qty'=>$qty,'total'=>$total,'stock'=>$prod['stock']];
        }
    } catch (\Exception $e) { error_log($e->getMessage()); }
}
$cur = $currency ?? ($site_settings['currency'] ?? 'Rs');

// Coupon discount calculation (enforces min_spend)
$applied_coupon = $_SESSION['coupon'] ?? null;
$discount_amount = 0.00;
$coupon_min_unmet = false;
if ($applied_coupon) {
    $min_spend = floatval($applied_coupon['min_spend'] ?? 0);
    if ($min_spend > 0 && $subtotal < $min_spend) {
        $coupon_min_unmet = true;
    } elseif (!empty($applied_coupon['discount_type']) && $applied_coupon['discount_type'] === 'fixed') {
        $discount_amount = min($subtotal, floatval($applied_coupon['discount_value'] ?? 0));
    } elseif (!empty($applied_coupon['discount_percent'])) {
        $discount_amount = ($subtotal * floatval($applied_coupon['discount_percent'])) / 100;
    } elseif (!empty($applied_coupon['discount_value'])) {
        $discount_amount = ($subtotal * floatval($applied_coupon['discount_value'])) / 100;
    }
}
$grand_total = max(0, $subtotal - $discount_amount);
?>

<!-- ── PAGE HERO ── -->
<section class="page-hero page-hero-sm">
    <div class="page-hero-bg" style="background:linear-gradient(135deg,#07070a 0%,#0c0c12 50%,#07070a 100%);"></div>
    <div class="page-hero-overlay"></div>
    <div class="container page-hero-content">
        <span class="eyebrow-tag reveal"><i class="fa-solid fa-bag-shopping"></i> Your Selection</span>
        <h1 class="reveal reveal-delay-1">Shopping <em>Bag</em></h1>
        <p class="reveal reveal-delay-2">Review the masterpieces selected for your collection before proceeding to secure checkout.</p>
        <nav class="breadcrumb reveal reveal-delay-3">
            <a href="index.php">Home</a> <i class="fa-solid fa-chevron-right"></i> <span class="current">Shopping Bag</span>
        </nav>
    </div>
</section>

<!-- ── CART SECTION ── -->
<section class="cart-page-section">
    <div class="container">
        <?php if (!empty($cart_items)): ?>
        <div class="cart-page-header">
            <h1><?php echo count($cart_items); ?> Item<?php echo count($cart_items)>1?'s':''; ?> in Your Bag</h1>
            <span class="cart-count-badge"><?php echo count($cart_items); ?> Piece<?php echo count($cart_items)>1?'s':''; ?> Selected</span>
        </div>
        <div class="cart-main-grid">
            <!-- Table -->
            <div class="cart-table-wrap reveal">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Item Details</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                        <tr data-product-id="<?php echo $item['id']; ?>">
                            <td>
                                <div class="cart-item-info">
<a href="product.php?slug=<?php echo htmlspecialchars($item['slug']); ?>">
                                         <img src="<?php echo BASE_URL . htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" loading="lazy" onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'">
                                    </a>
                                    <div>
                                        <div class="cart-item-name"><a href="product.php?slug=<?php echo htmlspecialchars($item['slug']); ?>"><?php echo htmlspecialchars($item['name']); ?></a></div>
                                        <div class="cart-item-sku">SKU: <?php echo 'AURA-'.str_pad($item['id'],6,'0',STR_PAD_LEFT); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="cart-item-price"><?php echo $cur . ' ' . number_format($item['price'], 2); ?></td>
                            <td>
                                <div class="qty-input">
                                    <button type="button" class="qty-btn minus"><i class="fa-solid fa-minus"></i></button>
                                    <input type="number" value="<?php echo $item['qty']; ?>" min="1" max="<?php echo $item['stock']; ?>" readonly>
                                    <button type="button" class="qty-btn plus"><i class="fa-solid fa-plus"></i></button>
                                </div>
                            </td>
                            <td class="cart-item-price"><?php echo $cur . ' ' . number_format($item['total'], 2); ?></td>
                            <td>
                                <button type="button" class="cart-remove-btn" onclick="removeFromCart(<?php echo $item['id']; ?>)">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="padding:20px 24px;border-top:1px solid var(--border-color);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                    <a href="shop.php" class="btn btn-sm"><i class="fa-solid fa-arrow-left"></i> Continue Shopping</a>
                    <span style="font-size:.72rem;color:var(--text-muted);display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-rotate-right"></i> Prices updated in real time</span>
                </div>
            </div>
            <!-- Totals -->
            <div class="cart-totals-card reveal reveal-delay-1">
                <div class="cart-totals-title"><i class="fa-solid fa-receipt" style="color:var(--gold);margin-right:6px;"></i> Order Summary</div>
                <div class="cart-coupon">
                    <input type="text" placeholder="Coupon Code (e.g. RZONE10)" id="couponInput" value="<?php echo htmlspecialchars($applied_coupon['code'] ?? ''); ?>">
                    <button type="button" onclick="applyCoupon()" id="couponBtn">Apply</button>
                </div>
                <div class="cart-totals-row"><span class="label">Subtotal (<?php echo count($cart_items); ?> items)</span><span class="value"><?php echo $cur . ' ' . number_format($subtotal,2); ?></span></div>
                <?php if ($discount_amount > 0 && $applied_coupon): ?>
                <?php
                    $cLabel = (!empty($applied_coupon['discount_type']) && $applied_coupon['discount_type'] === 'fixed')
                        ? ($cur . ' ' . number_format(floatval($applied_coupon['discount_value']), 0) . ' off')
                        : (floatval($applied_coupon['discount_percent'] ?? $applied_coupon['discount_value'] ?? 0) . '%');
                ?>
                <div class="cart-totals-row" style="color:var(--gold);">
                    <span class="label">Coupon (<?php echo htmlspecialchars($applied_coupon['code']); ?> - <?php echo htmlspecialchars($cLabel); ?>)</span>
                    <span class="value">
                        -<?php echo $cur . ' ' . number_format($discount_amount, 2); ?>
                        <a href="javascript:void(0)" onclick="removeCoupon()" title="Remove coupon" aria-label="Remove coupon" style="color:#ef4444; margin-left:6px; font-size:0.75rem;"><i class="fa-solid fa-trash-can"></i></a>
                    </span>
                </div>
                <?php elseif ($coupon_min_unmet && $applied_coupon): ?>
                <div class="cart-totals-row" style="color:#f59e0b; font-size:0.78rem;">
                    <span class="label">Coupon <?php echo htmlspecialchars($applied_coupon['code']); ?> requires min spend <?php echo $cur . ' ' . number_format(floatval($applied_coupon['min_spend']), 0); ?></span>
                    <a href="javascript:void(0)" onclick="removeCoupon()" title="Remove coupon" style="color:#ef4444;"><i class="fa-solid fa-trash-can"></i></a>
                </div>
                <?php endif; ?>
                <div class="cart-totals-row"><span class="label">Delivery</span><span class="value" style="color:var(--success);">FREE <span style="font-size:.65rem;">(Insured)</span></span></div>
                <div class="cart-totals-row"><span class="label">Tax</span><span class="value">Included</span></div>
                <div class="cart-total-final">
                    <span class="total-label">Grand Total</span>
                    <span class="total-amount"><?php echo $cur . ' ' . number_format($grand_total,2); ?></span>
                </div>
                <a href="checkout.php" class="btn btn-solid btn-full" style="margin-bottom:12px;height:52px;justify-content:center;"><i class="fa-solid fa-lock"></i> Secure Checkout</a>
                <a href="shop.php" class="btn btn-full" style="height:44px;justify-content:center;"><i class="fa-solid fa-gem"></i> Continue Shopping</a>
                <div class="cart-trust-mini">
                    <div class="cart-trust-mini-item"><i class="fa-solid fa-shield-halved"></i> SSL Encrypted & Secure Checkout</div>
                    <div class="cart-trust-mini-item"><i class="fa-solid fa-truck-fast"></i> Free insured delivery on all orders</div>
                    <div class="cart-trust-mini-item"><i class="fa-solid fa-rotate-left"></i> 7-day hassle-free returns policy</div>
                    <div class="cart-trust-mini-item"><i class="fa-solid fa-certificate"></i> Certificate of Authenticity included</div>
                </div>
                <div style="margin-top:20px;padding-top:20px;border-top:1px solid var(--border-color);">
                    <div style="font-size:.6rem;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:10px;">We Accept</div>
                    <div class="payment-icons">
                        <span class="payment-icon"><i class="fa-brands fa-cc-visa"></i> Visa</span>
                        <span class="payment-icon"><i class="fa-brands fa-cc-mastercard"></i> MC</span>
                        <span class="payment-icon"><i class="fa-brands fa-cc-paypal"></i> PayPal</span>
                        <span class="payment-icon"><i class="fa-solid fa-money-bill-wave"></i> COD</span>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="cart-empty reveal">
            <div class="cart-empty-icon"><i class="fa-solid fa-bag-shopping"></i></div>
            <h2>Your Bag is Empty</h2>
            <p>You haven't selected any masterpieces yet. Explore our curated collections to find your perfect piece.</p>
            <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
                <a href="shop.php" class="btn btn-solid btn-lg"><i class="fa-solid fa-gem"></i> Explore Collections</a>
                <a href="index.php" class="btn btn-lg"><i class="fa-solid fa-house"></i> Back to Home</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var couponInput = document.getElementById('couponInput');
    if (couponInput) {
        couponInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyCoupon();
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
