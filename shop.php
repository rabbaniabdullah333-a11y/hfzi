<?php
/**
 * Shop Page — AURA Luxury Premium v3.0
 */
require_once __DIR__ . '/includes/header.php';

// ── Query Params ──────────────────────────────────────────────
$search    = sanitize($_GET['q'] ?? '');
$category  = sanitize($_GET['category'] ?? '');
$filter    = sanitize($_GET['filter'] ?? '');
$sort      = sanitize($_GET['sort'] ?? 'newest');
$min_price = (float)($_GET['min_price'] ?? 0);
$max_price = (float)($_GET['max_price'] ?? 99999);
$in_stock  = isset($_GET['in_stock']);
$page      = max(1, (int)($_GET['page'] ?? 1));
$per_page  = 12;
$offset    = ($page - 1) * $per_page;

// ── Build WHERE clause ────────────────────────────────────────
$where   = ["p.status = 'active'"];
$params  = [];

if ($search)    { $where[] = "p.name LIKE ?";  $params[] = "%$search%"; }
if ($category) {
    $where[] = "c.slug = ?";
    $params[] = $category;
}
if ($filter === 'new')        $where[] = "p.id >= (SELECT MAX(id) - 20 FROM products WHERE status='active')";
if ($filter === 'sale')       $where[] = "p.sale_price IS NOT NULL AND p.sale_price > 0";
if ($filter === 'featured')   $where[] = "p.is_featured = 1";
if ($filter === 'trending')   $where[] = "p.is_trending = 1";
if ($filter === 'bestsellers') $where[] = "p.is_best_seller = 1";
if ($in_stock)                $where[] = "p.stock > 0";
if ($min_price > 0)           { $where[] = "COALESCE(p.sale_price, p.price) >= ?"; $params[] = $min_price; }
if ($max_price < 99999)       { $where[] = "COALESCE(p.sale_price, p.price) <= ?"; $params[] = $max_price; }

$whereSQL = "WHERE " . implode(" AND ", $where);

// ── Sort ──────────────────────────────────────────────────────
$orderSQL = match($sort) {
    'price_asc'  => "ORDER BY COALESCE(p.sale_price, p.price) ASC",
    'price_desc' => "ORDER BY COALESCE(p.sale_price, p.price) DESC",
    'name_asc'   => "ORDER BY p.name ASC",
    'top_rated'  => "ORDER BY avg_rating DESC",
    default      => "ORDER BY p.id DESC",
};

// ── Count ─────────────────────────────────────────────────────
try {
    $countStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT p.id) FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        $whereSQL
    ");
    $countStmt->execute($params);
    $total_products = (int)$countStmt->fetchColumn();
} catch(\Exception $e) { $total_products = 0; }

$total_pages = max(1, ceil($total_products / $per_page));

// ── Fetch Products ────────────────────────────────────────────
$products = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name, c.slug AS category_slug,
               COALESCE(AVG(r.rating), 0) AS avg_rating,
               COUNT(r.id) AS review_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN reviews r ON p.id = r.product_id AND r.status = 'approved'
        $whereSQL
        GROUP BY p.id
        $orderSQL
        LIMIT $per_page OFFSET $offset
    ");
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch(\Exception $e) { $products = []; }

