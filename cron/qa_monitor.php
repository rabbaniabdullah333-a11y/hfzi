<?php
/**
 * Hosting-Compatible Scheduled Monitoring Worker (CLI / Cron Only)
 * Example crontab (replace every-6-hours / every-30-min schedules as needed):
 *   0 0,6,12,18 * * * php /path/to/website/cron/qa_monitor.php full
 *   0,30 * * * * php /path/to/website/cron/qa_monitor.php errors
 */
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/qa_engine.php';

$scanType = $argv[1] ?? 'full';
$allowed = ['full', 'errors', 'security', 'performance', 'seo', 'database', 'api'];
if (!in_array($scanType, $allowed, true)) {
    $scanType = 'full';
}

$engine = new QAInspectorEngine($pdo, dirname(__DIR__), BASE_URL);
$result = $engine->runScan($scanType, '/');

echo '[' . date('Y-m-d H:i:s') . "] QA Monitor ($scanType) — Status: {$result['status']} | Score: "
   . ($result['metrics']['score'] !== null ? $result['metrics']['score'] . '/100' : 'Not Scored')
   . " | Issues: " . count($result['issues'])
   . " | Passed: {$result['metrics']['passed_count']}"
   . " | Target: " . ($engine->getResolvedBaseUrl() ?: 'Unreachable') . "\n";
