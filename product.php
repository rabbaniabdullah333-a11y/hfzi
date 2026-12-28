<?php
/**
 * Product Detail Page — AURA Luxury Premium v3.0
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';

$slug = sanitize($_GET['slug'] ?? '');
$id   = intval($_GET['id'] ?? 0);
$is_404 = false;
$product = null;

if (!empty($slug)) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.slug = ? AND p.status = 'active' LIMIT 1
    ");
    $stmt->execute([$slug]);
    $product = $stmt->fetch();
} elseif ($id > 0) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.id = ? AND p.status = 'active' LIMIT 1
    ");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}

if (!$product) {
    $is_404 = true;
    $seo_title = 'Product Not Found — AURA Luxury';
    $seo_description = 'The requested product is no longer available or does not exist.';
    require_once __DIR__ . '/includes/header.php';
    echo "<div class='container' style='padding:120px 24px; text-align:center;'><h2>Product Not Found</h2><p style='color:var(--text-secondary);margin:16px 0;'>This item is currently unavailable.</p><a href='shop.php' class='btn'>Back to Shop</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Parse gallery images
$gallery = [];
if (!empty($product['gallery_images'])) {
    $gallery = json_decode($product['gallery_images'], true) ?: [];
}
array_unshift($gallery, $product['image_path']);
$gallery = array_unique($gallery);

// Fetch reviews
$reviews_stmt = $pdo->prepare("SELECT * FROM reviews WHERE product_id=? AND status='approved' ORDER BY id DESC");
$reviews_stmt->execute([$product['id']]);
$reviews = $reviews_stmt->fetchAll();
$avg_rating = count($reviews) ? array_sum(array_column($reviews,'rating')) / count($reviews) : 0;

// Fetch related products (same category)
$related = [];
try {
    $rs = $pdo->prepare("SELECT p.*, COALESCE(AVG(r.rating),0) AS avg_rating, COUNT(r.id) AS review_count
        FROM products p LEFT JOIN reviews r ON p.id=r.product_id AND r.status='approved'
        WHERE p.category_id=? AND p.id!=? AND p.status='active'
        GROUP BY p.id ORDER BY RAND() LIMIT 4");
    $rs->execute([$product['category_id'], $product['id']]);
    $related = $rs->fetchAll();
} catch(\Exception $e) { $related = []; }

// Handle review submission
$review_success = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $review_success = false;
    } else {
        $user_name = sanitize($_POST['user_name'] ?? '');
        $rating    = intval($_POST['rating'] ?? 5);
        $comment   = sanitize($_POST['comment'] ?? '');
        if (!empty($user_name) && !empty($comment) && $rating >= 1 && $rating <= 5) {
            try {
                $ins = $pdo->prepare("INSERT INTO reviews (product_id,user_name,rating,comment,status) VALUES (?,?,?,?,'approved')");
                $ins->execute([$product['id'], $user_name, $rating, $comment]);
                $review_success = true;
                $reviews_stmt->execute([$product['id']]);
                $reviews = $reviews_stmt->fetchAll();
                $avg_rating = count($reviews) ? array_sum(array_column($reviews,'rating')) / count($reviews) : 0;
            } catch(\Exception $e) { $review_success = false; }
        } else { $review_success = false; }
    }
}

// SEO: breadcrumbs, title, description
$brand_name = $site_name ?? ($site_settings['site_name'] ?? 'Rabbani Zone');
$seo_breadcrumbs = [
    ['name' => 'Shop', 'url' => 'shop.php']
];
if (!empty($product['category_name'])) {
    $seo_breadcrumbs[] = ['name' => $product['category_name'], 'url' => 'shop.php?category=' . ($product['category_slug'] ?? '')];
}
$seo_breadcrumbs[] = ['name' => $product['name'], 'url' => 'product.php?slug=' . $product['slug']];
$seo_title = htmlspecialchars($product['name']) . ' — ' . $brand_name;
$seo_description = strip_tags($product['short_description'] ?: ($product['name'] . ' — Buy online with 100% authenticity and nationwide delivery at ' . $brand_name . '.'));
$seo_image = (strpos($product['image_path'], 'http') === 0) ? $product['image_path'] : (BASE_URL . $product['image_path']);
$seo_type = 'product';

// Now include header (which runs seo.php with all variables set)
require_once __DIR__ . '/includes/header.php';

$cur = $currency ?? ($site_settings['currency'] ?? 'Rs');
$sale_pct = ($product['sale_price'] && $product['price'] > 0)
    ? round((($product['price'] - $product['sale_price']) / $product['price']) * 100) : 0;
$display_price = $product['sale_price'] ?: $product['price'];

if (!function_exists('renderStars')) {
    function renderStars(float $rating): string {
        $html = '<div class="stars">';
        for ($i = 1; $i <= 5; $i++) {
            if ($rating >= $i)           $html .= '<i class="fa-solid fa-star"></i>';
            elseif ($rating >= $i - 0.5) $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
            else                          $html .= '<i class="fa-regular fa-star" style="color:rgba(212,175,55,0.2);"></i>';
        }
        return $html . '</div>';
    }
}
?>

<div class="container">

    <!-- Breadcrumbs -->
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="index.php">Home</a>
        <i class="fa-solid fa-chevron-right"></i>
        <a href="shop.php">Shop</a>
        <?php if (!empty($product['category_name'])): ?>
        <i class="fa-solid fa-chevron-right"></i>
        <a href="shop.php?category=<?php echo htmlspecialchars($product['category_slug'] ?? ''); ?>">
            <?php echo htmlspecialchars($product['category_name']); ?>
        </a>
        <?php endif; ?>
        <i class="fa-solid fa-chevron-right"></i>
        <span class="current"><?php echo htmlspecialchars($product['name']); ?></span>
    </nav>

    <!-- Product Single -->
    <div class="product-single">

        <!-- ── Gallery Column ── -->
        <div class="product-gallery">
            <div class="main-image" id="mainImageWrap">
                <img id="view-target"
                     src="<?php echo BASE_URL . htmlspecialchars($product['image_path']); ?>"
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     loading="lazy"
                     onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'">
                <!-- Sale Badge on image -->
                <?php if ($sale_pct): ?>
                <div style="position:absolute; top:16px; left:16px; z-index:10;">
                    <span class="badge badge-sale">-<?php echo $sale_pct; ?>%</span>
                </div>
                <?php endif; ?>
            </div>

            <?php if (count($gallery) > 1): ?>
            <div class="gallery-thumbs" id="galleryThumbs">
                <?php foreach ($gallery as $index => $img): ?>
                <div class="thumb <?php echo $index === 0 ? 'active' : ''; ?>"
                     onclick="swapGalleryImage(this, '<?php echo BASE_URL . htmlspecialchars($img); ?>')"
                     role="button" tabindex="0" aria-label="View image <?php echo $index + 1; ?>">
                    <img src="<?php echo BASE_URL . htmlspecialchars($img); ?>"
                         alt="<?php echo htmlspecialchars($product['name']); ?> view <?php echo $index + 1; ?>"
                         onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'"
                         loading="lazy">
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Share Row -->
            <div style="display:flex; align-items:center; gap:12px; margin-top:8px;">
                <span style="font-size:0.68rem; letter-spacing:2px; text-transform:uppercase; color:var(--text-muted);">Share:</span>
                <a href="https://wa.me/?text=<?php echo urlencode('Check out ' . $product['name'] . ' on ' . ($site_name ?? 'Rabbani Zone') . ': ' . BASE_URL . 'product.php?slug=' . rawurlencode($product['slug'])); ?>"
                   target="_blank" rel="noopener noreferrer" style="color:#25d366; font-size:1.1rem;" aria-label="Share on WhatsApp">
                    <i class="fa-brands fa-whatsapp"></i>
                </a>
                <a href="javascript:void(0)" onclick="copyProductLink()"
                   style="color:var(--text-muted); font-size:1rem;" title="Copy link" aria-label="Copy link">
                    <i class="fa-solid fa-link"></i>
                </a>
            </div>
        </div>

        <!-- ── Info Column ── -->
        <div class="product-info">
            <span class="product-category">
                <a href="shop.php?category=<?php echo htmlspecialchars($product['category_slug'] ?? ''); ?>">
                    <?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?>
                </a>
            </span>

            <h1><?php echo htmlspecialchars($product['name']); ?></h1>

            <!-- Rating Row -->
            <div class="product-rating-row">
                <?php echo renderStars($avg_rating); ?>
                <span class="rating-text"><?php echo number_format($avg_rating, 1); ?> / 5.0</span>
                <a href="#reviews" class="rating-link"><?php echo count($reviews); ?> Reviews</a>
                <?php if ($product['stock'] > 0): ?>
                <span style="margin-left:auto; font-size:0.72rem; color:var(--success); font-weight:600;">
                    <i class="fa-solid fa-circle-check"></i> In Stock
                </span>
                <?php else: ?>
                <span style="margin-left:auto; font-size:0.72rem; color:var(--danger); font-weight:600;">
                    <i class="fa-solid fa-circle-xmark"></i> Out of Stock
                </span>
                <?php endif; ?>
            </div>

            <!-- Price -->
            <div class="price">
                <span class="current"><?php echo $cur . number_format((float)$display_price, 2); ?></span>
                <?php if ($product['sale_price']): ?>
                    <span class="old-price"><?php echo $cur . number_format((float)$product['price'], 2); ?></span>
                    <span class="save-badge">Save <?php echo $sale_pct; ?>%</span>
                <?php endif; ?>
            </div>

            <!-- Short Description -->
            <?php if (!empty($product['short_description'])): ?>
            <p class="product-short-desc"><?php echo $product['short_description']; ?></p>
            <?php endif; ?>

            <!-- Delivery Estimate -->
            <div class="delivery-estimate">
                <i class="fa-solid fa-truck-fast"></i>
                <div>
                    <strong>Estimated Delivery:</strong>
                    <?php
                    $today = new DateTime();
                    $min = clone $today; $min->modify('+2 weekdays');
                    $max = clone $today; $max->modify('+4 weekdays');
                    echo $min->format('D, d M') . ' – ' . $max->format('D, d M Y');
                    ?> (Pakistan)
                </div>
            </div>

            <!-- Available Exclusive Offers & Coupons Widget (Proper Working) -->
            <?php 
            $available_coupons = get_all_active_coupons(intval($product['id'] ?? 0), 4);
            if (!empty($available_coupons)): 
                $sess_coupon_code = $_SESSION['coupon']['code'] ?? '';
            ?>
            <div class="product-coupons-widget">
                <div class="pcw-header">
                    <span class="pcw-title">
                        <i class="fa-solid fa-tags"></i> Available Offers & Vouchers
                    </span>
                    <small style="color:var(--text-muted); font-size:0.75rem;">1-Click Automatic Redemption</small>
                </div>
                <div class="pcw-list">
                    <?php foreach ($available_coupons as $ac): 
                        $is_curr = (strtoupper($sess_coupon_code) === strtoupper($ac['code']));
                        $disc_str = ($ac['discount_type'] === 'percentage') 
                            ? intval($ac['discount_value']) . '% OFF' 
                            : 'Flat ' . $cur . ' ' . number_format($ac['discount_value'], 0) . ' OFF';
                        
                        // Calculate potential savings on this specific product
                        $potential_savings = 0;
                        if ($ac['discount_type'] === 'percentage') {
                            $potential_savings = ($display_price * $ac['discount_value']) / 100;
                        } else {
                            $potential_savings = min($display_price, $ac['discount_value']);
                        }
                    ?>
                    <div class="pcw-item <?php echo $is_curr ? 'active' : ''; ?>" data-coupon-code="<?php echo htmlspecialchars($ac['code']); ?>">
                        <div class="pcw-info">
                            <div class="pcw-code-row">
                                <strong class="pcw-code"><?php echo htmlspecialchars($ac['code']); ?></strong>
                                <span class="pcw-save"><?php echo $disc_str; ?></span>
                            </div>
                            <span class="pcw-desc">
                                Save ~<?php echo $cur . ' ' . number_format($potential_savings, 0); ?> on this piece
                                <?php if ($ac['min_spend'] > 0): ?> · Min spend <?php echo $cur . number_format($ac['min_spend'], 0); ?><?php endif; ?>
                            </span>
                        </div>
                        <button type="button" class="pcw-apply-btn" onclick="applyProductCardCoupon('<?php echo htmlspecialchars($ac['code']); ?>', event, this)">
                            <?php if ($is_curr): ?>
                                <i class="fa-solid fa-check"></i> Applied
                            <?php else: ?>
                                <i class="fa-solid fa-bolt-lightning"></i> Apply
                            <?php endif; ?>
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Cart Controls -->
            <div class="cart-controls" id="cartControls">
                <div class="qty-input">
                    <button type="button" class="qty-btn minus" aria-label="Decrease quantity">
                        <i class="fa-solid fa-minus"></i>
                    </button>
                    <input type="number" id="product-qty"
                           value="1" min="1"
                           max="<?php echo $product['stock']; ?>"
                           readonly aria-label="Quantity">
                    <button type="button" class="qty-btn plus" aria-label="Increase quantity">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                </div>

                <?php if ($product['stock'] > 0): ?>
                    <button class="btn btn-solid" onclick="triggerAddToCart(<?php echo $product['id']; ?>)" id="mainATC">
                        <i class="fa-solid fa-bag-shopping"></i> Add to Bag
                    </button>
                    <button class="btn-wishlist cart-controls"
                            style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;border:1px solid var(--border-color);border-radius:4px;background:none;color:var(--text-secondary);font-size:1.1rem;cursor:pointer;transition:var(--transition);flex-shrink:0;"
                            id="productWishlistBtn"
                            onclick="toggleWishlist(<?php echo $product['id']; ?>, this)"
                            aria-label="Add to Wishlist">
                        <i class="fa-solid fa-heart"></i>
                    </button>
                <?php else: ?>
                    <button class="btn" style="border-color:var(--border-color);color:var(--text-muted);cursor:not-allowed;flex:1;" disabled>
                        <i class="fa-solid fa-circle-xmark"></i> Out of Stock
                    </button>
                <?php endif; ?>
            </div>

            <!-- Buy Now -->
            <?php if ($product['stock'] > 0): ?>
            <a href="checkout.php?buynow=<?php echo $product['id']; ?>&qty=1"
               class="btn-buy-now" id="buyNowBtn">
                <i class="fa-solid fa-bolt"></i> Buy Now — Instant Checkout
            </a>
            <?php endif; ?>

            <!-- WhatsApp Enquiry -->
            <a href="https://wa.me/923477128889?text=Hello%20AURA%2C%20I%20am%20interested%20in%20%22<?php echo urlencode($product['name']); ?>%22%20(SKU%3A%20AURA-<?php echo str_pad($product['id'],6,'0',STR_PAD_LEFT); ?>)"
               target="_blank" rel="noopener"
               style="display:inline-flex;align-items:center;gap:8px;font-size:0.78rem;color:#25d366;margin-bottom:20px;transition:var(--transition);"
               onmouseenter="this.style.opacity='0.8'"
               onmouseleave="this.style.opacity='1'">
                <i class="fa-brands fa-whatsapp"></i>
                Enquire via WhatsApp about this item
            </a>

            <!-- Inline Trust Badges -->
            <div class="product-trust-badges">
                <div class="product-trust-item">
                    <i class="fa-solid fa-shield-halved"></i>
                    <div>
                        <strong style="display:block; font-size:0.75rem;">100% Authentic</strong>
                        <span>Certified genuine</span>
                    </div>
                </div>
                <div class="product-trust-item">
                    <i class="fa-solid fa-rotate-left"></i>
                    <div>
                        <strong style="display:block; font-size:0.75rem;">7-Day Returns</strong>
                        <span>Easy return policy</span>
                    </div>
                </div>
                <div class="product-trust-item">
                    <i class="fa-solid fa-lock"></i>
                    <div>
                        <strong style="display:block; font-size:0.75rem;">Secure Checkout</strong>
                        <span>SSL encrypted</span>
                    </div>
                </div>
            </div>

            <!-- Product Meta -->
            <div style="margin-top:16px;">
                <div class="product-meta-item">
                    <span class="meta-label">SKU:</span>
                    <span class="meta-value">AURA-<?php echo str_pad($product['id'],6,'0',STR_PAD_LEFT); ?></span>
                </div>
                <div class="product-meta-item">
                    <span class="meta-label">Availability:</span>
                    <span class="meta-value <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-stock'; ?>">
                        <?php echo $product['stock'] > 0 ? 'In Stock (' . $product['stock'] . ' units)' : 'Out of Stock'; ?>
                    </span>
                </div>
                <?php if (!empty($product['category_name'])): ?>
                <div class="product-meta-item">
                    <span class="meta-label">Category:</span>
                    <span class="meta-value">
                        <a href="shop.php?category=<?php echo htmlspecialchars($product['category_slug'] ?? ''); ?>"
                           style="color:var(--gold);"><?php echo htmlspecialchars($product['category_name']); ?></a>
                    </span>
                </div>
                <?php endif; ?>
                <?php if ($product['stock'] > 0 && $product['stock'] <= 5): ?>
                <div class="product-meta-item">
                    <span style="color:#ff9f1c; font-size:0.8rem; font-weight:600;">
                        <i class="fa-solid fa-fire"></i>
                        Only <?php echo $product['stock']; ?> left! Order soon before it sells out.
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Product Tabs: Description / Specs / Shipping / FAQ -->
            <div class="product-tabs">
                <div class="tabs-nav" role="tablist">
                    <button class="tab-btn active" role="tab" onclick="switchTab(event,'tab-desc')" aria-selected="true">Description</button>
                    <button class="tab-btn" role="tab" onclick="switchTab(event,'tab-specs')" aria-selected="false">Specifications</button>
                    <button class="tab-btn" role="tab" onclick="switchTab(event,'tab-shipping')" aria-selected="false">Shipping</button>
                    <button class="tab-btn" role="tab" onclick="switchTab(event,'tab-faq')" aria-selected="false">FAQ</button>
                </div>

                <!-- Description Tab -->
                <div class="tab-content active" id="tab-desc" role="tabpanel">
                    <div style="font-size:0.88rem; color:var(--text-secondary); line-height:1.9;">
                        <?php echo !empty($product['description']) ? $product['description'] : '<p>' . htmlspecialchars($product['short_description'] ?? '') . '</p>'; ?>
                    </div>
                </div>

                <!-- Specs Tab -->
                <div class="tab-content" id="tab-specs" role="tabpanel">
                    <table class="specs-table">
                        <tr><td>Product Name</td><td><?php echo htmlspecialchars($product['name']); ?></td></tr>
                        <tr><td>SKU</td><td>AURA-<?php echo str_pad($product['id'],6,'0',STR_PAD_LEFT); ?></td></tr>
                        <tr><td>Category</td><td><?php echo htmlspecialchars($product['category_name'] ?? 'General'); ?></td></tr>
                        <tr><td>Stock</td><td><?php echo $product['stock'] > 0 ? $product['stock'] . ' units available' : 'Out of Stock'; ?></td></tr>
                        <tr><td>Price</td><td><?php echo $cur . number_format((float)$product['price'], 2); ?></td></tr>
                        <?php if ($product['sale_price']): ?><tr><td>Sale Price</td><td><?php echo $cur . number_format((float)$product['sale_price'], 2); ?></td></tr><?php endif; ?>
                        <tr><td>Average Rating</td><td><?php echo number_format($avg_rating, 1); ?> / 5.0 (<?php echo count($reviews); ?> reviews)</td></tr>
                        <tr><td>Certificate</td><td>Included — AURA Certificate of Authenticity</td></tr>
                        <tr><td>Warranty</td><td>1 Year Craftsmanship Warranty</td></tr>
                    </table>
                </div>

                <!-- Shipping Tab -->
                <div class="tab-content" id="tab-shipping" role="tabpanel">
                    <div style="font-size:0.88rem; color:var(--text-secondary); line-height:1.9;">
                        <p><strong style="color:var(--text-primary);">🇵🇰 Pakistan:</strong> 2–4 business days via insured courier. Free on orders above PKR 50,000.</p>
                        <p><strong style="color:var(--text-primary);">🌍 International:</strong> 5–10 business days via DHL Express. All orders are fully insured and discreetly packaged.</p>
                        <p><strong style="color:var(--text-primary);">📦 Packaging:</strong> Every AURA piece is presented in our signature presentation box with certificate, care guide, and AURA ribbon.</p>
                        <p><strong style="color:var(--text-primary);">↩️ Returns:</strong> 7-day hassle-free returns on unworn items. Custom/bespoke pieces are non-returnable. Refunds processed within 3–5 business days.</p>
                    </div>
                </div>

                <!-- FAQ Tab -->
                <div class="tab-content" id="tab-faq" role="tabpanel">
                    <div class="faq-list" id="productFAQ">
                        <div class="faq-item">
                            <button class="faq-question" onclick="toggleFAQ(this)" aria-expanded="false">
                                Is this product 100% authentic? <i class="fa-solid fa-plus"></i>
                            </button>
                            <div class="faq-answer">
                                <div class="faq-answer-inner">Yes, absolutely. Every AURA product comes with an official Certificate of Authenticity, individually numbered and verifiable. We source only from certified manufacturers and ateliers.</div>
                            </div>
                        </div>
                        <div class="faq-item">
                            <button class="faq-question" onclick="toggleFAQ(this)" aria-expanded="false">
                                Can I request a bespoke/custom version? <i class="fa-solid fa-plus"></i>
                            </button>
                            <div class="faq-answer">
                                <div class="faq-answer-inner">Yes! We offer fully bespoke commission services for jewelry, watches and leather goods. Contact us via WhatsApp (03477128889) or our contact form. Lead time: 4–12 weeks depending on complexity.</div>
                            </div>
                        </div>
                        <div class="faq-item">
                            <button class="faq-question" onclick="toggleFAQ(this)" aria-expanded="false">
                                What payment methods do you accept? <i class="fa-solid fa-plus"></i>
                            </button>
                            <div class="faq-answer">
                                <div class="faq-answer-inner">We accept Visa, Mastercard, Bank Transfer, and Cash on Delivery (Pakistan only). Installment plans are available on request for orders above PKR 25,000.</div>
                            </div>
                        </div>
                        <div class="faq-item">
                            <button class="faq-question" onclick="toggleFAQ(this)" aria-expanded="false">
                                What is your return and refund policy? <i class="fa-solid fa-plus"></i>
                            </button>
                            <div class="faq-answer">
                                <div class="faq-answer-inner">We offer 7-day returns on unworn, undamaged items in original packaging. Custom/bespoke orders are non-returnable. Refunds are processed within 3–5 business days of receiving the returned item.</div>
                            </div>
                        </div>
                        <div class="faq-item">
                            <button class="faq-question" onclick="toggleFAQ(this)" aria-expanded="false">
                                Do you ship internationally? <i class="fa-solid fa-plus"></i>
                            </button>
                            <div class="faq-answer">
                                <div class="faq-answer-inner">Yes, we ship to 48+ countries worldwide via DHL Express. International orders are fully insured. Delivery takes 5–10 business days. International shipping rates are calculated at checkout.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div><!-- /.product-single -->
</div><!-- /.container -->

<!-- ============================================================
     PRODUCT VIDEO SHOWCASE
     ============================================================ -->
<section style="padding:70px 0; background:var(--dark-bg2); border-top:1px solid var(--border-color);">
    <div class="container">
        <div class="section-title">
            <span class="eyebrow">In Motion</span>
            <h2>Product <em>Showcase</em></h2>
            <p>Observe the craftsmanship and visual essence of this piece in motion.</p>
        </div>
        <div style="position:relative; max-width:900px; margin:0 auto; border-radius:var(--card-radius); overflow:hidden; border:1px solid var(--border-color); box-shadow:var(--shadow-float);">
            <?php if (!empty($product['video_path'])): ?>
            <video controls preload="metadata"
                   style="width:100%; display:block; background:#000;"
                   poster="<?php echo BASE_URL . htmlspecialchars($product['image_path']); ?>">
                <source src="<?php echo BASE_URL . htmlspecialchars($product['video_path']); ?>" type="video/mp4">
            </video>
            <?php else: ?>
            <video controls preload="metadata"
                   style="width:100%; display:block; background:#000;"
                   poster="<?php echo BASE_URL . htmlspecialchars($product['image_path']); ?>">
                <source src="https://assets.mixkit.co/videos/preview/mixkit-close-up-of-a-luxury-watch-clockwork-40013-large.mp4" type="video/mp4">
            </video>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     RELATED PRODUCTS
     ============================================================ -->
<?php if (!empty($related)): ?>
<section style="padding:80px 0; background:var(--dark-bg);">
    <div class="container">
        <div class="section-title">
            <span class="eyebrow">You May Also Like</span>
            <h2>Related <em>Pieces</em></h2>
        </div>
        <div class="products-grid" style="grid-template-columns:repeat(auto-fill,minmax(240px,1fr));">
            <?php foreach ($related as $prod): ?>
            <div class="product-card reveal">
                <div class="product-image">
                    <div class="product-badges">
                        <?php if ($prod['sale_price']): ?>
                        <span class="product-badge badge-sale">Sale</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-actions">
                        <button class="product-action-btn" onclick="toggleWishlist(<?php echo $prod['id']; ?>, this)" title="Wishlist"><i class="fa-solid fa-heart"></i></button>
                        <button class="product-action-btn" onclick="openQuickView(<?php echo $prod['id']; ?>)" title="Quick View"><i class="fa-solid fa-eye"></i></button>
                    </div>
                    <a href="product.php?slug=<?php echo htmlspecialchars($prod['slug']); ?>">
                        <img src="<?php echo BASE_URL . htmlspecialchars($prod['image_path']); ?>"
                             alt="<?php echo htmlspecialchars($prod['name']); ?>"
                             loading="lazy"
                             onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'">
                    </a>
                    <button class="product-quick-add" onclick="addToCart(<?php echo $prod['id']; ?>)">
                        <i class="fa-solid fa-bag-shopping"></i><span>Add to Bag</span>
                    </button>
                </div>
                <div class="product-details">
                    <div class="product-rating">
                        <?php
                        $rs = (float)($prod['avg_rating'] ?? 0);
                        echo '<div class="stars">';
                        for ($i=1;$i<=5;$i++) echo $rs>=$i?'<i class="fa-solid fa-star"></i>':($rs>=$i-0.5?'<i class="fa-solid fa-star-half-stroke"></i>':'<i class="fa-regular fa-star" style="color:rgba(212,175,55,0.2);"></i>');
                        echo '</div>';
                        ?><span class="rating-count">(<?php echo (int)($prod['review_count']??0); ?>)</span>
                    </div>
                    <h3 class="product-title"><a href="product.php?slug=<?php echo htmlspecialchars($prod['slug']); ?>"><?php echo htmlspecialchars($prod['name']); ?></a></h3>
                    <div class="product-price">
                        <span class="current"><?php echo $cur . number_format((float)($prod['sale_price']?:$prod['price']),2); ?></span>
                        <?php if ($prod['sale_price']): ?><span class="old-price"><?php echo $cur . number_format((float)$prod['price'],2); ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="product-card-footer">
                    <button class="btn btn-solid" onclick="addToCart(<?php echo $prod['id']; ?>)">
                        <i class="fa-solid fa-bag-shopping"></i> Add to Bag
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ============================================================
     REVIEWS SECTION
     ============================================================ -->
<section id="reviews" style="padding:80px 0; background:var(--dark-bg2); border-top:1px solid var(--border-color);">
    <div class="container">
        <div class="section-title">
            <span class="eyebrow">Verified Purchases</span>
            <h2>Collector <em>Feedback</em></h2>
            <p>Authenticated testimonials from verified buyers of this piece.</p>
        </div>

        <!-- Rating Summary -->
        <div class="glass-gold" style="padding:32px; border-radius:var(--card-radius); margin-bottom:40px; display:flex; align-items:center; gap:40px; flex-wrap:wrap;">
            <div style="text-align:center; flex-shrink:0;">
                <div style="font-family:var(--font-accent); font-size:4rem; color:var(--gold); line-height:1;">
                    <?php echo number_format($avg_rating,1); ?>
                </div>
                <?php echo renderStars($avg_rating); ?>
                <div style="font-size:0.75rem; color:var(--text-muted); margin-top:6px;"><?php echo count($reviews); ?> reviews</div>
            </div>
            <div style="flex:1; min-width:200px;">
                <?php
                $breakdown = [5=>0,4=>0,3=>0,2=>0,1=>0];
                foreach ($reviews as $r) $breakdown[(int)$r['rating']] = ($breakdown[(int)$r['rating']] ?? 0) + 1;
                $total = max(1, count($reviews));
                for ($star = 5; $star >= 1; $star--):
                    $pct = round(($breakdown[$star] / $total) * 100);
                ?>
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
                    <span style="font-size:0.72rem; color:var(--text-muted); width:12px;"><?php echo $star; ?></span>
                    <i class="fa-solid fa-star" style="color:var(--gold); font-size:0.7rem;"></i>
                    <div style="flex:1; height:6px; background:rgba(255,255,255,0.06); border-radius:3px; overflow:hidden;">
                        <div style="height:100%; width:<?php echo $pct; ?>%; background:var(--grad-gold); border-radius:3px;"></div>
                    </div>
                    <span style="font-size:0.72rem; color:var(--text-muted); width:32px;"><?php echo $breakdown[$star]; ?></span>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Reviews Grid -->
        <div class="reviews-grid">
            <?php if (!empty($reviews)): ?>
            <?php foreach ($reviews as $rev): ?>
            <div class="review-card reveal">
                <div class="review-avatar" style="background:var(--grad-gold);">
                    <?php echo strtoupper(substr($rev['user_name'],0,1)); ?>
                </div>
                <div class="review-header">
                    <span class="reviewer-name"><?php echo htmlspecialchars($rev['user_name']); ?></span>
                    <span class="verified-badge"><i class="fa-solid fa-circle-check"></i> Verified</span>
                </div>
                <?php echo renderStars((float)$rev['rating']); ?>
                <p class="review-text">"<?php echo htmlspecialchars($rev['comment']); ?>"</p>
                <small style="color:var(--text-muted); font-size:0.7rem;">
                    <?php echo date('M d, Y', strtotime($rev['created_at'])); ?>
                </small>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div style="grid-column:span 3; text-align:center; padding:40px; color:var(--text-muted);">
                <i class="fa-solid fa-star" style="font-size:2rem; opacity:0.2; margin-bottom:12px; display:block;"></i>
                No reviews yet. Be the first to share your experience.
            </div>
            <?php endif; ?>
        </div>

        <!-- Write Review Form -->
        <div class="glass-card" style="padding:40px; border-radius:var(--card-radius); margin-top:40px;">
            <h3 style="font-size:1.2rem; margin-bottom:24px; text-transform:uppercase; letter-spacing:2px;">Write A Review</h3>

            <?php if ($review_success === true): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> Your review was submitted successfully. Thank you!</div>
            <?php elseif ($review_success === false): ?>
            <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> Please fill in all fields correctly.</div>
            <?php endif; ?>

            <form action="product.php?slug=<?php echo htmlspecialchars($product['slug']); ?>" method="POST" novalidate>
                <?php echo csrf_field(); ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="review_name">Your Name *</label>
                        <input type="text" id="review_name" name="user_name" required placeholder="e.g. Ahmed Khan">
                    </div>
                    <div class="form-group">
                        <label>Your Rating *</label>
                        <!-- Star Click Rating -->
                        <div id="starRater" style="display:flex; gap:6px; font-size:1.4rem; cursor:pointer; margin-top:4px;">
                            <?php for($s=1;$s<=5;$s++): ?>
                            <i class="fa-regular fa-star" data-val="<?php echo $s; ?>"
                               style="color:rgba(212,175,55,0.3); transition:var(--transition);"
                               onmouseover="hoverStars(<?php echo $s; ?>)"
                               onmouseout="resetStars()"
                               onclick="selectStar(<?php echo $s; ?>)"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" value="5">
                    </div>
                </div>
                <div class="form-group">
                    <label for="review_comment">Your Review *</label>
                    <textarea id="review_comment" name="comment" rows="5"
                              required placeholder="Share your experience with this AURA piece…"></textarea>
                </div>
                <button type="submit" name="submit_review" class="btn btn-solid" style="padding:12px 36px;">
                    <i class="fa-solid fa-paper-plane"></i> Submit Review
                </button>
            </form>
        </div>
    </div>
</section>

<!-- ============================================================
     STICKY ADD TO CART BAR
     ============================================================ -->
<?php if ($product['stock'] > 0): ?>
<div class="sticky-atc-bar" id="stickyATC" role="complementary" aria-label="Quick add to cart">
    <div class="container sticky-atc-inner">
        <div class="sticky-atc-info">
            <img class="sticky-atc-img"
                 src="<?php echo BASE_URL . htmlspecialchars($product['image_path']); ?>"
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 loading="lazy"
                 onerror="this.style.display='none'">
            <div>
                <div class="sticky-atc-name"><?php echo htmlspecialchars($product['name']); ?></div>
                <div class="sticky-atc-price"><?php echo $cur . number_format((float)$display_price, 2); ?></div>
            </div>
        </div>
        <div class="sticky-atc-actions">
            <?php echo renderStars($avg_rating); ?>
            <button class="btn btn-solid" onclick="addToCart(<?php echo $product['id']; ?>)">
                <i class="fa-solid fa-bag-shopping"></i> Add to Bag
            </button>
            <a href="checkout.php?buynow=<?php echo $product['id']; ?>&qty=1"
               class="btn">
                <i class="fa-solid fa-bolt"></i> Buy Now
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ============================================================
     PRODUCT PAGE JAVASCRIPT
     ============================================================ -->
<script>
// Gallery swap
function swapGalleryImage(thumb, src) {
    document.getElementById('view-target').src = src;
    document.querySelectorAll('#galleryThumbs .thumb').forEach(function(t) { t.classList.remove('active'); });
    thumb.classList.add('active');
}

// Trigger add to cart with qty
function triggerAddToCart(productId) {
    var qty = parseInt(document.getElementById('product-qty').value) || 1;
    var btn = document.getElementById('mainATC');
    addToCart(productId, qty, btn);
}

// Tabs
function switchTab(e, tabId) {
    document.querySelectorAll('.tab-btn').forEach(function(b) {
        b.classList.remove('active');
        b.setAttribute('aria-selected', 'false');
    });
    document.querySelectorAll('.tab-content').forEach(function(c) { c.classList.remove('active'); });
    e.currentTarget.classList.add('active');
    e.currentTarget.setAttribute('aria-selected', 'true');
    var tab = document.getElementById(tabId);
    if (tab) tab.classList.add('active');
}

// FAQ accordion
function toggleFAQ(btn) {
    var item = btn.closest('.faq-item');
    var isOpen = item.classList.contains('open');
    document.querySelectorAll('#productFAQ .faq-item').forEach(function(i) { i.classList.remove('open'); });
    if (!isOpen) { item.classList.add('open'); btn.setAttribute('aria-expanded','true'); }
    else btn.setAttribute('aria-expanded','false');
}

// Star rater for review form
var selectedRating = 5;
function hoverStars(n) {
    document.querySelectorAll('#starRater i').forEach(function(star, i) {
        star.className = i < n ? 'fa-solid fa-star' : 'fa-regular fa-star';
        star.style.color = i < n ? 'var(--gold)' : 'rgba(212,175,55,0.3)';
    });
}
function resetStars() {
    document.querySelectorAll('#starRater i').forEach(function(star, i) {
        star.className = i < selectedRating ? 'fa-solid fa-star' : 'fa-regular fa-star';
        star.style.color = i < selectedRating ? 'var(--gold)' : 'rgba(212,175,55,0.3)';
    });
}
function selectStar(n) {
    selectedRating = n;
    document.getElementById('ratingInput').value = n;
    resetStars();
}
selectStar(5); // Default 5 stars

// Sticky ATC bar
var stickyATC = document.getElementById('stickyATC');
var cartControls = document.getElementById('cartControls');
if (stickyATC && cartControls) {
    window.addEventListener('scroll', function() {
        var rect = cartControls.getBoundingClientRect();
        if (rect.bottom < 0) {
            stickyATC.classList.add('visible');
        } else {
            stickyATC.classList.remove('visible');
        }
    }, { passive: true });
}

// Copy product link
function copyProductLink() {
    navigator.clipboard.writeText(window.location.href).then(function() {
        showNotification('Link copied to clipboard!', 'success');
    });
}

// Init wishlist button state
(function() {
    var wl = JSON.parse(localStorage.getItem('aura_wishlist') || '[]');
    var btn = document.getElementById('productWishlistBtn');
    if (btn && wl.includes(<?php echo $product['id']; ?>)) {
        btn.classList.add('active');
        btn.style.color = '#e63946';
        btn.style.borderColor = '#e63946';
    }
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