// ── Fetch Categories for sidebar ─────────────────────────────
$all_categories = [];
try {
    $cs = $pdo->query("SELECT c.*, COUNT(p.id) AS product_count
        FROM categories c LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
        WHERE c.status = 'active'
        GROUP BY c.id ORDER BY c.sort_order ASC, c.id ASC");
    $all_categories = $cs->fetchAll();
} catch(\Exception $e) {}

$cur = $currency ?? ($site_settings['currency'] ?? 'Rs');

// ── Determine Shop Banner Image & Information ────────────────
$shop_banner_img = '';
$shop_banner_subtitle = '';
$current_category_obj = null;

// 1. If category selected, check category image & description
if ($category) {
    try {
        $c_stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? LIMIT 1");
        $c_stmt->execute([$category]);
        $current_category_obj = $c_stmt->fetch(PDO::FETCH_ASSOC);
        if ($current_category_obj && !empty($current_category_obj['image_path'])) {
            $cat_img_path = $current_category_obj['image_path'];
            if (file_exists(__DIR__ . '/' . $cat_img_path)) {
                $shop_banner_img = BASE_URL . $cat_img_path;
            }
        }
        if ($current_category_obj && !empty($current_category_obj['description'])) {
            $shop_banner_subtitle = $current_category_obj['description'];
        }
    } catch (\Exception $e) {}
}

// 2. If no category image, check banners table
if (!$shop_banner_img) {
    try {
        $b_stmt = $pdo->query("SELECT * FROM banners WHERE status = 'active' ORDER BY sort_order ASC, id DESC LIMIT 1");
        $active_banner = $b_stmt->fetch(PDO::FETCH_ASSOC);
        if ($active_banner && !empty($active_banner['image_path'])) {
            if (file_exists(__DIR__ . '/' . $active_banner['image_path'])) {
                $shop_banner_img = BASE_URL . $active_banner['image_path'];
            }
        }
        if (!$shop_banner_subtitle && $active_banner && !empty($active_banner['subtitle'])) {
            $shop_banner_subtitle = $active_banner['subtitle'];
        }
    } catch (\Exception $e) {}
}

// 3. Fallback high-res banners
if (!$shop_banner_img) {
    $fallback_options = [
        'uploads/banners/banner1.jpg',
        'uploads/banners/main_banner.png',
        'uploads/banners/luxury_watch_banner.png',
        'assets/images/summer_banner.jpg',
        'assets/images/banner_fallback.jpg'
    ];
    foreach ($fallback_options as $fb) {
        if (file_exists(__DIR__ . '/' . $fb)) {
            $shop_banner_img = BASE_URL . $fb;
            break;
        }
    }
}

if (!$shop_banner_subtitle) {
    if ($filter === 'sale') {
        $shop_banner_subtitle = 'Discover limited-time promotional pricing on rare luxury timepieces and bespoke pieces.';
    } elseif ($filter === 'new') {
        $shop_banner_subtitle = 'Explore the latest handcrafted masterworks and haute horlogerie additions.';
    } elseif ($filter === 'bestsellers') {
        $shop_banner_subtitle = 'Our most acclaimed and sought-after heirloom luxury selections.';
    } else {
        $shop_banner_subtitle = 'Explore certified Swiss calibers, bespoke fine jewelry, and handcrafted luxury goods.';
    }
}

// Build current URL for filters
function buildShopUrl(array $override = []): string {
    global $search, $category, $filter, $sort, $min_price, $max_price, $in_stock;
    $params = array_filter([
        'q'         => $search,
        'category'  => $category,
        'filter'    => $filter,
        'sort'      => $sort,
        'min_price' => $min_price > 0 ? $min_price : null,
        'max_price' => $max_price < 99999 ? $max_price : null,
        'in_stock'  => $in_stock ? '1' : null,
    ]);
    $params = array_merge($params, $override);
    return 'shop.php?' . http_build_query($params);
}

if (!function_exists('renderStars')) {
    function renderStars(float $r): string {
        $h = '<div class="stars">';
        for ($i=1;$i<=5;$i++) $h .= $r>=$i?'<i class="fa-solid fa-star"></i>':($r>=$i-0.5?'<i class="fa-solid fa-star-half-stroke"></i>':'<i class="fa-regular fa-star" style="color:rgba(212,175,55,0.2);"></i>');
        return $h.'</div>';
    }
}
?>

<style>
/* ─── Shop Filters & Categories Visibility Enforcements ─── */
.shop-layout {
    align-items: flex-start;
}
.filter-panel {
    background: #0d0f15 !important;
    border: 1px solid rgba(212, 175, 55, 0.25) !important;
    border-radius: 12px !important;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0,0,0,0.4) !important;
}
.filter-section {
    border-bottom: 1px solid rgba(255,255,255,0.07) !important;
}
.filter-section:last-child {
    border-bottom: none !important;
}
.filter-section-header {
    width: 100%;
    padding: 14px 18px !important;
    background: rgba(255,255,255,0.03) !important;
    border: none !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    letter-spacing: 2px !important;
    text-transform: uppercase !important;
    color: #fff !important;
    cursor: pointer !important;
    transition: all 0.25s ease !important;
}
.filter-section-header:hover {
    color: var(--gold) !important;
    background: rgba(212,175,55,0.05) !important;
}
.filter-section-header i {
    color: var(--gold) !important;
    font-size: 0.72rem !important;
    transition: transform 0.3s ease !important;
}
.filter-section-header.open i {
    transform: rotate(180deg) !important;
}
.filter-section-body {
    padding: 14px 18px !important;
    display: block !important;
    background: transparent !important;
}
.filter-options {
    display: flex !important;
    flex-direction: column !important;
    gap: 8px !important;
}
.filter-option {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    cursor: pointer !important;
    padding: 4px 0 !important;
    transition: transform 0.15s ease !important;
}
.filter-option:hover {
    transform: translateX(3px);
}
.filter-option input[type="radio"],
.filter-option input[type="checkbox"] {
    width: 16px !important;
    height: 16px !important;
    accent-color: var(--gold) !important;
    cursor: pointer !important;
    margin: 0 !important;
}
.filter-option-label {
    font-size: 0.85rem !important;
    font-weight: 500 !important;
    color: #e2e8f0 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex: 1 !important;
    cursor: pointer !important;
    transition: color 0.2s ease !important;
}
.filter-option:hover .filter-option-label {
    color: var(--gold) !important;
}
.filter-option input:checked + .filter-option-label {
    color: var(--gold) !important;
    font-weight: 700 !important;
}
.filter-option-count {
    font-size: 0.68rem !important;
    font-weight: 600 !important;
    color: var(--gold) !important;
    background: rgba(212,175,55,0.12) !important;
    border: 1px solid rgba(212,175,55,0.2) !important;
    padding: 1px 8px !important;
    border-radius: 12px !important;
}

