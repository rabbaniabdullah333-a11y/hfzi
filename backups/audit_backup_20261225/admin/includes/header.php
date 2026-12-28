<?php
/**
 * Shared Admin Dashboard Header Layout
 */
require_once __DIR__ . '/../../config/config.php';

// Force authentication to prevent unauthorized workspace access
if (!is_logged_in() || !is_admin()) {
    header("Location: " . BASE_URL . "admin/login.php");
    exit;
}

// Fetch site configuration
$stmt = $pdo->prepare("SELECT site_name, currency FROM settings WHERE id = 1 LIMIT 1");
$stmt->execute();
$admin_settings = $stmt->fetch(PDO::FETCH_ASSOC);
$site_name = is_array($admin_settings) && isset($admin_settings['site_name']) ? $admin_settings['site_name'] : 'Rabbani Zone';
$currency = is_array($admin_settings) && isset($admin_settings['currency']) ? $admin_settings['currency'] : '$';

$current_file = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rabbani Zone Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Admin stylesheet with auto cache-busting -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css?v=<?php echo filemtime(__DIR__ . '/../../assets/css/admin.css'); ?>">
    <!-- ChartJS for reporting -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="admin-wrapper">
    <!-- Left Navigation Sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <a href="<?php echo BASE_URL; ?>admin/index.php" style="display:flex;align-items:center;gap:12px;text-decoration:none;">
                <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#d4af37,#b8962f);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#1a1d23;font-family:var(--font-display);flex-shrink:0;">RZ</div>
                <div>
                    <div class="brand-text">Rabbani Zone</div>
                    <div class="brand-sub">Admin Panel</div>
                </div>
            </a>
        </div>
        
        <ul class="sidebar-menu">
            <li class="<?php echo $current_file === 'index.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/index.php"><i class="fa-solid fa-table-cells-large"></i> <span>Dashboard</span></a>
            </li>
            <li class="<?php echo $current_file === 'sales-analytics.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/sales-analytics.php"><i class="fa-solid fa-chart-line"></i> <span>Sales Analytics</span></a>
            </li>
            <?php 
            $is_mkt = in_array($current_file, ['marketing-analytics.php', 'campaigns.php']);
            $current_tab = $_GET['tab'] ?? 'sources';
            ?>
            <li class="has-submenu <?php echo $is_mkt ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/marketing-analytics.php" style="display:flex; align-items:center; justify-content:space-between;">
                    <div style="display:flex; align-items:center; gap:13px;">
                        <i class="fa-solid fa-bullhorn"></i> <span>Marketing & Order Analytics</span>
                    </div>
                    <i class="fa-solid fa-chevron-down submenu-caret" style="font-size:0.65rem; transition:transform 0.25s; <?php echo $is_mkt ? 'transform:rotate(180deg);' : ''; ?>"></i>
                </a>
                <?php if ($is_mkt): ?>
                <ul class="sidebar-sub-menu" style="list-style:none; padding:4px 0 6px 34px; margin:0;">
                    <li style="margin:2px 0;">
                        <a href="<?php echo BASE_URL; ?>admin/marketing-analytics.php?tab=sources" style="font-size:0.74rem; padding:6px 12px; border-radius:8px; color:<?php echo $current_tab==='sources'?'#ffb800':'#94a3b8'; ?>; background:<?php echo $current_tab==='sources'?'rgba(255,184,0,0.14)':'transparent'; ?>; font-weight:<?php echo $current_tab==='sources'?'700':'500'; ?>; display:flex; align-items:center; gap:8px;">
                            <i class="fa-solid fa-chart-pie" style="font-size:0.72rem; width:14px;"></i> <span>1. Order Sources</span>
                        </a>
                    </li>
                    <li style="margin:2px 0;">
                        <a href="<?php echo BASE_URL; ?>admin/marketing-analytics.php?tab=social" style="font-size:0.74rem; padding:6px 12px; border-radius:8px; color:<?php echo $current_tab==='social'?'#ffb800':'#94a3b8'; ?>; background:<?php echo $current_tab==='social'?'rgba(255,184,0,0.14)':'transparent'; ?>; font-weight:<?php echo $current_tab==='social'?'700':'500'; ?>; display:flex; align-items:center; gap:8px;">
                            <i class="fa-brands fa-instagram" style="font-size:0.72rem; width:14px;"></i> <span>2. Social Media</span>
                        </a>
                    </li>
                    <li style="margin:2px 0;">
                        <a href="<?php echo BASE_URL; ?>admin/marketing-analytics.php?tab=ads" style="font-size:0.74rem; padding:6px 12px; border-radius:8px; color:<?php echo $current_tab==='ads'?'#ffb800':'#94a3b8'; ?>; background:<?php echo $current_tab==='ads'?'rgba(255,184,0,0.14)':'transparent'; ?>; font-weight:<?php echo $current_tab==='ads'?'700':'500'; ?>; display:flex; align-items:center; gap:8px;">
                            <i class="fa-solid fa-rectangle-ad" style="font-size:0.72rem; width:14px;"></i> <span>3. Advertising</span>
                        </a>
                    </li>
                    <li style="margin:2px 0;">
                        <a href="<?php echo BASE_URL; ?>admin/marketing-analytics.php?tab=campaigns" style="font-size:0.74rem; padding:6px 12px; border-radius:8px; color:<?php echo $current_tab==='campaigns'?'#ffb800':'#94a3b8'; ?>; background:<?php echo $current_tab==='campaigns'?'rgba(255,184,0,0.14)':'transparent'; ?>; font-weight:<?php echo $current_tab==='campaigns'?'700':'500'; ?>; display:flex; align-items:center; gap:8px;">
                            <i class="fa-solid fa-flag-checkered" style="font-size:0.72rem; width:14px;"></i> <span>4. Campaign Performance</span>
                        </a>
                    </li>
                    <li style="margin:2px 0;">
                        <a href="<?php echo BASE_URL; ?>admin/marketing-analytics.php?tab=traffic" style="font-size:0.74rem; padding:6px 12px; border-radius:8px; color:<?php echo $current_tab==='traffic'?'#ffb800':'#94a3b8'; ?>; background:<?php echo $current_tab==='traffic'?'rgba(255,184,0,0.14)':'transparent'; ?>; font-weight:<?php echo $current_tab==='traffic'?'700':'500'; ?>; display:flex; align-items:center; gap:8px;">
                            <i class="fa-solid fa-network-wired" style="font-size:0.72rem; width:14px;"></i> <span>5. Traffic Analytics</span>
                        </a>
                    </li>
                    <li style="margin:2px 0;">
                        <a href="<?php echo BASE_URL; ?>admin/marketing-analytics.php?tab=conversion" style="font-size:0.74rem; padding:6px 12px; border-radius:8px; color:<?php echo $current_tab==='conversion'?'#ffb800':'#94a3b8'; ?>; background:<?php echo $current_tab==='conversion'?'rgba(255,184,0,0.14)':'transparent'; ?>; font-weight:<?php echo $current_tab==='conversion'?'700':'500'; ?>; display:flex; align-items:center; gap:8px;">
                            <i class="fa-solid fa-arrow-trend-up" style="font-size:0.72rem; width:14px;"></i> <span>6. Conversion Analytics</span>
                        </a>
                    </li>
                    <li style="margin:2px 0;">
                        <a href="<?php echo BASE_URL; ?>admin/marketing-analytics.php?tab=reports" style="font-size:0.74rem; padding:6px 12px; border-radius:8px; color:<?php echo $current_tab==='reports'?'#ffb800':'#94a3b8'; ?>; background:<?php echo $current_tab==='reports'?'rgba(255,184,0,0.14)':'transparent'; ?>; font-weight:<?php echo $current_tab==='reports'?'700':'500'; ?>; display:flex; align-items:center; gap:8px;">
                            <i class="fa-solid fa-table-list" style="font-size:0.72rem; width:14px;"></i> <span>7. Source Reports</span>
                        </a>
                    </li>
                </ul>
                <?php endif; ?>
            </li>
            <li class="<?php echo $current_file === 'products.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/products.php"><i class="fa-solid fa-box-archive"></i> <span>Products</span></a>
            </li>
            <li class="<?php echo $current_file === 'categories.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/categories.php"><i class="fa-solid fa-boxes-stacked"></i> <span>Categories</span></a>
            </li>
            <li class="<?php echo $current_file === 'coupons.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/coupons.php"><i class="fa-solid fa-ticket"></i> <span>Coupons & Offers</span></a>
            </li>
            <li class="<?php echo $current_file === 'orders.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/orders.php"><i class="fa-solid fa-receipt"></i> <span>Orders</span></a>
            </li>
            <li class="<?php echo $current_file === 'payments.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/payments.php"><i class="fa-solid fa-credit-card"></i> <span>Payments</span></a>
            </li>
            <li class="<?php echo $current_file === 'customers.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/customers.php"><i class="fa-solid fa-users"></i> <span>Customers</span></a>
            </li>
            <li class="<?php echo $current_file === 'users.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/users.php"><i class="fa-solid fa-user-shield"></i> <span>Users</span></a>
            </li>
            <li class="<?php echo $current_file === 'theme.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/theme.php"><i class="fa-solid fa-gear"></i> <span>Design & Theme</span></a>
            </li>
            <li class="<?php echo $current_file === 'qa-inspector.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/qa-inspector.php"><i class="fa-solid fa-microscope" style="color:#ffb800;"></i> <span>QA & Inspector</span></a>
            </li>
            <li class="<?php echo $current_file === 'settings.php' ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/settings.php"><i class="fa-solid fa-sliders"></i> <span>Settings</span></a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <a href="<?php echo BASE_URL; ?>index.php" target="_blank"><i class="fa-solid fa-eye"></i> <span>View Store</span></a>
            <span style="flex:1;"></span>
            <a href="<?php echo BASE_URL; ?>logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
        </div>
    </aside>

    <!-- Mobile Drawer Backdrop Overlay -->
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebarMenu(false)"></div>

    <!-- Main Workspace Content Deck -->
    <main class="admin-content">
        <!-- Exact Top Header Bar matching reference -->
        <div class="top-cyber-navbar">
            <div class="tcn-left">
                <button class="tcn-toggle-btn" onclick="toggleSidebarMenu()" title="Toggle Menu" aria-label="Toggle Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="tcn-search-pill">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" placeholder="Search anything..." aria-label="Search">
                </div>
            </div>
            <div class="tcn-right">
                <div class="tcn-bell" title="3 New Notifications">
                    <i class="fa-regular fa-bell"></i>
                    <span class="tcn-bell-badge">3</span>
                </div>
                <div class="tcn-profile">
                    <div class="tcn-avatar">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div class="tcn-user-text">
                        <span class="tcn-welcome">Welcome,</span>
                        <strong class="tcn-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Rabbani'); ?></strong>
                    </div>
                    <i class="fa-solid fa-chevron-down tcn-arrow"></i>
                </div>
            </div>
        </div>

        <script>
        function toggleSidebarMenu(forceState) {
            if (window.innerWidth > 992) {
                // Desktop sidebar is firmly pinned. No overlay or drawer.
                return;
            }
            const sb = document.querySelector('.admin-sidebar');
            const bd = document.getElementById('sidebarBackdrop');
            if (!sb) return;
            const shouldOpen = (forceState !== undefined) ? forceState : !sb.classList.contains('open');
            if (shouldOpen) {
                sb.classList.add('open');
                if (bd) bd.classList.add('active');
                document.body.style.overflow = 'hidden';
            } else {
                sb.classList.remove('open');
                if (bd) bd.classList.remove('active');
                document.body.style.overflow = '';
            }
        }
        window.addEventListener('resize', function() {
            if (window.innerWidth > 992) {
                const sb = document.querySelector('.admin-sidebar');
                const bd = document.getElementById('sidebarBackdrop');
                if (sb) sb.classList.remove('open');
                if (bd) bd.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
        </script>
