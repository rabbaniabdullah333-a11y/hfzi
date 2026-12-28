<?php
/**
 * Coupons & Offers Manager - Luxury Admin Dashboard
 * Matches Reference Design with Sparklines, Product Thumbnails, iOS Toggle & Product Selectors
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

// Handle POST actions (Create, Update, Delete, Toggle)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            echo json_encode(['success' => false, 'message' => 'CSRF verification failed.']);
            exit;
        }
        $message = 'CSRF security token verification failed.';
        $message_type = 'error';
    } else {
        if ($action === 'create' || $action === 'update') {
            $id             = intval($_POST['id'] ?? 0);
            $product_id     = !empty($_POST['product_id']) ? intval($_POST['product_id']) : null;
            $code           = strtoupper(trim(sanitize($_POST['code'] ?? '')));
            $title          = sanitize($_POST['title'] ?? '');
            $description    = sanitize($_POST['description'] ?? '');
            $discount_type  = in_array($_POST['discount_type'] ?? '', ['percentage', 'fixed']) ? $_POST['discount_type'] : 'percentage';
            $discount_value = floatval($_POST['discount_value'] ?? 0);
            $min_spend      = floatval($_POST['min_spend'] ?? 0);
            $expiry_date    = !empty($_POST['expiry_date']) ? sanitize($_POST['expiry_date']) : null;
            $usage_limit    = !empty($_POST['usage_limit']) ? intval($_POST['usage_limit']) : null;
            $is_featured    = isset($_POST['is_featured']) ? 1 : 0;
            $status         = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

            if (empty($code) || empty($title) || $discount_value <= 0) {
                $message = 'Coupon code, title, and valid discount value are required.';
                $message_type = 'error';
            } else {
                try {
                    if ($action === 'create') {
                        // Check uniqueness
                        $chk = $pdo->prepare("SELECT id FROM coupons WHERE UPPER(code) = ? LIMIT 1");
                        $chk->execute([$code]);
                        if ($chk->fetch()) {
                            throw new \Exception("A coupon with code '{$code}' already exists.");
                        }

                        $stmt = $pdo->prepare("INSERT INTO coupons (product_id, code, title, description, discount_type, discount_value, min_spend, expiry_date, usage_limit, is_featured, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$product_id, $code, $title, $description, $discount_type, $discount_value, $min_spend, $expiry_date, $usage_limit, $is_featured, $status]);
                        $message = "Coupon '{$code}' created successfully.";
                    } else {
                        // Check uniqueness excluding self
                        $chk = $pdo->prepare("SELECT id FROM coupons WHERE UPPER(code) = ? AND id != ? LIMIT 1");
                        $chk->execute([$code, $id]);
                        if ($chk->fetch()) {
                            throw new \Exception("Another coupon with code '{$code}' already exists.");
                        }

                        $stmt = $pdo->prepare("UPDATE coupons SET product_id = ?, code = ?, title = ?, description = ?, discount_type = ?, discount_value = ?, min_spend = ?, expiry_date = ?, usage_limit = ?, is_featured = ?, status = ? WHERE id = ?");
                        $stmt->execute([$product_id, $code, $title, $description, $discount_type, $discount_value, $min_spend, $expiry_date, $usage_limit, $is_featured, $status, $id]);
                        $message = "Coupon '{$code}' updated successfully.";
                    }
                } catch (\Exception $e) {
                    $message = $e->getMessage();
                    $message_type = 'error';
                }
            }
        } elseif ($action === 'toggle_status') {
            $id = intval($_POST['id'] ?? 0);
            try {
                $stmt = $pdo->prepare("UPDATE coupons SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
                $stmt->execute([$id]);
                
                // Return AJAX response if requested via fetch
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    $stChk = $pdo->prepare("SELECT status FROM coupons WHERE id = ? LIMIT 1");
                    $stChk->execute([$id]);
                    $newStatus = $stChk->fetchColumn();
                    echo json_encode(['success' => true, 'new_status' => $newStatus]);
                    exit;
                }
                $message = 'Coupon status updated.';
            } catch (\Exception $e) {
                error_log('Coupon toggle error: ' . $e->getMessage());
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'message' => 'Unable to update coupon status.']);
                    exit;
                }
                $message = 'Unable to update coupon status.';
                $message_type = 'error';
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            try {
                $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
                $stmt->execute([$id]);
                $message = 'Coupon deleted successfully.';
            } catch (\Exception $e) {
                $message = $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// Fetch all coupons with product details
$coupons = [];
try {
    $stmt = $pdo->query("SELECT c.*, p.name AS product_name, p.image_path AS product_image, p.price AS product_price 
                         FROM coupons c 
                         LEFT JOIN products p ON c.product_id = p.id 
                         ORDER BY c.id DESC");
    $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {
    $coupons = [];
}

// Fetch all website products for the select dropdown
$all_products = [];
try {
    $pStmt = $pdo->query("SELECT id, name, price, image_path, brand FROM products WHERE status = 'active' ORDER BY id ASC");
    $all_products = $pStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Exception $e) {
    $all_products = [];
}

// Quick stats
$total_coupons = count($coupons);
$active_coupons = count(array_filter($coupons, fn($c) => $c['status'] === 'active'));
$featured_coupons = count(array_filter($coupons, fn($c) => !empty($c['is_featured']) && $c['status'] === 'active'));
$total_uses = array_sum(array_column($coupons, 'times_used'));
?>

<div class="admin-content-inner" style="max-width:1440px; margin:0 auto; padding-bottom:50px;">
    <!-- Top Header Bar matching reference -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; flex-wrap:wrap; gap:18px;">
        <div style="display:flex; align-items:center; gap:16px;">
            <div style="width:48px; height:48px; border-radius:14px; background:linear-gradient(135deg, #f59e0b, #d97706); display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.4rem; box-shadow:0 0 25px rgba(245,158,11,0.45); flex-shrink:0;">
                <i class="fa-solid fa-tag"></i>
            </div>
            <div>
                <h1 style="font-size:1.65rem; font-weight:700; color:#fff; margin:0 0 4px; letter-spacing:0.3px;">
                    Coupons & Offers Manager
                </h1>
                <p style="color:#94a3b8; margin:0; font-size:0.86rem;">
                    Create and manage promotional voucher codes, discount campaigns, and product card offer badges.
                </p>
            </div>
        </div>
        <button class="btn-create-coupon" onclick="openCouponModal('create')">
            <i class="fa-solid fa-plus"></i> Create New Coupon
        </button>
    </div>

    <!-- Alert Notification -->
    <?php if (!empty($message)): ?>
    <div style="padding:14px 20px; border-radius:12px; margin-bottom:24px; display:flex; align-items:center; gap:12px; font-size:0.88rem; <?php echo $message_type === 'success' ? 'background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.4); color:#10b981;' : 'background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.4); color:#ef4444;'; ?>">
        <i class="fa-solid <?php echo $message_type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
        <span><?php echo htmlspecialchars($message); ?></span>
    </div>
    <?php endif; ?>

    <!-- KPI Stats Cards Deck with Glowing Wave Sparklines matching reference -->
    <div class="kpi-grid">
        <!-- 1. Total Coupons (Amber/Gold Wave) -->
        <div class="kpi-card kpi-gold">
            <div class="kpi-card-top">
                <div class="kpi-icon-wrap icon-gold">
                    <i class="fa-solid fa-tag"></i>
                </div>
                <div class="kpi-data">
                    <span class="kpi-label">Total Coupons</span>
                    <div class="kpi-num-row">
                        <span class="kpi-num"><?php echo $total_coupons; ?></span>
                        <span class="kpi-trend trend-green"><i class="fa-solid fa-arrow-up"></i> 12%</span>
                    </div>
                </div>
            </div>
            <!-- SVG Sparkline Wave -->
            <div class="kpi-sparkline-wrap">
                <svg viewBox="0 0 200 50" preserveAspectRatio="none" class="sparkline-svg">
                    <path d="M0,40 Q30,42 60,30 T120,38 T170,18 T200,24" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" filter="drop-shadow(0 0 6px rgba(245,158,11,0.6))" />
                </svg>
            </div>
        </div>

        <!-- 2. Active Coupons (Emerald Green Wave) -->
        <div class="kpi-card kpi-green">
            <div class="kpi-card-top">
                <div class="kpi-icon-wrap icon-green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="kpi-data">
                    <span class="kpi-label">Active Coupons</span>
                    <div class="kpi-num-row">
                        <span class="kpi-num"><?php echo $active_coupons; ?></span>
                        <span class="kpi-trend trend-green"><i class="fa-solid fa-arrow-up"></i> 0%</span>
                    </div>
                </div>
            </div>
            <!-- SVG Sparkline Wave -->
            <div class="kpi-sparkline-wrap">
                <svg viewBox="0 0 200 50" preserveAspectRatio="none" class="sparkline-svg">
                    <path d="M0,38 Q40,42 70,22 T130,35 T170,15 T200,20" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" filter="drop-shadow(0 0 6px rgba(16,185,129,0.6))" />
                </svg>
            </div>
        </div>

        <!-- 3. Featured on Products (Blue Wave) -->
        <div class="kpi-card kpi-blue">
            <div class="kpi-card-top">
                <div class="kpi-icon-wrap icon-blue">
                    <i class="fa-solid fa-star"></i>
                </div>
                <div class="kpi-data">
                    <span class="kpi-label">Featured on Products</span>
                    <div class="kpi-num-row">
                        <span class="kpi-num"><?php echo $featured_coupons; ?></span>
                        <span class="kpi-trend trend-green"><i class="fa-solid fa-arrow-up"></i> 0%</span>
                    </div>
                </div>
            </div>
            <!-- SVG Sparkline Wave -->
            <div class="kpi-sparkline-wrap">
                <svg viewBox="0 0 200 50" preserveAspectRatio="none" class="sparkline-svg">
                    <path d="M0,42 Q35,45 80,32 T140,24 T175,12 T200,18" fill="none" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" filter="drop-shadow(0 0 6px rgba(59,130,246,0.6))" />
                </svg>
            </div>
        </div>

        <!-- 4. Times Redeemed (Purple/Magenta Wave) -->
        <div class="kpi-card kpi-purple">
            <div class="kpi-card-top">
                <div class="kpi-icon-wrap icon-purple">
                    <i class="fa-solid fa-chart-simple"></i>
                </div>
                <div class="kpi-data">
                    <span class="kpi-label">Times Redeemed</span>
                    <div class="kpi-num-row">
                        <span class="kpi-num"><?php echo $total_uses; ?></span>
                        <span class="kpi-trend trend-green"><i class="fa-solid fa-arrow-up"></i> 0%</span>
                    </div>
                </div>
            </div>
            <!-- SVG Sparkline Wave -->
            <div class="kpi-sparkline-wrap">
                <svg viewBox="0 0 200 50" preserveAspectRatio="none" class="sparkline-svg">
                    <path d="M0,40 Q45,38 85,26 T135,36 T170,16 T200,22" fill="none" stroke="#a855f7" stroke-width="2.5" stroke-linecap="round" filter="drop-shadow(0 0 6px rgba(168,85,247,0.6))" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Main Deck: "🎁 All Product Coupons" matching reference -->
    <div class="main-coupons-deck">
        <!-- Deck Header with Title & Controls -->
        <div class="deck-header">
            <div class="deck-title">
                <span class="deck-gift-icon">🎁</span> All Product Coupons
            </div>
            <div class="deck-actions">
                <div class="deck-search-wrap">
                    <i class="fa-solid fa-magnifying-glass search-ico"></i>
                    <input type="text" id="couponSearchInput" onkeyup="filterCouponsTable()" placeholder="Search code or title..." class="deck-search-input">
                </div>
                <button class="btn-deck-filter" onclick="toggleFilterMode(this)" title="Toggle Filter">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
            </div>
        </div>

        <!-- Coupons Table -->
        <div class="table-responsive">
            <table class="coupons-table" id="couponsTable">
                <thead>
                    <tr>
                        <th style="width:75px;">Image</th>
                        <th style="min-width:240px;">Code / Title</th>
                        <th style="min-width:130px;">Discount</th>
                        <th style="min-width:105px;">Min Spend</th>
                        <th style="min-width:125px;">Expiry Date</th>
                        <th style="min-width:95px;">Redemptions</th>
                        <th style="min-width:105px;">On Products?</th>
                        <th style="min-width:115px;">Status</th>
                        <th style="width:100px; text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($coupons)): ?>
                    <tr>
                        <td colspan="9" style="text-align:center; padding:50px 20px; color:#64748b;">
                            <i class="fa-solid fa-ticket" style="font-size:2.4rem; display:block; margin-bottom:12px; opacity:0.35;"></i>
                            No coupons found. Click "+ Create New Coupon" above to add your first promotional voucher!
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($coupons as $c): 
                        $is_expired = !empty($c['expiry_date']) && (strtotime($c['expiry_date']) < strtotime(date('Y-m-d')));
                        
                        // Fallback image if product image is empty
                        $prod_img = !empty($c['product_image']) ? BASE_URL . $c['product_image'] : BASE_URL . 'assets/images/product_fallback.jpg';
                        $prod_name = !empty($c['product_name']) ? $c['product_name'] : 'All Website Collections';
                    ?>
                    <tr id="row-coupon-<?php echo $c['id']; ?>">
                        <!-- 1. Product Thumbnail Image -->
                        <td>
                            <div class="product-thumb-box" title="<?php echo htmlspecialchars($prod_name); ?>">
                                <img src="<?php echo htmlspecialchars($prod_img); ?>" 
                                     alt="<?php echo htmlspecialchars($c['title']); ?>" 
                                     onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'">
                            </div>
                        </td>

                        <!-- 2. Code / Title -->
                        <td>
                            <div class="code-title-cell">
                                <div class="coupon-code-pill-wrap">
                                    <span class="coupon-code-pill"><?php echo htmlspecialchars($c['code']); ?></span>
                                    <button class="btn-copy-code" onclick="copyToClipboard('<?php echo htmlspecialchars($c['code']); ?>', this)" title="Copy Code">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                </div>
                                <strong class="coupon-row-title"><?php echo htmlspecialchars($c['title']); ?></strong>
                                <span class="coupon-row-desc">
                                    <?php echo !empty($c['description']) ? htmlspecialchars($c['description']) : 'Applicable to ' . htmlspecialchars($prod_name); ?>
                                </span>
                            </div>
                        </td>

                        <!-- 3. Discount with Glowing Badges -->
                        <td>
                            <?php if ($c['discount_type'] === 'fixed'): ?>
                                <span class="glow-badge glow-badge-red">
                                    Flat <?php echo $currency . number_format($c['discount_value'], 0); ?> OFF
                                </span>
                            <?php elseif ($c['discount_value'] <= 10): ?>
                                <span class="glow-badge glow-badge-green">
                                    <?php echo intval($c['discount_value']); ?>% OFF
                                </span>
                            <?php else: ?>
                                <span class="glow-badge glow-badge-purple">
                                    <?php echo intval($c['discount_value']); ?>% OFF
                                </span>
                            <?php endif; ?>
                        </td>

                        <!-- 4. Min Spend -->
                        <td>
                            <span class="cell-min-spend">
                                <?php echo $c['min_spend'] > 0 ? $currency . number_format($c['min_spend'], 0) : 'No Min'; ?>
                            </span>
                        </td>

                        <!-- 5. Expiry Date -->
                        <td>
                            <div class="cell-expiry">
                                <i class="fa-regular fa-calendar"></i>
                                <?php if (!empty($c['expiry_date'])): ?>
                                    <?php if ($is_expired): ?>
                                        <span style="color:#ef4444;"><?php echo date('M d, Y', strtotime($c['expiry_date'])); ?></span>
                                    <?php else: ?>
                                        <span><?php echo date('M d, Y', strtotime($c['expiry_date'])); ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span>Never Expires</span>
                                <?php endif; ?>
                            </div>
                        </td>

                        <!-- 6. Redemptions -->
                        <td>
                            <span class="cell-redemptions"><?php echo intval($c['times_used']); ?></span>
                        </td>

                        <!-- 7. On Products? -->
                        <td>
                            <?php if (!empty($c['is_featured'])): ?>
                                <span class="badge-featured-yes">
                                    <i class="fa-solid fa-circle-check"></i> Yes
                                </span>
                            <?php else: ?>
                                <span class="badge-featured-no">No</span>
                            <?php endif; ?>
                        </td>

                        <!-- 8. Status with iOS Style Toggle Switch -->
                        <td>
                            <div class="ios-switch-wrap" onclick="toggleCouponStatus(<?php echo $c['id']; ?>, this)" title="Click to toggle status">
                                <div class="ios-switch <?php echo $c['status'] === 'active' ? 'active' : ''; ?>">
                                    <span class="switch-knob"></span>
                                </div>
                                <span class="switch-label <?php echo $c['status'] === 'active' ? 'text-green' : 'text-grey'; ?>">
                                    <?php echo $c['status'] === 'active' ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                        </td>

                        <!-- 9. Actions -->
                        <td>
                            <div class="actions-cell">
                                <button class="btn-action-edit" onclick='openCouponModal("update", <?php echo json_encode($c, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)' title="Edit Coupon">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" style="margin:0; display:inline;" onsubmit="return confirm('Are you sure you want to delete coupon <?php echo htmlspecialchars($c['code']); ?>?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                                    <button type="submit" class="btn-action-delete" title="Delete">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination & Counter Footer matching reference -->
        <div class="deck-footer">
            <span class="footer-count-text">
                Showing <strong id="showingCount">1 to <?php echo min(count($coupons), 10); ?></strong> of <strong><?php echo count($coupons); ?></strong> coupons
            </span>
            <div class="pagination-buttons">
                <button class="btn-page" disabled><i class="fa-solid fa-chevron-left"></i> Previous</button>
                <button class="btn-page btn-page-active">1</button>
                <button class="btn-page" disabled>Next <i class="fa-solid fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================
     CREATE / EDIT COUPON MODAL (EXACT REFERENCE REPLICATION)
     ============================================================ -->
<div id="couponModalOverlay" class="cn-modal-overlay">
    <div class="cn-modal-card">
        <!-- Curved Ambient Flare Sweep Accent -->
        <div class="cn-modal-sweep-accent"></div>

        <!-- Modal Header -->
        <div class="cn-modal-header">
            <div style="display:flex; align-items:center; gap:16px;">
                <div class="cn-badge-ticket">
                    <span style="font-weight:900; font-size:1.4rem;">%</span>
                </div>
                <div>
                    <h3 id="modalTitle" class="cn-modal-title">Create New Coupon</h3>
                    <p class="cn-modal-subtitle">Boost your sales with special discounts</p>
                </div>
            </div>

            <div style="display:flex; align-items:center; gap:14px;">
                <!-- 3D Shopping Bag with % Tags Graphic -->
                <div class="cn-modal-bag-art" title="Promotional Offer">
                    <svg width="86" height="74" viewBox="0 0 100 88" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="bagGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#ffb800" />
                                <stop offset="50%" stop-color="#ff8c00" />
                                <stop offset="100%" stop-color="#ff5500" />
                            </linearGradient>
                            <filter id="bagGlow" x="-20%" y="-20%" width="140%" height="140%">
                                <feDropShadow dx="0" dy="6" stdDeviation="8" flood-color="#ff7700" flood-opacity="0.5" />
                            </filter>
                        </defs>
                        <!-- Handles -->
                        <path d="M30 28 L42 10 C44 7 47 5 51 5 C55 5 58 7 60 10 L72 28" stroke="#ffb800" stroke-width="4.2" stroke-linecap="round" fill="none" />
                        <!-- Body -->
                        <path d="M19 28 L83 28 L77 82 C76.5 85 74 87 71 87 L31 87 C28 87 25.5 85 25 82 Z" fill="url(#bagGrad)" filter="url(#bagGlow)" />
                        <!-- Soft specular highlight -->
                        <path d="M25 32 L36 32 L31 80 L27 80 Z" fill="#ffffff" fill-opacity="0.22" />
                        <!-- % Tag on Bag -->
                        <circle cx="51" cy="56" r="13" fill="#ffffff" fill-opacity="0.25" />
                        <text x="51" y="62" font-family="'Inter', -apple-system, sans-serif" font-weight="900" font-size="16" fill="#ffffff" text-anchor="middle">%</text>
                        <!-- Floating mini % tag -->
                        <g transform="translate(68, 52) rotate(16)">
                            <rect x="0" y="0" width="16" height="20" rx="3" fill="#ff3300" filter="url(#bagGlow)" />
                            <circle cx="8" cy="4" r="1.5" fill="#ffffff" />
                            <text x="8" y="15" font-family="'Inter', sans-serif" font-weight="900" font-size="9" fill="#ffffff" text-anchor="middle">%</text>
                        </g>
                    </svg>
                </div>

                <!-- Close Circular Button -->
                <button type="button" onclick="closeCouponModal()" class="cn-close-pill" title="Close Modal" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form method="POST" id="couponForm" class="cn-modal-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="couponId" value="0">
            <input type="hidden" name="usage_limit" id="couponUsageLimit" value="">
            <input type="hidden" name="status" id="couponStatus" value="active">
            <input type="hidden" name="is_featured" id="couponIsFeatured" value="1">

            <!-- Card 1: Associate with Website Product (Optional) -->
            <div class="cn-associate-card">
                <div class="cn-assoc-header">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div class="cn-handshake-icon">
                            <i class="fa-solid fa-handshake"></i>
                        </div>
                        <div>
                            <div class="cn-assoc-title">Associate with Website Product (Optional)</div>
                            <div class="cn-assoc-sub">Link this coupon to specific products or categories</div>
                        </div>
                    </div>
                    <label class="cn-ios-toggle">
                        <input type="checkbox" id="assocToggle" checked onchange="toggleAssocProduct(this.checked)">
                        <span class="cn-ios-slider"></span>
                        <span class="cn-ios-text" id="assocToggleText">Yes</span>
                    </label>
                </div>

                <div id="assocProductBox" class="cn-select-box">
                    <div class="cn-input-icon-cube"><i class="fa-solid fa-cube"></i></div>
                    <select name="product_id" id="couponProductId" class="cn-select-styled">
                        <option value="">All Products (Store-wide Concession)</option>
                        <?php foreach ($all_products as $p): ?>
                            <option value="<?php echo $p['id']; ?>" data-img="<?php echo BASE_URL . $p['image_path']; ?>" data-price="<?php echo $p['price']; ?>">
                                <?php echo htmlspecialchars($p['name']); ?> (<?php echo $currency . ' ' . number_format($p['price'], 0); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fa-solid fa-chevron-down cn-select-arrow"></i>
                </div>

                <div class="cn-assoc-info">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Select an individual product to feature this voucher on its card & single detail page.</span>
                </div>
            </div>

            <!-- Form Fields Grid -->
            <div class="cn-fields-grid">
                <!-- Coupon Code * -->
                <div class="cn-field-wrap">
                    <label class="cn-label">Coupon Code <span style="color:#ff8c00;">*</span></label>
                    <div class="cn-input-wrapper cn-input-highlight">
                        <div class="cn-input-icon"><i class="fa-solid fa-ticket-simple" style="color:#ff8c00;"></i></div>
                        <input type="text" name="code" id="couponCode" required placeholder="e.g. SAVE500, SHOES10" class="cn-input cn-input-code" autocomplete="off">
                    </div>
                </div>

                <!-- Campaign Title * -->
                <div class="cn-field-wrap">
                    <label class="cn-label">Campaign Title <span style="color:#ff8c00;">*</span></label>
                    <div class="cn-input-wrapper">
                        <div class="cn-input-icon"><i class="fa-solid fa-bullhorn" style="color:#ff8c00;"></i></div>
                        <input type="text" name="title" id="couponTitle" required placeholder="e.g. Special Shoe Discount Voucher" class="cn-input">
                    </div>
                </div>
            </div>

            <!-- Description (Shown to Customers) -->
            <div class="cn-field-wrap" style="margin-top:16px;">
                <label class="cn-label">Description (Shown to Customers)</label>
                <div class="cn-textarea-wrapper">
                    <div class="cn-textarea-icon"><i class="fa-solid fa-file-lines" style="color:#ff8c00;"></i></div>
                    <textarea name="description" id="couponDescription" rows="2" maxlength="200" oninput="updateCouponCharCount(this)" placeholder="e.g. Get flat Rs 500 discount on all shoes over Rs 5,000." class="cn-textarea"></textarea>
                    <div class="cn-char-counter" id="couponCharCounter">0/200</div>
                </div>
            </div>

            <!-- Discount Type & Discount Value -->
            <div class="cn-fields-grid" style="margin-top:16px;">
                <div class="cn-field-wrap">
                    <label class="cn-label">Discount Type <span style="color:#ff8c00;">*</span></label>
                    <div class="cn-input-wrapper">
                        <div class="cn-input-icon-badge">%</div>
                        <select name="discount_type" id="couponDiscountType" class="cn-input cn-select-raw">
                            <option value="percentage">Percentage Discount (% OFF)</option>
                            <option value="fixed">Flat Cash Deduction (Flat Rs OFF)</option>
                        </select>
                        <i class="fa-solid fa-chevron-down cn-select-arrow"></i>
                    </div>
                </div>

                <div class="cn-field-wrap">
                    <label class="cn-label">Discount Value <span style="color:#ff8c00;">*</span></label>
                    <div class="cn-input-wrapper">
                        <div class="cn-input-icon"><i class="fa-solid fa-tag" style="color:#ff8c00;"></i></div>
                        <input type="number" step="0.01" name="discount_value" id="couponDiscountValue" required placeholder="e.g. 10 (for 10%) or 500" class="cn-input">
                    </div>
                </div>
            </div>

            <!-- Minimum Spend & Expiry Date -->
            <div class="cn-fields-grid" style="margin-top:16px;">
                <div class="cn-field-wrap">
                    <label class="cn-label">Minimum Spend (RS)</label>
                    <div class="cn-input-wrapper">
                        <div class="cn-input-icon"><i class="fa-solid fa-wallet" style="color:#ff8c00;"></i></div>
                        <input type="number" step="0.01" name="min_spend" id="couponMinSpend" value="0" placeholder="0" class="cn-input">
                        <span class="cn-input-suffix">Rs</span>
                    </div>
                </div>

                <div class="cn-field-wrap">
                    <label class="cn-label">Expiry Date (Optional)</label>
                    <div class="cn-input-wrapper">
                        <div class="cn-input-icon"><i class="fa-solid fa-calendar-days" style="color:#ff8c00;"></i></div>
                        <input type="date" name="expiry_date" id="couponExpiryDate" class="cn-input cn-input-date" placeholder="dd / mm / yyyy">
                        <i class="fa-regular fa-calendar cn-input-calendar-btn" onclick="document.getElementById('couponExpiryDate').showPicker ? document.getElementById('couponExpiryDate').showPicker() : document.getElementById('couponExpiryDate').focus()"></i>
                    </div>
                </div>
            </div>

            <!-- Bottom Action Footer -->
            <div class="cn-modal-footer">
                <button type="button" class="cn-btn-reset" onclick="resetCouponForm()">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </button>
                <div style="display:flex; align-items:center; gap:12px;">
                    <button type="button" class="cn-btn-cancel" onclick="closeCouponModal()">
                        <i class="fa-solid fa-xmark"></i> Cancel
                    </button>
                    <button type="submit" class="cn-btn-create" id="submitBtn">
                        <i class="fa-solid fa-floppy-disk"></i> <span id="submitBtnText">Create Coupon</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
/* ─────────────────────────────────────────────────────────────
   EXACT REFERENCE DESIGN STYLING: COUPONS & OFFERS MANAGER
   ───────────────────────────────────────────────────────────── */

