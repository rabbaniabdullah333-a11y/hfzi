<?php
/**
 * Advanced Sales Analytics & Date-Based Reporting System
 * Rabbani Zone /  AURA Luxury Admin
 */
require_once __DIR__ . '/../config/config.php';

// Force authentication
if (!is_logged_in() || !is_admin()) {
    header("Location: " . BASE_URL . "admin/login.php");
    exit;
}

// ── Helpers ──────────────────────────────────────────────────
$cur = $currency ?? ($site_settings['currency'] ?? '$');

// Determine View Mode: 'daily', 'monthly', 'yearly', 'range'
$mode = sanitize($_GET['mode'] ?? 'range');
if (!in_array($mode, ['daily', 'monthly', 'yearly', 'range'])) {
    $mode = 'range';
}

$today = date('Y-m-d');
$current_year = date('Y');
$current_month = date('m');

// Parameters based on mode
$selected_date = sanitize($_GET['date'] ?? $today);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
    $selected_date = $today;
}

$selected_year = intval($_GET['year'] ?? $current_year);
if ($selected_year < 2000 || $selected_year > 2100) {
    $selected_year = intval($current_year);
}

$selected_month = intval($_GET['month'] ?? $current_month);
if ($selected_month < 1 || $selected_month > 12) {
    $selected_month = intval($current_month);
}

// Date Range
$start_date = sanitize($_GET['start_date'] ?? date('Y-m-d', strtotime('-29 days')));
$end_date = sanitize($_GET['end_date'] ?? $today);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) { $start_date = date('Y-m-d', strtotime('-29 days')); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) { $end_date = $today; }
if ($start_date > $end_date) {
    $tmp = $start_date;
    $start_date = $end_date;
    $end_date = $tmp;
}

// Quick preset helper
$preset = sanitize($_GET['preset'] ?? '');

// ── Export Handling (CSV) ────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Generate where clause for export
    $export_where = ["order_status != 'cancelled'"];
    $export_params = [];

    if ($mode === 'daily') {
        $export_where[] = "DATE(created_at) = ?";
        $export_params[] = $selected_date;
        $export_filename = "sales_report_daily_{$selected_date}.csv";
    } elseif ($mode === 'monthly') {
        $export_where[] = "YEAR(created_at) = ? AND MONTH(created_at) = ?";
        $export_params[] = $selected_year;
        $export_params[] = $selected_month;
        $export_filename = "sales_report_monthly_{$selected_year}_{$selected_month}.csv";
    } elseif ($mode === 'yearly') {
        $export_where[] = "YEAR(created_at) = ?";
        $export_params[] = $selected_year;
        $export_filename = "sales_report_yearly_{$selected_year}.csv";
    } else {
        $export_where[] = "DATE(created_at) BETWEEN ? AND ?";
        $export_params[] = $start_date;
        $export_params[] = $end_date;
        $export_filename = "sales_report_range_{$start_date}_to_{$end_date}.csv";
    }

    $export_sql = "SELECT id, customer_name, email, phone, city, total_price, payment_method, payment_status, order_status, created_at FROM orders WHERE " . implode(' AND ', $export_where) . " ORDER BY id DESC";
    $exp_stmt = $pdo->prepare($export_sql);
    $exp_stmt->execute($export_params);
    $exp_orders = $exp_stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $export_filename);
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order ID', 'Customer Name', 'Email', 'Phone', 'City', 'Total Amount (' . $cur . ')', 'Payment Method', 'Payment Status', 'Order Status', 'Date & Time']);
    foreach ($exp_orders as $eo) {
        fputcsv($out, [
            '#' . str_pad($eo['id'], 6, '0', STR_PAD_LEFT),
            $eo['customer_name'],
            $eo['email'],
            $eo['phone'],
            $eo['city'],
            number_format($eo['total_price'], 2, '.', ''),
            $eo['payment_method'],
            $eo['payment_status'],
            $eo['order_status'],
            $eo['created_at']
        ]);
    }
    fclose($out);
    exit;
}

// ── Query Builder for Active Filter ──────────────────────────
$where = ["order_status != 'cancelled'"];
$where_all = []; // Include cancelled for full stats breakdown
$params = [];
$params_all = [];

if ($mode === 'daily') {
    $where[] = "DATE(created_at) = ?";
    $params[] = $selected_date;
    $where_all[] = "DATE(created_at) = ?";
    $params_all[] = $selected_date;
    $display_title = "Daily Sales Report: " . date('l, M d, Y', strtotime($selected_date));
    $display_subtitle = "Sales breakdown for single selected date";
} elseif ($mode === 'monthly') {
    $where[] = "YEAR(created_at) = ? AND MONTH(created_at) = ?";
    $params[] = $selected_year;
    $params[] = $selected_month;
    $where_all[] = "YEAR(created_at) = ? AND MONTH(created_at) = ?";
    $params_all[] = $selected_year;
    $params_all[] = $selected_month;
    $month_name = date('F', mktime(0, 0, 0, $selected_month, 10));
    $display_title = "Monthly Sales Report: {$month_name} {$selected_year}";
    $display_subtitle = "Full month performance breakdown";
} elseif ($mode === 'yearly') {
    $where[] = "YEAR(created_at) = ?";
    $params[] = $selected_year;
    $where_all[] = "YEAR(created_at) = ?";
    $params_all[] = $selected_year;
    $display_title = "Yearly Sales Report: {$selected_year}";
    $display_subtitle = "Annual financial and order performance";
} else {
    // Range
    $where[] = "DATE(created_at) BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    $where_all[] = "DATE(created_at) BETWEEN ? AND ?";
    $params_all[] = $start_date;
    $params_all[] = $end_date;
    $display_title = "Sales Range Report: " . date('M d, Y', strtotime($start_date)) . " to " . date('M d, Y', strtotime($end_date));
    $display_subtitle = "Sales performance over custom date window";
}

