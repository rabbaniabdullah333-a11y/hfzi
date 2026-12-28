<?php
/**
 * QA Inspector & Quality Assurance Database Migration
 */
require_once __DIR__ . '/../config/db.php';

try {
    echo "Running QA Inspector Database Migration...\n";

    // 1. qa_scans
    $pdo->exec("CREATE TABLE IF NOT EXISTS `qa_scans` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `scan_type` VARCHAR(50) NOT NULL DEFAULT 'full',
        `target_url` VARCHAR(255) NOT NULL DEFAULT '/',
        `total_pages` INT NOT NULL DEFAULT 0,
        `total_issues` INT NOT NULL DEFAULT 0,
        `critical_count` INT NOT NULL DEFAULT 0,
        `warning_count` INT NOT NULL DEFAULT 0,
        `pass_count` INT NOT NULL DEFAULT 0,
        `score` INT NOT NULL DEFAULT 100,
        `duration_ms` INT NOT NULL DEFAULT 0,
        `status` ENUM('running', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'completed',
        `summary_json` LONGTEXT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo " - Table qa_scans verified.\n";

    // 2. qa_issues
    $pdo->exec("CREATE TABLE IF NOT EXISTS `qa_issues` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `scan_id` INT DEFAULT NULL,
        `category` VARCHAR(50) NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `description` TEXT NOT NULL,
        `affected_page` VARCHAR(255) DEFAULT 'global',
        `location` VARCHAR(255) DEFAULT NULL,
        `severity` ENUM('critical', 'high', 'medium', 'low', 'info') NOT NULL DEFAULT 'medium',
        `root_cause` TEXT DEFAULT NULL,
        `recommendation` TEXT DEFAULT NULL,
        `auto_fixable` TINYINT(1) NOT NULL DEFAULT 0,
        `fix_payload` LONGTEXT DEFAULT NULL,
        `status` ENUM('open', 'fixed', 'ignored', 'in_progress') NOT NULL DEFAULT 'open',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`scan_id`),
        INDEX (`category`),
        INDEX (`severity`),
        INDEX (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo " - Table qa_issues verified.\n";

    // 3. qa_fixes
    $pdo->exec("CREATE TABLE IF NOT EXISTS `qa_fixes` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `issue_id` INT DEFAULT NULL,
        `file_path` VARCHAR(255) NOT NULL,
        `original_code` LONGTEXT DEFAULT NULL,
        `fixed_code` LONGTEXT DEFAULT NULL,
        `backup_file` VARCHAR(255) DEFAULT NULL,
        `status` ENUM('applied', 'rolled_back', 'pending_approval') NOT NULL DEFAULT 'applied',
        `applied_by` VARCHAR(100) NOT NULL DEFAULT 'admin',
        `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `rolled_back_at` TIMESTAMP NULL DEFAULT NULL,
        INDEX (`issue_id`),
        INDEX (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo " - Table qa_fixes verified.\n";

    // 4. qa_settings
    $pdo->exec("CREATE TABLE IF NOT EXISTS `qa_settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `setting_key` VARCHAR(100) UNIQUE NOT NULL,
        `setting_value` TEXT DEFAULT NULL,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo " - Table qa_settings verified.\n";

    // Seed default settings if not exists
    $default_settings = [
        'ai_provider' => 'gemini',
        'ai_api_key' => '',
        'ai_model' => 'gemini-1.5-flash',
        'auto_scan_frequency' => 'daily',
        'last_auto_scan' => '',
        'max_crawl_pages' => '25',
        'scan_timeout_sec' => '60',
        'allowed_domains' => 'localhost,127.0.0.1',
        'lighthouse_enabled' => '1',
        'notify_critical_email' => '1',
        'strict_security_mode' => '1'
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO qa_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($default_settings as $k => $v) {
        $stmt->execute([$k, $v]);
    }
    echo " - Default settings seeded.\n";

    // Create backup directory for auto-fix
    $backup_dir = __DIR__ . '/../backups/qa_autofix/';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0777, true);
        file_put_contents($backup_dir . '.htaccess', "Deny from all\n");
    }
    echo " - Auto-fix backup directory initialized.\n";

    echo "Migration completed successfully!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