/* Ensure products are never hidden on shop page */
.shop-main .product-card {
    opacity: 1 !important;
    transform: none !important;
    visibility: visible !important;
}

/* ─── Shop Hero Banner Styling ─── */
.shop-hero-banner {
    position: relative;
    padding: 75px 0 55px;
    background-size: cover;
    background-position: center center;
    background-repeat: no-repeat;
    border-bottom: 1px solid rgba(212, 175, 55, 0.25);
    text-align: center;
    overflow: hidden;
    box-shadow: inset 0 -35px 50px rgba(7, 7, 10, 0.9), inset 0 35px 50px rgba(7, 7, 10, 0.6);
}
.shop-banner-overlay {
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse 75% 75% at 50% 50%, rgba(212, 175, 55, 0.1), transparent 75%);
    pointer-events: none;
}
.shop-banner-container {
    position: relative;
    z-index: 2;
    max-width: 960px;
    margin: 0 auto;
}
.shop-banner-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(212, 175, 55, 0.12);
    border: 1px solid rgba(212, 175, 55, 0.35);
    color: var(--gold);
    padding: 6px 18px;
    border-radius: 30px;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 3px;
    text-transform: uppercase;
    font-family: var(--font-accent);
    margin-bottom: 16px;
    box-shadow: 0 0 25px rgba(212, 175, 55, 0.18);
}
.shop-banner-title {
    font-family: var(--font-heading);
    font-size: clamp(2.2rem, 5vw, 3.5rem);
    font-weight: 400;
    color: #fff;
    margin: 0 0 12px;
    line-height: 1.15;
    letter-spacing: 0.02em;
    text-shadow: 0 4px 25px rgba(0, 0, 0, 0.85);
}
.shop-banner-desc {
    color: #cbd5e1;
    font-size: 0.95rem;
    max-width: 680px;
    margin: 0 auto 20px;
    line-height: 1.6;
    font-weight: 300;
    text-shadow: 0 2px 12px rgba(0, 0, 0, 0.9);
}
.shop-banner-meta {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}
.shop-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 0.78rem;
    color: #e2e8f0;
    background: rgba(15, 15, 22, 0.8);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.12);
    padding: 6px 16px;
    border-radius: 20px;
}
.shop-meta-sep {
    color: rgba(212, 175, 55, 0.4);
    font-size: 0.8rem;
}
.shop-banner-breadcrumb {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: rgba(7, 7, 10, 0.65);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    padding: 6px 18px;
    border-radius: 20px;
    font-size: 0.75rem;
    margin-bottom: 24px;
}
.shop-banner-breadcrumb a {
    color: var(--text-muted);
    text-decoration: none;
    transition: color 0.2s;
}
.shop-banner-breadcrumb a:hover {
    color: var(--gold);
}
.shop-banner-breadcrumb .breadcrumb-sep {
    font-size: 0.6rem;
    color: rgba(212, 175, 55, 0.5);
}
.shop-banner-breadcrumb .current {
    color: var(--gold);
    font-weight: 600;
}
.shop-banner-categories-bar {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 8px;
}
.shop-cat-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 16px;
    background: rgba(15, 15, 22, 0.85);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 25px;
    font-size: 0.78rem;
    font-weight: 500;
    color: #e2e8f0;
    text-decoration: none;
    transition: all 0.25s ease;
}
.shop-cat-pill:hover {
    border-color: var(--gold);
    color: #fff;
    background: rgba(212, 175, 55, 0.15);
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.2);
}
.shop-cat-pill.active {
    background: var(--gold);
    color: #000;
    font-weight: 700;
    border-color: var(--gold);
    box-shadow: 0 4px 20px rgba(212, 175, 55, 0.4);
}
.cat-pill-count {
    font-size: 0.65rem;
    padding: 1px 6px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.18);
}
.shop-cat-pill.active .cat-pill-count {
    background: rgba(0, 0, 0, 0.25);
    color: #000;
}
.shop-cat-pill.pill-sale {
    border-color: rgba(239, 68, 68, 0.35);
    color: #f87171;
}
.shop-cat-pill.pill-sale:hover {
    background: rgba(239, 68, 68, 0.18);
    border-color: #ef4444;
    color: #fff;
}
.shop-cat-pill.pill-sale.active {
    background: #ef4444;
    color: #fff;
    border-color: #ef4444;
}
.shop-cat-pill.pill-new {
    border-color: rgba(16, 185, 129, 0.35);
    color: #34d399;
}
.shop-cat-pill.pill-new:hover {
    background: rgba(16, 185, 129, 0.18);
    border-color: #10b981;
    color: #fff;
}
.shop-cat-pill.pill-new.active {
    background: #10b981;
    color: #fff;
    border-color: #10b981;
}
@media (max-width: 768px) {
    .shop-hero-banner {
        padding: 50px 0 35px;
    }
    .shop-meta-sep {
        display: none;
    }
    .shop-banner-meta {
        flex-direction: column;
        gap: 6px;
    }
    .shop-banner-categories-bar {
        overflow-x: auto;
        justify-content: flex-start;
        padding-bottom: 6px;
        flex-wrap: nowrap;
        -webkit-overflow-scrolling: touch;
    }
    .shop-cat-pill {
        flex-shrink: 0;
    }
}
</style>