$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";
$where_all_sql = $where_all ? "WHERE " . implode(" AND ", $where_all) : "";

// ── 1. KPI Aggregates ────────────────────────────────────────
$kpi_stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(total_price), 0) AS total_revenue,
        COUNT(*) AS total_orders,
        COALESCE(AVG(total_price), 0) AS avg_order_value,
        SUM(CASE WHEN payment_status = 'paid' THEN total_price ELSE 0 END) AS paid_revenue,
        SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_orders,
        SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) AS pending_orders
    FROM orders 
    $where_sql
");
$kpi_stmt->execute($params);
$kpi = $kpi_stmt->fetch() ?: [
    'total_revenue' => 0, 'total_orders' => 0, 'avg_order_value' => 0,
    'paid_revenue' => 0, 'paid_orders' => 0, 'pending_orders' => 0
];

// ── 2. Chart Trend Data ──────────────────────────────────────
$chart_labels = [];
$chart_revenue = [];
$chart_orders = [];

if ($mode === 'daily') {
    // Hourly breakdown for the selected day (00 to 23)
    $hourly_stmt = $pdo->prepare("
        SELECT 
            HOUR(created_at) AS hr,
            SUM(total_price) AS rev,
            COUNT(*) AS cnt
        FROM orders
        $where_sql
        GROUP BY HOUR(created_at)
        ORDER BY hr ASC
    ");
    $hourly_stmt->execute($params);
    $hourly_data = [];
    while ($row = $hourly_stmt->fetch()) {
        $hourly_data[intval($row['hr'])] = [
            'rev' => floatval($row['rev']),
            'cnt' => intval($row['cnt'])
        ];
    }
    for ($h = 0; $h <= 23; $h++) {
        $label = date('g A', mktime($h, 0, 0, 1, 1));
        $chart_labels[] = $label;
        $chart_revenue[] = $hourly_data[$h]['rev'] ?? 0;
        $chart_orders[] = $hourly_data[$h]['cnt'] ?? 0;
    }
} elseif ($mode === 'monthly') {
    // Daily breakdown for the selected month (Days 1 to Days in Month)
    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $selected_month, $selected_year);
    $daily_stmt = $pdo->prepare("
        SELECT 
            DAY(created_at) AS dy,
            SUM(total_price) AS rev,
            COUNT(*) AS cnt
        FROM orders
        $where_sql
        GROUP BY DAY(created_at)
        ORDER BY dy ASC
    ");
    $daily_stmt->execute($params);
    $daily_data = [];
    while ($row = $daily_stmt->fetch()) {
        $daily_data[intval($row['dy'])] = [
            'rev' => floatval($row['rev']),
            'cnt' => intval($row['cnt'])
        ];
    }
    for ($d = 1; $d <= $days_in_month; $d++) {
        $chart_labels[] = "Day " . $d;
        $chart_revenue[] = $daily_data[$d]['rev'] ?? 0;
        $chart_orders[] = $daily_data[$d]['cnt'] ?? 0;
    }
} elseif ($mode === 'yearly') {
    // Month-by-month breakdown (Jan to Dec)
    $yearly_stmt = $pdo->prepare("
        SELECT 
            MONTH(created_at) AS mn,
            SUM(total_price) AS rev,
            COUNT(*) AS cnt
        FROM orders
        $where_sql
        GROUP BY MONTH(created_at)
        ORDER BY mn ASC
    ");
    $yearly_stmt->execute($params);
    $yearly_data = [];
    while ($row = $yearly_stmt->fetch()) {
        $yearly_data[intval($row['mn'])] = [
            'rev' => floatval($row['rev']),
            'cnt' => intval($row['cnt'])
        ];
    }
    for ($m = 1; $m <= 12; $m++) {
        $chart_labels[] = date('M', mktime(0, 0, 0, $m, 10));
        $chart_revenue[] = $yearly_data[$m]['rev'] ?? 0;
        $chart_orders[] = $yearly_data[$m]['cnt'] ?? 0;
    }
} else {
    // Date Range: Daily breakdown
    $range_stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) AS dt,
            SUM(total_price) AS rev,
            COUNT(*) AS cnt
        FROM orders
        $where_sql
        GROUP BY DATE(created_at)
        ORDER BY dt ASC
    ");
    $range_stmt->execute($params);
    $range_data = [];
    while ($row = $range_stmt->fetch()) {
        $range_data[$row['dt']] = [
            'rev' => floatval($row['rev']),
            'cnt' => intval($row['cnt'])
        ];
    }
    
    // Fill every day in date range
    $curr_ts = strtotime($start_date);
    $end_ts = strtotime($end_date);
    while ($curr_ts <= $end_ts) {
        $d_str = date('Y-m-d', $curr_ts);
        $chart_labels[] = date('M d', $curr_ts);
        $chart_revenue[] = $range_data[$d_str]['rev'] ?? 0;
        $chart_orders[] = $range_data[$d_str]['cnt'] ?? 0;
        $curr_ts = strtotime('+1 day', $curr_ts);
    }
}

// ── 3. Orders List for Selected Date / Period ────────────────
$orders_list_stmt = $pdo->prepare("
    SELECT o.*, 
        (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
    FROM orders o
    $where_sql
    ORDER BY o.id DESC
");
$orders_list_stmt->execute($params);
$orders_list = $orders_list_stmt->fetchAll();

// ── 4. Top Selling Products in this Period ───────────────────
$top_prod_stmt = $pdo->prepare("
    SELECT 
        oi.product_name,
        SUM(oi.quantity) AS total_qty,
        SUM(oi.quantity * oi.price) AS total_rev
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    $where_sql
    GROUP BY oi.product_name
    ORDER BY total_qty DESC
    LIMIT 5
");
$top_prod_stmt->execute($params);
$top_products = $top_prod_stmt->fetchAll();

// ── 5. Payment Methods in this Period ────────────────────────
$pm_stmt = $pdo->prepare("
    SELECT 
        payment_method,
        COUNT(*) AS cnt,
        SUM(total_price) AS rev
    FROM orders
    $where_sql
    GROUP BY payment_method
    ORDER BY rev DESC
");
$pm_stmt->execute($params);
$payment_breakdown = $pm_stmt->fetchAll();

// ── 6. Dates with sales in current month (for Calendar dots) ─
$cal_year = ($mode === 'monthly') ? $selected_year : date('Y', strtotime($selected_date));
$cal_month = ($mode === 'monthly') ? $selected_month : date('m', strtotime($selected_date));

$cal_sales_stmt = $pdo->prepare("
    SELECT DATE(created_at) AS sale_dt, COUNT(*) AS ord_count, SUM(total_price) AS day_rev
    FROM orders
    WHERE YEAR(created_at) = ? AND MONTH(created_at) = ? AND order_status != 'cancelled'
    GROUP BY DATE(created_at)
");
$cal_sales_stmt->execute([$cal_year, $cal_month]);
$calendar_sales = [];
while ($row = $cal_sales_stmt->fetch()) {
    $calendar_sales[$row['sale_dt']] = [
        'count' => intval($row['ord_count']),
        'rev'   => floatval($row['day_rev'])
    ];
}

// ── 7. AJAX JSON Response (if requested) ─────────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'kpi' => $kpi,
        'chart' => [
            'labels' => $chart_labels,
            'revenue' => $chart_revenue,
            'orders' => $chart_orders
        ],
        'orders_count' => count($orders_list),
        'currency' => $cur
    ]);
    exit;
}

// Include Layout Header
require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ─── Sales Analytics Specialized Styles ─── */
.analytics-header-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 24px;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--border);
}

.mode-pills {
    display: inline-flex;
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 30px;
    padding: 4px;
    gap: 4px;
}

.mode-pill {
    padding: 8px 18px;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--text-muted);
    text-decoration: none;
    border-radius: 24px;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.mode-pill:hover {
    color: #fff;
    background: rgba(255,255,255,0.05);
}

.mode-pill.active {
    background: var(--gold);
    color: #0b0d12;
    box-shadow: 0 2px 10px rgba(212, 175, 55, 0.3);
}

.filter-panel-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 20px 24px;
    margin-bottom: 26px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
}

