<?php
/**
 * Dynamic XML Sitemap Generator
 * Includes public storefront pages, active categories, and active products.
 */
header('Content-Type: application/xml; charset=utf-8');
require_once __DIR__ . '/config/config.php';

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$pages = [
    ['loc' => 'index.php', 'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => 'shop.php', 'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => 'about.php', 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => 'contact.php', 'priority' => '0.7', 'changefreq' => 'weekly'],
    ['loc' => 'faq.php', 'priority' => '0.5', 'changefreq' => 'monthly'],
];

foreach ($pages as $p) {
    $loc = htmlspecialchars(BASE_URL . $p['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
    echo "  <url><loc>{$loc}</loc><changefreq>{$p['changefreq']}</changefreq><priority>{$p['priority']}</priority></url>\n";
}

// Active Categories
try {
    $cats = $pdo->query("SELECT slug FROM categories WHERE status='active'");
    while ($c = $cats->fetch()) {
        $loc = htmlspecialchars(BASE_URL . 'shop.php?category=' . rawurlencode($c['slug']), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo "  <url><loc>{$loc}</loc><changefreq>daily</changefreq><priority>0.8</priority></url>\n";
    }
} catch (\Exception $e) {
    error_log('Sitemap categories error: ' . $e->getMessage());
}

// Active Products
try {
    $prods = $pdo->query("SELECT slug FROM products WHERE status='active'");
    while ($p = $prods->fetch()) {
        $loc = htmlspecialchars(BASE_URL . 'product.php?slug=' . rawurlencode($p['slug']), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo "  <url><loc>{$loc}</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>\n";
    }
} catch (\Exception $e) {
    error_log('Sitemap products error: ' . $e->getMessage());
}

echo "</urlset>\n";
