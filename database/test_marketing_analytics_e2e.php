<?php
/**
 * Comprehensive End-to-End Test Suite for Order Source Tracking & Marketing Analytics Module
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/marketing_tracker.php';

echo "═══════════════════════════════════════════════════════════════\n";
echo " RUNNING MARKETING & ORDER SOURCE TRACKING E2E TEST SUITE\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

$passCount = 0;
$failCount = 0;

function assert_test($condition, $test_name, $details = '') {
    global $passCount, $failCount;
    if ($condition) {
        echo " [PASS] $test_name\n";
        $passCount++;
    } else {
        echo "❌ [FAIL] $test_name: $details\n";
        $failCount++;
    }
}

// ── Test 1: Facebook Campaign Visit & Attribution ───────────────────────────
$_GET = [
    'utm_source'   => 'facebook',
    'utm_medium'   => 'paid_social',
    'utm_campaign' => 'summer_mega_sale',
    'utm_content'  => 'carousel_shoes'
];
$_SERVER['HTTP_REFERER'] = 'https://l.facebook.com/';
$touch1 = detect_traffic_source();
assert_test(
    $touch1['source'] === 'Facebook' && $touch1['campaign'] === 'summer_mega_sale',
    "1. Facebook Campaign Source Detection",
    "Expected Source 'Facebook', got '{$touch1['source']}'"
);

// Simulate Order 1 from Facebook (Guest checkout)
$pdo->beginTransaction();
$stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, email, phone, address, city, country, total_price, payment_method, payment_status, order_status) VALUES (NULL, 'Ali Facebook Buyer', 'ali.fb@example.com', '03001234567', 'Street 1, F-7', 'Islamabad', 'Pakistan', 4500.00, 'COD', 'pending', 'pending')");
$stmt->execute();
$order_id_1 = $pdo->lastInsertId();
$pdo->commit();

$_SESSION['mkt_first_touch'] = $touch1;
$_SESSION['mkt_last_touch'] = $touch1;
$res1 = record_order_attribution($pdo, $order_id_1, 'Ali Facebook Buyer', 4500.00, null);

$chk1 = $pdo->prepare("SELECT * FROM order_attributions WHERE order_id = ?");
$chk1->execute([$order_id_1]);
$row1 = $chk1->fetch(PDO::FETCH_ASSOC);

assert_test(
    $res1 && $row1 && $row1['last_touch_source'] === 'Facebook' && $row1['utm_campaign'] === 'summer_mega_sale',
    "2. Facebook Order Attribution Storage",
    "Source was '{$row1['last_touch_source']}'"
);

// ── Test 2: Instagram Campaign Visit & Attribution (Registered customer) ────
$_GET = [
    'utm_source'   => 'instagram',
    'utm_medium'   => 'social',
    'utm_campaign' => 'ig_influencer_collab'
];
$_SERVER['HTTP_REFERER'] = 'https://l.instagram.com/';
$touch2 = detect_traffic_source();
assert_test(
    $touch2['source'] === 'Instagram' && $touch2['campaign'] === 'ig_influencer_collab',
    "3. Instagram Campaign Source Detection",
    "Got '{$touch2['source']}'"
);

$reg_user_id = $pdo->query("SELECT id FROM users LIMIT 1")->fetchColumn() ?: null;

$pdo->beginTransaction();
$stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, email, phone, address, city, country, total_price, payment_method, payment_status, order_status) VALUES (?, 'Sara Instagram VIP', 'sara.ig@example.com', '03219876543', 'House 5, Gulberg', 'Lahore', 'Pakistan', 8200.00, 'COD', 'paid', 'approved')");
$stmt->execute([$reg_user_id]);
$order_id_2 = $pdo->lastInsertId();
$pdo->commit();

$_SESSION['mkt_first_touch'] = $touch2;
$_SESSION['mkt_last_touch'] = $touch2;
record_order_attribution($pdo, $order_id_2, 'Sara Instagram VIP', 8200.00, $reg_user_id);

$chk2 = $pdo->prepare("SELECT * FROM order_attributions WHERE order_id = ?");
$chk2->execute([$order_id_2]);
$row2 = $chk2->fetch(PDO::FETCH_ASSOC);

assert_test(
    $row2 && $row2['last_touch_source'] === 'Instagram' && $row2['customer_id'] == $reg_user_id,
    "4. Instagram Order Attribution with Registered User ID",
    "User ID: {$row2['customer_id']}"
);

// ── Test 3: TikTok Campaign Attribution ─────────────────────────────────────
$_GET = [
    'utm_source'   => 'tiktok',
    'utm_medium'   => 'paid_video',
    'utm_campaign' => 'viral_shoes_2026'
];
$_SERVER['HTTP_REFERER'] = '';
$touch3 = detect_traffic_source();
assert_test(
    $touch3['source'] === 'TikTok' && $touch3['campaign'] === 'viral_shoes_2026',
    "5. TikTok Campaign Source Detection",
    "Got '{$touch3['source']}'"
);

$stmt = $pdo->prepare("INSERT INTO orders (customer_name, email, phone, address, city, country, total_price, payment_method, order_status) VALUES ('Bilal TikTok Fan', 'bilal.tt@example.com', '03335551234', 'DHA Phase 5', 'Karachi', 'Pakistan', 3200.00, 'COD', 'pending')");
$stmt->execute();
$order_id_3 = $pdo->lastInsertId();
$_SESSION['mkt_last_touch'] = $touch3;
record_order_attribution($pdo, $order_id_3, 'Bilal TikTok Fan', 3200.00);

$chk3 = $pdo->prepare("SELECT last_touch_source FROM order_attributions WHERE order_id = ?");
$chk3->execute([$order_id_3]);
assert_test(
    $chk3->fetchColumn() === 'TikTok',
    "6. TikTok Order Attribution Storage"
);

// ── Test 4: Google Ads Detection via CPC & GCLID ────────────────────────────
$_GET = [
    'utm_source'   => 'google',
    'utm_medium'   => 'cpc',
    'utm_campaign' => 'google_search_brand',
    'gclid'        => 'test_gclid_123456789'
];
$_SERVER['HTTP_REFERER'] = 'https://www.google.com/';
$touch4 = detect_traffic_source();
assert_test(
    $touch4['source'] === 'Google Ads' && $touch4['ad_platform'] === 'Google Ads',
    "7. Google Ads Detection (via CPC & GCLID)",
    "Got '{$touch4['source']}'"
);

$stmt = $pdo->prepare("INSERT INTO orders (customer_name, email, phone, address, city, country, total_price, payment_method, order_status) VALUES ('Zain Google Clicker', 'zain.g@example.com', '03451112233', 'Bahria Town', 'Rawalpindi', 'Pakistan', 6700.00, 'COD', 'pending')");
$stmt->execute();
$order_id_4 = $pdo->lastInsertId();
$_SESSION['mkt_last_touch'] = $touch4;
record_order_attribution($pdo, $order_id_4, 'Zain Google Clicker', 6700.00);

$chk4 = $pdo->prepare("SELECT last_touch_source FROM order_attributions WHERE order_id = ?");
$chk4->execute([$order_id_4]);
assert_test(
    $chk4->fetchColumn() === 'Google Ads',
    "8. Google Ads Order Attribution Storage"
);

// ── Test 5: Google Organic Search (Referrer without CPC) ────────────────────
$_GET = [];
$_SERVER['HTTP_REFERER'] = 'https://www.google.com.pk/';
$touch5 = detect_traffic_source();
assert_test(
    $touch5['source'] === 'Google Search',
    "9. Google Organic Referral Detection",
    "Got '{$touch5['source']}'"
);

// ── Test 6: WhatsApp Referral Detection ────────────────────────────────────
$_GET = [
    'utm_source'   => 'whatsapp',
    'utm_medium'   => 'messaging',
    'utm_campaign' => 'vip_flash_deals'
];
$_SERVER['HTTP_REFERER'] = 'android-app://com.whatsapp';
$touch6 = detect_traffic_source();
assert_test(
    $touch6['source'] === 'WhatsApp',
    "10. WhatsApp Referral Detection",
    "Got '{$touch6['source']}'"
);

// ── Test 7: Direct Website Visit Detection ──────────────────────────────────
$_GET = [];
$_SERVER['HTTP_REFERER'] = '';
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36';
$touch7 = detect_traffic_source();
assert_test(
    $touch7['source'] === 'Direct Website',
    "11. Direct Website Visit Detection",
    "Got '{$touch7['source']}'"
);

// ── Test 8: Unknown Source Handling ─────────────────────────────────────────
$_GET = [];
$_SERVER['HTTP_REFERER'] = '';
$_SERVER['HTTP_USER_AGENT'] = ''; // Empty client, completely obscured
$touch8 = detect_traffic_source();
assert_test(
    $touch8['source'] === 'Unknown Source',
    "12. Unknown Source Fallback Detection",
    "Got '{$touch8['source']}'"
);

// ── Test 9: Manual Admin Source Correction ──────────────────────────────────
// Create order with Direct Website, then manually correct to WhatsApp
$stmt = $pdo->prepare("INSERT INTO orders (customer_name, email, phone, address, city, country, total_price, payment_method, order_status) VALUES ('Kashif Direct', 'kashif@example.com', '03123456789', 'Saddar', 'Peshawar', 'Pakistan', 5000.00, 'COD', 'pending')");
$stmt->execute();
$order_id_5 = $pdo->lastInsertId();
$_SESSION['mkt_first_touch'] = $touch7;
$_SESSION['mkt_last_touch'] = $touch7;
record_order_attribution($pdo, $order_id_5, 'Kashif Direct', 5000.00);

// Perform manual correction by admin
$corrResult = manually_correct_order_source(
    $pdo,
    $order_id_5,
    'WhatsApp',
    1,
    'SuperAdmin Rabbani',
    'Customer confirmed via call that they saw catalog in WhatsApp group'
);

$chkCorr = $pdo->prepare("SELECT * FROM order_attributions WHERE order_id = ?");
$chkCorr->execute([$order_id_5]);
$rowCorr = $chkCorr->fetch(PDO::FETCH_ASSOC);

assert_test(
    $corrResult && 
    $rowCorr['last_touch_source'] === 'WhatsApp' && 
    $rowCorr['original_source'] === 'Direct Website' &&
    $rowCorr['is_manually_corrected'] == 1 &&
    $rowCorr['corrected_by_name'] === 'SuperAdmin Rabbani',
    "13. Manual Admin Source Correction with Audit Trail",
    "New: {$rowCorr['last_touch_source']}, Orig: {$rowCorr['original_source']}, Flag: {$rowCorr['is_manually_corrected']}"
);

// ── Test 10: Duplicate Order Attribution Prevention ─────────────────────────
$dupResult = record_order_attribution($pdo, $order_id_5, 'Kashif Direct', 5000.00);
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM order_attributions WHERE order_id = ?");
$cntStmt->execute([$order_id_5]);
$recCount = $cntStmt->fetchColumn();

assert_test(
    $recCount == 1,
    "14. Duplicate Order Attribution Prevention",
    "Count: $recCount"
);

// ── Test 11: Real Database Aggregation Verification ─────────────────────────
$totalOrdersInAtt = $pdo->query("SELECT COUNT(*) FROM order_attributions")->fetchColumn();
$totalOrdersInDb  = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
assert_test(
    $totalOrdersInAtt == $totalOrdersInDb,
    "15. All Database Orders Attributed (100% Coverage)",
    "Attributed: $totalOrdersInAtt vs Orders: $totalOrdersInDb"
);

// ── Summary ─────────────────────────────────────────────────────────────────
echo "\n═══════════════════════════════════════════════════════════════\n";
echo " TEST RESULTS: {$passCount} PASSED, {$failCount} FAILED\n";
echo "═══════════════════════════════════════════════════════════════\n";

if ($failCount > 0) {
    exit(1);
}