.filter-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
}

.filter-input {
    background: var(--bg-input);
    border: 1px solid var(--border);
    color: #fff;
    padding: 9px 14px;
    border-radius: 8px;
    font-size: 0.82rem;
    outline: none;
    font-family: inherit;
    transition: border-color 0.2s;
}

.filter-input:focus {
    border-color: var(--gold);
}

.preset-chip {
    background: var(--bg-input);
    color: var(--text-muted);
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.72rem;
    font-weight: 500;
    text-decoration: none;
    border: 1px solid var(--border);
    transition: all 0.2s;
    cursor: pointer;
}

.preset-chip:hover, .preset-chip.active {
    background: var(--gold-subtle);
    color: var(--gold);
    border-color: rgba(212,175,55,0.3);
}

/* Mini Calendar Widget */
.calendar-widget {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 20px;
}

.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 6px;
    text-align: center;
}

.cal-day-label {
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--text-muted);
    padding: 6px 0;
}

.cal-cell {
    aspect-ratio: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--text-secondary);
    text-decoration: none;
    position: relative;
    transition: all 0.2s ease;
    border: 1px solid transparent;
}

.cal-cell:hover:not(.empty) {
    background: rgba(255,255,255,0.06);
    border-color: rgba(212,175,55,0.3);
    color: #fff;
    transform: translateY(-1px);
}

.cal-cell.today {
    border-color: var(--gold);
    color: var(--gold);
}

.cal-cell.selected {
    background: var(--gold) !important;
    color: #0b0d12 !important;
    font-weight: 700;
    box-shadow: 0 0 12px rgba(212,175,55,0.4);
}

.cal-cell.has-sales::after {
    content: '';
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #10b981;
    position: absolute;
    bottom: 4px;
}

.cal-cell.selected.has-sales::after {
    background: #000;
}

.cal-cell.empty {
    opacity: 0.15;
    pointer-events: none;
}

.analytics-middle-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
    margin-bottom: 28px;
    align-items: start;
}

.analytics-bottom-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 28px;
}

@media (max-width: 992px) {
    .analytics-middle-grid,
    .analytics-bottom-grid {
        grid-template-columns: 1fr !important;
    }
}
</style>

<!-- ═══════════════════════════════════════════════════════════════
     HEADER BAR WITH REPORT MODES & ACTIONS
     ═══════════════════════════════════════════════════════════════ -->
