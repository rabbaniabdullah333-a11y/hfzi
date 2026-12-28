<?php
/**
 * Marketing & Order Analytics Master Dashboard
 * Executive Multi-Touch Attribution, Platform ROI, Ad Tracking, and Campaign Performance
 */
require_once __DIR__ . '/includes/header.php';

// Handle Campaign Creation Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_campaign'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $alert_msg = 'Security token invalid. Please try again.';
        $alert_type = 'error';
    } else {
        $camp_name   = sanitize($_POST['name'] ?? '');
        $platform    = sanitize($_POST['platform'] ?? 'facebook');
        $camp_type   = sanitize($_POST['campaign_type'] ?? 'paid_social');
        $target_url  = sanitize($_POST['target_url'] ?? BASE_URL);
        $utm_source  = sanitize($_POST['utm_source'] ?? strtolower($platform));
        $utm_medium  = sanitize($_POST['utm_medium'] ?? 'cpc');
        $utm_camp    = sanitize($_POST['utm_campaign'] ?? '');
        $utm_content = sanitize($_POST['utm_content'] ?? '');
        $utm_term    = sanitize($_POST['utm_term'] ?? '');
        $budget      = floatval($_POST['budget'] ?? 0);
        $start_date  = !empty($_POST['start_date']) ? sanitize($_POST['start_date']) : date('Y-m-d');
        $end_date    = !empty($_POST['end_date']) ? sanitize($_POST['end_date']) : null;

        if (empty($camp_name) || empty($utm_camp)) {
            $alert_msg = 'Campaign name and UTM Campaign identifier are required.';
            $alert_type = 'error';
        } else {
            // Build full tracking URL
            $url_parts = parse_url($target_url);
            $query_params = [];
            if (!empty($url_parts['query'])) {
                parse_str($url_parts['query'], $query_params);
            }
            $query_params['utm_source']   = $utm_source;
            $query_params['utm_medium']   = $utm_medium;
            $query_params['utm_campaign'] = $utm_camp;
            if (!empty($utm_content)) $query_params['utm_content'] = $utm_content;
            if (!empty($utm_term)) $query_params['utm_term'] = $utm_term;

            $base_target = ($url_parts['scheme'] ?? 'http') . '://' . ($url_parts['host'] ?? 'localhost') . ($url_parts['path'] ?? '/');
            $full_url = $base_target . '?' . http_build_query($query_params);

            try {
                $ins = $pdo->prepare("
                    INSERT INTO marketing_campaigns (
                        name, platform, campaign_type, target_url,
                        utm_source, utm_medium, utm_campaign, utm_content, utm_term,
                        full_tracking_url, budget, start_date, end_date, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
                ");
                $ins->execute([
                    $camp_name, $platform, $camp_type, $target_url,
                    $utm_source, $utm_medium, $utm_camp, $utm_content, $utm_term,
                    $full_url, $budget, $start_date, $end_date
                ]);
                $alert_msg = "Campaign '{$camp_name}' created successfully with auto-generated tracking URL.";
                $alert_type = 'success';
            } catch (\Exception $e) {
                $alert_msg = "Error creating campaign: " . $e->getMessage();
                $alert_type = 'error';
            }
        }
    }
}

// ── 1. Parse Filter Parameters ────────────────────────────────────────────────
$tab = sanitize($_GET['tab'] ?? 'sources'); // sources, social, ads, campaigns, traffic, conversion, reports
$range = sanitize($_GET['range'] ?? '30days');
$start_date = sanitize($_GET['start_date'] ?? '');
$end_date = sanitize($_GET['end_date'] ?? '');
$filter_source = sanitize($_GET['source'] ?? 'all');
$filter_status = sanitize($_GET['status'] ?? 'all');
$filter_campaign = sanitize($_GET['campaign'] ?? 'all');

// Build date WHERE clause for order_attributions
$dateWhere = [];
$dateParams = [];

if ($range === 'today') {
    $dateWhere[] = "DATE(oa.created_at) = CURDATE()";
} elseif ($range === 'yesterday') {
    $dateWhere[] = "DATE(oa.created_at) = SUBDATE(CURDATE(), 1)";
} elseif ($range === '7days') {
    $dateWhere[] = "oa.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($range === '30days') {
    $dateWhere[] = "oa.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
} elseif ($range === 'this_month') {
    $dateWhere[] = "MONTH(oa.created_at) = MONTH(CURDATE()) AND YEAR(oa.created_at) = YEAR(CURDATE())";
} elseif ($range === 'last_month') {
    $dateWhere[] = "MONTH(oa.created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(oa.created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))";
} elseif ($range === 'custom' && !empty($start_date) && !empty($end_date)) {
    $dateWhere[] = "DATE(oa.created_at) BETWEEN ? AND ?";
    $dateParams[] = $start_date;
    $dateParams[] = $end_date;
}

if ($filter_source !== 'all') {
    $dateWhere[] = "oa.last_touch_source = ?";
    $dateParams[] = $filter_source;
}
if ($filter_status !== 'all') {
    $dateWhere[] = "o.order_status = ?";
    $dateParams[] = $filter_status;
}
if ($filter_campaign !== 'all') {
    $dateWhere[] = "(oa.utm_campaign = ? OR mc.name = ?)";
    $dateParams[] = $filter_campaign;
    $dateParams[] = $filter_campaign;
}

$whereSQL = !empty($dateWhere) ? "WHERE " . implode(" AND ", $dateWhere) : "";

// ── 2. Calculate Core Metrics from Real Database ─────────────────────────────
// Total Orders & Revenue in filtered range
$summaryStmt = $pdo->prepare("
    SELECT 
        COUNT(o.id) AS total_orders,
        COALESCE(SUM(o.total_price), 0) AS total_revenue,
        COALESCE(AVG(o.total_price), 0) AS avg_order_value
    FROM orders o
    LEFT JOIN order_attributions oa ON o.id = oa.order_id
    LEFT JOIN marketing_campaigns mc ON oa.campaign_id = mc.id
    $whereSQL
");
$summaryStmt->execute($dateParams);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: ['total_orders' => 0, 'total_revenue' => 0, 'avg_order_value' => 0];

$total_orders = intval($summary['total_orders']);
$total_revenue = floatval($summary['total_revenue']);
$avg_order_value = floatval($summary['avg_order_value']);

// Breakdown by Source (Orders, Revenue, Average Order Value)
$sourceBreakdownStmt = $pdo->prepare("
    SELECT 
        COALESCE(oa.last_touch_source, 'Direct Website') AS source_name,
        COUNT(o.id) AS order_count,
        COALESCE(SUM(o.total_price), 0) AS source_revenue,
        COALESCE(AVG(o.total_price), 0) AS aov
    FROM orders o
    LEFT JOIN order_attributions oa ON o.id = oa.order_id
    LEFT JOIN marketing_campaigns mc ON oa.campaign_id = mc.id
    $whereSQL
    GROUP BY source_name
    ORDER BY order_count DESC, source_revenue DESC
");
$sourceBreakdownStmt->execute($dateParams);
$source_rows = $sourceBreakdownStmt->fetchAll(PDO::FETCH_ASSOC);

// Map rows by source for quick lookup
$by_source = [];
foreach ($source_rows as $sr) {
    $by_source[$sr['source_name']] = [
        'orders'  => intval($sr['order_count']),
        'revenue' => floatval($sr['source_revenue']),
        'aov'     => floatval($sr['aov'])
    ];
}

// Dedicated helpers for top channels
$fb_orders = $by_source['Facebook']['orders'] ?? 0;
$fb_rev = $by_source['Facebook']['revenue'] ?? 0.00;

$ig_orders = $by_source['Instagram']['orders'] ?? 0;
$ig_rev = $by_source['Instagram']['revenue'] ?? 0.00;

$tt_orders = $by_source['TikTok']['orders'] ?? 0;
$tt_rev = $by_source['TikTok']['revenue'] ?? 0.00;

$gsearch_orders = $by_source['Google Search']['orders'] ?? 0;
$gsearch_rev = $by_source['Google Search']['revenue'] ?? 0.00;

$gads_orders = $by_source['Google Ads']['orders'] ?? 0;
$gads_rev = $by_source['Google Ads']['revenue'] ?? 0.00;

$wa_orders = $by_source['WhatsApp']['orders'] ?? 0;
$wa_rev = $by_source['WhatsApp']['revenue'] ?? 0.00;

$direct_orders = $by_source['Direct Website']['orders'] ?? ($by_source['Direct']['orders'] ?? 0);
$direct_rev = $by_source['Direct Website']['revenue'] ?? ($by_source['Direct']['revenue'] ?? 0.00);

$unknown_orders = $by_source['Unknown Source']['orders'] ?? ($by_source['Unknown']['orders'] ?? 0);
$unknown_rev = $by_source['Unknown Source']['revenue'] ?? ($by_source['Unknown']['revenue'] ?? 0.00);

// Total traffic touches in range for conversion rate calculation
$trafficStmt = $pdo->query("SELECT COUNT(*) FROM analytics_traffic");
$total_site_visits = intval($trafficStmt->fetchColumn() ?: 1);
$conversion_rate = $total_site_visits > 0 ? round(($total_orders / $total_site_visits) * 100, 2) : 0;

// ── 3. Chart Data Preparation ────────────────────────────────────────────────
$chartSources = [];
$chartOrderCounts = [];
$chartRevenues = [];
$chartColors = [];

$palette = [
    'Facebook'        => '#1877f2',
    'Instagram'       => '#e1306c',
    'TikTok'          => '#00f2fe',
    'Google Search'   => '#4285f4',
    'Google Ads'      => '#ea4335',
    'YouTube'         => '#ff0000',
    'WhatsApp'        => '#25d366',
    'Direct Website'  => '#d4af37',
    'Organic Search'  => '#10b981',
    'Referral Website'=> '#8b5cf6',
    'Email Marketing' => '#06b6d4',
    'Other Sources'   => '#f59e0b',
    'Unknown Source'  => '#64748b'
];

foreach ($source_rows as $sr) {
    $sName = $sr['source_name'];
    $chartSources[] = $sName;
    $chartOrderCounts[] = intval($sr['order_count']);
    $chartRevenues[] = floatval($sr['source_revenue']);
    $chartColors[] = $palette[$sName] ?? '#d4af37';
}

// Fallback if no orders in selected filter
if (empty($chartSources)) {
    $chartSources = ['Direct Website', 'Facebook', 'Instagram', 'Google Ads', 'WhatsApp'];
    $chartOrderCounts = [0, 0, 0, 0, 0];
    $chartRevenues = [0, 0, 0, 0, 0];
    $chartColors = ['#d4af37', '#1877f2', '#e1306c', '#ea4335', '#25d366'];
}

// Daily Trend Query for Multi-line Chart
$trendStmt = $pdo->prepare("
    SELECT 
        DATE(oa.created_at) AS sale_date,
        COALESCE(oa.last_touch_source, 'Direct Website') AS source_name,
        COUNT(o.id) AS daily_orders
    FROM orders o
    LEFT JOIN order_attributions oa ON o.id = oa.order_id
    LEFT JOIN marketing_campaigns mc ON oa.campaign_id = mc.id
    $whereSQL
    GROUP BY sale_date, source_name
    ORDER BY sale_date ASC
");
$trendStmt->execute($dateParams);
$trendRows = $trendStmt->fetchAll(PDO::FETCH_ASSOC);

$dailyDates = [];
$dailyBySource = [];
foreach ($trendRows as $tr) {
    $d = date('M d', strtotime($tr['sale_date']));
    if (!in_array($d, $dailyDates)) $dailyDates[] = $d;
    $s = $tr['source_name'];
    $dailyBySource[$s][$d] = intval($tr['daily_orders']);
}
if (empty($dailyDates)) {
    $dailyDates = [date('M d', strtotime('-6 days')), date('M d', strtotime('-3 days')), date('M d')];
}

// ── 4. Fetch Active Campaigns with Aggregated Attributions ───────────────────
$campStmt = $pdo->query("
    SELECT 
        mc.*,
        COUNT(oa.id) AS attributed_orders,
        COALESCE(SUM(oa.order_amount), 0) AS attributed_revenue,
        (SELECT COUNT(*) FROM marketing_tracking_events mte WHERE mte.campaign = mc.utm_campaign) AS tracking_visits
    FROM marketing_campaigns mc
    LEFT JOIN order_attributions oa ON mc.id = oa.campaign_id
    GROUP BY mc.id
    ORDER BY mc.id DESC
");
$campaigns_list = $campStmt->fetchAll(PDO::FETCH_ASSOC);

// ── 5. Fetch Detailed Source Reports for Table View ──────────────────────────
$page = max(1, intval($_GET['p'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$countStmt = $pdo->prepare("
    SELECT COUNT(o.id)
    FROM orders o
    LEFT JOIN order_attributions oa ON o.id = oa.order_id
    LEFT JOIN marketing_campaigns mc ON oa.campaign_id = mc.id
    $whereSQL
");
$countStmt->execute($dateParams);
$total_report_rows = intval($countStmt->fetchColumn() ?: 0);
$total_pages = max(1, ceil($total_report_rows / $limit));

$reportStmt = $pdo->prepare("
    SELECT 
        o.id AS order_id,
        o.customer_name,
        o.email,
        o.phone,
        o.total_price AS order_amount,
        o.order_status,
        o.payment_status,
        o.created_at AS order_date,
        oa.first_touch_source,
        oa.last_touch_source,
        oa.is_manually_corrected,
        oa.original_source,
        oa.utm_campaign,
        oa.utm_medium,
        oa.landing_page,
        oa.attribution_model,
        mc.name AS campaign_name
    FROM orders o
    LEFT JOIN order_attributions oa ON o.id = oa.order_id
    LEFT JOIN marketing_campaigns mc ON oa.campaign_id = mc.id
    $whereSQL
    ORDER BY o.id DESC
    LIMIT $limit OFFSET $offset
");
$reportStmt->execute($dateParams);
$report_rows = $reportStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="mkt-dashboard-root">

    <!-- ── Top Module Header matching Cyber-Gold luxury aesthetics ── -->
    <div class="cyber-dash-header">
        <div class="cdh-left">
            <div style="width:46px; height:46px; border-radius:12px; background:linear-gradient(135deg, #ffb800, #e59700); display:flex; align-items:center; justify-content:center; color:#05070a; font-size:1.4rem; box-shadow:0 0 24px rgba(255,184,0,0.5); flex-shrink:0;">
                <i class="fa-solid fa-bullhorn"></i>
            </div>
            <div class="cdh-title-wrap">
                <h1>Marketing & Order Analytics</h1>
                <p>Real-time Traffic Source Attribution, Social Media ROI, Ad Campaigns & Conversion Performance</p>
            </div>
        </div>
        <div class="cdh-right" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <button onclick="document.getElementById('newCampaignModal').style.display='flex'" class="admin-btn" style="padding:9px 18px; font-size:0.82rem; font-weight:700; background:linear-gradient(135deg,#ffb800,#e59700); color:#000;">
                <i class="fa-solid fa-plus"></i> Create Campaign
            </button>
            <a href="export-marketing-csv.php?<?php echo http_build_query($_GET); ?>" class="admin-btn admin-btn-secondary" style="padding:9px 16px; font-size:0.82rem; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                <i class="fa-solid fa-file-csv" style="color:#10b981;"></i> Export CSV
            </a>
        </div>
    </div>

    <?php if (!empty($alert_msg)): ?>
        <div class="alert alert-<?php echo $alert_type; ?>" style="margin-bottom:20px; border-radius:12px;">
            <?php echo htmlspecialchars($alert_msg); ?>
        </div>
    <?php endif; ?>

    <!-- ── Subsection Navigation Pills (Matching Prompt's 7 Sections) ── -->
    <div class="mkt-subsections-bar">
        <a href="?tab=sources&<?php echo http_build_query(array_diff_key($_GET, ['tab'=>''])); ?>" class="mkt-tab-btn <?php echo $tab==='sources'?'active':''; ?>">
            <i class="fa-solid fa-chart-pie"></i> 1. Order Sources
        </a>
        <a href="?tab=social&<?php echo http_build_query(array_diff_key($_GET, ['tab'=>''])); ?>" class="mkt-tab-btn <?php echo $tab==='social'?'active':''; ?>">
            <i class="fa-brands fa-instagram"></i> 2. Social Media Analytics
        </a>
        <a href="?tab=ads&<?php echo http_build_query(array_diff_key($_GET, ['tab'=>''])); ?>" class="mkt-tab-btn <?php echo $tab==='ads'?'active':''; ?>">
            <i class="fa-solid fa-rectangle-ad"></i> 3. Advertising Analytics
        </a>
        <a href="?tab=campaigns&<?php echo http_build_query(array_diff_key($_GET, ['tab'=>''])); ?>" class="mkt-tab-btn <?php echo $tab==='campaigns'?'active':''; ?>">
            <i class="fa-solid fa-flag-checkered"></i> 4. Campaign Performance
        </a>
        <a href="?tab=traffic&<?php echo http_build_query(array_diff_key($_GET, ['tab'=>''])); ?>" class="mkt-tab-btn <?php echo $tab==='traffic'?'active':''; ?>">
            <i class="fa-solid fa-network-wired"></i> 5. Traffic Analytics
        </a>
        <a href="?tab=conversion&<?php echo http_build_query(array_diff_key($_GET, ['tab'=>''])); ?>" class="mkt-tab-btn <?php echo $tab==='conversion'?'active':''; ?>">
            <i class="fa-solid fa-arrow-trend-up"></i> 6. Conversion Analytics
        </a>
        <a href="?tab=reports&<?php echo http_build_query(array_diff_key($_GET, ['tab'=>''])); ?>" class="mkt-tab-btn <?php echo $tab==='reports'?'active':''; ?>">
            <i class="fa-solid fa-table-list"></i> 7. Source Reports
        </a>
    </div>

    <?php
    $tab_titles = [
        'sources'    => ['title' => '1. Order Sources & Multi-Touch Attribution', 'desc' => 'Live real-time identification of traffic channels driving purchases across your luxury store.'],
        'social'     => ['title' => '2. Social Media Analytics (FB, IG, TikTok, WA)', 'desc' => 'Comprehensive performance, revenue, and order breakdown across all social networks.'],
        'ads'        => ['title' => '3. Advertising Analytics & Paid Campaigns', 'desc' => 'Google Ads, Paid Social, CPC traffic tracking, ad spend ROI and campaign efficiency.'],
        'campaigns'  => ['title' => '4. Marketing Campaigns & Tracking URL Generator', 'desc' => 'Create new campaigns, manage UTM tags, copy auto-generated tracking links, and measure ROAS.'],
        'traffic'    => ['title' => '5. Traffic Analytics & Landing Page Distribution', 'desc' => 'Visitor touchpoints, first-touch acquisition, landing URLs, and external referring domains.'],
        'conversion' => ['title' => '6. Conversion Analytics & AOV by Source', 'desc' => 'Conversion rates, average order value comparisons, and profitability by customer origin.'],
        'reports'    => ['title' => '7. Comprehensive Source Reports & Audit Trail', 'desc' => 'Granular order records with multi-touch attribution details, manual correction audit logs, and CSV download.']
    ];
    $active_tab_meta = $tab_titles[$tab] ?? $tab_titles['sources'];
    ?>
    <div style="background:rgba(18,21,28,0.7); border:1px solid rgba(255,184,0,0.18); border-left:4px solid #ffb800; border-radius:12px; padding:12px 18px; margin-bottom:18px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
        <div>
            <h2 style="font-size:0.98rem; font-weight:700; color:#fff; margin:0 0 2px 0;"><?php echo htmlspecialchars($active_tab_meta['title']); ?></h2>
            <p style="font-size:0.78rem; color:#94a3b8; margin:0;"><?php echo htmlspecialchars($active_tab_meta['desc']); ?></p>
        </div>
        <span style="font-size:0.75rem; color:#ffb800; background:rgba(255,184,0,0.1); padding:4px 10px; border-radius:8px; font-weight:600;">
            <i class="fa-solid fa-circle" style="font-size:0.5rem; vertical-align:middle; margin-right:4px; color:#10b981;"></i> Real-Time Database Mode
        </span>
    </div>

    <!-- ── Interactive Filter Strip ── -->
    <div class="mkt-filter-card">
        <form method="GET" action="marketing-analytics.php" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; width:100%;">
            <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
            
            <div class="filter-item">
                <label><i class="fa-regular fa-calendar" style="color:#ffb800;"></i> Date Range</label>
                <select name="range" onchange="toggleCustomDates(this.value)">
                    <option value="today" <?php echo $range==='today'?'selected':''; ?>>Today</option>
                    <option value="yesterday" <?php echo $range==='yesterday'?'selected':''; ?>>Yesterday</option>
                    <option value="7days" <?php echo $range==='7days'?'selected':''; ?>>Last 7 Days</option>
                    <option value="30days" <?php echo $range==='30days'?'selected':''; ?>>Last 30 Days</option>
                    <option value="this_month" <?php echo $range==='this_month'?'selected':''; ?>>This Month</option>
                    <option value="last_month" <?php echo $range==='last_month'?'selected':''; ?>>Last Month</option>
                    <option value="custom" <?php echo $range==='custom'?'selected':''; ?>>Custom Range…</option>
                </select>
            </div>

            <div class="filter-item" id="customDateWrap" style="display:<?php echo $range==='custom'?'flex':'none'; ?>; gap:8px;">
                <div>
                    <label>From</label>
                    <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                </div>
                <div>
                    <label>To</label>
                    <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                </div>
            </div>

            <div class="filter-item">
                <label><i class="fa-solid fa-share-nodes" style="color:#ffb800;"></i> Traffic Source</label>
                <select name="source">
                    <option value="all" <?php echo $filter_source==='all'?'selected':''; ?>>All Traffic Sources</option>
                    <option value="Facebook" <?php echo $filter_source==='Facebook'?'selected':''; ?>>Facebook</option>
                    <option value="Instagram" <?php echo $filter_source==='Instagram'?'selected':''; ?>>Instagram</option>
                    <option value="TikTok" <?php echo $filter_source==='TikTok'?'selected':''; ?>>TikTok</option>
                    <option value="Google Search" <?php echo $filter_source==='Google Search'?'selected':''; ?>>Google Search</option>
                    <option value="Google Ads" <?php echo $filter_source==='Google Ads'?'selected':''; ?>>Google Ads</option>
                    <option value="YouTube" <?php echo $filter_source==='YouTube'?'selected':''; ?>>YouTube</option>
                    <option value="WhatsApp" <?php echo $filter_source==='WhatsApp'?'selected':''; ?>>WhatsApp</option>
                    <option value="Direct Website" <?php echo $filter_source==='Direct Website'?'selected':''; ?>>Direct Website</option>
                    <option value="Organic Search" <?php echo $filter_source==='Organic Search'?'selected':''; ?>>Organic Search</option>
                    <option value="Referral Website" <?php echo $filter_source==='Referral Website'?'selected':''; ?>>Referral Website</option>
                    <option value="Email Marketing" <?php echo $filter_source==='Email Marketing'?'selected':''; ?>>Email Marketing</option>
                    <option value="Other Sources" <?php echo $filter_source==='Other Sources'?'selected':''; ?>>Other Sources</option>
                    <option value="Unknown Source" <?php echo $filter_source==='Unknown Source'?'selected':''; ?>>Unknown Source</option>
                </select>
            </div>

            <div class="filter-item">
                <label><i class="fa-solid fa-receipt" style="color:#ffb800;"></i> Order Status</label>
                <select name="status">
                    <option value="all" <?php echo $filter_status==='all'?'selected':''; ?>>All Statuses</option>
                    <option value="pending" <?php echo $filter_status==='pending'?'selected':''; ?>>Pending</option>
                    <option value="approved" <?php echo $filter_status==='approved'?'selected':''; ?>>Approved</option>
                    <option value="shipped" <?php echo $filter_status==='shipped'?'selected':''; ?>>Shipped</option>
                    <option value="delivered" <?php echo $filter_status==='delivered'?'selected':''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo $filter_status==='cancelled'?'selected':''; ?>>Cancelled</option>
                </select>
            </div>

            <div style="display:flex; gap:8px; align-items:flex-end; margin-left:auto;">
                <button type="submit" class="admin-btn" style="padding:8px 18px; font-size:0.8rem;">
                    <i class="fa-solid fa-filter"></i> Apply Filter
                </button>
                <a href="marketing-analytics.php?tab=<?php echo htmlspecialchars($tab); ?>" class="admin-btn admin-btn-secondary" style="padding:8px 14px; font-size:0.8rem; text-decoration:none;">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- ── Live KPI Cards Deck (Real Database Aggregations) ── -->
    <div class="mkt-kpi-deck">
        <!-- 1. Total Attributed Orders -->
        <div class="neon-kpi-card neon-card-gold">
            <div class="neon-card-content">
                <div class="neon-icon-circle"><i class="fa-solid fa-cart-shopping"></i></div>
                <div class="neon-kpi-info">
                    <span class="neon-kpi-label">Attributed Orders</span>
                    <span class="neon-kpi-val"><?php echo number_format($total_orders); ?></span>
                    <span class="neon-kpi-trend trend-teal"><?php echo $currency . ' ' . number_format($total_revenue, 2); ?> total</span>
                </div>
            </div>
            <div class="neon-wave-wrap">
                <svg viewBox="0 0 200 45" preserveAspectRatio="none" class="neon-wave-svg">
                    <path d="M0,38 Q35,42 70,30 T130,36 T170,18 T200,24" fill="none" stroke="#ffb800" stroke-width="2.5" stroke-linecap="round" />
                </svg>
            </div>
        </div>

        <!-- 2. Facebook Orders -->
        <div class="neon-kpi-card neon-card-blue">
            <div class="neon-card-content">
                <div class="neon-icon-circle"><i class="fa-brands fa-facebook"></i></div>
                <div class="neon-kpi-info">
                    <span class="neon-kpi-label">Facebook Orders</span>
                    <span class="neon-kpi-val"><?php echo $fb_orders; ?></span>
                    <span class="neon-kpi-trend trend-teal"><?php echo $currency . ' ' . number_format($fb_rev, 2); ?></span>
                </div>
            </div>
            <div class="neon-wave-wrap">
                <svg viewBox="0 0 200 45" preserveAspectRatio="none" class="neon-wave-svg">
                    <path d="M0,36 Q40,42 75,26 T135,34 T175,14 T200,20" fill="none" stroke="#0099ff" stroke-width="2.5" stroke-linecap="round" />
                </svg>
            </div>
        </div>

        <!-- 3. Instagram Orders -->
        <div class="neon-kpi-card neon-card-purple">
            <div class="neon-card-content">
                <div class="neon-icon-circle"><i class="fa-brands fa-instagram"></i></div>
                <div class="neon-kpi-info">
                    <span class="neon-kpi-label">Instagram Orders</span>
                    <span class="neon-kpi-val"><?php echo $ig_orders; ?></span>
                    <span class="neon-kpi-trend trend-emerald"><?php echo $currency . ' ' . number_format($ig_rev, 2); ?></span>
                </div>
            </div>
            <div class="neon-wave-wrap">
                <svg viewBox="0 0 200 45" preserveAspectRatio="none" class="neon-wave-svg">
                    <path d="M0,38 Q45,36 85,24 T140,32 T175,16 T200,22" fill="none" stroke="#b800ff" stroke-width="2.5" stroke-linecap="round" />
                </svg>
            </div>
        </div>

        <!-- 4. TikTok Orders -->
        <div class="neon-kpi-card" style="border: 1px solid #00f2fe; box-shadow: 0 0 24px rgba(0,242,254,0.3); background: rgba(8,16,22,0.85);">
            <div class="neon-card-content">
                <div class="neon-icon-circle" style="color:#00f2fe; background:radial-gradient(circle, rgba(0,242,254,0.3) 0%, rgba(0,242,254,0.06) 100%);">
                    <i class="fa-brands fa-tiktok"></i>
                </div>
                <div class="neon-kpi-info">
                    <span class="neon-kpi-label">TikTok Orders</span>
                    <span class="neon-kpi-val"><?php echo $tt_orders; ?></span>
                    <span class="neon-kpi-trend trend-teal"><?php echo $currency . ' ' . number_format($tt_rev, 2); ?></span>
                </div>
            </div>
            <div class="neon-wave-wrap">
                <svg viewBox="0 0 200 45" preserveAspectRatio="none" class="neon-wave-svg">
                    <path d="M0,38 Q35,42 70,30 T130,36 T170,18 T200,24" fill="none" stroke="#00f2fe" stroke-width="2.5" stroke-linecap="round" />
                </svg>
            </div>
        </div>

        <!-- 5. Google Ads & Search -->
        <div class="neon-kpi-card" style="border: 1px solid #ea4335; box-shadow: 0 0 24px rgba(234,67,53,0.3); background: rgba(22,10,12,0.85);">
            <div class="neon-card-content">
                <div class="neon-icon-circle" style="color:#ea4335; background:radial-gradient(circle, rgba(234,67,53,0.3) 0%, rgba(234,67,53,0.06) 100%);">
                    <i class="fa-brands fa-google"></i>
                </div>
                <div class="neon-kpi-info">
                    <span class="neon-kpi-label">Google Ads & Search</span>
                    <span class="neon-kpi-val"><?php echo ($gads_orders + $gsearch_orders); ?></span>
                    <span class="neon-kpi-trend" style="color:#ea4335;"><?php echo $currency . ' ' . number_format($gads_rev + $gsearch_rev, 2); ?></span>
                </div>
            </div>
            <div class="neon-wave-wrap">
                <svg viewBox="0 0 200 45" preserveAspectRatio="none" class="neon-wave-svg">
                    <path d="M0,40 Q35,44 75,30 T135,26 T170,12 T200,18" fill="none" stroke="#ea4335" stroke-width="2.5" stroke-linecap="round" />
                </svg>
            </div>
        </div>

        <!-- 6. WhatsApp Orders -->
        <div class="neon-kpi-card neon-card-green">
            <div class="neon-card-content">
                <div class="neon-icon-circle"><i class="fa-brands fa-whatsapp"></i></div>
                <div class="neon-kpi-info">
                    <span class="neon-kpi-label">WhatsApp Orders</span>
                    <span class="neon-kpi-val"><?php echo $wa_orders; ?></span>
                    <span class="neon-kpi-trend trend-emerald"><?php echo $currency . ' ' . number_format($wa_rev, 2); ?></span>
                </div>
            </div>
            <div class="neon-wave-wrap">
                <svg viewBox="0 0 200 45" preserveAspectRatio="none" class="neon-wave-svg">
                    <path d="M0,40 Q35,44 75,30 T135,26 T170,12 T200,18" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" />
                </svg>
            </div>
        </div>

        <!-- 7. Direct Website -->
        <div class="neon-kpi-card" style="border: 1px solid #d4af37; box-shadow: 0 0 24px rgba(212,175,55,0.3); background: rgba(18,16,10,0.85);">
            <div class="neon-card-content">
                <div class="neon-icon-circle" style="color:#d4af37; background:radial-gradient(circle, rgba(212,175,55,0.3) 0%, rgba(212,175,55,0.06) 100%);">
                    <i class="fa-solid fa-compass"></i>
                </div>
                <div class="neon-kpi-info">
                    <span class="neon-kpi-label">Direct & Organic</span>
                    <span class="neon-kpi-val"><?php echo $direct_orders; ?></span>
                    <span class="neon-kpi-trend trend-teal"><?php echo $currency . ' ' . number_format($direct_rev, 2); ?></span>
                </div>
            </div>
            <div class="neon-wave-wrap">
                <svg viewBox="0 0 200 45" preserveAspectRatio="none" class="neon-wave-svg">
                    <path d="M0,38 Q45,36 85,24 T140,32 T175,16 T200,22" fill="none" stroke="#d4af37" stroke-width="2.5" stroke-linecap="round" />
                </svg>
            </div>
        </div>

        <!-- 8. Conversion Rate & AOV -->
        <div class="neon-kpi-card" style="border: 1px solid #f59e0b; box-shadow: 0 0 24px rgba(245,158,11,0.3); background: rgba(16,14,10,0.85);">
            <div class="neon-card-content">
                <div class="neon-icon-circle" style="color:#f59e0b; background:radial-gradient(circle, rgba(245,158,11,0.3) 0%, rgba(245,158,11,0.06) 100%);">
                    <i class="fa-solid fa-scale-balanced"></i>
                </div>
                <div class="neon-kpi-info">
                    <span class="neon-kpi-label">Conversion & AOV</span>
                    <span class="neon-kpi-val"><?php echo $conversion_rate; ?>%</span>
                    <span class="neon-kpi-trend" style="color:#f59e0b; font-size:0.75rem;">AOV: <?php echo $currency . ' ' . number_format($avg_order_value, 2); ?></span>
                </div>
            </div>
            <div class="neon-wave-wrap">
                <svg viewBox="0 0 200 45" preserveAspectRatio="none" class="neon-wave-svg">
                    <path d="M0,36 Q40,42 75,26 T135,34 T175,14 T200,20" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" />
                </svg>
            </div>
        </div>
    </div>

    <!-- ── Interactive Analytics Charts Row ── -->
    <div class="cyber-charts-grid" style="margin-bottom:24px;">
        <!-- Chart 1: Orders by Traffic Source (Doughnut) -->
        <div class="cyber-panel-card">
            <div class="panel-header">
                <div class="panel-title">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Orders by Traffic Source (Share)</span>
                </div>
                <span style="font-size:0.75rem; color:#94a3b8;"><?php echo count($source_rows); ?> channels</span>
            </div>
            <div style="position:relative; height:260px; width:100%;">
                <canvas id="sourceOrdersPieChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Revenue by Source (Vertical Bar) -->
        <div class="cyber-panel-card">
            <div class="panel-header">
                <div class="panel-title">
                    <i class="fa-solid fa-sack-dollar"></i>
                    <span>Revenue by Source (<?php echo htmlspecialchars($currency); ?>)</span>
                </div>
                <span style="font-size:0.75rem; color:#ffb800; font-weight:700;">
                    <?php echo $currency . ' ' . number_format($total_revenue, 2); ?>
                </span>
            </div>
            <div style="position:relative; height:260px; width:100%;">
                <canvas id="sourceRevenueBarChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart 3: Multi-line Daily Orders Trend -->
    <div class="cyber-panel-card" style="margin-bottom:26px;">
        <div class="panel-header">
            <div class="panel-title">
                <i class="fa-solid fa-chart-line"></i>
                <span>Daily Orders Trend by Marketing Source</span>
            </div>
            <span style="font-size:0.75rem; color:#94a3b8;">Multi-source conversion timelines</span>
        </div>
        <div style="position:relative; height:250px; width:100%;">
            <canvas id="dailyOrdersSourceChart"></canvas>
        </div>
    </div>

    <!-- ── SECTION 4: Marketing Campaigns Manager Deck ── -->
    <div class="cyber-panel-card" style="margin-bottom:26px;">
        <div class="panel-header">
            <div class="panel-title">
                <i class="fa-solid fa-flag-checkered"></i>
                <span>Active Marketing Campaigns & Tracking URLs</span>
            </div>
            <button onclick="document.getElementById('newCampaignModal').style.display='flex'" class="admin-btn" style="padding:6px 14px; font-size:0.75rem;">
                <i class="fa-solid fa-plus"></i> New Campaign
            </button>
        </div>
        
        <div class="table-responsive">
            <table class="coupons-table">
                <thead>
                    <tr>
                        <th>Campaign Name</th>
                        <th>Platform / Channel</th>
                        <th>UTM Campaign</th>
                        <th>Budget</th>
                        <th>Visits</th>
                        <th>Attributed Orders</th>
                        <th>Revenue</th>
                        <th>ROAS</th>
                        <th>Tracking URL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($campaigns_list)): ?>
                        <tr><td colspan="9" style="text-align:center; padding:30px; color:#64748b;">No marketing campaigns created yet. Click "Create Campaign" to generate your first tracking link.</td></tr>
                    <?php else: ?>
                        <?php foreach ($campaigns_list as $cmp): 
                            $c_rev = floatval($cmp['attributed_revenue']);
                            $c_budget = floatval($cmp['budget']);
                            $roas = $c_budget > 0 ? round($c_rev / $c_budget, 2) . 'x' : ($c_rev > 0 ? 'Pure Profit' : '—');
                        ?>
                            <tr>
                                <td><strong style="color:#fff;"><?php echo htmlspecialchars($cmp['name']); ?></strong></td>
                                <td>
                                    <span style="background:rgba(255,255,255,0.06); padding:3px 10px; border-radius:12px; font-size:0.75rem; text-transform:capitalize;">
                                        <?php echo htmlspecialchars($cmp['platform']); ?>
                                    </span>
                                </td>
                                <td><code><?php echo htmlspecialchars($cmp['utm_campaign']); ?></code></td>
                                <td><?php echo $c_budget > 0 ? $currency . ' ' . number_format($c_budget, 2) : 'No Budget'; ?></td>
                                <td><?php echo number_format(intval($cmp['tracking_visits'])); ?></td>
                                <td><strong style="color:#ffb800;"><?php echo intval($cmp['attributed_orders']); ?></strong></td>
                                <td style="color:#10b981; font-weight:700;"><?php echo $currency . ' ' . number_format($c_rev, 2); ?></td>
                                <td><span style="color:#00f2fe; font-weight:700;"><?php echo $roas; ?></span></td>
                                <td>
                                    <button class="btn-copy-code" onclick="copyCampaignUrl('<?php echo htmlspecialchars(addslashes($cmp['full_tracking_url'])); ?>', this)" title="Copy Tracking URL">
                                        <i class="fa-regular fa-copy"></i> Copy Link
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── SECTION 7: Comprehensive Source Reports Table View ── -->
    <div class="cyber-panel-card" style="margin-bottom:30px;">
        <div class="panel-header">
            <div class="panel-title">
                <i class="fa-solid fa-table-list"></i>
                <span>Order Source Reports & Attribution Audit Trail</span>
            </div>
            <span style="font-size:0.75rem; color:#94a3b8;">
                Showing <?php echo count($report_rows); ?> of <?php echo $total_report_rows; ?> orders
            </span>
        </div>

        <div class="table-responsive">
            <table class="coupons-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Order Date</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Attributed Source</th>
                        <th>First Touch</th>
                        <th>Campaign</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report_rows)): ?>
                        <tr><td colspan="9" style="text-align:center; padding:35px; color:#64748b;">No orders found matching the selected filter criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($report_rows as $rep): 
                            $repSrc = $rep['last_touch_source'] ?? 'Direct Website';
                            $repMeta = get_source_badge_meta($repSrc);
                        ?>
                            <tr>
                                <td><strong>#<?php echo str_pad($rep['order_id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                                <td><?php echo date('M d, Y H:i', strtotime($rep['order_date'])); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($rep['customer_name']); ?></strong><br>
                                    <span style="font-size:0.72rem; color:#64748b;"><?php echo htmlspecialchars($rep['email']); ?></span>
                                </td>
                                <td style="color:#ffb800; font-weight:700;"><?php echo $currency . ' ' . number_format($rep['order_amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($rep['order_status']); ?>">
                                        <?php echo ucfirst($rep['order_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-pill" style="background:<?php echo $repMeta['bg']; ?>; color:<?php echo $repMeta['color']; ?>; border:1px solid <?php echo $repMeta['border']; ?>; font-size:0.72rem;">
                                        <i class="<?php echo $repMeta['icon']; ?>"></i> <?php echo htmlspecialchars($repSrc); ?>
                                    </span>
                                    <?php if (!empty($rep['is_manually_corrected'])): ?>
                                        <span title="Manually Corrected from <?php echo htmlspecialchars($rep['original_source'] ?? 'Auto'); ?>" style="color:#f59e0b; font-size:0.65rem; display:block; margin-top:2px;">
                                            <i class="fa-solid fa-pen"></i> Edited
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:0.75rem; color:#94a3b8;"><?php echo htmlspecialchars($rep['first_touch_source'] ?? 'Direct Website'); ?></td>
                                <td>
                                    <?php if (!empty($rep['campaign_name'])): ?>
                                        <span style="color:#00f2fe;"><?php echo htmlspecialchars($rep['campaign_name']); ?></span>
                                    <?php elseif (!empty($rep['utm_campaign'])): ?>
                                        <code><?php echo htmlspecialchars($rep['utm_campaign']); ?></code>
                                    <?php else: ?>
                                        <span style="color:#64748b;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="order-process.php?id=<?php echo $rep['order_id']; ?>" class="admin-btn admin-btn-secondary" style="font-size:0.7rem; padding:4px 10px; text-decoration:none;" title="View & Correct Source">
                                        <i class="fa-solid fa-gears"></i> Manage
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-top:1px solid rgba(255,255,255,0.06);">
                <span style="font-size:0.75rem; color:#64748b;">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                <div style="display:flex; gap:6px;">
                    <?php for ($p = 1; $p <= min(10, $total_pages); $p++): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['p' => $p])); ?>" class="btn-page <?php echo $p===$page?'btn-page-active':''; ?>" style="text-decoration:none;">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ── CREATE CAMPAIGN & UTM BUILDER MODAL ── -->
<div id="newCampaignModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); backdrop-filter:blur(8px); z-index:99999; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#0c0e14; border:1px solid rgba(255,184,0,0.4); box-shadow:0 0 40px rgba(0,0,0,0.9); border-radius:18px; width:100%; max-width:680px; max-height:90vh; overflow-y:auto; padding:26px 30px; position:relative;">
        <button onclick="document.getElementById('newCampaignModal').style.display='none'" style="position:absolute; top:18px; right:20px; background:transparent; border:none; color:#64748b; font-size:1.3rem; cursor:pointer;">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:18px;">
            <div style="width:40px; height:40px; border-radius:10px; background:linear-gradient(135deg,#ffb800,#e59700); display:flex; align-items:center; justify-content:center; color:#000; font-size:1.2rem;">
                <i class="fa-solid fa-link"></i>
            </div>
            <div>
                <h3 style="margin:0; font-size:1.2rem; color:#fff;">Create Marketing Campaign & UTM Builder</h3>
                <p style="margin:0; font-size:0.75rem; color:#94a3b8;">Generate traceable UTM URLs to accurately track incoming orders</p>
            </div>
        </div>

        <form method="POST" action="marketing-analytics.php?tab=campaigns" oninput="updateLiveUtmPreview()">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="create_campaign" value="1">

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:12px;">
                <div class="form-group">
                    <label style="font-size:0.75rem; color:#cbd5e1; display:block; margin-bottom:4px;">Campaign Name *</label>
                    <input type="text" name="name" id="utm_name" required placeholder="e.g. Summer Mega Sale 2026" style="width:100%; padding:9px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:8px;">
                </div>
                <div class="form-group">
                    <label style="font-size:0.75rem; color:#cbd5e1; display:block; margin-bottom:4px;">Platform *</label>
                    <select name="platform" id="utm_platform" style="width:100%; padding:9px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:8px;" onchange="syncUtmDefaults(this.value)">
                        <option value="facebook">Facebook Ads / Meta</option>
                        <option value="instagram">Instagram</option>
                        <option value="tiktok">TikTok Ads</option>
                        <option value="google_ads">Google Ads</option>
                        <option value="youtube">YouTube</option>
                        <option value="whatsapp">WhatsApp Broadcast</option>
                        <option value="email">Email Newsletter</option>
                        <option value="other">Other Channel</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label style="font-size:0.75rem; color:#cbd5e1; display:block; margin-bottom:4px;">Destination Landing Page URL *</label>
                <input type="url" name="target_url" id="utm_target_url" required value="<?php echo BASE_URL . 'shop.php'; ?>" style="width:100%; padding:9px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:8px;">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; margin-bottom:12px;">
                <div class="form-group">
                    <label style="font-size:0.75rem; color:#cbd5e1; display:block; margin-bottom:4px;">UTM Source *</label>
                    <input type="text" name="utm_source" id="utm_source" required value="facebook" style="width:100%; padding:9px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:8px;">
                </div>
                <div class="form-group">
                    <label style="font-size:0.75rem; color:#cbd5e1; display:block; margin-bottom:4px;">UTM Medium *</label>
                    <input type="text" name="utm_medium" id="utm_medium" required value="paid_social" style="width:100%; padding:9px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:8px;">
                </div>
                <div class="form-group">
                    <label style="font-size:0.75rem; color:#cbd5e1; display:block; margin-bottom:4px;">UTM Campaign *</label>
                    <input type="text" name="utm_campaign" id="utm_campaign_input" required placeholder="summer_sale" style="width:100%; padding:9px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:8px;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div class="form-group">
                    <label style="font-size:0.75rem; color:#cbd5e1; display:block; margin-bottom:4px;">UTM Content (Ad creative / size)</label>
                    <input type="text" name="utm_content" id="utm_content" placeholder="carousel_shoes" style="width:100%; padding:9px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:8px;">
                </div>
                <div class="form-group">
                    <label style="font-size:0.75rem; color:#cbd5e1; display:block; margin-bottom:4px;">Campaign Budget (Rs, optional)</label>
                    <input type="number" step="0.01" name="budget" placeholder="5000" style="width:100%; padding:9px 12px; background:#181c24; border:1px solid #333; color:#fff; border-radius:8px;">
                </div>
            </div>

            <!-- Live URL Preview -->
            <div style="margin-bottom:18px; background:#11141c; border:1px solid rgba(255,184,0,0.3); border-radius:10px; padding:12px 14px;">
                <span style="font-size:0.7rem; color:#ffb800; font-weight:700; display:block; margin-bottom:4px; text-transform:uppercase; letter-spacing:1px;">
                    Generated Tracking URL Preview:
                </span>
                <div id="liveUtmPreview" style="font-size:0.75rem; word-break:break-all; font-family:monospace; color:#94a3b8;">
                    <?php echo BASE_URL . 'shop.php?utm_source=facebook&utm_medium=paid_social&utm_campaign=summer_sale'; ?>
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="document.getElementById('newCampaignModal').style.display='none'" class="admin-btn admin-btn-secondary" style="padding:10px 18px;">Cancel</button>
                <button type="submit" class="admin-btn" style="padding:10px 22px; background:linear-gradient(135deg,#ffb800,#e59700); color:#000; font-weight:700;">Save & Generate Link</button>
            </div>
        </form>
    </div>
</div>

<style>
/* ─── Scoped Marketing Analytics Styles ─── */
.mkt-dashboard-root {
    color: #e8eaf0;
}
.mkt-subsections-bar {
    display: flex;
    gap: 8px;
    align-items: center;
    overflow-x: auto;
    padding-bottom: 8px;
    margin-bottom: 20px;
}
.mkt-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(18, 21, 28, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: #94a3b8;
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 0.78rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    transition: all 0.2s ease;
}
.mkt-tab-btn:hover {
    background: rgba(255, 184, 0, 0.1);
    color: #ffb800;
    border-color: rgba(255, 184, 0, 0.3);
}
.mkt-tab-btn.active {
    background: linear-gradient(135deg, #ffb800, #e59700);
    color: #05070a;
    font-weight: 700;
    border-color: transparent;
    box-shadow: 0 0 16px rgba(255, 184, 0, 0.45);
}

.mkt-filter-card {
    background: rgba(12, 14, 20, 0.88);
    border: 1px solid rgba(255, 184, 0, 0.35);
    border-radius: 16px;
    padding: 16px 20px;
    margin-bottom: 24px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.6);
}
.filter-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.filter-item label {
    font-size: 0.72rem;
    color: #94a3b8;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.filter-item select, .filter-item input {
    background: #181c24;
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #fff;
    padding: 7px 12px;
    border-radius: 8px;
    font-size: 0.8rem;
    outline: none;
}
.filter-item select:focus, .filter-item input:focus {
    border-color: #ffb800;
}

.mkt-kpi-deck {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}
@media (max-width: 1200px) {
    .mkt-kpi-deck { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 600px) {
    .mkt-kpi-deck { grid-template-columns: 1fr; }
}
</style>

<!-- ── Chart.js Scripts & Dynamic Visualizations ── -->
<script>
document.addEventListener("DOMContentLoaded", () => {
    const chartSources = <?php echo json_encode($chartSources); ?>;
    const chartOrderCounts = <?php echo json_encode($chartOrderCounts); ?>;
    const chartRevenues = <?php echo json_encode($chartRevenues); ?>;
    const chartColors = <?php echo json_encode($chartColors); ?>;

    // 1. Orders by Traffic Source (Doughnut Chart)
    const pieCanvas = document.getElementById('sourceOrdersPieChart');
    if (pieCanvas) {
        new Chart(pieCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: chartSources,
                datasets: [{
                    data: chartOrderCounts,
                    backgroundColor: chartColors,
                    borderWidth: 2,
                    borderColor: '#0b0d12'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { color: '#cbd5e1', font: { family: 'Inter', size: 11 }, padding: 12, usePointStyle: true }
                    },
                    tooltip: {
                        backgroundColor: '#181c24',
                        borderColor: 'rgba(255,184,0,0.4)',
                        borderWidth: 1,
                        callbacks: {
                            label: function(ctx) {
                                return ` ${ctx.label}: ${ctx.raw} orders`;
                            }
                        }
                    }
                },
                cutout: '62%'
            }
        });
    }

    // 2. Revenue by Source (Vertical Bar Chart with Custom Value Labels)
    const barCanvas = document.getElementById('sourceRevenueBarChart');
    if (barCanvas) {
        new Chart(barCanvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: chartSources,
                datasets: [{
                    label: 'Revenue (Rs)',
                    data: chartRevenues,
                    backgroundColor: chartColors,
                    borderRadius: 6,
                    barPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.06)' },
                        ticks: {
                            color: '#8e96a8',
                            font: { family: 'Inter', size: 11 },
                            callback: (val) => Number(val).toLocaleString()
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#cbd5e1', font: { family: 'Inter', size: 10 } }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#181c24',
                        borderColor: 'rgba(255,184,0,0.4)',
                        borderWidth: 1,
                        callbacks: {
                            label: (ctx) => ` Revenue: Rs ${Number(ctx.raw).toLocaleString()}`
                        }
                    }
                }
            }
        });
    }

    // 3. Daily Orders Trend by Source (Multi-Line Chart)
    const lineCanvas = document.getElementById('dailyOrdersSourceChart');
    if (lineCanvas) {
        const dates = <?php echo json_encode($dailyDates); ?>;
        const rawBySource = <?php echo json_encode($dailyBySource); ?>;
        const lineColors = {
            'Facebook': '#1877f2',
            'Instagram': '#e1306c',
            'TikTok': '#00f2fe',
            'Google Ads': '#ea4335',
            'Google Search': '#4285f4',
            'WhatsApp': '#25d366',
            'Direct Website': '#ffb800'
        };

        const datasets = [];
        for (const [src, dateMap] of Object.entries(rawBySource)) {
            const dataArr = dates.map(d => dateMap[d] || 0);
            const color = lineColors[src] || '#94a3b8';
            datasets.push({
                label: src,
                data: dataArr,
                borderColor: color,
                backgroundColor: 'transparent',
                borderWidth: 2.2,
                pointRadius: 4,
                pointBackgroundColor: color,
                tension: 0.25
            });
        }

        // If empty, supply placeholder dataset
        if (datasets.length === 0) {
            datasets.push({
                label: 'Direct Orders',
                data: dates.map(() => 0),
                borderColor: '#ffb800',
                borderWidth: 2,
                pointRadius: 3
            });
        }

        new Chart(lineCanvas.getContext('2d'), {
            type: 'line',
            data: { labels: dates, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.06)' },
                        ticks: { color: '#8e96a8', stepSize: 1 }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#8e96a8' }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { color: '#cbd5e1', font: { family: 'Inter', size: 11 }, usePointStyle: true }
                    }
                }
            }
        });
    }
});

function toggleCustomDates(val) {
    const wrap = document.getElementById('customDateWrap');
    if (wrap) {
        wrap.style.display = (val === 'custom') ? 'flex' : 'none';
    }
}

function syncUtmDefaults(platform) {
    const srcInput = document.getElementById('utm_source');
    const medInput = document.getElementById('utm_medium');
    if (platform === 'facebook') {
        srcInput.value = 'facebook';
        medInput.value = 'paid_social';
    } else if (platform === 'instagram') {
        srcInput.value = 'instagram';
        medInput.value = 'social';
    } else if (platform === 'tiktok') {
        srcInput.value = 'tiktok';
        medInput.value = 'paid_video';
    } else if (platform === 'google_ads') {
        srcInput.value = 'google';
        medInput.value = 'cpc';
    } else if (platform === 'youtube') {
        srcInput.value = 'youtube';
        medInput.value = 'video';
    } else if (platform === 'whatsapp') {
        srcInput.value = 'whatsapp';
        medInput.value = 'messaging';
    } else if (platform === 'email') {
        srcInput.value = 'newsletter';
        medInput.value = 'email';
    }
    updateLiveUtmPreview();
}

function updateLiveUtmPreview() {
    const targetUrl = document.getElementById('utm_target_url')?.value || '<?php echo BASE_URL; ?>shop.php';
    const src = document.getElementById('utm_source')?.value || 'facebook';
    const med = document.getElementById('utm_medium')?.value || 'cpc';
    const camp = document.getElementById('utm_campaign_input')?.value || 'summer_sale';
    const content = document.getElementById('utm_content')?.value || '';

    let url = targetUrl;
    const sep = url.includes('?') ? '&' : '?';
    url += `${sep}utm_source=${encodeURIComponent(src)}&utm_medium=${encodeURIComponent(med)}&utm_campaign=${encodeURIComponent(camp)}`;
    if (content) {
        url += `&utm_content=${encodeURIComponent(content)}`;
    }
    const previewEl = document.getElementById('liveUtmPreview');
    if (previewEl) previewEl.textContent = url;
}

function copyCampaignUrl(url, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-check" style="color:#10b981;"></i> Copied!';
            setTimeout(() => { btn.innerHTML = orig; }, 2000);
        });
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
