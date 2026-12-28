<?php
/**
 * Quick View API — AURA Luxury v3.0
 * GET /api/quick_view.php?id=123
 * Returns HTML fragment for the Quick View modal inner content
 */
require_once __DIR__ . '/../config/config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo '<div style="padding:40px;text-align:center;grid-column:span 2;">Invalid product.</div>'; exit; }

try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name, c.slug AS category_slug,
               COALESCE(AVG(r.rating),0) AS avg_rating,
               COUNT(r.id) AS review_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
        WHERE p.id = ? AND p.status = 'active'
        GROUP BY p.id
    ");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
} catch (\Exception $e) { $p = null; }

if (!$p) { echo '<div style="padding:40px;text-align:center;grid-column:span 2;">Product not found.</div>'; exit; }

$cur      = $currency ?? ($site_settings['currency'] ?? 'Rs');
$dp       = $p['sale_price'] ?: $p['price'];
$sale_pct = ($p['sale_price'] && $p['price'] > 0) ? round((($p['price'] - $p['sale_price']) / $p['price']) * 100) : 0;
$avg      = (float)$p['avg_rating'];

function qv_stars(float $r): string {
    $h = '<div class="stars" style="font-size:.8rem;">';
    for ($i=1;$i<=5;$i++) $h .= $r>=$i?'<i class="fa-solid fa-star"></i>':($r>=$i-0.5?'<i class="fa-solid fa-star-half-stroke"></i>':'<i class="fa-regular fa-star" style="color:rgba(212,175,55,.2);"></i>');
    return $h.'</div>';
}
?>
<!-- Quick View HTML Fragment -->
<div style="border-radius:12px; overflow:hidden; background:var(--card-bg);">
    <img src="<?php echo BASE_URL . htmlspecialchars($p['image_path']); ?>"
         alt="<?php echo htmlspecialchars($p['name']); ?>"
         loading="lazy"
         style="width:100%; height:340px; object-fit:cover;"
         onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'">
</div>
<div style="padding:4px 0;">
    <?php if (!empty($p['category_name'])): ?>
    <span style="font-size:.6rem;letter-spacing:3px;text-transform:uppercase;color:var(--gold);">
        <?php echo htmlspecialchars($p['category_name']); ?>
    </span>
    <?php endif; ?>
    <h3 style="font-size:1.4rem; font-weight:400; margin:8px 0;">
        <?php echo htmlspecialchars($p['name']); ?>
    </h3>
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
        <?php echo qv_stars($avg); ?>
        <span style="font-size:.75rem;color:var(--text-muted);"><?php echo number_format($avg,1); ?> (<?php echo (int)$p['review_count']; ?>)</span>
    </div>
    <div style="display:flex;align-items:baseline;gap:12px;margin-bottom:16px;">
        <span style="font-family:var(--font-accent);font-size:1.6rem;color:var(--gold);"><?php echo $cur . number_format((float)$dp, 2); ?></span>
        <?php if ($p['sale_price']): ?>
        <span style="font-size:.88rem;color:var(--text-muted);text-decoration:line-through;"><?php echo $cur . number_format((float)$p['price'], 2); ?></span>
        <span style="background:rgba(230,57,70,.12);border:1px solid rgba(230,57,70,.25);color:#e63946;font-size:.7rem;font-weight:600;padding:2px 8px;border-radius:4px;">-<?php echo $sale_pct; ?>%</span>
        <?php endif; ?>
    </div>
    <?php if (!empty($p['short_description'])): ?>
    <p style="font-size:.84rem;color:var(--text-secondary);line-height:1.7;margin-bottom:16px;">
        <?php echo htmlspecialchars($p['short_description']); ?>
    </p>
    <?php endif; ?>
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
        <?php if ($p['stock'] > 0): ?>
        <span style="font-size:.72rem;color:var(--success);font-weight:600;"><i class="fa-solid fa-circle-check"></i> In Stock</span>
        <?php else: ?>
        <span style="font-size:.72rem;color:var(--danger);font-weight:600;"><i class="fa-solid fa-circle-xmark"></i> Out of Stock</span>
        <?php endif; ?>
    </div>

    <?php 
    $feat_coupon = get_featured_coupon();
    if ($feat_coupon): 
        $sess_c = $_SESSION['coupon']['code'] ?? '';
        $is_applied = (strtoupper($sess_c) === strtoupper($feat_coupon['code']));
        $disc_text = ($feat_coupon['discount_type'] === 'percentage') 
            ? intval($feat_coupon['discount_value']) . '% OFF' 
            : $cur . number_format($feat_coupon['discount_value'], 0) . ' OFF';
    ?>
    <div class="product-card-coupon-bar <?php echo $is_applied ? 'applied' : ''; ?>" 
         data-coupon-code="<?php echo htmlspecialchars($feat_coupon['code']); ?>"
         onclick="applyProductCardCoupon('<?php echo htmlspecialchars($feat_coupon['code']); ?>', event, this)" 
         title="Click to apply <?php echo htmlspecialchars($feat_coupon['title']); ?>"
         style="margin-bottom:14px;">
        <div class="pcc-left">
            <i class="fa-solid fa-ticket"></i>
            <span>Use Code <strong class="pcc-code"><?php echo htmlspecialchars($feat_coupon['code']); ?></strong> for <span class="pcc-disc"><?php echo $disc_text; ?></span></span>
        </div>
        <span class="pcc-btn"><?php echo $is_applied ? '<i class="fa-solid fa-check"></i> Applied' : '<i class="fa-solid fa-bolt-lightning"></i> Apply'; ?></span>
    </div>
    <?php endif; ?>

    <div style="display:flex;flex-direction:column;gap:10px;">
        <?php if ($p['stock'] > 0): ?>
        <button class="btn btn-solid"
                onclick="addToCart(<?php echo $p['id']; ?>); closeQuickView();"
                style="justify-content:center;">
            <i class="fa-solid fa-bag-shopping"></i> Add to Bag
        </button>
        <?php endif; ?>
        <a href="product.php?slug=<?php echo htmlspecialchars($p['slug']); ?>"
           class="btn" style="text-align:center;justify-content:center;">
            <i class="fa-solid fa-arrow-right"></i> View Full Details
        </a>
        <button class="btn"
                id="qv-wl-<?php echo $p['id']; ?>"
                onclick="toggleWishlist(<?php echo $p['id']; ?>, this)"
                style="justify-content:center; gap:8px;">
            <i class="fa-solid fa-heart"></i> Add to Wishlist
        </button>
    </div>
    <div style="display:flex;gap:20px;margin-top:16px;padding-top:16px;border-top:1px solid var(--border-color);">
        <span style="font-size:.68rem;color:var(--text-muted);display:flex;align-items:center;gap:6px;">
            <i class="fa-solid fa-shield-halved" style="color:var(--gold);"></i> Certified Authentic
        </span>
        <span style="font-size:.68rem;color:var(--text-muted);display:flex;align-items:center;gap:6px;">
            <i class="fa-solid fa-rotate-left" style="color:var(--gold);"></i> 7-Day Returns
        </span>
    </div>
    <script>
    (function() {
        var wl = JSON.parse(localStorage.getItem('aura_wishlist') || '[]');
        if (wl.includes(<?php echo $p['id']; ?>)) {
            var btn = document.getElementById('qv-wl-<?php echo $p['id']; ?>');
            if (btn) { btn.style.color = '#e63946'; }
        }
    })();
    </script>
</div>