<div class="analytics-header-bar">
    <div>
        <h2 style="margin:0 0 4px; font-size:1.35rem; display:flex; align-items:center; gap:10px; color:#fff;">
            <i class="fa-solid fa-chart-pie" style="color:var(--gold);"></i> Sales Analytics & Reporting
        </h2>
        <p style="margin:0; font-size:0.83rem; color:var(--text-muted);">
            <?php echo htmlspecialchars($display_title); ?>
        </p>
    </div>

    <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
        <!-- Mode Tabs -->
        <div class="mode-pills">
            <a href="sales-analytics.php?mode=daily&date=<?php echo $selected_date; ?>" class="mode-pill <?php echo $mode === 'daily' ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-day"></i> Daily
            </a>
            <a href="sales-analytics.php?mode=monthly&year=<?php echo $selected_year; ?>&month=<?php echo $selected_month; ?>" class="mode-pill <?php echo $mode === 'monthly' ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-days"></i> Monthly
            </a>
            <a href="sales-analytics.php?mode=yearly&year=<?php echo $selected_year; ?>" class="mode-pill <?php echo $mode === 'yearly' ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar"></i> Yearly
            </a>
            <a href="sales-analytics.php?mode=range&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="mode-pill <?php echo $mode === 'range' ? 'active' : ''; ?>">
                <i class="fa-solid fa-sliders"></i> Custom Range
            </a>
        </div>

        <!-- Export Buttons -->
        <?php
        $export_url = "sales-analytics.php?export=csv&mode={$mode}&date={$selected_date}&year={$selected_year}&month={$selected_month}&start_date={$start_date}&end_date={$end_date}";
        ?>
        <a href="<?php echo htmlspecialchars($export_url); ?>" class="admin-btn" style="padding:8px 14px; font-size:0.78rem; display:inline-flex; align-items:center; gap:6px;">
            <i class="fa-solid fa-file-csv"></i> Export CSV
        </a>
        <button onclick="window.print()" class="admin-btn" style="padding:8px 14px; font-size:0.78rem; background:rgba(255,255,255,0.06); border:1px solid var(--border); color:#fff; display:inline-flex; align-items:center; gap:6px;">
            <i class="fa-solid fa-print"></i> Print
        </button>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     FILTER CONTROLS BAR (Date Pickers & Presets)
     ═══════════════════════════════════════════════════════════════ -->
