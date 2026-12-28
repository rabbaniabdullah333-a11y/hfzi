<?php
/**
 * Database Migration for Upgraded Website Inspector
 * Creates: website_errors, security_scan_runs, security_findings, ai_patch_history, website_scan_config, monitoring_events
 */
require_once __DIR__ . '/../config/config.php';

echo "=== Running Upgraded Website Inspector Migration ===\n";

try {
    // 1. website_errors table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `website_errors` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `error_type` VARCHAR(50) NOT NULL DEFAULT 'php_error',
        `severity` ENUM('critical', 'high', 'medium', 'low', 'info') NOT NULL DEFAULT 'medium',
        `title` VARCHAR(255) NOT NULL,
        `description` TEXT NULL,
        `file_path` VARCHAR(255) NULL,
        `line_number` INT NULL,
        `request_url` VARCHAR(500) NULL,
        `http_status` INT NULL,
        `diagnostic_code` VARCHAR(50) NULL,
        `root_cause` TEXT NULL,
        `recommendation` TEXT NULL,
        `status` ENUM('open', 'investigating', 'patch_proposed', 'fixed', 'ignored') NOT NULL DEFAULT 'open',
        `fingerprint` VARCHAR(64) NOT NULL UNIQUE,
        `occurrence_count` INT NOT NULL DEFAULT 1,
        `first_detected` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `last_detected` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_status (`status`),
        INDEX idx_severity (`severity`),
        INDEX idx_error_type (`error_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Table 'website_errors' verified / created.\n";

    // 2. security_scan_runs table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `security_scan_runs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `scan_type` VARCHAR(50) NOT NULL DEFAULT 'deep_security',
        `target_url` VARCHAR(255) NOT NULL,
        `security_score` INT NOT NULL DEFAULT 100,
        `critical_count` INT NOT NULL DEFAULT 0,
        `high_count` INT NOT NULL DEFAULT 0,
        `medium_count` INT NOT NULL DEFAULT 0,
        `low_count` INT NOT NULL DEFAULT 0,
        `info_count` INT NOT NULL DEFAULT 0,
        `active_headers_count` INT NOT NULL DEFAULT 0,
        `session_secure` TINYINT(1) NOT NULL DEFAULT 0,
        `upload_protected` TINYINT(1) NOT NULL DEFAULT 0,
        `sensitive_files_protected` TINYINT(1) NOT NULL DEFAULT 0,
        `sql_injection_safe` TINYINT(1) NOT NULL DEFAULT 0,
        `duration_ms` INT NOT NULL DEFAULT 0,
        `run_by` VARCHAR(100) NOT NULL DEFAULT 'admin',
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created_at (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Table 'security_scan_runs' verified / created.\n";

    // 3. security_findings table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `security_findings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `scan_id` INT NOT NULL,
        `vulnerability_name` VARCHAR(255) NOT NULL,
        `category` VARCHAR(50) NOT NULL,
        `severity` ENUM('CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'INFO') NOT NULL DEFAULT 'MEDIUM',
        `affected_file` VARCHAR(255) NULL,
        `endpoint` VARCHAR(500) NULL,
        `evidence` TEXT NULL,
        `root_cause` TEXT NULL,
        `risk_explanation` TEXT NULL,
        `recommended_fix` TEXT NULL,
        `status` ENUM('Vulnerable', 'Secure', 'Needs Review', 'Not Applicable', 'Unable To Verify') NOT NULL DEFAULT 'Needs Review',
        `verification_result` TEXT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_scan_id (`scan_id`),
        INDEX idx_category (`category`),
        INDEX idx_severity (`severity`),
        INDEX idx_status (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Table 'security_findings' verified / created.\n";

    // 4. ai_patch_history table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_patch_history` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `error_id` INT NULL,
        `finding_id` INT NULL,
        `file_path` VARCHAR(255) NOT NULL,
        `backup_path` VARCHAR(500) NULL,
        `issue_summary` VARCHAR(255) NOT NULL,
        `root_cause` TEXT NOT NULL,
        `diff_original` LONGTEXT NOT NULL,
        `diff_patched` LONGTEXT NOT NULL,
        `explanation` TEXT NOT NULL,
        `status` ENUM('Proposed', 'Awaiting Approval', 'Applied', 'Testing', 'Verified', 'Failed', 'Rolled Back') NOT NULL DEFAULT 'Proposed',
        `approved_by` VARCHAR(100) NULL,
        `approved_at` DATETIME NULL,
        `applied_at` DATETIME NULL,
        `verified_at` DATETIME NULL,
        `test_output` TEXT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_status (`status`),
        INDEX idx_file_path (`file_path`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Table 'ai_patch_history' verified / created.\n";

    // 5. website_scan_config table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `website_scan_config` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `config_key` VARCHAR(100) NOT NULL UNIQUE,
        `config_value` TEXT NULL,
        `description` VARCHAR(255) NULL,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Table 'website_scan_config' verified / created.\n";

    // 6. monitoring_events table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `monitoring_events` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `event_type` VARCHAR(50) NOT NULL,
        `source` VARCHAR(100) NOT NULL DEFAULT 'php',
        `message` TEXT NOT NULL,
        `context` LONGTEXT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_event_type (`event_type`),
        INDEX idx_source (`source`),
        INDEX idx_created_at (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "✓ Table 'monitoring_events' verified / created.\n";

    // Seed default scan configuration
    $defaultConfigs = [
        ['detected_env', 'XAMPP / Apache / PHP 8', 'Auto-detected runtime stack'],
        ['configured_base_url', BASE_URL, 'Primary base URL for scanner probes'],
        ['active_port', '3000', 'Active verified web port'],
        ['auto_detect_fallback', '1', 'Automatically probe fallback ports if primary is down'],
        ['max_curl_timeout', '8', 'Maximum cURL request timeout in seconds'],
        ['verify_ssl', '0', 'Verify SSL cert on local environments'],
        ['auto_backup_patches', '1', 'Create backup before applying any AI patch'],
        ['syntax_check_cmd', 'C:\\xampp\\php\\php.exe -l', 'PHP CLI lint command']
    ];

    $cfgStmt = $pdo->prepare("INSERT INTO `website_scan_config` (`config_key`, `config_value`, `description`) 
        VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `config_value` = VALUES(`config_value`), `description` = VALUES(`description`)");

    foreach ($defaultConfigs as $cfg) {
        $cfgStmt->execute($cfg);
    }
    echo "✓ Default scan configurations seeded.\n";

    echo "=== Migration Complete: All Tables Ready ===\n";
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
