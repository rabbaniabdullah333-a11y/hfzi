<?php
/**
 * Global Configuration and Security Core
 */

// Establish session settings with security hardening
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

// Define site URL (supports APP_URL env var for production/CLI/custom ports)
$envAppUrl = getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '');
if (!empty($envAppUrl)) {
    $appBaseUrl = rtrim($envAppUrl, '/') . '/';
} else {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Compute base path relative to config.php location (always at <webroot>/config/)
    $configDir = str_replace('\\', '/', __DIR__);
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']) : '';

    if (!empty($docRoot)) {
        $relativePath = str_ireplace($docRoot, '', $configDir);
        $basePath = str_replace('\\', '/', dirname($relativePath));
    } else {
        // Fallback for CLI without DOCUMENT_ROOT (do not assume port 3000)
        $basePath = '';
        $host = '127.0.0.1';
    }

    if ($basePath === '/' || $basePath === '\\' || $basePath === '.') {
        $basePath = '';
    }
    $basePath = '/' . trim(str_replace('\\', '/', $basePath), '/');
    if ($basePath === '/') {
        $basePath = '';
    }
    $appBaseUrl = $protocol . '://' . $host . $basePath . '/';
}

if (!defined('BASE_URL')) {
    define('BASE_URL', $appBaseUrl);
}
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm', 'video/ogg']);
define('MAX_UPLOAD_SIZE', 40 * 1024 * 1024); // Matches php.ini 40M upload_max_filesize/post_max_size

// Load database connection
require_once __DIR__ . '/db.php';

// Global Site Settings Cache
$site_settings = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        $site_settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (\Exception $e) {
        $site_settings = [];
    }
}

// Global convenience parameters
$site_name    = $site_settings['site_name']    ?? 'Rabbani Zone';
$site_email   = $site_settings['site_email']   ?? 'rabbaniabdullah333@gmail.com';
$site_phone   = $site_settings['site_phone']   ?? '+92 347 7128889';
$site_address = $site_settings['site_address'] ?? 'Islamabad, Pakistan';
$currency     = $site_settings['currency']     ?? 'Rs';

/**
 * Safe single-pass HTML escaping (decodes previously double-encoded entities first)
 */