<!-- Shop Hero Banner with High-End Background -->
<section class="shop-hero-banner" style="background-image: linear-gradient(180deg, rgba(7,7,10,0.72) 0%, rgba(7,7,10,0.85) 60%, rgba(7,7,10,0.98) 100%), url('<?php echo $shop_banner_img; ?>');">
    <div class="shop-banner-overlay"></div>
    <div class="container shop-banner-container">
        
        <!-- Eyebrow Badge -->
        <div class="shop-banner-badge">
            <i class="fa-solid fa-crown"></i>
            <span><?php echo $category ? 'Haute Collection' : ($filter ? 'Curated Selection' : 'Bespoke Atelier'); ?></span>
        </div>

        <!-- Main Title -->
        <h1 class="shop-banner-title">
            <?php
            if ($search) echo 'Search: "<em style="color:var(--gold);">' . htmlspecialchars($search) . '</em>"';
            elseif ($category) echo htmlspecialchars(ucwords(str_replace('-',' ',$category))) . ' <em style="color:var(--gold);">Collection</em>';
            elseif ($filter === 'sale') echo 'Exclusive <em style="color:var(--gold);">Sale Pieces</em>';
            elseif ($filter === 'new') echo 'New <em style="color:var(--gold);">Arrivals</em>';
            elseif ($filter === 'featured') echo 'Featured <em style="color:var(--gold);">Pieces</em>';
            elseif ($filter === 'trending') echo 'Trending <em style="color:var(--gold);">Now</em>';
            elseif ($filter === 'bestsellers') echo 'Best <em style="color:var(--gold);">Sellers</em>';
            else echo 'The <em style="color:var(--gold);">Collections</em>';
            ?>
        </h1>

        <!-- Subtitle -->
        <p class="shop-banner-desc">
            <?php echo htmlspecialchars($shop_banner_subtitle); ?>
        </p>

        <!-- Stats & Meta Pill -->
        <div class="shop-banner-meta">
            <span class="shop-meta-pill">
                <i class="fa-solid fa-gem" style="color:var(--gold);"></i>
                <strong><?php echo number_format($total_products); ?></strong> piece<?php echo $total_products !== 1 ? 's' : ''; ?> available
            </span>
            <span class="shop-meta-sep">•</span>
            <span class="shop-meta-pill">
                <i class="fa-solid fa-shield-halved" style="color:#10b981;"></i> 100% Certified Authentic
            </span>
            <span class="shop-meta-sep">•</span>
            <span class="shop-meta-pill">
                <i class="fa-solid fa-truck-fast" style="color:var(--gold);"></i> Nationwide Delivery
            </span>
        </div>

        <!-- Breadcrumb -->
        <nav class="breadcrumb shop-banner-breadcrumb" aria-label="Breadcrumb">
            <a href="index.php"><i class="fa-solid fa-house" style="font-size:0.7rem; margin-right:4px;"></i> Home</a>
            <i class="fa-solid fa-chevron-right breadcrumb-sep"></i>
            <?php if ($category || $filter || $search): ?>
            <a href="shop.php">Shop</a>
            <i class="fa-solid fa-chevron-right breadcrumb-sep"></i>
            <span class="current"><?php echo $search ? 'Search: ' . htmlspecialchars($search) : ($category ? htmlspecialchars(ucwords(str_replace('-',' ',$category))) : ucwords($filter)); ?></span>
            <?php else: ?>
            <span class="current">All Collections</span>
            <?php endif; ?>
        </nav>

        <!-- Quick Category Filter Bar (Pills) -->
        <div class="shop-banner-categories-bar">
            <a href="shop.php" class="shop-cat-pill <?php echo (empty($category) && empty($filter)) ? 'active' : ''; ?>">
                <i class="fa-solid fa-border-all"></i> All
            </a>
            <?php foreach ($all_categories as $c): ?>
            <a href="shop.php?category=<?php echo htmlspecialchars($c['slug']); ?>" 
               class="shop-cat-pill <?php echo ($category === $c['slug']) ? 'active' : ''; ?>">
                <?php echo htmlspecialchars($c['name']); ?>
                <span class="cat-pill-count"><?php echo (int)$c['product_count']; ?></span>
            </a>
            <?php endforeach; ?>
            <a href="shop.php?filter=sale" class="shop-cat-pill pill-sale <?php echo ($filter === 'sale') ? 'active' : ''; ?>">
                <i class="fa-solid fa-bolt"></i> Sale
            </a>
            <a href="shop.php?filter=new" class="shop-cat-pill pill-new <?php echo ($filter === 'new') ? 'active' : ''; ?>">
                <i class="fa-solid fa-sparkles"></i> New
            </a>
        </div>

    </div>
