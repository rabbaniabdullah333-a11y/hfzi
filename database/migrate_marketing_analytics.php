<?php
/**
 * Safe Database Migration for Order Source Tracking & Marketing Analytics Module
 */
require_once __DIR__ . '/../config/config.php';

try {
    echo "Starting Marketing Analytics Database Migration...\n";

    // 1. Table: marketing_campaigns
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS marketing_campaigns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            platform VARCHAR(50) NOT NULL DEFAULT 'facebook',
            campaign_type VARCHAR(50) NOT NULL DEFAULT 'paid_social',
            target_url VARCHAR(500) NOT NULL,
            utm_source VARCHAR(100) NOT NULL,
            utm_medium VARCHAR(100) DEFAULT NULL,
            utm_campaign VARCHAR(150) NOT NULL,
            utm_content VARCHAR(150) DEFAULT NULL,
            utm_term VARCHAR(150) DEFAULT NULL,
            full_tracking_url TEXT NOT NULL,
            budget DECIMAL(10,2) DEFAULT 0.00,
            start_date DATE DEFAULT NULL,
            end_date DATE DEFAULT NULL,
            status ENUM('active', 'paused', 'completed') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_platform (platform),
            INDEX idx_utm_source (utm_source),
            INDEX idx_utm_campaign (utm_campaign),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "✓ Table 'marketing_campaigns' ready.\n";

    // 2. Table: order_attributions
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_attributions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL UNIQUE,
            customer_id INT DEFAULT NULL,
            customer_name VARCHAR(255) DEFAULT NULL,
            order_amount DECIMAL(10,2) DEFAULT 0.00,
            order_status VARCHAR(50) DEFAULT 'pending',
            first_touch_source VARCHAR(50) DEFAULT 'Direct',
            first_touch_medium VARCHAR(50) DEFAULT NULL,
            first_touch_campaign VARCHAR(150) DEFAULT NULL,
            first_touch_at DATETIME DEFAULT NULL,
            last_touch_source VARCHAR(50) DEFAULT 'Direct',
            last_touch_medium VARCHAR(50) DEFAULT NULL,
            last_touch_campaign VARCHAR(150) DEFAULT NULL,
            last_touch_at DATETIME DEFAULT NULL,
            ad_platform VARCHAR(50) DEFAULT NULL,
            campaign_id INT DEFAULT NULL,
            utm_source VARCHAR(100) DEFAULT NULL,
            utm_medium VARCHAR(100) DEFAULT NULL,
            utm_campaign VARCHAR(150) DEFAULT NULL,
            utm_content VARCHAR(150) DEFAULT NULL,
            utm_term VARCHAR(150) DEFAULT NULL,
            landing_page VARCHAR(500) DEFAULT NULL,
            referrer_url VARCHAR(500) DEFAULT NULL,
            attribution_model VARCHAR(50) DEFAULT 'last_touch',
            is_manually_corrected TINYINT(1) DEFAULT 0,
            original_source VARCHAR(50) DEFAULT NULL,
            corrected_by_user_id INT DEFAULT NULL,
            corrected_by_name VARCHAR(100) DEFAULT NULL,
            corrected_at DATETIME DEFAULT NULL,
            correction_notes TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_first_source (first_touch_source),
            INDEX idx_last_source (last_touch_source),
            INDEX idx_ad_platform (ad_platform),
            INDEX idx_campaign_id (campaign_id),
            INDEX idx_created_at (created_at),
            CONSTRAINT fk_order_attribution_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            CONSTRAINT fk_order_attribution_campaign FOREIGN KEY (campaign_id) REFERENCES marketing_campaigns(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "✓ Table 'order_attributions' ready.\n";

    // 3. Table: marketing_attributions (Session/Visitor touches)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS marketing_attributions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(255) NOT NULL,
            ip_address VARCHAR(50) DEFAULT NULL,
            user_id INT DEFAULT NULL,
            source VARCHAR(50) NOT NULL DEFAULT 'Direct',
            medium VARCHAR(50) DEFAULT NULL,
            campaign VARCHAR(150) DEFAULT NULL,
            content VARCHAR(150) DEFAULT NULL,
            term VARCHAR(150) DEFAULT NULL,
            ad_platform VARCHAR(50) DEFAULT NULL,
            campaign_id INT DEFAULT NULL,
            landing_page VARCHAR(500) DEFAULT NULL,
            referrer_url VARCHAR(500) DEFAULT NULL,
            user_agent TEXT DEFAULT NULL,
            touch_type ENUM('first_touch', 'last_touch', 'visit') DEFAULT 'visit',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mkt_session (session_id),
            INDEX idx_mkt_source (source),
            INDEX idx_mkt_campaign (campaign),
            INDEX idx_mkt_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "✓ Table 'marketing_attributions' ready.\n";

    // 4. Table: marketing_tracking_events
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS marketing_tracking_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id VARCHAR(255) NOT NULL,
            event_type ENUM('page_view', 'product_view', 'cart_add', 'checkout_open', 'order_placed') DEFAULT 'page_view',
            source VARCHAR(50) DEFAULT 'Direct',
            campaign VARCHAR(150) DEFAULT NULL,
            order_id INT DEFAULT NULL,
            page_url VARCHAR(500) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_event_type (event_type),
            INDEX idx_event_source (source),
            INDEX idx_event_order (order_id),
            INDEX idx_event_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    echo "✓ Table 'marketing_tracking_events' ready.\n";

    // 5. Backfill existing orders with initial attribution if not already present
    $stmt = $pdo->query("SELECT o.id, o.customer_name, o.user_id, o.total_price, o.order_status, o.created_at FROM orders o LEFT JOIN order_attributions oa ON o.id = oa.order_id WHERE oa.id IS NULL");
    $unattributed_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($unattributed_orders)) {
        $insertAtt = $pdo->prepare("
            INSERT INTO order_attributions (
                order_id, customer_id, customer_name, order_amount, order_status,
                first_touch_source, last_touch_source, attribution_model, created_at
            ) VALUES (?, ?, ?, ?, ?, 'Direct', 'Direct', 'historical_default', ?)
        ");
        foreach ($unattributed_orders as $uo) {
            $insertAtt->execute([
                $uo['id'],
                $uo['user_id'],
                $uo['customer_name'],
                $uo['total_price'],
                $uo['order_status'],
                $uo['created_at']
            ]);
        }
        echo "✓ Backfilled " . count($unattributed_orders) . " existing historical orders into 'order_attributions'.\n";
    }

    // 6. Seed sample starter marketing campaigns if empty
    $campCount = $pdo->query("SELECT COUNT(*) FROM marketing_campaigns")->fetchColumn();
    if ($campCount == 0) {
        $seedCamp = $pdo->prepare("
            INSERT INTO marketing_campaigns (name, platform, campaign_type, target_url, utm_source, utm_medium, utm_campaign, utm_content, full_tracking_url, budget, start_date, end_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active')
        ");
        
        $base = defined('BASE_URL') ? BASE_URL : 'http://localhost:3000/';
        $samples = [
            ['Summer Mega Sale FB', 'facebook', 'paid_social', $base . 'shop.php', 'facebook', 'paid_social', 'summer_mega_sale', 'carousel_shoes', $base . 'shop.php?utm_source=facebook&utm_medium=paid_social&utm_campaign=summer_mega_sale&utm_content=carousel_shoes', 500.00],
            ['Instagram Influencer Blast', 'instagram', 'influencer', $base . 'shop.php', 'instagram', 'social', 'ig_influencer_collab', 'story_link', $base . 'shop.php?utm_source=instagram&utm_medium=social&utm_campaign=ig_influencer_collab&utm_content=story_link', 350.00],
            ['TikTok Viral Footwear', 'tiktok', 'paid_social', $base . 'shop.php', 'tiktok', 'paid_video', 'viral_shoes_2026', 'feed_ad', $base . 'shop.php?utm_source=tiktok&utm_medium=paid_video&utm_campaign=viral_shoes_2026&utm_content=feed_ad', 400.00],
            ['Google Search High-Intent', 'google_ads', 'search_cpc', $base . 'shop.php', 'google', 'cpc', 'google_search_brand', 'headline_ad', $base . 'shop.php?utm_source=google&utm_medium=cpc&utm_campaign=google_search_brand&utm_content=headline_ad', 800.00],
            ['WhatsApp VIP Flash Deal', 'whatsapp', 'messaging', $base . 'shop.php', 'whatsapp', 'messaging', 'vip_flash_deals', 'broadcast_msg', $base . 'shop.php?utm_source=whatsapp&utm_medium=messaging&utm_campaign=vip_flash_deals&utm_content=broadcast_msg', 150.00]
        ];

        foreach ($samples as $sc) {
            $seedCamp->execute($sc);
        }
        echo "✓ Seeded starter campaigns for testing and immediate use.\n";
    }

    echo "Migration completed successfully!\n";
} catch (\Exception $e) {
    echo "ERROR during migration: " . $e->getMessage() . "\n";
    exit(1);
}
