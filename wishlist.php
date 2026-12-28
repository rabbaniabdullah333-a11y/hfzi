<?php
/**
 * Wishlist Page — LUXE SHOP
 */
require_once __DIR__ . '/config/config.php';
$seo_title = 'My Wishlist — ' . ($site_name ?? 'Rabbani Zone');
$seo_description = 'View and manage your saved favorite products.';
$seo_robots = 'noindex, nofollow';
$seo_breadcrumbs = [['name' => 'Wishlist', 'url' => 'wishlist.php']];
require_once __DIR__ . '/includes/header.php';
$cur = $currency ?? ($site_settings['currency'] ?? 'Rs');
?>

<!-- ── PAGE HERO ── -->
<section class="page-hero page-hero-sm">
    <div class="page-hero-bg" style="background:linear-gradient(135deg,#07070a 0%,#0c0c12 50%,#07070a 100%);"></div>
    <div class="page-hero-overlay"></div>
    <div class="container page-hero-content">
        <span class="eyebrow-tag reveal"><i class="fa-solid fa-heart" style="color:#e63946;"></i> Your Favorites</span>
        <h1 class="reveal reveal-delay-1">My <em>Wishlist</em></h1>
        <p class="reveal reveal-delay-2">Items you have saved for later. Easily add them to your cart when you are ready.</p>
        <nav class="breadcrumb reveal reveal-delay-3">
            <a href="index.php">Home</a> <i class="fa-solid fa-chevron-right"></i> <span class="current">Wishlist</span>
        </nav>
    </div>
</section>

<!-- ── WISHLIST CONTENT ── -->
<section class="section-gap" style="background:var(--dark-bg); min-height: 50vh;">
    <div class="container">
        <div id="wishlistContainer" class="products-grid">
            <!-- Populated via JavaScript from localStorage -->
            <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
                <i class="fa-solid fa-spinner fa-spin" style="font-size: 2rem; color: var(--gold);"></i>
                <p style="margin-top: 16px; color: var(--text-muted);">Loading your wishlist...</p>
            </div>
        </div>

        <div id="wishlistEmpty" style="display:none; text-align:center; padding:80px 20px;">
            <div style="width:80px; height:80px; border-radius:50%; background:rgba(212,175,55,0.1); border:1px solid var(--border-color); display:flex; align-items:center; justify-content:center; margin:0 auto 24px; font-size:2rem; color:var(--gold);">
                <i class="fa-regular fa-heart"></i>
            </div>
            <h2 style="font-size:1.8rem; margin-bottom:12px;">Your Wishlist is Empty</h2>
            <p style="color:var(--text-secondary); max-width:400px; margin:0 auto 28px; line-height:1.6;">
                Save items you love by tapping the heart icon on any product card while browsing.
            </p>
            <a href="<?php echo BASE_URL; ?>shop.php" class="btn btn-solid btn-lg">
                <span>Explore Products</span>
            </a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadWishlist();
});

function loadWishlist() {
    var wl = [];
    try {
        var parsed = JSON.parse(localStorage.getItem('aura_wishlist') || '[]');
        wl = Array.isArray(parsed) ? parsed : [];
    } catch (e) { wl = []; }
    var container = document.getElementById('wishlistContainer');
    var emptyDiv = document.getElementById('wishlistEmpty');
    var cur = <?php echo json_encode((string)$cur); ?>;

    if (!wl || wl.length === 0) {
        container.style.display = 'none';
        emptyDiv.style.display = 'block';
        return;
    }

    fetch('<?php echo BASE_URL; ?>api/products.php')
        .then(function(r) { return r.json(); })
        .then(function(products) {
            var filtered = products.filter(function(p) {
                return wl.includes(parseInt(p.id, 10)) || wl.includes(String(p.id));
            });

            if (filtered.length === 0) {
                container.style.display = 'none';
                emptyDiv.style.display = 'block';
                return;
            }

            container.style.display = 'grid';
            emptyDiv.style.display = 'none';

            var html = '';
            filtered.forEach(function(prod) {
                var safeName = (typeof escHtml === 'function') ? escHtml(prod.name) : String(prod.name || '').replace(/[&<>"']/g, '');
                var safeSlug = encodeURIComponent(prod.slug || '');
                var safeId = parseInt(prod.id, 10) || 0;
                var salePct = '';
                if (prod.sale_price && prod.price > 0) {
                    salePct = Math.round(((prod.price - prod.sale_price) / prod.price) * 100);
                }
                var dispPrice = prod.sale_price || prod.price;
                var img = prod.image_path ? '<?php echo BASE_URL; ?>' + ((typeof escHtml === 'function') ? escHtml(prod.image_path) : prod.image_path) : '<?php echo BASE_URL; ?>assets/images/product_fallback.jpg';

                html += '<div class="product-card" id="wl-card-' + safeId + '">' +
                    '<div class="product-image">' +
                        '<div class="product-badges">' +
                            (salePct ? '<span class="card-badge-pill badge-sale">-' + salePct + '%</span>' : '<span class="card-badge-pill badge-gold">FAVORITE</span>') +
                        '</div>' +
                        '<button class="card-wishlist-btn active" onclick="removeFromWishlistPage(' + safeId + ')" title="Remove from Wishlist" aria-label="Remove from Wishlist">' +
                            '<i class="fa-solid fa-heart" style="color:#e63946;"></i>' +
                        '</button>' +
                        '<a href="product.php?slug=' + safeSlug + '" class="prod-img-link">' +
                            '<img src="' + img + '" alt="' + safeName + '" loading="lazy">' +
                        '</a>' +
                    '</div>' +
                    '<div class="product-details">' +
                        '<h3 class="product-title"><a href="product.php?slug=' + safeSlug + '">' + safeName + '</a></h3>' +
                        '<div class="product-price">' +
                            '<span class="current">' + ((typeof escHtml === 'function') ? escHtml(cur) : cur) + ' ' + Number(dispPrice).toLocaleString() + '</span>' +
                            (prod.sale_price ? '<span class="old-price">' + ((typeof escHtml === 'function') ? escHtml(cur) : cur) + ' ' + Number(prod.price).toLocaleString() + '</span>' : '') +
                        '</div>' +
                    '</div>' +
                    '<button class="card-cart-btn" onclick="addToCart(' + safeId + ', 1, this)" aria-label="Add to Bag" title="Add to Bag">' +
                        '<i class="fa-solid fa-cart-shopping"></i>' +
                    '</button>' +
                    '<div class="product-card-footer">' +
                        '<button class="btn btn-solid" onclick="addToCart(' + safeId + ', 1, this)">' +
                            '<i class="fa-solid fa-bag-shopping"></i> Add to Bag' +
                        '</button>' +
                    '</div>' +
                '</div>';
            });

            container.innerHTML = html;
        })
        .catch(function(err) {
            container.innerHTML = '<div style="grid-column:1/-1; text-align:center; color:var(--text-muted); padding:40px;">Unable to load wishlist items.</div>';
        });
}

function removeFromWishlistPage(productId) {
    toggleWishlist(productId);
    var card = document.getElementById('wl-card-' + productId);
    if (card) {
        card.style.opacity = '0';
        card.style.transform = 'scale(0.8)';
        setTimeout(function() {
            card.remove();
            var wl = JSON.parse(localStorage.getItem('aura_wishlist') || '[]');
            if (wl.length === 0) {
                document.getElementById('wishlistContainer').style.display = 'none';
                document.getElementById('wishlistEmpty').style.display = 'block';
            }
        }, 300);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