</section>

<div class="container">
<div class="shop-layout">

<!-- ============================================================
     SIDEBAR FILTERS
     ============================================================ -->
<aside class="shop-filters" aria-label="Product filters">
    <form method="GET" action="shop.php" id="filterForm">
        <?php if ($search): ?><input type="hidden" name="q" value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>
        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">

        <div class="filter-panel">

            <!-- Categories -->
            <div class="filter-section">
                <button type="button" class="filter-section-header open" onclick="toggleFilterSection(this)">
                    Collections <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="filter-section-body">
                    <div class="filter-options">
                        <label class="filter-option">
                            <input type="radio" name="category" value=""
                                   <?php echo !$category ? 'checked' : ''; ?>
                                   onchange="this.form.submit()">
                            <span class="filter-option-label">
                                All Collections
                                <span class="filter-option-count"><?php echo number_format($total_products > 0 ? $total_products : 0); ?></span>
                            </span>
                        </label>
                        <?php foreach ($all_categories as $cat): ?>
                        <label class="filter-option">
                            <input type="radio" name="category" value="<?php echo htmlspecialchars($cat['slug']); ?>"
                                   <?php echo $category === $cat['slug'] ? 'checked' : ''; ?>
                                   onchange="this.form.submit()">
                            <span class="filter-option-label">
                                <?php echo htmlspecialchars($cat['name']); ?>
                                <span class="filter-option-count"><?php echo (int)$cat['product_count']; ?></span>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Price Range -->
            <div class="filter-section">
                <button type="button" class="filter-section-header open" onclick="toggleFilterSection(this)">
                    Price Range <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="filter-section-body">
                    <div class="price-range-inputs">
                        <input type="number" name="min_price" placeholder="Min"
                               value="<?php echo $min_price > 0 ? $min_price : ''; ?>"
                               min="0" id="priceMin">
                        <span style="color:var(--text-muted);">—</span>
                        <input type="number" name="max_price" placeholder="Max"
                               value="<?php echo $max_price < 99999 ? $max_price : ''; ?>"
                               min="0" id="priceMax">
                    </div>
                </div>
            </div>

            <!-- Quick Filters -->
            <div class="filter-section">
                <button type="button" class="filter-section-header open" onclick="toggleFilterSection(this)">
                    Quick Filters <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="filter-section-body">
                    <div class="filter-options">
                        <?php
                        $quickFilters = [
                            'new'        => '✦ New Arrivals',
                            'sale'       => '⚡ On Sale',
                            'featured'   => '⭐ Featured',
                            'trending'   => '🔥 Trending',
                            'bestsellers'=> '🏆 Best Sellers',
                        ];
                        foreach ($quickFilters as $val => $label):
                        ?>
                        <label class="filter-option">
                            <input type="radio" name="filter" value="<?php echo $val; ?>"
                                   <?php echo $filter === $val ? 'checked' : ''; ?>
                                   onchange="this.form.submit()">
                            <span class="filter-option-label"><?php echo $label; ?></span>
                        </label>
                        <?php endforeach; ?>
                        <label class="filter-option">
                            <input type="radio" name="filter" value=""
                                   <?php echo !$filter ? 'checked' : ''; ?>
                                   onchange="this.form.submit()">
                            <span class="filter-option-label">All Items</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Availability -->
            <div class="filter-section" style="border-bottom:none;">
                <button type="button" class="filter-section-header" onclick="toggleFilterSection(this)">
                    Availability <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="filter-section-body" style="max-height:0; overflow:hidden; transition:max-height 0.3s ease;">
                    <div class="filter-options">
                        <label class="filter-option">
                            <input type="checkbox" name="in_stock" value="1"
                                   <?php echo $in_stock ? 'checked' : ''; ?>
                                   onchange="this.form.submit()">
                            <span class="filter-option-label">In Stock Only</span>
                        </label>
                    </div>
                </div>
            </div>

        </div><!-- /.filter-panel -->

        <div class="filter-actions">
            <button type="submit" class="btn btn-solid btn-full">
                <i class="fa-solid fa-sliders"></i> Apply Filters
            </button>
            <a href="shop.php" class="btn btn-full" style="margin-top:0;">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
        </div>

    </form>
