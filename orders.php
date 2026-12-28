<?php
/**
 * Orders Management Console - Premium Notification Cards View
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

// Handle quick status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id'] ?? 0);
    $order_status = sanitize($_POST['order_status'] ?? '');
    $payment_status = sanitize($_POST['payment_status'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'Security check failed. Token mismatch.';
        $message_type = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?");
            $stmt->execute([$order_status, $payment_status, $order_id]);
            $message = "Order #{$order_id} updated successfully.";
        } catch (\Exception $e) {
            $message = "Error updating order: " . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// Filter
$filter_status = sanitize($_GET['status'] ?? 'all');
$filter_payment = sanitize($_GET['payment'] ?? 'all');
$filter_source = sanitize($_GET['source'] ?? 'all');
$search = sanitize($_GET['q'] ?? '');

$where = [];
$params = [];
if ($filter_status !== 'all') { $where[] = 'o.order_status = ?'; $params[] = $filter_status; }
if ($filter_payment !== 'all') { $where[] = 'o.payment_status = ?'; $params[] = $filter_payment; }
if ($filter_source !== 'all') { $where[] = 'COALESCE(oa.last_touch_source, "Direct Website") = ?'; $params[] = $filter_source; }
if ($search) { $where[] = '(o.customer_name LIKE ? OR o.email LIKE ? OR o.phone LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$orders = $pdo->prepare("SELECT o.*, oa.last_touch_source, oa.first_touch_source, oa.is_manually_corrected, oa.utm_campaign FROM orders o LEFT JOIN order_attributions oa ON o.id = oa.order_id $whereSQL ORDER BY o.id DESC");
$orders->execute($params);
$orders = $orders->fetchAll();

// Count by status
$counts = $pdo->query("SELECT order_status, COUNT(*) as cnt FROM orders GROUP BY order_status")->fetchAll(PDO::FETCH_KEY_PAIR);
$total_orders = array_sum($counts);
$pending_count = $counts['pending'] ?? 0;

// Source styling helper function
if (!function_exists('get_source_badge_meta')) {
    function get_source_badge_meta($src) {
        $src = trim($src ?? '');
        switch ($src) {
            case 'Facebook':
                return ['icon' => 'fa-brands fa-facebook', 'color' => '#1877f2', 'bg' => 'rgba(24,119,242,0.15)', 'border' => 'rgba(24,119,242,0.3)'];
            case 'Instagram':
                return ['icon' => 'fa-brands fa-instagram', 'color' => '#e1306c', 'bg' => 'rgba(225,48,108,0.15)', 'border' => 'rgba(225,48,108,0.3)'];
            case 'TikTok':
                return ['icon' => 'fa-brands fa-tiktok', 'color' => '#00f2fe', 'bg' => 'rgba(0,242,254,0.15)', 'border' => 'rgba(0,242,254,0.3)'];
            case 'Google Search':
                return ['icon' => 'fa-brands fa-google', 'color' => '#4285f4', 'bg' => 'rgba(66,133,244,0.15)', 'border' => 'rgba(66,133,244,0.3)'];
            case 'Google Ads':
                return ['icon' => 'fa-solid fa-bullhorn', 'color' => '#ea4335', 'bg' => 'rgba(234,67,53,0.15)', 'border' => 'rgba(234,67,53,0.3)'];
            case 'YouTube':
                return ['icon' => 'fa-brands fa-youtube', 'color' => '#ff0000', 'bg' => 'rgba(255,0,0,0.15)', 'border' => 'rgba(255,0,0,0.3)'];
            case 'WhatsApp':
                return ['icon' => 'fa-brands fa-whatsapp', 'color' => '#25d366', 'bg' => 'rgba(37,211,102,0.15)', 'border' => 'rgba(37,211,102,0.3)'];
            case 'Direct Website':
            case 'Direct':
                return ['icon' => 'fa-solid fa-compass', 'color' => '#d4af37', 'bg' => 'rgba(212,175,55,0.15)', 'border' => 'rgba(212,175,55,0.3)'];
            case 'Organic Search':
                return ['icon' => 'fa-solid fa-magnifying-glass', 'color' => '#10b981', 'bg' => 'rgba(16,185,129,0.15)', 'border' => 'rgba(16,185,129,0.3)'];
            case 'Referral Website':
            case 'Referral':
                return ['icon' => 'fa-solid fa-link', 'color' => '#8b5cf6', 'bg' => 'rgba(139,92,246,0.15)', 'border' => 'rgba(139,92,246,0.3)'];
            case 'Email Marketing':
            case 'Email':
                return ['icon' => 'fa-solid fa-envelope-open-text', 'color' => '#06b6d4', 'bg' => 'rgba(6,182,212,0.15)', 'border' => 'rgba(6,182,212,0.3)'];
            default:
                return ['icon' => 'fa-solid fa-circle-question', 'color' => '#94a3b8', 'bg' => 'rgba(148,163,184,0.15)', 'border' => 'rgba(148,163,184,0.3)'];
        }
    }
}

// Status color map
$statusColors = [
    'pending'   => '#f59e0b',
    'approved'  => '#3b82f6',
    'shipped'   => '#8b5cf6',
    'delivered' => '#10b981',
    'cancelled' => '#ef4444',
];
$statusIcons = [
    'pending'   => 'fa-clock',
    'approved'  => 'fa-check-circle',
    'shipped'   => 'fa-truck',
    'delivered' => 'fa-box-check',
    'cancelled' => 'fa-xmark-circle',
];
?>

<style>
/* ─── Orders Page Overrides ─── */
.orders-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 15px;
}
.orders-header h2 { font-size: 1.4rem; margin: 0; }
.filter-bar {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 20px;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 14px 18px;
}
.filter-bar select, .filter-bar input {
    background: #1c1c1c;
    border: 1px solid #333;
    color: var(--text-primary);
    padding: 7px 12px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-family: var(--font-body);
}
.filter-bar select:focus, .filter-bar input:focus { border-color: var(--gold); outline: none; }

