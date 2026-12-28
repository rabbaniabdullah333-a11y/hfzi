<?php
/**
 * Marketing Analytics & Order Source Report — CSV Exporter
 */
require_once __DIR__ . '/../config/config.php';

// Force authentication
if (!is_logged_in() || !is_admin()) {
    header("Location: " . BASE_URL . "admin/login.php");
    exit;
}

$range = sanitize($_GET['range'] ?? '30days');
$start_date = sanitize($_GET['start_date'] ?? '');
$end_date = sanitize($_GET['end_date'] ?? '');
$filter_source = sanitize($_GET['source'] ?? 'all');
$filter_status = sanitize($_GET['status'] ?? 'all');
$filter_campaign = sanitize($_GET['campaign'] ?? 'all');

// Date filtering logic
$where = [];
$params = [];

if ($range === 'today') {
    $where[] = "DATE(oa.created_at) = CURDATE()";
} elseif ($range === 'yesterday') {
    $where[] = "DATE(oa.created_at) = SUBDATE(CURDATE(), 1)";
} elseif ($range === '7days') {
    $where[] = "oa.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($range === '30days') {
    $where[] = "oa.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
} elseif ($range === 'this_month') {
    $where[] = "MONTH(oa.created_at) = MONTH(CURDATE()) AND YEAR(oa.created_at) = YEAR(CURDATE())";
} elseif ($range === 'last_month') {
    $where[] = "MONTH(oa.created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(oa.created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))";
} elseif ($range === 'custom' && !empty($start_date) && !empty($end_date)) {
    $where[] = "DATE(oa.created_at) BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}

if ($filter_source !== 'all') {
    $where[] = "oa.last_touch_source = ?";
    $params[] = $filter_source;
}
if ($filter_status !== 'all') {
    $where[] = "o.order_status = ?";
    $params[] = $filter_status;
}
if ($filter_campaign !== 'all') {
    $where[] = "(oa.utm_campaign = ? OR mc.name = ?)";
    $params[] = $filter_campaign;
    $params[] = $filter_campaign;
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

$query = "
    SELECT 
        o.id AS order_id,
        o.customer_name,
        o.email,
        o.phone,
        o.total_price AS order_amount,
        o.payment_method,
        o.payment_status,
        o.order_status,
        o.created_at AS order_date,
        oa.first_touch_source,
        oa.first_touch_medium,
        oa.first_touch_campaign,
        oa.first_touch_at,
        oa.last_touch_source,
        oa.last_touch_medium,
        oa.last_touch_campaign,
        oa.last_touch_at,
        oa.ad_platform,
        mc.name AS campaign_name,
        oa.utm_source,
        oa.utm_medium,
        oa.utm_campaign,
        oa.utm_content,
        oa.utm_term,
        oa.landing_page,
        oa.referrer_url,
        oa.attribution_model,
        oa.is_manually_corrected,
        oa.original_source,
        oa.corrected_by_name,
        oa.corrected_at,
        oa.correction_notes
    FROM orders o
    LEFT JOIN order_attributions oa ON o.id = oa.order_id
    LEFT JOIN marketing_campaigns mc ON oa.campaign_id = mc.id
    $whereSQL
    ORDER BY o.id DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filename = 'marketing_order_sources_' . date('Y-m-d_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
// UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Column Headers
fputcsv($output, [
    'Order ID',
    'Order Date',
    'Customer Name',
    'Customer Email',
    'Customer Phone',
    'Order Amount (Rs)',
    'Payment Method',
    'Payment Status',
    'Order Status',
    'First Traffic Source',
    'First Touch Medium',
    'First Touch Campaign',
    'First Touch Date',
    'Last Traffic Source (Attributed)',
    'Last Touch Medium',
    'Last Touch Campaign',
    'Last Touch Date',
    'Ad Platform',
    'Linked Campaign',
    'UTM Source',
    'UTM Medium',
    'UTM Campaign',
    'UTM Content',
    'UTM Term',
    'Landing Page',
    'Referrer URL',
    'Attribution Model',
    'Is Manually Corrected?',
    'Original Source',
    'Corrected By',
    'Corrected Date',
    'Correction Notes'
]);

foreach ($rows as $r) {
    fputcsv($output, [
        '#' . str_pad($r['order_id'], 6, '0', STR_PAD_LEFT),
        $r['order_date'],
        $r['customer_name'],
        $r['email'],
        $r['phone'],
        number_format(floatval($r['order_amount']), 2, '.', ''),
        $r['payment_method'],
        $r['payment_status'],
        $r['order_status'],
        $r['first_touch_source'] ?? 'Direct Website',
        $r['first_touch_medium'] ?? '',
        $r['first_touch_campaign'] ?? '',
        $r['first_touch_at'] ?? '',
        $r['last_touch_source'] ?? 'Direct Website',
        $r['last_touch_medium'] ?? '',
        $r['last_touch_campaign'] ?? '',
        $r['last_touch_at'] ?? '',
        $r['ad_platform'] ?? '',
        $r['campaign_name'] ?? '',
        $r['utm_source'] ?? '',
        $r['utm_medium'] ?? '',
        $r['utm_campaign'] ?? '',
        $r['utm_content'] ?? '',
        $r['utm_term'] ?? '',
        $r['landing_page'] ?? '',
        $r['referrer_url'] ?? '',
        $r['attribution_model'] ?? 'last_touch',
        !empty($r['is_manually_corrected']) ? 'Yes' : 'No',
        $r['original_source'] ?? '',
        $r['corrected_by_name'] ?? '',
        $r['corrected_at'] ?? '',
        $r['correction_notes'] ?? ''
    ]);
}

fclose($output);
exit;