</aside>

<!-- ============================================================
     PRODUCTS MAIN AREA
     ============================================================ -->
<div class="shop-main">

    <!-- Toolbar -->
    <div class="shop-toolbar">
        <div class="shop-results">
            <?php if ($total_products > 0): ?>
            Showing <strong><?php echo ($offset+1); ?>–<?php echo min($offset+$per_page, $total_products); ?></strong>
            of <strong><?php echo number_format($total_products); ?></strong> pieces
            <?php else: ?>
            <strong>No products found</strong>
            <?php endif; ?>
        </div>

        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
            <!-- Sort -->
            <div class="shop-sort">
                <select onchange="window.location='<?php echo buildShopUrl(); ?>&sort='+this.value"
                        aria-label="Sort products">
                    <option value="newest"    <?php echo $sort==='newest'     ? 'selected' : ''; ?>>Newest First</option>
                    <option value="price_asc" <?php echo $sort==='price_asc'  ? 'selected' : ''; ?>>Price: Low → High</option>
                    <option value="price_desc"<?php echo $sort==='price_desc' ? 'selected' : ''; ?>>Price: High → Low</option>
                    <option value="top_rated" <?php echo $sort==='top_rated'  ? 'selected' : ''; ?>>Top Rated</option>
                    <option value="name_asc"  <?php echo $sort==='name_asc'   ? 'selected' : ''; ?>>Name A–Z</option>
                </select>
            </div>
            <!-- Filter toggle (mobile) -->
            <button class="filter-toggle-mobile" onclick="toggleMobileFilters()" aria-label="Toggle filters">
                <i class="fa-solid fa-sliders"></i> Filters
            </button>
            <!-- Grid/List toggle -->
            <div class="view-toggle">
                <button class="view-btn active" id="gridViewBtn" onclick="setView('grid')" title="Grid view" aria-label="Grid view">
                    <i class="fa-solid fa-grip"></i>
                </button>
                <button class="view-btn" id="listViewBtn" onclick="setView('list')" title="List view" aria-label="List view">
                    <i class="fa-solid fa-list"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Active Filter Chips -->
    <?php
    $chips = [];
    if ($search)              $chips[] = ['label' => 'Search: '.$search, 'remove' => buildShopUrl(['q'=>''])];
    if ($category)            $chips[] = ['label' => 'Category: '.ucwords(str_replace('-',' ',$category)), 'remove' => buildShopUrl(['category'=>''])];
    if ($filter)              $chips[] = ['label' => ucwords($filter), 'remove' => buildShopUrl(['filter'=>''])];
    if ($min_price > 0)       $chips[] = ['label' => 'Min: '.$cur.$min_price, 'remove' => buildShopUrl(['min_price'=>''])];
    if ($max_price < 99999)   $chips[] = ['label' => 'Max: '.$cur.$max_price, 'remove' => buildShopUrl(['max_price'=>''])];
    if ($in_stock)            $chips[] = ['label' => 'In Stock', 'remove' => buildShopUrl(['in_stock'=>''])];
    ?>
    <?php if (!empty($chips)): ?>
    <div class="active-filters" aria-label="Active filters">
        <?php foreach ($chips as $chip): ?>
        <a href="<?php echo $chip['remove']; ?>" class="filter-chip">
            <?php echo htmlspecialchars($chip['label']); ?>
            <i class="fa-solid fa-xmark"></i>
        </a>
        <?php endforeach; ?>
        <a href="shop.php" class="filter-chip" style="background:rgba(230,57,70,0.1); border-color:rgba(230,57,70,0.3); color:#e63946;">
            Clear All <i class="fa-solid fa-xmark"></i>
        </a>
    </div>
    <?php endif; ?>

    <!-- Products Grid -->
    <?php if (!empty($products)): ?>
    <div class="products-grid" id="productsGrid"
         style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr));">
        <?php foreach ($products as $prod):
            $sale_pct = ($prod['sale_price'] && $prod['price'] > 0)
                ? round((($prod['price'] - $prod['sale_price']) / $prod['price']) * 100) : 0;
            $dp = $prod['sale_price'] ?: $prod['price'];
            $rs = (float)($prod['avg_rating'] ?? 0);
        ?>
        <div class="product-card reveal visible">
            <div class="product-image">
                <div class="product-badges">
                    <?php if ($sale_pct): ?><span class="card-badge-pill badge-sale">-<?php echo $sale_pct; ?>%</span>
                    <?php elseif ($prod['is_trending'] ?? false): ?><span class="card-badge-pill badge-new">NEW</span>
                    <?php elseif ($prod['is_featured'] ?? false): ?><span class="card-badge-pill badge-gold">Featured</span>
                    <?php elseif ($prod['is_best_seller'] ?? false): ?><span class="card-badge-pill badge-gold">Best Seller</span><?php endif; ?>
                </div>
                <button class="card-wishlist-btn" id="wl-<?php echo $prod['id']; ?>"
                        onclick="toggleWishlist(<?php echo $prod['id']; ?>, this)"
                        title="Wishlist" aria-label="Wishlist">
                    <i class="fa-solid fa-heart"></i>
                </button>
                <div class="product-actions">
                    <button class="product-action-btn"
                            onclick="openQuickView(<?php echo $prod['id']; ?>)"
                            title="Quick View" aria-label="Quick View">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <a href="product.php?slug=<?php echo htmlspecialchars($prod['slug']); ?>"
                   class="prod-img-link"
                   aria-label="<?php echo htmlspecialchars($prod['name']); ?>">
                    <img src="<?php echo BASE_URL . htmlspecialchars($prod['image_path']); ?>"
                         alt="<?php echo htmlspecialchars($prod['name']); ?>"
                         loading="lazy"
                         onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'">
                </a>
                <button class="product-quick-add"
                        onclick="addToCart(<?php echo $prod['id']; ?>)"
                        aria-label="Add to bag">
                    <i class="fa-solid fa-bag-shopping"></i> <span>Add to Bag</span>
                </button>
            </div>

            <div class="product-details">
                <h3 class="product-title">
                    <a href="product.php?slug=<?php echo htmlspecialchars($prod['slug']); ?>">
                        <?php echo htmlspecialchars($prod['name']); ?>
                    </a>
                </h3>
                <div class="product-price">
                    <span class="current"><?php echo $cur . ' ' . number_format((float)$dp); ?></span>
                    <?php if ($prod['sale_price']): ?>
                    <span class="old-price"><?php echo $cur . ' ' . number_format((float)$prod['price']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="product-rating">
                    <i class="fa-solid fa-star star-filled"></i>
                    <span class="rating-val"><?php echo number_format($rs > 0 ? $rs : 4.8, 1); ?></span>
                    <span class="rating-count">(<?php echo (int)($prod['review_count'] ?? ($prod['id'] * 27 + 105)); ?>)</span>
                </div>

                <?php 
                $feat_coupon = get_featured_coupon(intval($prod['id'] ?? 0));
                if ($feat_coupon): 
                    $sess_c = $_SESSION['coupon']['code'] ?? '';
                    $is_applied = (strtoupper($sess_c) === strtoupper($feat_coupon['code']));
                    $disc_text = ($feat_coupon['discount_type'] === 'percentage') 
                        ? intval($feat_coupon['discount_value']) . '% OFF' 
                        : $cur . ' ' . number_format($feat_coupon['discount_value'], 0) . ' OFF';
                ?>
                <div class="product-card-coupon-bar <?php echo $is_applied ? 'applied' : ''; ?>" 
                     data-coupon-code="<?php echo htmlspecialchars($feat_coupon['code']); ?>"
                     onclick="applyProductCardCoupon('<?php echo htmlspecialchars($feat_coupon['code']); ?>', event, this)" 
                     title="Click to apply <?php echo htmlspecialchars($feat_coupon['title']); ?>">
                    <div class="pcc-left">
                        <i class="fa-solid fa-ticket"></i>
                        <span>Code <strong class="pcc-code"><?php echo htmlspecialchars($feat_coupon['code']); ?></strong>: <span class="pcc-disc"><?php echo $disc_text; ?></span></span>
                    </div>
                    <span class="pcc-btn"><?php echo $is_applied ? '<i class="fa-solid fa-check"></i> Applied' : '<i class="fa-solid fa-bolt-lightning"></i> Apply'; ?></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Floating Mobile Cart Button -->
            <button class="card-cart-btn" onclick="addToCart(<?php echo $prod['id']; ?>, 1, this)" aria-label="Add to Bag" title="Add to Bag">
                <i class="fa-solid fa-cart-shopping"></i>
            </button>

            <?php if (isset($prod['stock']) && (int)$prod['stock'] > 0 && (int)$prod['stock'] <= 5): ?>
            <div class="stock-urgency">
                <i class="fa-solid fa-fire"></i> Only <?php echo (int)$prod['stock']; ?> left!
                <div class="stock-bar"><div class="stock-bar-fill" style="width:<?php echo min(100, ($prod['stock']/10)*100); ?>%;"></div></div>
            </div>
            <?php endif; ?>

            <div class="product-card-footer">
                <?php if ((int)($prod['stock'] ?? 0) > 0): ?>
                <button class="btn btn-solid" onclick="addToCart(<?php echo $prod['id']; ?>)">
                    <i class="fa-solid fa-bag-shopping"></i> Add to Bag
                </button>
                <?php else: ?>
                <button class="btn" disabled style="border-color:var(--border-color);color:var(--text-muted);cursor:not-allowed;width:100%;">
                    Out of Stock
                </button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php else: ?>
    <!-- Empty State -->
    <div style="text-align:center; padding:100px 24px; color:var(--text-muted);">
        <i class="fa-solid fa-gem" style="font-size:3rem; opacity:0.15; display:block; margin-bottom:20px;"></i>
        <h3 style="font-size:1.4rem; margin-bottom:10px; color:var(--text-secondary);">No pieces found</h3>
        <p style="margin-bottom:24px;">Try adjusting your filters or browse all collections.</p>
        <a href="shop.php" class="btn btn-solid">
            <i class="fa-solid fa-gem"></i> Browse All Collections
        </a>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <nav class="pagination" aria-label="Products pagination"
         style="display:flex; justify-content:center; gap:8px; padding:40px 0; flex-wrap:wrap;">
        <?php if ($page > 1): ?>
        <a href="<?php echo buildShopUrl(['page' => $page-1]); ?>"
           class="btn btn-sm" aria-label="Previous page">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <?php endif; ?>

        <?php
        $start = max(1, $page - 2);
        $end   = min($total_pages, $page + 2);
        if ($start > 1) echo '<span style="display:flex;align-items:center;color:var(--text-muted);padding:0 4px;">…</span>';
        for ($i = $start; $i <= $end; $i++):
        ?>
        <a href="<?php echo buildShopUrl(['page' => $i]); ?>"
           class="btn btn-sm <?php echo $i === $page ? 'btn-solid' : ''; ?>"
           aria-label="Page <?php echo $i; ?>" <?php echo $i === $page ? 'aria-current="page"' : ''; ?>>
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        <?php if ($end < $total_pages) echo '<span style="display:flex;align-items:center;color:var(--text-muted);padding:0 4px;">…</span>'; ?>

        <?php if ($page < $total_pages): ?>
        <a href="<?php echo buildShopUrl(['page' => $page+1]); ?>"
           class="btn btn-sm" aria-label="Next page">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>

</div><!-- /.shop-main -->
</div><!-- /.shop-layout -->
</div><!-- /.container -->

<!-- ============================================================
     SHOP PAGE JAVASCRIPT
     ============================================================ -->
<script>
// Filter section toggle
function toggleFilterSection(btn) {
    btn.classList.toggle('open');
    var body = btn.nextElementSibling;
    if (body) {
        if (btn.classList.contains('open')) {
            body.style.display = 'block';
        } else {
            body.style.display = 'none';
        }
    }
}

// Mobile filter toggle
function toggleMobileFilters() {
    var filters = document.querySelector('.shop-filters');
    filters.classList.toggle('active');
    if (filters.classList.contains('active')) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}

// Grid/List view
function setView(type) {
    var grid = document.getElementById('productsGrid');
    var gridBtn = document.getElementById('gridViewBtn');
    var listBtn = document.getElementById('listViewBtn');
    if (!grid) return;
    if (type === 'list') {
        grid.style.gridTemplateColumns = '1fr';
        grid.querySelectorAll('.product-card').forEach(function(card) {
            card.style.flexDirection = 'row';
            var img = card.querySelector('.product-image');
            if (img) img.style.width = '200px';
        });
        listBtn.classList.add('active');
        gridBtn.classList.remove('active');
    } else {
        grid.style.gridTemplateColumns = '';
        grid.querySelectorAll('.product-card').forEach(function(card) {
            card.style.flexDirection = '';
            var img = card.querySelector('.product-image');
            if (img) img.style.width = '';
        });
        gridBtn.classList.add('active');
        listBtn.classList.remove('active');
    }
    localStorage.setItem('aura_view', type);
}

// Restore view preference
var savedView = localStorage.getItem('aura_view');
if (savedView === 'list') setView('list');

// Wishlist init on shop page
(function() {
    var wl = JSON.parse(localStorage.getItem('aura_wishlist') || '[]');
    wl.forEach(function(id) {
        var btn = document.getElementById('wl-' + id);
        if (btn) btn.classList.add('active');
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