<div class="filter-panel-card">
    <?php if ($mode === 'daily'): ?>
        <!-- DAILY MODE FILTER -->
        <form method="GET" action="sales-analytics.php" class="filter-row" id="filterFormDaily">
            <input type="hidden" name="mode" value="daily">
            <span style="font-size:0.8rem; font-weight:600; color:var(--text-secondary); display:flex; align-items:center; gap:6px;">
                <i class="fa-regular fa-calendar-check" style="color:var(--gold);"></i> Select Date:
            </span>
            <input type="date" name="date" id="dailyDateInput" value="<?php echo htmlspecialchars($selected_date); ?>" class="filter-input" onchange="this.form.submit()">
            
            <button type="submit" class="admin-btn" style="padding:8px 16px; font-size:0.78rem;">
                <i class="fa-solid fa-magnifying-glass"></i> View Sales
            </button>

            <!-- Quick Day Presets -->
            <div style="display:flex; gap:6px; margin-left:auto; flex-wrap:wrap;">
                <a href="sales-analytics.php?mode=daily&date=<?php echo date('Y-m-d'); ?>" class="preset-chip <?php echo $selected_date === date('Y-m-d') ? 'active' : ''; ?>">Today</a>
                <a href="sales-analytics.php?mode=daily&date=<?php echo date('Y-m-d', strtotime('-1 day')); ?>" class="preset-chip <?php echo $selected_date === date('Y-m-d', strtotime('-1 day')) ? 'active' : ''; ?>">Yesterday</a>
                <a href="sales-analytics.php?mode=daily&date=<?php echo date('Y-m-d', strtotime('-2 days')); ?>" class="preset-chip <?php echo $selected_date === date('Y-m-d', strtotime('-2 days')) ? 'active' : ''; ?>">2 Days Ago</a>
            </div>
        </form>

    <?php elseif ($mode === 'monthly'): ?>
        <!-- MONTHLY MODE FILTER -->
        <form method="GET" action="sales-analytics.php" class="filter-row" id="filterFormMonthly">
            <input type="hidden" name="mode" value="monthly">
            <span style="font-size:0.8rem; font-weight:600; color:var(--text-secondary); display:flex; align-items:center; gap:6px;">
                <i class="fa-solid fa-calendar-days" style="color:var(--gold);"></i> Select Month & Year:
            </span>
            
            <select name="month" class="filter-input" onchange="this.form.submit()">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php echo $m === $selected_month ? 'selected' : ''; ?>>
                        <?php echo date('F', mktime(0, 0, 0, $m, 10)); ?>
                    </option>
                <?php endfor; ?>
            </select>

            <select name="year" class="filter-input" onchange="this.form.submit()">
                <?php for ($y = intval(date('Y')); $y >= 2020; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo $y === $selected_year ? 'selected' : ''; ?>>
                        <?php echo $y; ?>
                    </option>
                <?php endfor; ?>
            </select>

            <button type="submit" class="admin-btn" style="padding:8px 16px; font-size:0.78rem;">
                <i class="fa-solid fa-filter"></i> Apply
            </button>

            <!-- Quick Month Presets -->
            <div style="display:flex; gap:6px; margin-left:auto; flex-wrap:wrap;">
                <a href="sales-analytics.php?mode=monthly&year=<?php echo date('Y'); ?>&month=<?php echo date('n'); ?>" class="preset-chip <?php echo ($selected_year == date('Y') && $selected_month == date('n')) ? 'active' : ''; ?>">This Month</a>
                <a href="sales-analytics.php?mode=monthly&year=<?php echo date('Y', strtotime('first day of last month')); ?>&month=<?php echo date('n', strtotime('first day of last month')); ?>" class="preset-chip">Last Month</a>
            </div>
        </form>

    <?php elseif ($mode === 'yearly'): ?>
        <!-- YEARLY MODE FILTER -->
        <form method="GET" action="sales-analytics.php" class="filter-row" id="filterFormYearly">
            <input type="hidden" name="mode" value="yearly">
            <span style="font-size:0.8rem; font-weight:600; color:var(--text-secondary); display:flex; align-items:center; gap:6px;">
                <i class="fa-solid fa-calendar" style="color:var(--gold);"></i> Select Year:
            </span>
            
            <select name="year" class="filter-input" onchange="this.form.submit()">
                <?php for ($y = intval(date('Y')); $y >= 2020; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo $y === $selected_year ? 'selected' : ''; ?>>
                        <?php echo $y; ?> Annual Report
                    </option>
                <?php endfor; ?>
            </select>

            <button type="submit" class="admin-btn" style="padding:8px 16px; font-size:0.78rem;">
                <i class="fa-solid fa-filter"></i> Apply
            </button>

            <div style="display:flex; gap:6px; margin-left:auto;">
                <a href="sales-analytics.php?mode=yearly&year=<?php echo date('Y'); ?>" class="preset-chip <?php echo $selected_year == date('Y') ? 'active' : ''; ?>">Current Year (<?php echo date('Y'); ?>)</a>
                <a href="sales-analytics.php?mode=yearly&year=<?php echo date('Y') - 1; ?>" class="preset-chip <?php echo $selected_year == (date('Y') - 1) ? 'active' : ''; ?>"><?php echo date('Y') - 1; ?></a>
            </div>
        </form>

    <?php else: ?>
        <!-- CUSTOM RANGE MODE FILTER -->
        <form method="GET" action="sales-analytics.php" class="filter-row" id="filterFormRange">
            <input type="hidden" name="mode" value="range">
            
            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:0.78rem; color:var(--text-muted); font-weight:600;">From:</span>
                <input type="date" name="start_date" id="rangeStartDate" value="<?php echo htmlspecialchars($start_date); ?>" class="filter-input">
            </div>

            <div style="display:flex; align-items:center; gap:8px;">
                <span style="font-size:0.78rem; color:var(--text-muted); font-weight:600;">To:</span>
                <input type="date" name="end_date" id="rangeEndDate" value="<?php echo htmlspecialchars($end_date); ?>" class="filter-input">
            </div>

            <button type="submit" class="admin-btn" style="padding:8px 16px; font-size:0.78rem;">
                <i class="fa-solid fa-arrows-rotate"></i> Update Range
            </button>

            <!-- Quick Range Shortcuts -->
            <div style="display:flex; gap:6px; margin-left:auto; flex-wrap:wrap;">
                <a href="sales-analytics.php?mode=range&start_date=<?php echo date('Y-m-d'); ?>&end_date=<?php echo date('Y-m-d'); ?>" class="preset-chip <?php echo ($start_date === date('Y-m-d') && $end_date === date('Y-m-d')) ? 'active' : ''; ?>">Today</a>
                <a href="sales-analytics.php?mode=range&start_date=<?php echo date('Y-m-d', strtotime('-6 days')); ?>&end_date=<?php echo date('Y-m-d'); ?>" class="preset-chip <?php echo ($start_date === date('Y-m-d', strtotime('-6 days')) && $end_date === date('Y-m-d')) ? 'active' : ''; ?>">7 Days</a>
                <a href="sales-analytics.php?mode=range&start_date=<?php echo date('Y-m-d', strtotime('-29 days')); ?>&end_date=<?php echo date('Y-m-d'); ?>" class="preset-chip <?php echo ($start_date === date('Y-m-d', strtotime('-29 days')) && $end_date === date('Y-m-d')) ? 'active' : ''; ?>">30 Days</a>
                <a href="sales-analytics.php?mode=range&start_date=<?php echo date('Y-m-01'); ?>&end_date=<?php echo date('Y-m-t'); ?>" class="preset-chip">This Month</a>
                <a href="sales-analytics.php?mode=range&start_date=<?php echo date('Y-01-01'); ?>&end_date=<?php echo date('Y-12-31'); ?>" class="preset-chip">This Year</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     STATISTICS KPI CARDS FOR SELECTED PERIOD
     ═══════════════════════════════════════════════════════════════ -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom:28px;">
    <!-- Total Revenue -->
    <div class="stat-card" style="border-left: 3px solid var(--gold);">
        <div class="stat-info">
            <h3>Total Sales Revenue</h3>
            <p id="kpiTotalRevenue"><?php echo $cur . ' ' . number_format($kpi['total_revenue'], 2); ?></p>
            <span class="stat-trend up" style="font-size:0.65rem;">
                <i class="fa-solid fa-coins"></i> Valid Orders
            </span>
        </div>
        <div class="stat-icon"><i class="fa-solid fa-vault"></i></div>
    </div>

    <!-- Total Orders Count -->
    <div class="stat-card" style="border-left: 3px solid #3b82f6;">
        <div class="stat-info">
            <h3>Total Orders</h3>
            <p id="kpiTotalOrders"><?php echo number_format($kpi['total_orders']); ?></p>
            <span class="stat-trend up" style="font-size:0.65rem;">
                <i class="fa-solid fa-bag-shopping"></i> Recorded Volume
            </span>
        </div>
        <div class="stat-icon" style="background:rgba(59,130,246,0.1); color:#3b82f6;"><i class="fa-solid fa-receipt"></i></div>
    </div>

    <!-- Average Order Value (AOV) -->
    <div class="stat-card" style="border-left: 3px solid #10b981;">
        <div class="stat-info">
            <h3>Avg. Order Value</h3>
            <p id="kpiAvgOrder"><?php echo $cur . ' ' . number_format($kpi['avg_order_value'], 2); ?></p>
            <span class="stat-trend up" style="font-size:0.65rem;">
                <i class="fa-solid fa-calculator"></i> Basket Size
            </span>
        </div>
        <div class="stat-icon" style="background:rgba(16,185,129,0.1); color:#10b981;"><i class="fa-solid fa-scale-balanced"></i></div>
    </div>

    <!-- Paid Orders -->
    <div class="stat-card" style="border-left: 3px solid #8b5cf6;">
        <div class="stat-info">
            <h3>Collected (Paid)</h3>
            <p id="kpiPaidRevenue"><?php echo $cur . ' ' . number_format($kpi['paid_revenue'], 2); ?></p>
            <span class="stat-trend up" style="font-size:0.65rem;">
                <i class="fa-solid fa-check-double"></i> <?php echo $kpi['paid_orders']; ?> settled
            </span>
        </div>
        <div class="stat-icon" style="background:rgba(139,92,246,0.1); color:#8b5cf6;"><i class="fa-solid fa-circle-check"></i></div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     MIDDLE SECTION: DYNAMIC CHART + INTERACTIVE CALENDAR
     ═══════════════════════════════════════════════════════════════ -->
<div class="analytics-middle-grid">
    
    <!-- Left: Dynamic Sales Analytics Chart -->
    <div class="chart-card" style="margin:0;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h3 style="margin:0; font-size:0.95rem; color:#fff; display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-chart-line" style="color:var(--gold);"></i>
                <?php
                if ($mode === 'daily') echo "Hourly Sales Velocity";
                elseif ($mode === 'monthly') echo "Daily Sales Trend for " . date('F Y', mktime(0,0,0,$selected_month, 10, $selected_year));
                elseif ($mode === 'yearly') echo "Monthly Performance for " . $selected_year;
                else echo "Daily Sales Timeline";
                ?>
            </h3>
            <span class="chart-badge">
                <?php echo count($chart_labels); ?> data points
            </span>
        </div>
        
        <div style="position:relative; height:300px; width:100%;">
            <canvas id="salesAnalyticsMainChart"></canvas>
        </div>
    </div>

    <!-- Right: Interactive Calendar Date-Picker Widget -->
    <div class="calendar-widget">
        <div class="calendar-header">
            <span style="font-size:0.85rem; font-weight:700; color:#fff; display:flex; align-items:center; gap:6px;">
                <i class="fa-regular fa-calendar-days" style="color:var(--gold);"></i>
                <?php echo date('F Y', mktime(0,0,0, $cal_month, 10, $cal_year)); ?>
            </span>
            <div style="display:flex; gap:4px;">
                <?php
                $prev_m = $cal_month - 1; $prev_y = $cal_year;
                if ($prev_m < 1) { $prev_m = 12; $prev_y--; }
                $next_m = $cal_month + 1; $next_y = $cal_year;
                if ($next_m > 12) { $next_m = 1; $next_y++; }
                ?>
                <a href="sales-analytics.php?mode=daily&date=<?php echo sprintf('%04d-%02d-01', $prev_y, $prev_m); ?>" class="admin-btn" style="padding:4px 8px; font-size:0.65rem;" title="Previous Month">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <a href="sales-analytics.php?mode=daily&date=<?php echo sprintf('%04d-%02d-01', $next_y, $next_m); ?>" class="admin-btn" style="padding:4px 8px; font-size:0.65rem;" title="Next Month">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
            </div>
        </div>

        <div class="calendar-grid">
            <div class="cal-day-label">Su</div>
            <div class="cal-day-label">Mo</div>
            <div class="cal-day-label">Tu</div>
            <div class="cal-day-label">We</div>
            <div class="cal-day-label">Th</div>
            <div class="cal-day-label">Fr</div>
            <div class="cal-day-label">Sa</div>

            <?php
            $first_day_ts = mktime(0, 0, 0, $cal_month, 1, $cal_year);
            $start_dow = date('w', $first_day_ts); // 0 (Sun) to 6 (Sat)
            $days_count = cal_days_in_month(CAL_GREGORIAN, $cal_month, $cal_year);

            // Empty cells before month start
            for ($pad = 0; $pad < $start_dow; $pad++) {
                echo '<div class="cal-cell empty"></div>';
            }

            // Month days
            for ($d = 1; $d <= $days_count; $d++) {
                $cell_date = sprintf('%04d-%02d-%02d', $cal_year, $cal_month, $d);
                $is_selected = ($mode === 'daily' && $selected_date === $cell_date);
                $is_today = ($cell_date === date('Y-m-d'));
                $has_sales = isset($calendar_sales[$cell_date]);
                
                $classes = ['cal-cell'];
                if ($is_selected) $classes[] = 'selected';
                if ($is_today) $classes[] = 'today';
                if ($has_sales) $classes[] = 'has-sales';

                $title = "Date: " . date('M d, Y', strtotime($cell_date));
                if ($has_sales) {
                    $title .= " | Orders: " . $calendar_sales[$cell_date]['count'] . " | Sales: " . $cur . ' ' . number_format($calendar_sales[$cell_date]['rev']);
                }

                echo '<a href="sales-analytics.php?mode=daily&date=' . $cell_date . '" class="' . implode(' ', $classes) . '" title="' . htmlspecialchars($title) . '">';
                echo $d;
                echo '</a>';
            }
            ?>
        </div>

        <div style="margin-top:14px; padding-top:12px; border-top:1px solid rgba(255,255,255,0.06); display:flex; justify-content:space-between; align-items:center; font-size:0.7rem; color:var(--text-muted);">
            <span style="display:flex; align-items:center; gap:6px;">
                <span style="width:6px; height:6px; border-radius:50%; background:#10b981; display:inline-block;"></span> Has Sales
            </span>
            <span style="display:flex; align-items:center; gap:6px;">
                <span style="width:6px; height:6px; border-radius:50%; background:var(--gold); display:inline-block;"></span> Active Date
            </span>
        </div>
    </div>

</div>

<!-- ═══════════════════════════════════════════════════════════════
     LOWER SECTION: TOP PRODUCTS & PAYMENT METHODS
     ═══════════════════════════════════════════════════════════════ -->
<div class="analytics-bottom-grid">

    <!-- Top Products for this Period -->
    <div class="admin-table-card">
        <div class="table-title-bar">
            <h3 style="display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-trophy" style="color:var(--gold);"></i> Top Performing Items in this Period
            </h3>
            <span style="font-size:0.65rem; color:var(--text-muted); text-transform:uppercase;">Volume</span>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product Name</th>
                    <th>Units Sold</th>
                    <th>Generated Sales</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($top_products)): ?>
                    <?php foreach ($top_products as $idx => $tp): ?>
                        <tr>
                            <td>
                                <?php if ($idx === 0): ?><span style="color:#fbbf24;"><i class="fa-solid fa-medal"></i></span>
                                <?php elseif ($idx === 1): ?><span style="color:#94a3b8;"><i class="fa-solid fa-medal"></i></span>
                                <?php elseif ($idx === 2): ?><span style="color:#b45309;"><i class="fa-solid fa-medal"></i></span>
                                <?php else: ?><span style="color:var(--text-muted);"><?php echo $idx + 1; ?></span><?php endif; ?>
                            </td>
                            <td><strong><?php echo htmlspecialchars($tp['product_name']); ?></strong></td>
                            <td>
                                <span style="background:var(--gold-subtle); color:var(--gold); padding:2px 10px; border-radius:12px; font-size:0.75rem; font-weight:700;">
                                    <?php echo $tp['total_qty']; ?> pcs
                                </span>
                            </td>
                            <td style="color:var(--gold); font-weight:600;"><?php echo $cur . ' ' . number_format($tp['total_rev'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center; color:var(--text-muted); padding:24px;">No products sold in this period.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Payment Methods Breakdown -->
    <div class="admin-table-card">
        <div class="table-title-bar">
            <h3 style="display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-credit-card" style="color:var(--gold);"></i> Payment Channel Share
            </h3>
            <span style="font-size:0.65rem; color:var(--text-muted); text-transform:uppercase;">Settlement</span>
        </div>
        <?php if (!empty($payment_breakdown)): ?>
            <div style="padding:20px;">
                <?php
                $pm_colors = ['#d4af37', '#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'];
                $total_pm_rev = array_sum(array_column($payment_breakdown, 'rev'));
                foreach ($payment_breakdown as $p_idx => $pm):
                    $share = $total_pm_rev > 0 ? round(($pm['rev'] / $total_pm_rev) * 100, 1) : 0;
                    $col = $pm_colors[$p_idx % count($pm_colors)];
                ?>
                    <div style="margin-bottom:16px;">
                        <div style="display:flex; justify-content:space-between; margin-bottom:5px; font-size:0.8rem;">
                            <span style="display:flex; align-items:center; gap:8px; color:#fff; font-weight:600;">
                                <span style="width:8px; height:8px; border-radius:50%; background:<?php echo $col; ?>;"></span>
                                <?php echo htmlspecialchars($pm['payment_method']); ?>
                                <small style="color:var(--text-muted); font-weight:normal;">(<?php echo $pm['cnt']; ?> orders)</small>
                            </span>
                            <span style="color:<?php echo $col; ?>; font-weight:700;">
                                <?php echo $cur . ' ' . number_format($pm['rev'], 2); ?> (<?php echo $share; ?>%)
                            </span>
                        </div>
                        <div style="height:6px; background:rgba(255,255,255,0.05); border-radius:10px; overflow:hidden;">
                            <div style="height:100%; width:<?php echo $share; ?>%; background:<?php echo $col; ?>; border-radius:10px;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="padding:30px; text-align:center; color:var(--text-muted);">No payment channel activity in this window.</div>
        <?php endif; ?>
    </div>

</div>

<!-- ═══════════════════════════════════════════════════════════════
     DATE-BASED SALES DETAILS (Full Orders Breakdown on selected date)
     ═══════════════════════════════════════════════════════════════ -->
<div class="admin-table-card" id="salesOrdersSection">
    <div class="table-title-bar">
        <div>
            <h3 style="margin:0 0 2px; display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-list-check" style="color:var(--gold);"></i>
                Detailed Orders Log
            </h3>
            <span style="font-size:0.75rem; color:var(--text-muted);">
                Showing <strong><?php echo count($orders_list); ?></strong> order<?php echo count($orders_list) != 1 ? 's' : ''; ?> recorded for this date / filter
            </span>
        </div>

        <div style="display:flex; gap:10px; align-items:center;">
            <input type="text" id="orderSearchInput" placeholder="Quick search customer, order #..." class="filter-input" style="padding:6px 12px; font-size:0.75rem; width:220px;" onkeyup="filterOrderRows()">
        </div>
    </div>

    <table class="admin-table" id="ordersReportTable">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Client Name</th>
                <th>Location</th>
                <th>Items</th>
                <th>Payment Method</th>
                <th>Total Sales</th>
                <th>Payment Status</th>
                <th>Order Status</th>
                <th>Date & Time</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($orders_list)): ?>
                <?php foreach ($orders_list as $ord): ?>
                    <tr class="order-report-row">
                        <td><strong>#<?php echo str_pad($ord['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                        <td>
                            <strong style="color:#fff;"><?php echo htmlspecialchars($ord['customer_name']); ?></strong><br>
                            <small style="color:var(--text-muted);"><?php echo htmlspecialchars($ord['phone']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($ord['city']); ?></td>
                        <td>
                            <span style="background:rgba(255,255,255,0.06); padding:2px 8px; border-radius:10px; font-size:0.72rem;">
                                <?php echo $ord['items_count']; ?> item<?php echo $ord['items_count'] != 1 ? 's' : ''; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($ord['payment_method']); ?></td>
                        <td style="color:var(--gold); font-weight:700;">
                            <?php echo $cur . ' ' . number_format($ord['total_price'], 2); ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($ord['payment_status']); ?>">
                                <?php echo $ord['payment_status']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($ord['order_status']); ?>">
                                <?php echo $ord['order_status']; ?>
                            </span>
                        </td>
                        <td style="font-size:0.75rem; color:var(--text-muted);">
                            <?php echo date('M d, Y', strtotime($ord['created_at'])); ?><br>
                            <?php echo date('h:i A', strtotime($ord['created_at'])); ?>
                        </td>
                        <td>
                            <a href="order-process.php?id=<?php echo $ord['id']; ?>" class="admin-btn" style="padding:4px 10px; font-size:0.68rem;" title="View Order Workspace">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i> Details
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="10" style="text-align:center; color:var(--text-muted); padding:36px;">
                        <i class="fa-solid fa-calendar-xmark" style="font-size:2rem; opacity:0.3; display:block; margin-bottom:10px;"></i>
                        No sales or acquisitions recorded for the selected date or range.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ═══════════════════════════════════════════════════════════════
     CHART INITIALIZER & REAL-TIME SEARCH JS
     ═══════════════════════════════════════════════════════════════ -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Main Analytics Chart
    const canvas = document.getElementById('salesAnalyticsMainChart');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        const goldGrad = ctx.createLinearGradient(0, 0, 0, 280);
        goldGrad.addColorStop(0, 'rgba(212, 175, 55, 0.45)');
        goldGrad.addColorStop(1, 'rgba(212, 175, 55, 0.00)');

        new Chart(ctx, {
            type: '<?php echo $mode === 'yearly' ? 'bar' : 'line'; ?>',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [
                    {
                        label: 'Sales Revenue (<?php echo htmlspecialchars($cur); ?>)',
                        data: <?php echo json_encode($chart_revenue); ?>,
                        borderColor: '#d4af37',
                        borderWidth: 2.5,
                        backgroundColor: <?php echo $mode === 'yearly' ? "'#d4af37'" : "goldGrad"; ?>,
                        fill: <?php echo $mode === 'yearly' ? 'false' : 'true'; ?>,
                        tension: 0.35,
                        borderRadius: <?php echo $mode === 'yearly' ? '6' : '0'; ?>,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#d4af37',
                        pointBorderColor: '#0b0d12',
                        pointBorderWidth: 2,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Orders Count',
                        data: <?php echo json_encode($chart_orders); ?>,
                        borderColor: '#60a5fa',
                        borderWidth: 2,
                        backgroundColor: 'rgba(96, 165, 250, 0.2)',
                        fill: false,
                        type: 'line',
                        borderDash: [4, 4],
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#60a5fa',
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.06)' },
                        ticks: {
                            color: '#8e96a8',
                            font: { family: 'Inter', size: 11 },
                            callback: function(val) {
                                return '<?php echo htmlspecialchars($cur); ?> ' + Number(val).toLocaleString();
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        beginAtZero: true,
                        grid: { drawOnChartArea: false },
                        ticks: {
                            color: '#60a5fa',
                            stepSize: 1,
                            font: { family: 'Inter', size: 11 }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: '#8e96a8',
                            font: { family: 'Inter', size: 10 },
                            maxRotation: 45,
                            autoSkip: true,
                            maxTicksLimit: 14
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        labels: {
                            color: '#e2e8f0',
                            font: { family: 'Inter', size: 12, weight: 600 },
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: '#181c24',
                        borderColor: 'rgba(212,175,55,0.3)',
                        borderWidth: 1,
                        titleColor: '#fff',
                        padding: 12,
                        callbacks: {
                            label: function(ctx) {
                                if (ctx.datasetIndex === 0) {
                                    return ' Revenue: <?php echo htmlspecialchars($cur); ?> ' + Number(ctx.raw).toLocaleString();
                                }
                                return ' Orders: ' + Number(ctx.raw) + ' orders';
                            }
                        }
                    }
                }
            }
        });
    }
});

// Quick client-side filter for the orders table
function filterOrderRows() {
    const q = document.getElementById('orderSearchInput').value.toLowerCase();
    const rows = document.querySelectorAll('.order-report-row');
    rows.forEach(r => {
        const text = r.textContent.toLowerCase();
        r.style.display = text.includes(q) ? '' : 'none';
    });
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