/* Header Button */
.btn-create-coupon {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #0b0c10;
    font-weight: 700;
    font-size: 0.88rem;
    padding: 12px 20px;
    border-radius: 12px;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 18px rgba(245,158,11,0.35);
    transition: all 0.25s ease;
}
.btn-create-coupon:hover {
    background: linear-gradient(135deg, #fbbf24, #f59e0b);
    transform: translateY(-2px);
    box-shadow: 0 6px 24px rgba(245,158,11,0.5);
}

/* KPI Cards Grid */
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}
.kpi-card {
    background: #111319;
    border: 1px solid rgba(255,255,255,0.07);
    border-radius: 18px;
    padding: 22px 20px 10px;
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    transition: transform 0.25s, border-color 0.25s;
}
.kpi-card:hover {
    transform: translateY(-4px);
    border-color: rgba(255,255,255,0.14);
}
.kpi-card-top {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    position: relative;
    z-index: 2;
}
.kpi-icon-wrap {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}
.icon-gold {
    background: radial-gradient(circle, rgba(245,158,11,0.3) 0%, rgba(245,158,11,0.05) 100%);
    color: #f59e0b;
    box-shadow: 0 0 18px rgba(245,158,11,0.3);
}
.icon-green {
    background: radial-gradient(circle, rgba(16,185,129,0.3) 0%, rgba(16,185,129,0.05) 100%);
    color: #10b981;
    box-shadow: 0 0 18px rgba(16,185,129,0.3);
}
.icon-blue {
    background: radial-gradient(circle, rgba(59,130,246,0.3) 0%, rgba(59,130,246,0.05) 100%);
    color: #3b82f6;
    box-shadow: 0 0 18px rgba(59,130,246,0.3);
}
.icon-purple {
    background: radial-gradient(circle, rgba(168,85,247,0.3) 0%, rgba(168,85,247,0.05) 100%);
    color: #a855f7;
    box-shadow: 0 0 18px rgba(168,85,247,0.3);
}

