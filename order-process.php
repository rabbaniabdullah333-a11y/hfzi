<?php
/**
 * Order Process Page - Full Order Management Workspace
 */
require_once __DIR__ . '/../config/config.php';

// Force authentication
if (!is_logged_in() || !is_admin()) {
    header("Location: " . BASE_URL . "admin/login.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: orders.php"); exit; }

// Fetch site configuration
$settings_stmt = $pdo->prepare("SELECT site_name, currency, site_phone, site_email, site_address FROM settings WHERE id = 1 LIMIT 1");
$settings_stmt->execute();
$site_settings = $settings_stmt->fetch();
$site_name = $site_settings['site_name'] ?? 'AURA Luxury';
$currency = $site_settings['currency'] ?? '$';

// ── Handle Export Views (Invoice / Shipping Label) ───────────────────────────
if (isset($_GET['export'])) {
    // Fetch order details
    $stmt = $pdo->prepare("SELECT o.*, u.name AS user_name_acc FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    if (!$order) { die("Order not found."); }

    $items_stmt = $pdo->prepare("SELECT oi.*, p.image_path, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
    $items_stmt->execute([$id]);
    $items = $items_stmt->fetchAll();

    $subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
    $discount = max(0, $subtotal - $order['total_price']);
    $grand_total = $order['total_price'];
    $ordNum = str_pad($order['id'], 6, '0', STR_PAD_LEFT);
    $formatted_date = date('d M Y, g:i A', strtotime($order['created_at']));

    $export_type = $_GET['export'];
    
    if ($export_type === 'pdf' || $export_type === 'invoice') {
        // --- RENDER INVOICE ---
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Invoice #<?php echo $ordNum; ?></title>
            <style>
                body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #333; margin: 0; padding: 40px; background: #fff; font-size: 14px; line-height: 1.6; }
                .invoice-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eaeaea; padding-bottom: 20px; margin-bottom: 30px; }
                .brand-title { font-family: 'Georgia', serif; font-size: 28px; font-weight: bold; letter-spacing: 2px; color: #111; text-transform: uppercase; }
                .invoice-details { text-align: right; }
                .invoice-details h2 { margin: 0 0 5px; font-size: 20px; color: #d4af37; }
                .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 40px; }
                .section-title { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #888; margin-bottom: 8px; border-bottom: 1px solid #eaeaea; padding-bottom: 5px; font-weight: bold; }
                .address-block p { margin: 4px 0; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 40px; }
                th { background: #f9f9f9; text-align: left; padding: 12px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #eaeaea; }
                td { padding: 12px; border-bottom: 1px solid #eaeaea; vertical-align: middle; }
                .text-right { text-align: right; }
                .totals-table { width: 40%; margin-left: auto; margin-top: 20px; }
                .totals-table td { padding: 8px 12px; border: none; }
                .totals-table tr.grand-total td { font-size: 16px; font-weight: bold; color: #d4af37; border-top: 1px solid #eaeaea; padding-top: 12px; }
                .footer { text-align: center; margin-top: 60px; color: #888; font-size: 12px; border-top: 1px solid #eaeaea; padding-top: 20px; }
                @media print {
                    body { padding: 0; }
                    @page { margin: 1.5cm; }
                }
            </style>
        </head>
        <body>
            <div class="invoice-header">
                <div>
                    <div class="brand-title"><?php echo htmlspecialchars($site_name); ?></div>
                    <p style="margin: 5px 0 0; color: #666;"><?php echo htmlspecialchars($site_settings['site_email'] ?? 'info@auraluxury.com'); ?> | <?php echo htmlspecialchars($site_settings['site_phone'] ?? ''); ?></p>
                </div>
                <div class="invoice-details">
                    <h2>INVOICE</h2>
                    <p style="margin: 3px 0;"><strong>Order:</strong> #<?php echo $ordNum; ?></p>
                    <p style="margin: 3px 0;"><strong>Date:</strong> <?php echo $formatted_date; ?></p>
                </div>
            </div>

            <div class="grid">
                <div class="address-block">
                    <div class="section-title">Sender / Atelier</div>
                    <p><strong><?php echo htmlspecialchars($site_name); ?></strong></p>
                    <p><?php echo nl2br(htmlspecialchars($site_settings['site_address'] ?? 'Islamabad, Pakistan')); ?></p>
                    <p>Phone: <?php echo htmlspecialchars($site_settings['site_phone'] ?? '03477128889'); ?></p>
                </div>
                <div class="address-block">
                    <div class="section-title">Recipient / Client</div>
                    <p><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></p>
                    <p><?php echo nl2br(htmlspecialchars($order['address'])); ?></p>
                    <p><?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['country']); ?></p>
                    <p>Phone: <?php echo htmlspecialchars($order['phone']); ?></p>
                    <p>Email: <?php echo htmlspecialchars($order['email']); ?></p>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Item Description</th>
                        <th>SKU</th>
                        <th class="text-right">Price</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($it['product_name']); ?></strong></td>
                            <td>AURA-<?php echo str_pad($it['product_id'] ?? 0, 6, '0', STR_PAD_LEFT); ?></td>
                            <td class="text-right"><?php echo $currency . ' ' . number_format($it['price'], 2); ?></td>
                            <td class="text-right"><?php echo $it['quantity']; ?></td>
                            <td class="text-right"><?php echo $currency . ' ' . number_format($it['price'] * $it['quantity'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <table class="totals-table">
                <tr>
                    <td>Subtotal:</td>
                    <td class="text-right"><?php echo $currency . ' ' . number_format($subtotal, 2); ?></td>
                </tr>
                <tr>
                    <td>Shipping:</td>
                    <td class="text-right">Free</td>
                </tr>
                <?php if ($discount > 0): ?>
                    <tr style="color: #10b981;">
                        <td>Discount:</td>
                        <td class="text-right">-<?php echo $currency . ' ' . number_format($discount, 2); ?></td>
                    </tr>
                <?php endif; ?>
                <tr class="grand-total">
                    <td>Grand Total:</td>
                    <td class="text-right"><?php echo $currency . ' ' . number_format($grand_total, 2); ?></td>
                </tr>
            </table>

            <div class="footer">
                <p>Thank you for choosing <?php echo htmlspecialchars($site_name); ?>. We appreciate your patronage.</p>
                <p style="font-size: 10px; margin-top: 10px; letter-spacing: 1px;">THE ART OF EXCELLENCE</p>
            </div>

            <script>
                window.onload = function() {
                    window.print();
                }
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    if ($export_type === 'label') {
        // --- RENDER SHIPPING LABEL ---
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Shipping Label #<?php echo $ordNum; ?></title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #fff; color: #000; }
                .label-container { width: 380px; border: 3px solid #000; padding: 15px; margin: 0 auto; box-sizing: border-box; }
                .label-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; }
                .courier-title { font-size: 22px; font-weight: bold; text-transform: uppercase; }
                .order-ref { font-size: 14px; font-weight: bold; }
                .section { margin-bottom: 15px; border-bottom: 1px solid #ccc; padding-bottom: 10px; }
                .section:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
                .section-title { font-size: 10px; text-transform: uppercase; font-weight: bold; color: #555; margin-bottom: 4px; }
                .address p { margin: 3px 0; font-size: 13px; line-height: 1.4; }
                .cod-box { background: #000; color: #fff; text-align: center; padding: 10px; font-size: 18px; font-weight: bold; margin-top: 10px; text-transform: uppercase; }
                .non-cod-box { border: 2px solid #000; text-align: center; padding: 10px; font-size: 18px; font-weight: bold; margin-top: 10px; text-transform: uppercase; }
                .tracking-section { text-align: center; padding-top: 10px; }
                .barcode-placeholder { font-family: 'Courier New', Courier, monospace; font-size: 12px; font-weight: bold; border: 1px dashed #000; padding: 15px; margin-top: 5px; letter-spacing: 3px; text-transform: uppercase; }
            </style>
        </head>
        <body>
            <div class="label-container">
                <div class="label-header">
                    <div class="courier-title"><?php echo !empty($order['courier']) ? htmlspecialchars($order['courier']) : 'STANDARD'; ?></div>
                    <div class="order-ref">ORDER #<?php echo $ordNum; ?></div>
                </div>

                <div class="section">
                    <div class="section-title">From (Sender):</div>
                    <div class="address">
                        <p><strong><?php echo htmlspecialchars($site_name); ?></strong></p>
                        <p>Islamabad, Pakistan</p>
                        <p>Phone: <?php echo htmlspecialchars($site_settings['site_phone'] ?? '03477128889'); ?></p>
                    </div>
                </div>

                <div class="section">
                    <div class="section-title">To (Recipient):</div>
                    <div class="address">
                        <p><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></p>
                        <p><?php echo htmlspecialchars($order['address']); ?></p>
                        <p><?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['country']); ?></p>
                        <p><strong>Phone: <?php echo htmlspecialchars($order['phone']); ?></strong></p>
                    </div>
                </div>

                <div class="section">
                    <div class="section-title">Shipment Details:</div>
                    <div class="address">
                        <p>Items: <?php echo count($items); ?> package(s)</p>
                        <p>Weight: ~0.5 kg</p>
                    </div>
                    <?php if (strtoupper($order['payment_method']) === 'COD'): ?>
                        <div class="cod-box">
                            COD: <?php echo $currency . ' ' . number_format($grand_total, 2); ?>
                        </div>
                    <?php else: ?>
                        <div class="non-cod-box">
                            PREPAID / <?php echo htmlspecialchars($order['payment_method']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($order['tracking_number'])): ?>
                    <div class="section tracking-section">
                        <div class="section-title">Tracking Number:</div>
                        <div class="barcode-placeholder">
                            *<?php echo htmlspecialchars($order['tracking_number']); ?>*
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <script>
                window.onload = function() {
                    window.print();
                }
            </script>
        </body>
        </html>
        <?php
        exit;
    }
}

// Load shared admin header layout
require_once __DIR__ . '/includes/header.php';


$message = '';
$message_type = 'success';

// ── Handle status updates / actions ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'Security check failed.';
        $message_type = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_status') {
            $order_status   = sanitize($_POST['order_status'] ?? '');
            $payment_status = sanitize($_POST['payment_status'] ?? '');
            $tracking_no    = sanitize($_POST['tracking_number'] ?? '');
            $courier        = sanitize($_POST['courier'] ?? '');
            $notes          = $_POST['admin_notes'] ?? '';
            try {
                $pdo->prepare("UPDATE orders SET order_status=?, payment_status=?, tracking_number=?, courier=?, admin_notes=?, updated_at=NOW() WHERE id=?")
                    ->execute([$order_status, $payment_status, $tracking_no, $courier, $notes, $id]);
                $message = 'Order updated successfully.';
            } catch (\Exception $e) {
                $message = $e->getMessage(); $message_type = 'error';
            }
        }

        if ($action === 'quick_status') {
            $qs = sanitize($_POST['quick_status'] ?? '');
            try {
                $pdo->prepare("UPDATE orders SET order_status=?, updated_at=NOW() WHERE id=?")->execute([$qs, $id]);
                $message = 'Order status changed to: ' . ucfirst($qs);
            } catch (\Exception $e) {
                $message = $e->getMessage(); $message_type = 'error';
            }
        }

        if ($action === 'update_order_source') {
            $new_source = sanitize($_POST['manual_order_source'] ?? '');
            $correction_notes = sanitize($_POST['source_correction_notes'] ?? '');
            $admin_id = $_SESSION['user_id'] ?? 1;
            $admin_name = $_SESSION['user_name'] ?? 'Admin';
            
            if (!empty($new_source)) {
                $ok = manually_correct_order_source($pdo, $id, $new_source, $admin_id, $admin_name, $correction_notes);
                if ($ok) {
                    $message = "Order source successfully updated to '{$new_source}'.";
                } else {
                    $message = "Failed to update order source.";
                    $message_type = 'error';
                }
            }
        }
    }
}

// ── Fetch order ──────────────────────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT o.*, u.name AS user_name_acc FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { header("Location: orders.php"); exit; }

// ── Fetch marketing attribution record ────────────────────────────────────────
$mkt_stmt = $pdo->prepare("SELECT oa.*, mc.name AS campaign_title FROM order_attributions oa LEFT JOIN marketing_campaigns mc ON oa.campaign_id = mc.id WHERE oa.order_id = ? LIMIT 1");
$mkt_stmt->execute([$id]);
$order_mkt = $mkt_stmt->fetch(PDO::FETCH_ASSOC);

if (!$order_mkt) {
    record_order_attribution($pdo, $id, $order['customer_name'], $order['total_price'], $order['user_id']);
    $mkt_stmt->execute([$id]);
    $order_mkt = $mkt_stmt->fetch(PDO::FETCH_ASSOC);
}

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

// ── Fetch order items with product info ───────────────────────────────────────
$items_stmt = $pdo->prepare("SELECT oi.*, p.image_path, p.slug, p.stock FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$items_stmt->execute([$id]);
$items = $items_stmt->fetchAll();

$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
$shipping_fee = 0; // COD / free shipping
$discount = max(0, $subtotal - $order['total_price']);
$tax = 0;
$grand_total = $order['total_price'];

$ordNum = str_pad($order['id'], 6, '0', STR_PAD_LEFT);
$formatted_date = date('d F Y, g:i A', strtotime($order['created_at']));
$updated_date   = date('d F Y, g:i A', strtotime($order['updated_at']));

// Tracking/courier if columns exist
$tracking_number = $order['tracking_number'] ?? '';
$courier         = $order['courier'] ?? '';
$admin_notes     = $order['admin_notes'] ?? '';

// Status configs
$statusColors = ['pending'=>'#f59e0b','approved'=>'#3b82f6','shipped'=>'#8b5cf6','delivered'=>'#10b981','cancelled'=>'#ef4444'];
$paymentColors= ['pending'=>'#f59e0b','paid'=>'#10b981','failed'=>'#ef4444'];
$stColor = $statusColors[$order['order_status']] ?? '#888';
$pyColor = $paymentColors[$order['payment_status']] ?? '#888';

// Parse address parts (stored as single field)
$address_line = $order['address'] ?? '';
$city = $order['city'] ?? '';
$country = $order['country'] ?? '';
$maps_query = urlencode($address_line . ', ' . $city . ', ' . $country);
$wa_phone = preg_replace('/[^0-9]/', '', $order['phone'] ?? '');
if (strlen($wa_phone) === 11 && $wa_phone[0] === '0') {
    $wa_phone = '92' . substr($wa_phone, 1);
}
$wa_msg = urlencode("Hello " . $order['customer_name'] . ", regarding your AURA Luxury Order #" . $ordNum . ":");
?>

<style>
.proc-back-bar { display:flex; align-items:center; justify-content:space-between; margin-bottom:22px; flex-wrap:wrap; gap:12px; }
.proc-back-bar a.back-link { color:var(--text-secondary); text-decoration:none; font-size:0.85rem; display:flex; align-items:center; gap:7px; }
.proc-back-bar a.back-link:hover { color:var(--gold); }
.proc-grid {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 24px;
    align-items: start;
}
@media(max-width:1000px) { .proc-grid { grid-template-columns: 1fr; } }

/* Cards */
.pcard {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 20px;
}
.pcard h3 {
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: var(--gold);
    border-bottom: 1px solid var(--border-color);
    padding-bottom: 12px;
    margin: 0 0 18px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Status Banner */
.order-status-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, rgba(212,175,55,0.06), rgba(0,0,0,0));
    border: 1px solid rgba(212,175,55,0.2);
    border-radius: 14px;
    padding: 20px 24px;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 16px;
}
.order-id-display { font-family:var(--font-heading); font-size:1.5rem; color:var(--gold); }
.status-row { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
.status-badge-proc {
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Info Grid */
.info-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
@media(max-width:600px){ .info-grid { grid-template-columns:1fr; } }
.info-field { display:flex; flex-direction:column; gap:3px; }
.info-field .lbl { font-size:0.65rem; text-transform:uppercase; letter-spacing:1px; color:var(--text-secondary); }
.info-field .val { font-size:0.85rem; color:var(--text-primary); font-weight:600; }
.info-field .val a { color:var(--gold); text-decoration:none; }

/* Order Items Table */
.items-table { width:100%; border-collapse:collapse; }
.items-table th { font-size:0.7rem; text-transform:uppercase; letter-spacing:1px; color:var(--text-secondary); padding:8px 12px; text-align:left; border-bottom:1px solid var(--border-color); }
.items-table td { padding:12px; border-bottom:1px solid rgba(255,255,255,0.04); vertical-align:middle; }
.items-table tr:last-child td { border-bottom:none; }
.items-table img { width:50px; height:50px; object-fit:cover; border-radius:6px; border:1px solid var(--border-color); }
.item-name { font-size:0.83rem; font-weight:600; margin-bottom:3px; }
.item-sku { font-size:0.7rem; color:var(--text-secondary); }

/* Payment Summary */
.pay-row { display:flex; justify-content:space-between; padding:8px 0; font-size:0.85rem; border-bottom:1px solid rgba(255,255,255,0.04); }
.pay-row:last-child { border:none; }
.pay-row.total { font-size:1rem; font-weight:700; color:var(--gold); border-top:1px solid var(--border-color); padding-top:12px; margin-top:4px; }

/* Quick Action Buttons */
.qa-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.qa-btn {
    display:flex; align-items:center; gap:8px; padding:11px 14px;
    border-radius:8px; border:1px solid var(--border-color);
    font-size:0.78rem; font-weight:600; cursor:pointer;
    text-decoration:none; color:var(--text-primary);
    background: rgba(255,255,255,0.03);
    transition:all 0.2s; font-family:var(--font-body);
}
.qa-btn:hover { border-color:var(--gold); color:var(--gold); background:rgba(212,175,55,0.06); }
.qa-btn.whatsapp { border-color:#25d366; color:#25d366; }
.qa-btn.whatsapp:hover { background:rgba(37,211,102,0.08); }
.qa-btn.maps { border-color:#4285f4; color:#4285f4; }
.qa-btn.maps:hover { background:rgba(66,133,244,0.08); }

/* Progress Steps */
.progress-steps { display:flex; flex-direction:column; gap:0; }
.ps-step {
    display:flex; align-items:flex-start; gap:14px; padding:12px 0;
    border-left:2px solid var(--border-color); margin-left:10px;
    padding-left:20px; position:relative;
}
.ps-step.active { border-left-color:var(--gold); }
.ps-step.done   { border-left-color:#10b981; }
.ps-dot {
    position:absolute; left:-9px; top:14px;
    width:16px; height:16px; border-radius:50%;
    background:var(--card-bg); border:2px solid var(--border-color);
    display:flex; align-items:center; justify-content:center;
    font-size:0.5rem; color:transparent;
}
.ps-step.active .ps-dot { border-color:var(--gold); background:var(--gold); color:#000; font-size:0.6rem; }
.ps-step.done .ps-dot   { border-color:#10b981; background:#10b981; color:#fff; font-size:0.6rem; }
.ps-label { font-size:0.82rem; font-weight:600; }
.ps-time  { font-size:0.7rem; color:var(--text-secondary); }

/* Form elements in cards */
.pcard select, .pcard input[type="text"], .pcard textarea {
    width:100%; background:var(--input-bg); border:1px solid var(--border-color);
    color:var(--text-primary); padding:10px 14px; border-radius:8px;
    font-size:0.83rem; font-family:var(--font-body); outline:none;
    transition:border-color 0.2s;
}
.pcard select:focus, .pcard input:focus, .pcard textarea:focus { border-color:var(--gold); }
.pcard label { font-size:0.72rem; text-transform:uppercase; letter-spacing:0.8px; color:var(--text-secondary); display:block; margin-bottom:5px; }
.pcard .form-group { margin-bottom:14px; }

/* Action buttons strip */
.action-strip { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px; }
.act-btn {
    display:inline-flex; align-items:center; gap:7px;
    padding:9px 18px; border-radius:8px; font-size:0.78rem;
    font-weight:700; cursor:pointer; border:none; font-family:var(--font-body);
    text-decoration:none; transition:all 0.2s;
}
.act-accept   { background:linear-gradient(135deg,#10b981,#059669); color:#fff; }
.act-pack     { background:linear-gradient(135deg,#3b82f6,#1d4ed8); color:#fff; }
.act-ship     { background:linear-gradient(135deg,#8b5cf6,#6d28d9); color:#fff; }
.act-deliver  { background:linear-gradient(135deg,#d4af37,#a0832a); color:#000; }
.act-cancel   { background:linear-gradient(135deg,#ef4444,#b91c1c); color:#fff; }
.act-refund   { background:linear-gradient(135deg,#f59e0b,#d97706); color:#000; }
.act-btn:hover { transform:translateY(-1px); box-shadow:0 4px 16px rgba(0,0,0,0.3); }
</style>

<!-- Back Bar -->
<div class="proc-back-bar">
    <a href="orders.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Orders</a>
    <div style="font-size:0.8rem; color:var(--text-secondary);">
        Last updated: <?php echo $updated_date; ?>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>" style="margin-bottom:16px;"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Status Banner -->
<div class="order-status-banner">
    <div>
        <div style="font-size:0.7rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:1px; margin-bottom:5px;">Order Reference</div>
        <div class="order-id-display">#<?php echo $ordNum; ?></div>
        <div style="font-size:0.75rem; color:var(--text-secondary); margin-top:3px;"><?php echo $formatted_date; ?></div>
    </div>
    <div class="status-row">
        <span class="status-badge-proc" style="background:<?php echo $stColor; ?>22; color:<?php echo $stColor; ?>; border:1px solid <?php echo $stColor; ?>44;">
            <i class="fa-solid fa-box"></i> <?php echo ucfirst($order['order_status']); ?>
        </span>
        <span class="status-badge-proc" style="background:<?php echo $pyColor; ?>22; color:<?php echo $pyColor; ?>; border:1px solid <?php echo $pyColor; ?>44;">
            <i class="fa-solid fa-credit-card"></i> <?php echo ucfirst($order['payment_status']); ?>
        </span>
        <span class="status-badge-proc" style="background:rgba(255,255,255,0.05); color:var(--text-secondary); border:1px solid var(--border-color);">
            <i class="fa-solid fa-wallet"></i> <?php echo htmlspecialchars($order['payment_method']); ?>
        </span>
    </div>
</div>

<!-- Main Grid -->
<div class="proc-grid">
    <!-- LEFT COLUMN -->
    <div>

        <!-- ① Order Information -->
        <div class="pcard">
            <h3><i class="fa-solid fa-file-lines"></i> Order Information</h3>
            <div class="info-grid">
                <div class="info-field"><span class="lbl">Order ID</span><span class="val">#<?php echo $ordNum; ?></span></div>
                <div class="info-field"><span class="lbl">Order Date</span><span class="val"><?php echo $formatted_date; ?></span></div>
                <div class="info-field"><span class="lbl">Order Status</span><span class="val" style="color:<?php echo $stColor; ?>"><?php echo ucfirst($order['order_status']); ?></span></div>
                <div class="info-field"><span class="lbl">Payment Status</span><span class="val" style="color:<?php echo $pyColor; ?>"><?php echo ucfirst($order['payment_status']); ?></span></div>
                <div class="info-field"><span class="lbl">Payment Method</span><span class="val"><?php echo htmlspecialchars($order['payment_method']); ?></span></div>
                <div class="info-field"><span class="lbl">Account</span><span class="val"><?php echo $order['user_name_acc'] ? htmlspecialchars($order['user_name_acc']) : 'Guest Checkout'; ?></span></div>
            </div>
        </div>

        <!-- Order Source & Marketing Attribution Card -->
        <?php
        $currSource = $order_mkt['last_touch_source'] ?? 'Direct Website';
        $sm = get_source_badge_meta($currSource);
        ?>
        <div class="pcard" style="border-left: 4px solid <?php echo $sm['color']; ?>;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                <h3 style="margin:0;"><i class="fa-solid fa-bullhorn" style="color:var(--gold);"></i> Order Source & Marketing Attribution</h3>
                <span style="background:<?php echo $sm['bg']; ?>; color:<?php echo $sm['color']; ?>; border:1px solid <?php echo $sm['border']; ?>; padding:5px 14px; border-radius:20px; font-size:0.8rem; font-weight:700; display:inline-flex; align-items:center; gap:6px;">
                    <i class="<?php echo $sm['icon']; ?>"></i> <?php echo htmlspecialchars($currSource); ?>
                </span>
            </div>

            <?php if (!empty($order_mkt['is_manually_corrected'])): ?>
                <div style="background:rgba(245,158,11,0.1); border:1px solid rgba(245,158,11,0.3); border-radius:8px; padding:10px 14px; margin-bottom:14px; font-size:0.75rem; color:#f59e0b;">
                    <strong><i class="fa-solid fa-user-pen"></i> Manually Corrected</strong> by 
                    <u><?php echo htmlspecialchars($order_mkt['corrected_by_name'] ?? 'Admin'); ?></u> on <?php echo date('M d, Y · g:i A', strtotime($order_mkt['corrected_at'])); ?>
                    <?php if (!empty($order_mkt['original_source'])): ?>
                        (Original auto-detected: <em><?php echo htmlspecialchars($order_mkt['original_source']); ?></em>)
                    <?php endif; ?>
                    <?php if (!empty($order_mkt['correction_notes'])): ?>
                        <div style="margin-top:4px; color:#cbd5e1;">Reason: <?php echo htmlspecialchars($order_mkt['correction_notes']); ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Multi-touch breakdown -->
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                <div style="background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.06); border-radius:8px; padding:10px 14px;">
                    <span style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:1px; display:block; margin-bottom:4px;">First Touch</span>
                    <strong style="color:#fff; font-size:0.85rem; display:block;"><?php echo htmlspecialchars($order_mkt['first_touch_source'] ?? 'Direct Website'); ?></strong>
                    <span style="font-size:0.7rem; color:var(--text-secondary);"><?php echo !empty($order_mkt['first_touch_at']) ? date('M d, Y · g:i A', strtotime($order_mkt['first_touch_at'])) : 'Initial visit'; ?></span>
                </div>
                <div style="background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.06); border-radius:8px; padding:10px 14px;">
                    <span style="font-size:0.65rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:1px; display:block; margin-bottom:4px;">Last Touch (Conversion)</span>
                    <strong style="color:<?php echo $sm['color']; ?>; font-size:0.85rem; display:block;"><?php echo htmlspecialchars($order_mkt['last_touch_source'] ?? 'Direct Website'); ?></strong>
                    <span style="font-size:0.7rem; color:var(--text-secondary);"><?php echo !empty($order_mkt['last_touch_at']) ? date('M d, Y · g:i A', strtotime($order_mkt['last_touch_at'])) : 'Order placement'; ?></span>
                </div>
            </div>

            <!-- Parameters Grid -->
            <div class="info-grid">
                <div class="info-field">
                    <span class="lbl">Marketing Campaign</span>
                    <span class="val">
                        <?php if (!empty($order_mkt['campaign_title'])): ?>
                            <a href="campaigns.php?q=<?php echo urlencode($order_mkt['campaign_title']); ?>" style="color:var(--gold); text-decoration:underline;">
                                <?php echo htmlspecialchars($order_mkt['campaign_title']); ?>
                            </a>
                        <?php elseif (!empty($order_mkt['utm_campaign'])): ?>
                            <code><?php echo htmlspecialchars($order_mkt['utm_campaign']); ?></code>
                        <?php else: ?>
                            <span style="color:var(--text-secondary);">None (Direct / Organic)</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="info-field">
                    <span class="lbl">Ad Platform / Channel</span>
                    <span class="val"><?php echo htmlspecialchars($order_mkt['ad_platform'] ?? 'Direct Website'); ?></span>
                </div>
                <div class="info-field">
                    <span class="lbl">UTM Medium</span>
                    <span class="val"><?php echo !empty($order_mkt['utm_medium']) ? htmlspecialchars($order_mkt['utm_medium']) : '<span style="color:var(--text-secondary);">—</span>'; ?></span>
                </div>
                <div class="info-field">
                    <span class="lbl">UTM Content</span>
                    <span class="val"><?php echo !empty($order_mkt['utm_content']) ? htmlspecialchars($order_mkt['utm_content']) : '<span style="color:var(--text-secondary);">—</span>'; ?></span>
                </div>
                <div class="info-field" style="grid-column:1/-1;">
                    <span class="lbl">Landing Page</span>
                    <span class="val" style="font-size:0.75rem; word-break:break-all; font-family:monospace; color:#94a3b8;">
                        <?php echo !empty($order_mkt['landing_page']) ? htmlspecialchars($order_mkt['landing_page']) : 'Direct Home'; ?>
                    </span>
                </div>
                <?php if (!empty($order_mkt['referrer_url'])): ?>
                <div class="info-field" style="grid-column:1/-1;">
                    <span class="lbl">Referrer URL</span>
                    <span class="val" style="font-size:0.75rem; word-break:break-all; font-family:monospace; color:#94a3b8;">
                        <?php echo htmlspecialchars($order_mkt['referrer_url']); ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Manual Source Correction Collapsible -->
            <div style="margin-top:16px; padding-top:14px; border-top:1px solid rgba(255,255,255,0.06);">
                <button type="button" onclick="document.getElementById('manualSourceWrap').style.display = document.getElementById('manualSourceWrap').style.display==='none'?'block':'none'" class="admin-btn admin-btn-secondary" style="font-size:0.75rem; padding:6px 14px;">
                    <i class="fa-solid fa-pen-to-square"></i> Manually Correct Order Source ▾
                </button>
                <div id="manualSourceWrap" style="display:none; margin-top:14px; background:rgba(0,0,0,0.3); border:1px solid rgba(255,255,255,0.08); border-radius:10px; padding:14px;">
                    <form method="POST" action="order-process.php?id=<?php echo $id; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="update_order_source">
                        <div class="form-group" style="margin-bottom:10px;">
                            <label style="font-size:0.75rem;">Select Real Traffic Source:</label>
                            <select name="manual_order_source" style="width:100%; padding:8px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:6px; font-size:0.8rem;">
                                <?php 
                                $srcOpts = ['Facebook', 'Instagram', 'TikTok', 'Google Search', 'Google Ads', 'YouTube', 'WhatsApp', 'Direct Website', 'Referral Website', 'Email Marketing', 'Other Sources', 'Unknown Source'];
                                foreach ($srcOpts as $so): ?>
                                    <option value="<?php echo $so; ?>" <?php echo $currSource===$so?'selected':''; ?>><?php echo $so; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:12px;">
                            <label style="font-size:0.75rem;">Reason for manual adjustment (saved to audit trail):</label>
                            <input type="text" name="source_correction_notes" placeholder="e.g. Customer stated on phone they came from WhatsApp group" style="width:100%; padding:8px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:6px; font-size:0.8rem;">
                        </div>
                        <button type="submit" class="admin-btn" style="font-size:0.75rem; padding:8px 16px;">
                            <i class="fa-solid fa-check"></i> Save Source Correction
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ② Customer Information -->
        <div class="pcard">
            <h3><i class="fa-solid fa-user"></i> Customer Information</h3>
            <div class="info-grid">
                <div class="info-field"><span class="lbl">Full Name</span><span class="val"><?php echo htmlspecialchars($order['customer_name']); ?></span></div>
                <div class="info-field"><span class="lbl">Phone</span><span class="val"><a href="tel:<?php echo htmlspecialchars($order['phone']); ?>"><?php echo htmlspecialchars($order['phone']); ?></a></span></div>
                <div class="info-field"><span class="lbl">Email</span><span class="val"><a href="mailto:<?php echo htmlspecialchars($order['email']); ?>"><?php echo htmlspecialchars($order['email']); ?></a></span></div>
                <div class="info-field"><span class="lbl">CNIC</span><span class="val" style="color:var(--text-secondary);">Not Provided</span></div>
            </div>
        </div>

        <!-- ③ Shipping Address -->
        <div class="pcard">
            <h3><i class="fa-solid fa-location-dot"></i> Shipping Address</h3>
            <div class="info-grid">
                <div class="info-field" style="grid-column:1/-1;"><span class="lbl">Street Address</span><span class="val"><?php echo htmlspecialchars($order['address']); ?></span></div>
                <div class="info-field"><span class="lbl">City</span><span class="val"><?php echo htmlspecialchars($order['city']); ?></span></div>
                <div class="info-field"><span class="lbl">Country</span><span class="val"><?php echo htmlspecialchars($order['country']); ?></span></div>
            </div>
            <div style="margin-top:14px;">
                <a href="https://www.google.com/maps/search/<?php echo $maps_query; ?>" target="_blank" class="qa-btn maps" style="display:inline-flex;">
                    <i class="fa-solid fa-map-location-dot"></i> Open in Google Maps
                </a>
            </div>
        </div>

        <!-- ④ Ordered Products -->
        <div class="pcard">
            <h3><i class="fa-solid fa-basket-shopping"></i> Ordered Products</h3>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it):
                        $imgSrc = !empty($it['image_path']) ? BASE_URL . $it['image_path'] : BASE_URL . 'assets/images/product_fallback.jpg';
                        $sku = 'AURA-' . str_pad($it['product_id'] ?? 0, 6, '0', STR_PAD_LEFT);
                    ?>
                        <tr>
                            <td><img src="<?php echo htmlspecialchars($imgSrc); ?>" onerror="this.src='<?php echo BASE_URL; ?>assets/images/product_fallback.jpg'" alt=""></td>
                            <td>
                                <div class="item-name"><?php echo htmlspecialchars($it['product_name']); ?></div>
                                <div class="item-sku">SKU: <?php echo $sku; ?></div>
                            </td>
                            <td style="font-weight:700; color:var(--gold);">×<?php echo $it['quantity']; ?></td>
                            <td><?php echo $currency . ' ' . number_format($it['price'], 2); ?></td>
                            <td style="font-weight:700;"><?php echo $currency . ' ' . number_format($it['price'] * $it['quantity'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- ⑤ Payment Summary -->
        <div class="pcard">
            <h3><i class="fa-solid fa-coins"></i> Payment Summary</h3>
            <div class="pay-row"><span>Subtotal</span><span><?php echo $currency . ' ' . number_format($subtotal, 2); ?></span></div>
            <div class="pay-row"><span>Shipping</span><span><?php echo $shipping_fee > 0 ? $currency . ' ' . number_format($shipping_fee, 2) : '<span style="color:#10b981;">Free</span>'; ?></span></div>
            <?php if ($discount > 0): ?>
                <div class="pay-row"><span style="color:#10b981;">Discount</span><span style="color:#10b981;">−<?php echo $currency . ' ' . number_format($discount, 2); ?></span></div>
            <?php endif; ?>
            <div class="pay-row"><span>Tax</span><span><?php echo $tax > 0 ? $currency . ' ' . number_format($tax, 2) : '—'; ?></span></div>
            <div class="pay-row total"><span>Grand Total</span><span><?php echo $currency . ' ' . number_format($grand_total, 2); ?></span></div>
        </div>

        <!-- ⑥ Shipping & Tracking -->
        <form method="POST" action="order-process.php?id=<?php echo $id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="update_status">

            <div class="pcard">
                <h3><i class="fa-solid fa-truck-fast"></i> Shipping Information</h3>
                <div class="info-grid">
                    <div class="form-group">
                        <label>Courier / Shipping Service</label>
                        <select name="courier" id="courier_select">
                            <option value="">— Select Courier —</option>
                            <?php foreach (['TCS','Leopards','M&P','Pakistan Post','DHL','FedEx','Rider','Trax','Daewoo Courier'] as $c): ?>
                                <option value="<?php echo $c; ?>" <?php echo ($courier===$c)?'selected':''; ?>><?php echo $c; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tracking Number</label>
                        <input type="text" name="tracking_number" id="tracking_input" value="<?php echo htmlspecialchars($tracking_number); ?>" placeholder="Enter tracking number">
                    </div>
                    <div class="form-group">
                        <label>Estimated Delivery Date</label>
                        <input type="text" placeholder="e.g. 3–5 Business Days" value="">
                    </div>
                    <div class="form-group">
                        <label>Delivery Status</label>
                        <select name="order_status" id="shipping_status">
                            <?php foreach (['pending','approved','shipped','delivered','cancelled'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $order['order_status']===$s?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Payment Status</label>
                    <select name="payment_status">
                        <?php foreach (['pending','paid','failed'] as $ps): ?>
                            <option value="<?php echo $ps; ?>" <?php echo $order['payment_status']===$ps?'selected':''; ?>><?php echo ucfirst($ps); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- ⑦ Admin Notes -->
            <div class="pcard">
                <h3><i class="fa-solid fa-note-sticky"></i> Customer Notes</h3>
                <?php if (!empty($order['notes'] ?? '')): ?>
                    <div style="background:rgba(212,175,55,0.06); border:1px solid rgba(212,175,55,0.2); border-radius:8px; padding:14px; margin-bottom:14px; font-size:0.85rem; color:var(--text-secondary);">
                        <?php echo nl2br(htmlspecialchars($order['notes'])); ?>
                    </div>
                <?php else: ?>
                    <p style="color:var(--text-secondary); font-size:0.82rem; margin-bottom:14px;">No customer notes provided.</p>
                <?php endif; ?>
                <div class="form-group">
                    <label>Internal Admin Notes</label>
                    <textarea name="admin_notes" rows="3" placeholder="Add internal notes here…"><?php echo htmlspecialchars($admin_notes); ?></textarea>
                </div>
            </div>

            <!-- Save Button -->
            <button type="submit" class="admin-btn" style="width:100%; padding:14px; font-size:0.9rem; font-weight:700; text-align:center;">
                <i class="fa-solid fa-save"></i> Save Changes
            </button>
        </form>
    </div>

    <!-- RIGHT SIDEBAR -->
    <div>

        <!-- Admin Action Buttons -->
        <div class="pcard">
            <h3><i class="fa-solid fa-gears"></i> Admin Actions</h3>
            <div class="action-strip">
                <form method="POST" action="order-process.php?id=<?php echo $id; ?>" style="margin:0;display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="quick_status">
                    <input type="hidden" name="quick_status" value="approved">
                    <button type="submit" class="act-btn act-accept" onclick="return confirm('Accept this order?')">✅ Accept</button>
                </form>
                <form method="POST" action="order-process.php?id=<?php echo $id; ?>" style="margin:0;display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="quick_status">
                    <input type="hidden" name="quick_status" value="shipped">
                    <button type="submit" class="act-btn act-ship">🚚 Ship</button>
                </form>
                <form method="POST" action="order-process.php?id=<?php echo $id; ?>" style="margin:0;display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="quick_status">
                    <input type="hidden" name="quick_status" value="delivered">
                    <button type="submit" class="act-btn act-deliver">✔️ Delivered</button>
                </form>
                <form method="POST" action="order-process.php?id=<?php echo $id; ?>" style="margin:0;display:inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="quick_status">
                    <input type="hidden" name="quick_status" value="cancelled">
                    <button type="submit" class="act-btn act-cancel" onclick="return confirm('Cancel this order?')">❌ Cancel</button>
                </form>
            </div>
        </div>

        <!-- Order Progress -->
        <div class="pcard">
            <h3><i class="fa-solid fa-list-check"></i> Order Progress</h3>
            <?php
            $steps = ['pending'=>'Order Placed', 'approved'=>'Order Accepted', 'shipped'=>'Shipped', 'delivered'=>'Delivered'];
            $stepKeys = array_keys($steps);
            $currentIdx = array_search($order['order_status'], $stepKeys);
            if ($order['order_status'] === 'cancelled') $currentIdx = -2;
            ?>
            <div class="progress-steps">
                <?php foreach ($steps as $sk => $sl):
                    $idx = array_search($sk, $stepKeys);
                    $cls = ($currentIdx !== false && $idx < $currentIdx) ? 'done' : (($sk === $order['order_status']) ? 'active' : '');
                ?>
                    <div class="ps-step <?php echo $cls; ?>">
                        <div class="ps-dot"><i class="fa-solid <?php echo $cls==='done' ? 'fa-check' : ($cls==='active' ? 'fa-circle-dot' : ''); ?>"></i></div>
                        <div>
                            <div class="ps-label"><?php echo $sl; ?></div>
                            <?php if ($cls === 'active'): ?>
                                <div class="ps-time" style="color:var(--gold);">Current Status</div>
                            <?php elseif ($cls === 'done'): ?>
                                <div class="ps-time" style="color:#10b981;">Completed</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if ($order['order_status'] === 'cancelled'): ?>
                    <div class="ps-step active" style="border-left-color:#ef4444;">
                        <div class="ps-dot" style="border-color:#ef4444; background:#ef4444; color:#fff;"><i class="fa-solid fa-xmark" style="font-size:0.5rem;"></i></div>
                        <div><div class="ps-label" style="color:#ef4444;">Cancelled</div></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Invoice Actions -->
        <div class="pcard">
            <h3><i class="fa-solid fa-file-invoice"></i> Invoice & Documents</h3>
            <div style="display:flex; flex-direction:column; gap:10px;">
                <button onclick="window.print()" class="qa-btn" style="width:100%; justify-content:center;">
                    <i class="fa-solid fa-print"></i> Print Invoice
                </button>
                <a href="order-process.php?id=<?php echo $id; ?>&export=pdf" class="qa-btn" style="width:100%; justify-content:center; text-align:center;">
                    <i class="fa-solid fa-file-pdf"></i> Download PDF
                </a>
                <a href="order-process.php?id=<?php echo $id; ?>&export=label" class="qa-btn" style="width:100%; justify-content:center; text-align:center;">
                    <i class="fa-solid fa-tag"></i> Print Shipping Label
                </a>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="pcard">
            <h3><i class="fa-solid fa-bolt"></i> Quick Actions</h3>
            <div class="qa-grid">
                <a href="tel:<?php echo htmlspecialchars($order['phone']); ?>" class="qa-btn">
                    <i class="fa-solid fa-phone"></i> Call Customer
                </a>
                <a href="https://wa.me/<?php echo $wa_phone; ?>?text=<?php echo $wa_msg; ?>" target="_blank" class="qa-btn whatsapp">
                    <i class="fa-brands fa-whatsapp"></i> WhatsApp
                </a>
                <a href="mailto:<?php echo htmlspecialchars($order['email']); ?>?subject=Your+AURA+Order+%23<?php echo $ordNum; ?>" class="qa-btn">
                    <i class="fa-solid fa-envelope"></i> Email Customer
                </a>
                <a href="https://www.google.com/maps/search/<?php echo $maps_query; ?>" target="_blank" class="qa-btn maps">
                    <i class="fa-solid fa-map-location-dot"></i> Google Maps
                </a>
            </div>
        </div>

    </div>
</div>

<!-- Print Styles -->
<style>
@media print {
    .proc-back-bar, .action-strip, .qa-btn, #chatbot-fab, #whatsapp-float, header, .admin-sidebar, .admin-topbar { display:none !important; }
    .proc-grid { grid-template-columns: 1fr !important; }
    .pcard { break-inside: avoid; }
    body { background:#fff !important; color:#000 !important; }
    .pcard { border:1px solid #ddd !important; background:#fff !important; }
    h3, .order-id-display { color:#000 !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