/* Stats Row */
.stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}
.stat-chip {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 14px 16px;
    text-align: center;
}
.stat-chip .stat-num { font-size: 1.6rem; font-weight: 700; font-family: var(--font-heading); }
.stat-chip .stat-lbl { font-size: 0.7rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1px; margin-top: 3px; }

/* Order Notification Cards */
.orders-grid {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.order-card {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 14px;
    padding: 0;
    overflow: hidden;
    transition: all 0.25s;
    position: relative;
}
.order-card:hover {
    border-color: var(--gold);
    box-shadow: 0 8px 32px rgba(212,175,55,0.12);
    transform: translateY(-1px);
}
.order-card.status-pending  { border-left: 4px solid #f59e0b; }
.order-card.status-approved { border-left: 4px solid #3b82f6; }
.order-card.status-shipped  { border-left: 4px solid #8b5cf6; }
.order-card.status-delivered{ border-left: 4px solid #10b981; }
.order-card.status-cancelled{ border-left: 4px solid #ef4444; opacity: 0.75; }

/* Card Header Strip */
.order-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 20px;
    background: rgba(255,255,255,0.03);
    border-bottom: 1px solid var(--border-color);
    gap: 12px;
    flex-wrap: wrap;
}
.order-ref-badge {
    font-family: var(--font-heading);
    font-size: 0.95rem;
    color: var(--gold);
    font-weight: 700;
    letter-spacing: 1px;
}
.new-badge {
    background: #ef4444;
    color: #fff;
    font-size: 0.65rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 20px;
    letter-spacing: 1px;
    animation: newPulse 1.5s infinite;
}
@keyframes newPulse { 0%,100%{opacity:1} 50%{opacity:0.5} }
.order-time-stamp { font-size: 0.72rem; color: var(--text-secondary); }
.status-pill {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

/* Card Body */
.order-card-body {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 20px;
    padding: 18px 20px;
    align-items: start;
}
@media(max-width:700px) { .order-card-body { grid-template-columns: 1fr; } }

/* Products Section */
.order-products-strip {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.order-product-row {
    display: flex;
    align-items: center;
    gap: 14px;
    background: rgba(255,255,255,0.03);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    padding: 10px 14px;
}
.order-product-row img {
    width: 52px;
    height: 52px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid var(--border-color);
    flex-shrink: 0;
}
.order-product-details { flex: 1; }
.order-product-details .pname { font-size: 0.82rem; font-weight: 600; color: var(--text-primary); }
.order-product-details .pmeta { font-size: 0.72rem; color: var(--text-secondary); margin-top: 2px; }
.order-product-price { font-size: 0.85rem; font-weight: 700; color: var(--gold); white-space: nowrap; }

/* Info Columns */
.order-info-cols {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 200px;
}
.info-row {
    display: flex;
    flex-direction: column;
    font-size: 0.75rem;
}
.info-row .lbl { color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.5px; font-size: 0.65rem; margin-bottom: 1px; }
.info-row .val { color: var(--text-primary); font-weight: 600; }
.grand-total-display {
    background: rgba(212,175,55,0.08);
    border: 1px solid rgba(212,175,55,0.25);
    border-radius: 8px;
    padding: 10px 14px;
    text-align: center;
    margin-top: 4px;
}
.grand-total-display .gt-label { font-size: 0.65rem; color: var(--gold); text-transform: uppercase; letter-spacing: 1px; }
.grand-total-display .gt-amount { font-size: 1.3rem; font-weight: 700; color: var(--gold); font-family: var(--font-heading); }

/* Card Footer Actions */
.order-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 20px;
    border-top: 1px solid var(--border-color);
    background: rgba(255,255,255,0.02);
    gap: 10px;
    flex-wrap: wrap;
}
.order-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.btn-view-order {
    background: transparent;
    border: 1px solid var(--gold);
    color: var(--gold);
    padding: 7px 18px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-family: var(--font-body);
    cursor: pointer;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
}
.btn-view-order:hover { background: rgba(212,175,55,0.1); }
.btn-process-order {
    background: linear-gradient(135deg, #d4af37, #a0832a);
    border: none;
    color: #000;
    padding: 7px 20px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-family: var(--font-body);
    cursor: pointer;
    text-decoration: none;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
}
.btn-process-order:hover { transform: scale(1.04); box-shadow: 0 4px 16px rgba(212,175,55,0.35); }
.payment-method-badge {
    background: rgba(255,255,255,0.05);
    border: 1px solid var(--border-color);
    color: var(--text-secondary);
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
}
</style>

<!-- Page Header -->
<div class="orders-header">
    <div>
        <h2>📦 Client Orders</h2>
        <p style="color:var(--text-secondary);font-size:0.8rem;margin-top:3px;">
            <?php echo $total_orders; ?> total orders
            <?php if ($pending_count > 0): ?>
                · <span style="color:#f59e0b;font-weight:700;"><?php echo $pending_count; ?> pending action</span>
            <?php endif; ?>
        </p>
    </div>
    <a href="<?php echo BASE_URL; ?>admin/orders.php" class="admin-btn admin-btn-secondary" style="font-size:0.8rem;">
        <i class="fa-solid fa-rotate-right"></i> Refresh
    </a>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>" style="margin-bottom:20px;"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Stats Row -->
<div class="stats-row">
    <div class="stat-chip">
        <div class="stat-num" style="color:var(--gold);"><?php echo $total_orders; ?></div>
        <div class="stat-lbl">Total Orders</div>
    </div>
    <?php foreach (['pending'=>'#f59e0b','approved'=>'#3b82f6','shipped'=>'#8b5cf6','delivered'=>'#10b981','cancelled'=>'#ef4444'] as $st => $col): ?>
        <div class="stat-chip">
            <div class="stat-num" style="color:<?php echo $col; ?>"><?php echo $counts[$st] ?? 0; ?></div>
            <div class="stat-lbl"><?php echo ucfirst($st); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Filter Bar -->
<form method="GET" action="orders.php">
    <div class="filter-bar">
        <i class="fa-solid fa-filter" style="color:var(--gold);"></i>
        <input type="text" name="q" placeholder="Search name, email, phone…" value="<?php echo htmlspecialchars($search); ?>" style="flex:1; min-width:150px;">
        <select name="status">
            <option value="all" <?php echo $filter_status==='all'?'selected':''; ?>>All Statuses</option>
            <?php foreach (['pending','approved','shipped','delivered','cancelled'] as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $filter_status===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="payment">
            <option value="all" <?php echo $filter_payment==='all'?'selected':''; ?>>All Payments</option>
            <option value="pending" <?php echo $filter_payment==='pending'?'selected':''; ?>>Pending</option>
            <option value="paid" <?php echo $filter_payment==='paid'?'selected':''; ?>>Paid</option>
            <option value="failed" <?php echo $filter_payment==='failed'?'selected':''; ?>>Failed</option>
        </select>
        <select name="source">
            <option value="all" <?php echo $filter_source==='all'?'selected':''; ?>>All Sources</option>
            <?php 
            $filterSources = ['Facebook', 'Instagram', 'TikTok', 'Google Search', 'Google Ads', 'YouTube', 'WhatsApp', 'Direct Website', 'Referral Website', 'Email Marketing', 'Other Sources', 'Unknown Source'];
            foreach ($filterSources as $fsrc): ?>
                <option value="<?php echo $fsrc; ?>" <?php echo $filter_source===$fsrc?'selected':''; ?>><?php echo $fsrc; ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="admin-btn" style="padding:7px 18px; font-size:0.8rem;">Search</button>
        <?php if ($search || $filter_status!=='all' || $filter_payment!=='all' || $filter_source!=='all'): ?>
            <a href="orders.php" class="admin-btn admin-btn-secondary" style="padding:7px 14px; font-size:0.8rem;">Clear</a>
        <?php endif; ?>
    </div>
</form>

<!-- Orders Notification Cards -->
<?php if (!empty($orders)): ?>
    <div class="orders-grid">
    <?php foreach ($orders as $ord):
        // Fetch items with product image
        $item_stmt = $pdo->prepare("SELECT oi.*, p.image_path, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $item_stmt->execute([$ord['id']]);
        $items = $item_stmt->fetchAll();
        
        $st = $ord['order_status'];
        $stColor = $statusColors[$st] ?? '#888';
        $stIcon  = $statusIcons[$st] ?? 'fa-circle';
        $isNew = (strtotime($ord['created_at']) > time() - 3600);
        $ordNum = str_pad($ord['id'], 6, '0', STR_PAD_LEFT);
        $srcName = $ord['last_touch_source'] ?? 'Direct Website';
        $srcMeta = get_source_badge_meta($srcName);
    ?>
        <div class="order-card status-<?php echo $st; ?>">
            <!-- Header Strip -->
            <div class="order-card-header">
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <span class="order-ref-badge">#<?php echo $ordNum; ?></span>
                    <?php if ($isNew): ?>
                        <span class="new-badge">🟢 NEW ORDER</span>
                    <?php endif; ?>
                    <span class="status-pill" style="background:<?php echo $srcMeta['bg']; ?>; color:<?php echo $srcMeta['color']; ?>; border:1px solid <?php echo $srcMeta['border']; ?>; font-size:0.68rem;" title="Order Source: <?php echo htmlspecialchars($srcName); ?>">
                        <i class="<?php echo $srcMeta['icon']; ?>"></i> <?php echo htmlspecialchars($srcName); ?>
                        <?php if (!empty($ord['is_manually_corrected'])): ?>
                            <i class="fa-solid fa-pen" style="font-size:0.55rem; margin-left:3px;" title="Manually Corrected"></i>
                        <?php endif; ?>
                    </span>
                </div>
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <span class="order-time-stamp"><i class="fa-regular fa-clock"></i> <?php echo date('M d, Y · g:i A', strtotime($ord['created_at'])); ?></span>
                    <span class="status-pill" style="background:<?php echo $stColor; ?>22; color:<?php echo $stColor; ?>; border:1px solid <?php echo $stColor; ?>44;">
                        <i class="fa-solid <?php echo $stIcon; ?>"></i> <?php echo ucfirst($st); ?>
                    </span>
                    <?php 
                    $pColor = $ord['payment_status']==='paid' ? '#10b981' : ($ord['payment_status']==='failed' ? '#ef4444' : '#f59e0b');
                    ?>
                    <span class="status-pill" style="background:<?php echo $pColor; ?>22; color:<?php echo $pColor; ?>; border:1px solid <?php echo $pColor; ?>44;">
                        <i class="fa-solid fa-credit-card"></i> <?php echo ucfirst($ord['payment_status']); ?>
                    </span>
                </div>
            </div>

            <!-- Card Body -->
            <div class="order-card-body">
                <!-- Products List -->
                <div class="order-products-strip">
                    <?php foreach ($items as $it): 
                        $imgSrc = !empty($it['image_path']) ? BASE_URL . $it['image_path'] : BASE_URL . 'assets/images/product_fallback.jpg';
                        $lineTotal = $it['price'] * $it['quantity'];
                    ?>
                        <div class="order-product-row">
                            <img src="<?php echo htmlspecialchars($imgSrc); ?>"
                                 alt="<?php echo htmlspecialchars($it['product_name']); ?>"
                                 onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'">
                            <div class="order-product-details">
                                <div class="pname"><?php echo htmlspecialchars($it['product_name']); ?></div>
                                <div class="pmeta">
                                    SKU: AURA-<?php echo str_pad($it['product_id'] ?? 0, 6, '0', STR_PAD_LEFT); ?> &nbsp;·&nbsp;
                                    Qty: <strong style="color:var(--gold);">×<?php echo $it['quantity']; ?></strong> &nbsp;·&nbsp;
                                    Unit: <?php echo $currency . number_format($it['price'], 2); ?>
                                </div>
                            </div>
                            <div class="order-product-price"><?php echo $currency . number_format($lineTotal, 2); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Right Info Panel -->
                <div class="order-info-cols">
                    <div class="info-row">
                        <span class="lbl">👤 Customer</span>
                        <span class="val"><?php echo htmlspecialchars($ord['customer_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="lbl">📱 Phone</span>
                        <span class="val"><?php echo htmlspecialchars($ord['phone']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="lbl">📍 City</span>
                        <span class="val"><?php echo htmlspecialchars($ord['city']); ?>, <?php echo htmlspecialchars($ord['country']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="lbl">💳 Payment</span>
                        <span class="val"><?php echo htmlspecialchars($ord['payment_method']); ?></span>
                    </div>
                    <div class="grand-total-display">
                        <div class="gt-label">Grand Total</div>
                        <div class="gt-amount"><?php echo $currency . number_format($ord['total_price'], 2); ?></div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="order-card-footer">
                <div style="font-size:0.75rem; color:var(--text-secondary);">
                    <?php echo count($items); ?> item<?php echo count($items)!==1?'s':''; ?> · <?php echo htmlspecialchars($ord['email']); ?>
                </div>
                <div class="order-actions">
                    <a href="order-process.php?id=<?php echo $ord['id']; ?>" class="btn-view-order">
                        <i class="fa-solid fa-eye"></i> View Order
                    </a>
                    <a href="order-process.php?id=<?php echo $ord['id']; ?>" class="btn-process-order">
                        <i class="fa-solid fa-gears"></i> Process Order
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
<?php else: ?>
    <div style="text-align:center; padding:80px 20px; color:var(--text-secondary);">
        <i class="fa-solid fa-box-open" style="font-size:3rem; color:var(--border-color); display:block; margin-bottom:16px;"></i>
        <h3 style="color:var(--text-primary);">No orders found</h3>
        <p>Try adjusting your filters or check back later.</p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