.kpi-data {
    flex: 1;
}
.kpi-label {
    display: block;
    font-size: 0.76rem;
    color: #94a3b8;
    margin-bottom: 4px;
    font-weight: 500;
}
.kpi-num-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
}
.kpi-num {
    font-size: 1.8rem;
    font-weight: 700;
    color: #fff;
    line-height: 1;
}
.kpi-trend {
    font-size: 0.74rem;
    font-weight: 600;
}
.trend-green {
    color: #10b981;
}

/* Sparklines */
.kpi-sparkline-wrap {
    margin-top: 10px;
    height: 40px;
    position: relative;
    z-index: 1;
}
.sparkline-svg {
    width: 100%;
    height: 100%;
    overflow: visible;
}

/* Main Deck & Table Container */
.main-coupons-deck {
    background: #111319;
    border: 1px solid rgba(255,255,255,0.07);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(0,0,0,0.6);
}
.deck-header {
    padding: 20px 24px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}
.deck-title {
    font-size: 1.12rem;
    font-weight: 700;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 10px;
}
.deck-gift-icon {
    font-size: 1.25rem;
}
.deck-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}
.deck-search-wrap {
    position: relative;
    width: 240px;
}
.search-ico {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    font-size: 0.8rem;
}
.deck-search-input {
    width: 100%;
    background: #171922;
    border: 1px solid rgba(255,255,255,0.08);
    color: #fff;
    padding: 9px 12px 9px 34px;
    border-radius: 10px;
    font-size: 0.82rem;
    outline: none;
    transition: border-color 0.2s;
}
.deck-search-input:focus {
    border-color: #f59e0b;
}
.btn-deck-filter {
    background: rgba(245,158,11,0.1);
    color: #f59e0b;
    border: 1px solid rgba(245,158,11,0.3);
    padding: 9px 16px;
    border-radius: 10px;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
}
.btn-deck-filter:hover {
    background: #f59e0b;
    color: #0b0c10;
}