if (!function_exists('e_plain')) {
    function e_plain(?string $value): string {
        $prev = null;
        $curr = (string)$value;
        $loops = 0;
        while ($curr !== $prev && $loops < 6) {
            $prev = $curr;
            $curr = html_entity_decode($curr, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $loops++;
        }
        return htmlspecialchars(trim($curr), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * XSS Protection - Input Sanitization (legacy helper; prefer raw trim + prepared statements + output escaping)
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * CSRF Token Generator
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Token Validator
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Render Star Rating HTML
 */
if (!function_exists('renderStars')) {
    function renderStars(float $rating): string {
        $html = '<div class="stars">';
        for ($i = 1; $i <= 5; $i++) {
            if ($rating >= $i)           $html .= '<i class="fa-solid fa-star"></i>';
            elseif ($rating >= $i - 0.5) $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
            else                          $html .= '<i class="fa-regular fa-star" style="color:rgba(212,175,55,0.25);"></i>';
        }
        return $html . '</div>';
    }
}

/**
 * Convenience wrapper to output a hidden CSRF field
 */
function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Alias for verify_csrf_token
 */
function verify_csrf($token) {
    return verify_csrf_token($token);
}

/**
 * Session verification helpers
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
}

/**
 * Coupon & Offer Retrieval Helpers
 */
function get_featured_coupon(?int $product_id = null): ?array {
    global $pdo;
    try {
        if ($product_id !== null && $product_id > 0) {
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE status = 'active' AND product_id = ? AND is_featured = 1 AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY discount_value DESC LIMIT 1");
            $stmt->execute([$product_id]);
            $c = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($c) return $c;
        }
        // Fallback to store-wide featured coupon (product_id is null)
        $stmt = $pdo->query("SELECT * FROM coupons WHERE status = 'active' AND (product_id IS NULL OR product_id = 0) AND is_featured = 1 AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY discount_value DESC LIMIT 1");
        $c = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($c) return $c;

        // General fallback
        $stmt = $pdo->query("SELECT * FROM coupons WHERE status = 'active' AND is_featured = 1 AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY discount_value DESC LIMIT 1");
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (\Exception $e) {
        return null;
    }
}

function get_all_active_coupons(?int $product_id = null, int $limit = 6): array {
    global $pdo;
    try {
        if ($product_id !== null && $product_id > 0) {
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE status = 'active' AND (product_id = ? OR product_id IS NULL OR product_id = 0) AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY (product_id = ?) DESC, is_featured DESC, discount_value DESC LIMIT ?");
            $stmt->bindValue(1, $product_id, PDO::PARAM_INT);
            $stmt->bindValue(2, $product_id, PDO::PARAM_INT);
            $stmt->bindValue(3, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $stmt = $pdo->prepare("SELECT * FROM coupons WHERE status = 'active' AND (expiry_date IS NULL OR expiry_date >= CURDATE()) ORDER BY is_featured DESC, discount_value DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (\Exception $e) {
        return [];
    }
}

/**
 * Visitor & Analytics Tracker
 */
function track_page_view($pdo, $page_name) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $referrer = $_SERVER['HTTP_REFERER'] ?? 'Direct';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $session_id = session_id();

        $stmt = $pdo->prepare("INSERT INTO analytics_traffic (ip_address, page_viewed, referrer, user_agent, session_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$ip, $page_name, $referrer, $user_agent, $session_id]);
    } catch (\Exception $e) {
        // Fail silently in order to prevent analytics bugs from breaking site load
        error_log("Traffic log error: " . $e->getMessage());
    }
}

/**
 * Checkout Funnel Stage Tracker
 */
function track_checkout_stage($pdo, $stage, $name = null, $email = null, $phone = null, $order_id = null) {
    try {
        $session_id = session_id();
        $user_id = $_SESSION['user_id'] ?? null;

        // Check if there's already a log for this session and stage
        $stmt = $pdo->prepare("SELECT id FROM analytics_checkout WHERE session_id = ? AND stage = ?");
        $stmt->execute([$session_id, $stage]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update customer details if provided
            if ($name || $email || $phone || $order_id) {
                $stmt = $pdo->prepare("UPDATE analytics_checkout SET user_id = ?, customer_name = ?, email = ?, phone = ?, order_id = ? WHERE id = ?");
                $stmt->execute([$user_id, $name, $email, $phone, $order_id, $existing['id']]);
            }
        } else {
            // Write new log
            $stmt = $pdo->prepare("INSERT INTO analytics_checkout (session_id, user_id, customer_name, email, phone, stage, order_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$session_id, $user_id, $name, $email, $phone, $stage, $order_id]);
        }
    } catch (\Exception $e) {
        error_log("Checkout logging error: " . $e->getMessage());
    }
}

// ── Include Order Source Tracking & Marketing Analytics Engine ──────────────
require_once __DIR__ . '/../includes/marketing_tracker.php';
if (isset($pdo) && $pdo instanceof PDO && php_sapi_name() !== 'cli') {
    init_marketing_tracker($pdo);
}
/**
 * ─────────────────────────────────────────────────────────────
 * THEME & DESIGN CUSTOMIZATION ENGINE
 * Allows frontend typography, colors, backgrounds, and styling
 * to be managed entirely from the Admin Panel.
 * ─────────────────────────────────────────────────────────────
 */

function get_theme_presets(): array {
    return [
        'aura-gold' => [
            'name'            => 'AURA Luxury Gold (Signature)',
            'description'     => 'Signature dark obsidian luxury with radiant gold accents',
            'primary_color'   => '#d4af37',
            'primary_hover'   => '#f3d060',
            'primary_deep'    => '#b8960c',
            'dark_bg'         => '#07070a',
            'dark_bg2'        => '#0c0c12',
            'card_bg'         => '#0f0f16',
            'card_bg2'        => '#141420',
            'input_bg'        => '#1a1a26',
            'border_color'    => 'rgba(212,175,55,0.15)',
            'border_subtle'   => 'rgba(255,255,255,0.06)',
            'text_primary'    => '#f0ede8',
            'text_secondary'  => '#9a9690',
            'text_muted'      => '#5a5760',
            'font_heading'    => 'Cormorant Garamond',
            'font_body'       => 'DM Sans',
            'font_accent'     => 'Cinzel',
            'heading_weight'  => '600',
            'base_font_size'  => '16px',
            'heading_spacing' => '0.02em',
            'card_radius'     => '16px',
            'btn_radius'      => '4px',
            'container_max'   => '1280px',
        ],
        'royal-emerald' => [
            'name'            => 'Royal Emerald & Imperial Gold',
            'description'     => 'Opulent velvet forest green with imperial gold trimmings',
            'primary_color'   => '#10b981',
            'primary_hover'   => '#34d399',
            'primary_deep'    => '#059669',
            'dark_bg'         => '#040d0a',
            'dark_bg2'        => '#081711',
            'card_bg'         => '#0a1d17',
            'card_bg2'        => '#0f2920',
            'input_bg'        => '#13352a',
            'border_color'    => 'rgba(16,185,129,0.22)',
            'border_subtle'   => 'rgba(255,255,255,0.07)',
            'text_primary'    => '#f2fcf7',
            'text_secondary'  => '#94b8a7',
            'text_muted'      => '#567566',
            'font_heading'    => 'Playfair Display',
            'font_body'       => 'Plus Jakarta Sans',
            'font_accent'     => 'Marcellus',
            'heading_weight'  => '600',
            'base_font_size'  => '16px',
            'heading_spacing' => '0.02em',
            'card_radius'     => '14px',
            'btn_radius'      => '6px',
            'container_max'   => '1280px',
        ],
        'sapphire-ice' => [
            'name'            => 'Midnight Sapphire & Ice Platinum',
            'description'     => 'Deep ocean midnight navy with brilliant electric sapphire and silver',
            'primary_color'   => '#3b82f6',
            'primary_hover'   => '#60a5fa',
            'primary_deep'    => '#1d4ed8',
            'dark_bg'         => '#050914',
            'dark_bg2'        => '#0a1024',
            'card_bg'         => '#0e1733',
            'card_bg2'        => '#132047',
            'input_bg'        => '#182759',
            'border_color'    => 'rgba(59,130,246,0.22)',
            'border_subtle'   => 'rgba(255,255,255,0.07)',
            'text_primary'    => '#f0f5ff',
            'text_secondary'  => '#9bb0d9',
            'text_muted'      => '#5a6e96',
            'font_heading'    => 'Cinzel',
            'font_body'       => 'Inter',
            'font_accent'     => 'Montserrat',
            'heading_weight'  => '600',
            'base_font_size'  => '16px',
            'heading_spacing' => '0.04em',
            'card_radius'     => '12px',
            'btn_radius'      => '4px',
            'container_max'   => '1280px',
        ],
        'ruby-noir' => [
            'name'            => 'Ruby Noir & Rose Gold',
            'description'     => 'Romantic dark wine & noir aesthetic with sparkling ruby highlights',
            'primary_color'   => '#e11d48',
            'primary_hover'   => '#fb7185',
            'primary_deep'    => '#be123c',
            'dark_bg'         => '#0d0407',
            'dark_bg2'        => '#17070d',
            'card_bg'         => '#200a12',
            'card_bg2'        => '#2b0e19',
            'input_bg'        => '#361220',
            'border_color'    => 'rgba(225,29,72,0.24)',
            'border_subtle'   => 'rgba(255,255,255,0.07)',
            'text_primary'    => '#fff1f4',
            'text_secondary'  => '#c79ba8',
            'text_muted'      => '#7a5460',
            'font_heading'    => 'Prata',
            'font_body'       => 'Outfit',
            'font_accent'     => 'Cinzel',
            'heading_weight'  => '400',
            'base_font_size'  => '16px',
            'heading_spacing' => '0.02em',
            'card_radius'     => '16px',
            'btn_radius'      => '8px',
            'container_max'   => '1280px',
        ],
        'pearl-minimalist' => [
            'name'            => 'Editorial Pearl & Champagne (Light Mode)',
            'description'     => 'Pristine luxury light aesthetic with champagne accents and crisp typography',
            'primary_color'   => '#b8962f',
            'primary_hover'   => '#997a1d',
            'primary_deep'    => '#7a6012',
            'dark_bg'         => '#f8f8fa',
            'dark_bg2'        => '#f0f0f4',
            'card_bg'         => '#ffffff',
            'card_bg2'        => '#f4f4f8',
            'input_bg'        => '#ffffff',
            'border_color'    => 'rgba(184,150,47,0.25)',
            'border_subtle'   => 'rgba(0,0,0,0.08)',
            'text_primary'    => '#141418',
            'text_secondary'  => '#525260',
            'text_muted'      => '#8c8c9e',
            'font_heading'    => 'Playfair Display',
            'font_body'       => 'DM Sans',
            'font_accent'     => 'Cormorant Garamond',
            'heading_weight'  => '600',
            'base_font_size'  => '16px',
            'heading_spacing' => '0.01em',
            'card_radius'     => '14px',
            'btn_radius'      => '4px',
            'container_max'   => '1280px',
        ],
        'cyber-monochrome' => [
            'name'            => 'Monochrome Obsidian & Titanium',
            'description'     => 'High-tech ultra-modern titanium silver on pitch dark obsidian',
            'primary_color'   => '#e2e8f0',
            'primary_hover'   => '#ffffff',
            'primary_deep'    => '#cbd5e1',
            'dark_bg'         => '#09090b',
            'dark_bg2'        => '#121216',
            'card_bg'         => '#18181d',
            'card_bg2'        => '#202027',
            'input_bg'        => '#272730',
            'border_color'    => 'rgba(226,232,240,0.18)',
            'border_subtle'   => 'rgba(255,255,255,0.06)',
            'text_primary'    => '#fafafa',
            'text_secondary'  => '#a1a1aa',
            'text_muted'      => '#71717a',
            'font_heading'    => 'Syne',
            'font_body'       => 'Inter',
            'font_accent'     => 'Cinzel',
            'heading_weight'  => '700',
            'base_font_size'  => '16px',
            'heading_spacing' => '0.03em',
            'card_radius'     => '8px',
            'btn_radius'      => '0px',
            'container_max'   => '1360px',
        ],
        'amethyst-velvet' => [
            'name'            => 'Amethyst Velvet & Radiant Violet',
            'description'     => 'Mystical royal violet luminescence on deep obsidian velvet',
            'primary_color'   => '#a855f7',
            'primary_hover'   => '#c084fc',
            'primary_deep'    => '#7c3aed',
            'dark_bg'         => '#090511',
            'dark_bg2'        => '#120a21',
            'card_bg'         => '#190e2e',
            'card_bg2'        => '#22133d',
            'input_bg'        => '#2c184f',
            'border_color'    => 'rgba(168,85,247,0.25)',
            'border_subtle'   => 'rgba(255,255,255,0.07)',
            'text_primary'    => '#f8f4ff',
            'text_secondary'  => '#bfa8e6',
            'text_muted'      => '#735f96',
            'font_heading'    => 'Bodoni Moda',
            'font_body'       => 'DM Sans',
            'font_accent'     => 'Cinzel',
            'heading_weight'  => '600',
            'base_font_size'  => '16px',
            'heading_spacing' => '0.02em',
            'card_radius'     => '18px',
            'btn_radius'      => '999px',
            'container_max'   => '1280px',
        ],
    ];
}

function get_default_theme_settings(): array {
    $presets = get_theme_presets();
    $default = $presets['aura-gold'];
    $default['preset'] = 'aura-gold';
    $default['custom_css'] = '';
    return $default;
}

function get_theme_settings(): array {
    global $site_settings;
    $defaults = get_default_theme_settings();
    if (!empty($site_settings['theme_settings'])) {
        $saved = json_decode($site_settings['theme_settings'], true);
        if (is_array($saved)) {
            return array_merge($defaults, $saved);
        }
    }
    return $defaults;
}

function hex_to_rgba(string $hex, float $alpha = 1.0): string {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    if (strlen($hex) !== 6) {
        return "rgba(212, 175, 55, $alpha)";
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return "rgba($r, $g, $b, $alpha)";
}

function render_theme_styles(): string {
    $theme = get_theme_settings();

    // Map Google Fonts
    $fontMap = [
        'Cormorant Garamond' => 'family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400',
        'Playfair Display'   => 'family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400',
        'Cinzel'             => 'family=Cinzel:wght@400;500;600;700;800;900',
        'DM Sans'            => 'family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400',
        'Inter'              => 'family=Inter:wght@300;400;500;600;700;800',
        'Plus Jakarta Sans'  => 'family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800',
        'Poppins'            => 'family=Poppins:wght@300;400;500;600;700;800',
        'Montserrat'        => 'family=Montserrat:wght@300;400;500;600;700;800',
        'Outfit'             => 'family=Outfit:wght@300;400;500;600;700',
        'Prata'              => 'family=Prata',
        'Bodoni Moda'        => 'family=Bodoni+Moda:ital,opsz,wght@0,6..96,400;0,6..96,600;0,6..96,700;1,6..96,400',
        'Marcellus'          => 'family=Marcellus',
        'Syne'               => 'family=Syne:wght@500;600;700;800',
        'Lora'               => 'family=Lora:ital,wght@0,400;0,500;0,600;0,700;1,400',
        'Roboto'             => 'family=Roboto:wght@300;400;500;700',
        'Lato'               => 'family=Lato:wght@300;400;700',
        'Raleway'            => 'family=Raleway:wght@300;400;500;600;700',
    ];

    $fonts = array_unique([$theme['font_heading'] ?? 'Cormorant Garamond', $theme['font_body'] ?? 'DM Sans', $theme['font_accent'] ?? 'Cinzel']);
    $fontQueries = [];
    foreach ($fonts as $f) {
        if (isset($fontMap[$f])) {
            $fontQueries[] = $fontMap[$f];
        } else {
            $fontQueries[] = 'family=' . urlencode($f) . ':wght@400;600;700';
        }
    }
    $googleFontsUrl = 'https://fonts.googleapis.com/css2?' . implode('&', $fontQueries) . '&display=swap';

    $primary = $theme['primary_color'];
    $primaryHover = $theme['primary_hover'];
    $primaryDeep = $theme['primary_deep'];
    $primaryLight = hex_to_rgba($primary, 0.12);
    $primaryGlow  = hex_to_rgba($primary, 0.35);

    $darkBg = $theme['dark_bg'];
    $darkBg2 = $theme['dark_bg2'];
    $cardBg = $theme['card_bg'];
    $cardBg2 = $theme['card_bg2'];
    $inputBg = $theme['input_bg'];
    $borderColor = $theme['border_color'];
    $borderSubtle = $theme['border_subtle'];
    $textPrimary = $theme['text_primary'];
    $textSecondary = $theme['text_secondary'];
    $textMuted = $theme['text_muted'];

    $headingFont = htmlspecialchars($theme['font_heading'], ENT_QUOTES, 'UTF-8');
    $bodyFont = htmlspecialchars($theme['font_body'], ENT_QUOTES, 'UTF-8');
    $accentFont = htmlspecialchars($theme['font_accent'], ENT_QUOTES, 'UTF-8');

    $headingWeight = $theme['heading_weight'] ?? '600';
    $baseFontSize = $theme['base_font_size'] ?? '16px';
    $headingSpacing = $theme['heading_spacing'] ?? '0.02em';

    $cardRadius = $theme['card_radius'] ?? '16px';
    $btnRadius = $theme['btn_radius'] ?? '4px';
    $containerMax = $theme['container_max'] ?? '1280px';
    $customCss = $theme['custom_css'] ?? '';

    $headerBg = hex_to_rgba($darkBg, 0.94);
    $headerScrolled = hex_to_rgba($darkBg2, 0.98);

    $out = "<!-- Dynamic Google Fonts -->\n";
    $out .= '<link rel="stylesheet" href="' . htmlspecialchars($googleFontsUrl) . '">' . "\n";
    $out .= '<style id="aura-dynamic-theme">' . "\n";
    $out .= ':root {' . "\n";
    $out .= "  --gold: {$primary};" . "\n";
    $out .= "  --gold-hover: {$primaryHover};" . "\n";
    $out .= "  --gold-deep: {$primaryDeep};" . "\n";
    $out .= "  --gold-light: {$primaryLight};" . "\n";
    $out .= "  --gold-glow: {$primaryGlow};" . "\n";
    $out .= "  --dark-bg: {$darkBg};" . "\n";
    $out .= "  --dark-bg2: {$darkBg2};" . "\n";
    $out .= "  --card-bg: {$cardBg};" . "\n";
    $out .= "  --card-bg2: {$cardBg2};" . "\n";
    $out .= "  --input-bg: {$inputBg};" . "\n";
    $out .= "  --border-color: {$borderColor};" . "\n";
    $out .= "  --border-subtle: {$borderSubtle};" . "\n";
    $out .= "  --text-primary: {$textPrimary};" . "\n";
    $out .= "  --text-secondary: {$textSecondary};" . "\n";
    $out .= "  --text-muted: {$textMuted};" . "\n";
    $out .= "  --grad-gold: linear-gradient(135deg, {$primary} 0%, {$primaryHover} 50%, {$primaryDeep} 100%);" . "\n";
    $out .= "  --grad-gold-h: linear-gradient(135deg, {$primaryHover} 0%, {$primary} 100%);" . "\n";
    $out .= "  --grad-dark: linear-gradient(180deg, {$darkBg2} 0%, {$darkBg} 100%);" . "\n";
    $out .= "  --font-heading: '{$headingFont}', 'Georgia', serif;" . "\n";
    $out .= "  --font-body: '{$bodyFont}', 'Helvetica Neue', sans-serif;" . "\n";
    $out .= "  --font-accent: '{$accentFont}', serif;" . "\n";
    $out .= "  --card-radius: {$cardRadius};" . "\n";
    $out .= "  --btn-radius: {$btnRadius};" . "\n";
    $out .= "  --container-max: {$containerMax};" . "\n";
    $out .= "  --shadow-btn: 0 4px 20px {$primaryGlow};" . "\n";
    $out .= "  --shadow-gold: 0 0 40px {$primaryGlow}, 0 4px 20px {$primaryLight};" . "\n";
    $out .= "}" . "\n";
    $out .= "html { font-size: {$baseFontSize}; }" . "\n";
    $out .= "body { background-color: var(--dark-bg); color: var(--text-primary); font-family: var(--font-body); }" . "\n";
    $out .= "h1, h2, h3, h4, h5, h6 { font-family: var(--font-heading); font-weight: {$headingWeight}; letter-spacing: {$headingSpacing}; color: var(--text-primary); }" . "\n";
    $out .= "header { background: {$headerBg} !important; }" . "\n";
    $out .= "header.scrolled { background: {$headerScrolled} !important; }" . "\n";
    $out .= "footer { background: {$darkBg} !important; }" . "\n";
    $out .= ".page-hero-bg { background: linear-gradient(135deg, {$darkBg} 0%, {$darkBg2} 50%, {$darkBg} 100%) !important; }" . "\n";
    $out .= ".mobile-bottom-nav { background: {$headerBg} !important; border-top-color: {$borderSubtle} !important; }" . "\n";
    $out .= ".chatbot-card { background: {$cardBg} !important; border-color: {$borderColor} !important; }" . "\n";
    if (!empty($customCss)) {
        $safeCustomCss = preg_replace('#</style#i', '', $customCss);
        $out .= "\n/* Admin Custom CSS Injection */\n" . $safeCustomCss . "\n";
    }
    $out .= '</style>' . "\n";

    return $out;
}
?>