/* Table */
.coupons-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.85rem;
    text-align: left;
}
.coupons-table th {
    padding: 16px 18px;
    color: #64748b;
    font-size: 0.72rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
    background: rgba(255,255,255,0.01);
}
.coupons-table td {
    padding: 16px 18px;
    border-bottom: 1px solid rgba(255,255,255,0.04);
    vertical-align: middle;
}
.coupons-table tr:hover td {
    background: rgba(255,255,255,0.015);
}

/* Product Thumbnail */
.product-thumb-box {
    width: 58px;
    height: 58px;
    border-radius: 10px;
    overflow: hidden;
    background: #171922;
    border: 1px solid rgba(255,255,255,0.08);
    display: flex;
    align-items: center;
    justify-content: center;
}
.product-thumb-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Code & Title Cell */
.code-title-cell {
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.coupon-code-pill-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.coupon-code-pill {
    background: rgba(245,158,11,0.08);
    border: 1px dashed rgba(245,158,11,0.5);
    color: #f59e0b;
    font-family: monospace;
    font-weight: 700;
    font-size: 0.85rem;
    letter-spacing: 1px;
    padding: 3px 8px;
    border-radius: 6px;
}
.btn-copy-code {
    background: none;
    border: none;
    color: #64748b;
    cursor: pointer;
    font-size: 0.82rem;
    padding: 2px 4px;
    transition: color 0.2s;
}
.btn-copy-code:hover {
    color: #fff;
}
.coupon-row-title {
    color: #fff;
    font-size: 0.9rem;
    font-weight: 600;
}
.coupon-row-desc {
    color: #64748b;
    font-size: 0.74rem;
    max-width: 280px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Glowing Badges */
.glow-badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.72rem;
    letter-spacing: 0.5px;
    color: #fff;
    text-transform: uppercase;
    white-space: nowrap;
}
.glow-badge-red {
    background: #e63946;
    box-shadow: 0 0 16px rgba(230,57,70,0.5);
}
.glow-badge-green {
    background: #10b981;
    box-shadow: 0 0 16px rgba(16,185,129,0.5);
}
.glow-badge-purple {
    background: #8b5cf6;
    box-shadow: 0 0 16px rgba(139,92,246,0.5);
}

.cell-min-spend {
    color: #cbd5e1;
    font-weight: 500;
}
.cell-expiry {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #94a3b8;
    font-size: 0.78rem;
}
.cell-expiry i {
    font-size: 0.85rem;
}
.cell-redemptions {
    color: #cbd5e1;
    font-weight: 600;
    font-size: 0.88rem;
}

/* Featured Badges */
.badge-featured-yes {
    background: rgba(16,185,129,0.15);
    color: #10b981;
    border: 1px solid rgba(16,185,129,0.3);
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.badge-featured-no {
    color: #64748b;
    font-size: 0.75rem;
}

/* iOS Style Switch */
.ios-switch-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    user-select: none;
}
.ios-switch {
    width: 44px;
    height: 24px;
    border-radius: 999px;
    background: #334155;
    position: relative;
    transition: background 0.25s ease;
}
.ios-switch.active {
    background: #10b981;
    box-shadow: 0 0 10px rgba(16,185,129,0.4);
}
.switch-knob {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #fff;
    position: absolute;
    top: 3px;
    left: 4px;
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 2px 4px rgba(0,0,0,0.3);
}
.ios-switch.active .switch-knob {
    transform: translateX(18px);
}
.switch-label {
    font-size: 0.78rem;
    font-weight: 600;
}
.text-green { color: #10b981; }
.text-grey { color: #64748b; }

/* Action Buttons */
.actions-cell {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.btn-action-edit {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #1e222d;
    border: 1px solid rgba(255,255,255,0.08);
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-action-edit:hover {
    color: #fff;
    border-color: #f59e0b;
    background: #2a2e3d;
}
.btn-action-delete {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: rgba(239,68,68,0.12);
    border: 1px solid rgba(239,68,68,0.25);
    color: #ef4444;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-action-delete:hover {
    background: #ef4444;
    color: #fff;
}

/* Deck Footer */
.deck-footer {
    padding: 16px 24px;
    border-top: 1px solid rgba(255,255,255,0.06);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
}
.footer-count-text {
    font-size: 0.82rem;
    color: #64748b;
}
.footer-count-text strong {
    color: #94a3b8;
}
.pagination-buttons {
    display: flex;
    align-items: center;
    gap: 6px;
}
.btn-page {
    background: #171922;
    border: 1px solid rgba(255,255,255,0.08);
    color: #94a3b8;
    font-size: 0.78rem;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 8px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
}
.btn-page:hover:not(:disabled) {
    color: #fff;
    border-color: #f59e0b;
}
.btn-page:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}
.btn-page-active {
    background: #f59e0b !important;
    color: #000 !important;
    border-color: #f59e0b !important;
    font-weight: 700;
}

/* Modal Styling */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.8);
    backdrop-filter: blur(8px);
    z-index: 99999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
/* ─────────────────────────────────────────────────────────────
   EXACT REFERENCE DESIGN: CREATE NEW COUPON MODAL
   ───────────────────────────────────────────────────────────── */
.cn-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(10px);
    z-index: 99999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.cn-modal-card {
    background: #090b11;
    border: 1px solid rgba(255, 140, 0, 0.38);
    border-radius: 22px;
    width: 100%;
    max-width: 680px;
    max-height: 94vh;
    overflow-y: auto;
    box-shadow: 0 0 45px rgba(255, 120, 0, 0.24), 0 25px 80px rgba(0, 0, 0, 0.98);
    position: relative;
    overflow-x: hidden;
    color: #e2e8f0;
}
.cn-modal-sweep-accent {
    position: absolute;
    top: 0;
    right: 0;
    width: 280px;
    height: 120px;
    background: radial-gradient(ellipse at 100% 0%, rgba(255, 140, 0, 0.35) 0%, rgba(255, 140, 0, 0.08) 50%, transparent 80%);
    pointer-events: none;
    z-index: 1;
}
.cn-modal-header {
    padding: 24px 28px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 2;
}
.cn-badge-ticket {
    width: 48px;
    height: 48px;
    border-radius: 13px;
    background: linear-gradient(135deg, #ffb800 0%, #ff5500 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    box-shadow: 0 4px 20px rgba(255, 100, 0, 0.55);
    transform: rotate(-6deg);
    flex-shrink: 0;
}
.cn-modal-title {
    margin: 0;
    font-size: 1.35rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: -0.2px;
}
.cn-modal-subtitle {
    margin: 3px 0 0;
    color: #94a3b8;
    font-size: 0.82rem;
}
.cn-close-pill {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.2s;
}
.cn-close-pill:hover {
    background: rgba(255, 255, 255, 0.18);
    transform: scale(1.05);
}
.cn-modal-form {
    padding: 6px 28px 24px;
    position: relative;
    z-index: 2;
}

/* Associate with Product Card */
.cn-associate-card {
    background: rgba(15, 19, 28, 0.85);
    border: 1px solid rgba(255, 140, 0, 0.25);
    border-radius: 16px;
    padding: 18px 20px;
    margin-bottom: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
}
.cn-assoc-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
}
.cn-handshake-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, rgba(255, 140, 0, 0.25), rgba(255, 140, 0, 0.08));
    border: 1px solid rgba(255, 140, 0, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ff8c00;
    font-size: 1.15rem;
    flex-shrink: 0;
}
.cn-assoc-title {
    font-weight: 600;
    color: #fff;
    font-size: 0.93rem;
}
.cn-assoc-sub {
    color: #94a3b8;
    font-size: 0.77rem;
    margin-top: 2px;
}

/* iOS Style Toggle Switch */
.cn-ios-toggle {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    user-select: none;
}
.cn-ios-toggle input {
    display: none;
}
.cn-ios-slider {
    width: 44px;
    height: 24px;
    background: #334155;
    border-radius: 20px;
    position: relative;
    transition: background 0.25s ease;
}
.cn-ios-slider::before {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 20px;
    height: 20px;
    background: #fff;
    border-radius: 50%;
    transition: transform 0.25s ease;
    box-shadow: 0 2px 6px rgba(0,0,0,0.4);
}
.cn-ios-toggle input:checked + .cn-ios-slider {
    background: #ff8c00;
}
.cn-ios-toggle input:checked + .cn-ios-slider::before {
    transform: translateX(20px);
}
.cn-ios-text {
    font-size: 0.8rem;
    font-weight: 600;
    color: #cbd5e1;
    min-width: 24px;
}

/* Select Dropdown Box */
.cn-select-box {
    position: relative;
    background: #10141f;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    display: flex;
    align-items: center;
}
.cn-input-icon-cube {
    padding-left: 14px;
    color: #00c0fa;
    font-size: 1rem;
    display: flex;
    align-items: center;
}
.cn-select-styled {
    flex: 1;
    background: transparent;
    border: none;
    color: #fff;
    padding: 12px 14px;
    font-size: 0.88rem;
    outline: none;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
}
.cn-select-styled option {
    background: #0f131d;
    color: #fff;
}
.cn-select-arrow {
    position: absolute;
    right: 14px;
    pointer-events: none;
    color: #94a3b8;
    font-size: 0.8rem;
}
.cn-assoc-info {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    font-size: 0.77rem;
    color: #94a3b8;
}
.cn-assoc-info i {
    color: #38bdf8;
    font-size: 0.82rem;
}

/* Fields Grid & Inputs */
.cn-fields-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.cn-field-wrap {
    display: flex;
    flex-direction: column;
}
.cn-label {
    font-size: 0.8rem;
    font-weight: 600;
    color: #fff;
    margin-bottom: 7px;
}
.cn-input-wrapper {
    position: relative;
    background: #0f131c;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    display: flex;
    align-items: center;
    transition: all 0.25s ease;
}
.cn-input-wrapper:focus-within {
    border-color: #ff8c00;
    box-shadow: 0 0 14px rgba(255, 140, 0, 0.32);
}
.cn-input-highlight {
    border-color: #ff8c00;
    box-shadow: 0 0 12px rgba(255, 140, 0, 0.28);
}
.cn-input-icon {
    padding-left: 14px;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    flex-shrink: 0;
}
.cn-input-icon-badge {
    margin-left: 12px;
    width: 22px;
    height: 22px;
    border-radius: 6px;
    background: linear-gradient(135deg, #ffb800, #ff5500);
    color: #000;
    font-weight: 900;
    font-size: 0.78rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.cn-input {
    flex: 1;
    background: transparent;
    border: none;
    color: #fff;
    padding: 12px 14px;
    font-size: 0.88rem;
    outline: none;
    width: 100%;
}
.cn-input::placeholder {
    color: #64748b;
}
.cn-input-code {
    font-family: monospace;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.cn-input-suffix {
    padding-right: 14px;
    color: #94a3b8;
    font-size: 0.82rem;
    font-weight: 600;
}
.cn-input-calendar-btn {
    padding-right: 14px;
    color: #94a3b8;
    font-size: 0.95rem;
    cursor: pointer;
    transition: color 0.2s;
}
.cn-input-calendar-btn:hover {
    color: #ff8c00;
}
.cn-select-raw {
    appearance: none;
    -webkit-appearance: none;
    cursor: pointer;
    padding-right: 32px;
}
.cn-select-raw option {
    background: #0f131d;
    color: #fff;
}

/* Textarea & Counter */
.cn-textarea-wrapper {
    position: relative;
    background: #0f131c;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    padding: 10px 14px 26px 42px;
    transition: all 0.25s ease;
}
.cn-textarea-wrapper:focus-within {
    border-color: #ff8c00;
    box-shadow: 0 0 14px rgba(255, 140, 0, 0.32);
}
.cn-textarea-icon {
    position: absolute;
    top: 14px;
    left: 14px;
    font-size: 0.95rem;
}
.cn-textarea {
    width: 100%;
    background: transparent;
    border: none;
    color: #fff;
    font-size: 0.88rem;
    outline: none;
    resize: none;
    font-family: inherit;
    line-height: 1.5;
}
.cn-textarea::placeholder {
    color: #64748b;
}
.cn-char-counter {
    position: absolute;
    bottom: 8px;
    right: 14px;
    color: #64748b;
    font-size: 0.72rem;
    font-family: monospace;
}

/* Footer Action Buttons */
.cn-modal-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}
.cn-btn-reset {
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: #cbd5e1;
    padding: 11px 22px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.86rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
}
.cn-btn-reset:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}
.cn-btn-cancel {
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: #cbd5e1;
    padding: 11px 22px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.86rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
}
.cn-btn-cancel:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}
.cn-btn-create {
    background: linear-gradient(135deg, #ff9900 0%, #ff7700 100%);
    color: #000;
    font-weight: 700;
    padding: 11px 26px;
    border-radius: 12px;
    border: none;
    font-size: 0.88rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 0 20px rgba(255, 140, 0, 0.45);
    transition: all 0.25s ease;
}
.cn-btn-create:hover {
    background: linear-gradient(135deg, #ffaa00 0%, #ff8800 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 25px rgba(255, 140, 0, 0.6);
}
@media (max-width: 640px) {
    .cn-fields-grid {
        grid-template-columns: 1fr;
    }
    .cn-modal-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    .cn-modal-bag-art {
        display: none;
    }
}
</style>

<script>
function toggleAssocProduct(isChecked) {
    var box = document.getElementById('assocProductBox');
    var txt = document.getElementById('assocToggleText');
    if (txt) txt.textContent = isChecked ? 'Yes' : 'No';
    if (box) {
        box.style.opacity = isChecked ? '1' : '0.4';
        box.style.pointerEvents = isChecked ? 'auto' : 'none';
        if (!isChecked) {
            document.getElementById('couponProductId').value = '';
        }
    }
}

function updateCouponCharCount(textarea) {
    var counter = document.getElementById('couponCharCounter');
    if (counter) {
        counter.textContent = (textarea.value.length) + '/200';
    }
}

function resetCouponForm() {
    var form = document.getElementById('couponForm');
    if (form) {
        form.reset();
        document.getElementById('couponId').value = '0';
        document.getElementById('formAction').value = 'create';
        document.getElementById('submitBtnText').textContent = 'Create Coupon';
        document.getElementById('modalTitle').textContent = 'Create New Coupon';
        document.getElementById('couponCharCounter').textContent = '0/200';
        document.getElementById('assocToggle').checked = true;
        toggleAssocProduct(true);
    }
}

function openCouponModal(mode, data) {
    var overlay = document.getElementById('couponModalOverlay');
    var title = document.getElementById('modalTitle');
    var action = document.getElementById('formAction');
    var submitBtnText = document.getElementById('submitBtnText');

    if (mode === 'create') {
        title.textContent = 'Create New Coupon';
        action.value = 'create';
        if (submitBtnText) submitBtnText.textContent = 'Create Coupon';

        document.getElementById('couponId').value = '0';
        document.getElementById('couponProductId').value = '';
        document.getElementById('couponCode').value = '';
        document.getElementById('couponTitle').value = '';
        document.getElementById('couponDescription').value = '';
        document.getElementById('couponDiscountType').value = 'percentage';
        document.getElementById('couponDiscountValue').value = '';
        document.getElementById('couponMinSpend').value = '0';
        document.getElementById('couponExpiryDate').value = '';
        document.getElementById('couponUsageLimit').value = '';
        document.getElementById('couponStatus').value = 'active';
        document.getElementById('couponIsFeatured').value = '1';
        document.getElementById('couponCharCounter').textContent = '0/200';
        document.getElementById('assocToggle').checked = true;
        toggleAssocProduct(true);
    } else if (mode === 'update' && data) {
        title.textContent = 'Edit Coupon: ' + data.code;
        action.value = 'update';
        if (submitBtnText) submitBtnText.textContent = 'Save Changes';

        document.getElementById('couponId').value = data.id;
        document.getElementById('couponProductId').value = data.product_id || '';
        document.getElementById('couponCode').value = data.code;
        document.getElementById('couponTitle').value = data.title;
        document.getElementById('couponDescription').value = data.description || '';
        document.getElementById('couponDiscountType').value = data.discount_type || 'percentage';
        document.getElementById('couponDiscountValue').value = data.discount_value;
        document.getElementById('couponMinSpend').value = data.min_spend || '0';
        document.getElementById('couponExpiryDate').value = data.expiry_date || '';
        document.getElementById('couponUsageLimit').value = data.usage_limit || '';
        document.getElementById('couponStatus').value = data.status || 'active';
        document.getElementById('couponIsFeatured').value = data.is_featured ? '1' : '0';
        
        var descLen = (data.description || '').length;
        document.getElementById('couponCharCounter').textContent = descLen + '/200';

        var hasProduct = Boolean(data.product_id);
        document.getElementById('assocToggle').checked = hasProduct;
        toggleAssocProduct(hasProduct);
    }

    overlay.style.display = 'flex';
}

function closeCouponModal() {
    document.getElementById('couponModalOverlay').style.display = 'none';
}

function filterCouponsTable() {
    var q = document.getElementById('couponSearchInput').value.toLowerCase();
    var rows = document.querySelectorAll('#couponsTable tbody tr');
    var visible = 0;
    rows.forEach(function(row) {
        var text = row.textContent.toLowerCase();
        if (text.indexOf(q) !== -1) {
            row.style.display = '';
            visible++;
        } else {
            row.style.display = 'none';
        }
    });
    var countSpan = document.getElementById('showingCount');
    if (countSpan) {
        countSpan.textContent = visible > 0 ? ('1 to ' + visible) : '0';
    }
}

function toggleFilterMode(btn) {
    var input = document.getElementById('couponSearchInput');
    if (input) {
        input.focus();
        input.select();
    }
}

function copyToClipboard(text, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(function() {
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-check" style="color:#10b981;"></i>';
            setTimeout(function() { btn.innerHTML = orig; }, 1800);
        });
    }
}

function toggleCouponStatus(id, wrap) {
    var sw = wrap.querySelector('.ios-switch');
    var lbl = wrap.querySelector('.switch-label');
    var isCurrentlyActive = sw.classList.contains('active');
    
    // Optimistic UI update
    sw.classList.toggle('active');
    if (isCurrentlyActive) {
        lbl.textContent = 'Inactive';
        lbl.className = 'switch-label text-grey';
    } else {
        lbl.textContent = 'Active';
        lbl.className = 'switch-label text-green';
    }

    // Send POST
    var formData = new URLSearchParams();
    formData.append('action', 'toggle_status');
    formData.append('id', id);
    formData.append('csrf_token', '<?php echo generate_csrf_token(); ?>');

    fetch('coupons.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData.toString()
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (!data.success) {
            // Revert on failure
            sw.classList.toggle('active');
        }
    })
    .catch(function(err) {
        console.error('Status toggle error:', err);
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
