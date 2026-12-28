<?php
/**
 * QA Scanner & Quality Assurance AJAX API Controller — v3.0
 * Enforces Admin Auth + CSRF Protection on all state-changing actions.
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/qa_engine.php';

$action = trim((string)($_GET['action'] ?? ($_POST['action'] ?? '')));

// Non-sensitive workspace identity ping (used so scanner verifies it probes THIS directory, not another XAMPP folder)
if ($action === 'ping_identity') {
    $real = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
    $norm = rtrim(str_replace('\\', '/', $real), '/');
    echo json_encode([
        'ok'           => true,
        'workspace_id' => hash('sha256', strtolower($norm)),
        'php_version'  => PHP_VERSION,
    ]);
    exit;
}

// Frontend client JS error logging (rate-limited by session fingerprint count)
if ($action === 'log_frontend_error') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }
    $count = (int)($_SESSION['fe_err_reports'] ?? 0);
    if ($count >= 30) {
        http_response_code(429);
        echo json_encode(['success' => false, 'error' => 'Rate limit reached']);
        exit;
    }
    $_SESSION['fe_err_reports'] = $count + 1;

    $rawInput = file_get_contents('php://input');
    $payload = json_decode((string)$rawInput, true) ?: $_POST;
    if (class_exists('ErrorMonitor')) {
        $errorId = ErrorMonitor::logFrontendError(is_array($payload) ? $payload : []);
        echo json_encode(['success' => true, 'error_id' => $errorId]);
    } else {
        echo json_encode(['success' => false, 'error' => 'ErrorMonitor unavailable']);
    }
    exit;
}

// Strict Admin authentication check
$is_admin = (!empty($_SESSION['user_id']) && !empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
if (!$is_admin && php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access. Admin privileges required.']);
    exit;
}

// CSRF enforcement on all state-changing admin POST endpoints (skipped only on CLI)
$mutatingActions = ['start_scan', 'recheck_bugs', 'propose_patch', 'apply_approved_patch', 'apply_fix', 'rollback_patch', 'run_deep_security', 'verify_security_fix', 'save_settings', 'resolve_error'];
if (in_array($action, $mutatingActions, true) && php_sapi_name() !== 'cli') {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Security token invalid or expired. Please refresh the dashboard.']);
        exit;
    }
}

$engine = new QAInspectorEngine($pdo, __DIR__ . '/..', BASE_URL);

try {
    switch ($action) {
        case 'start_scan':
            $scanType = preg_replace('/[^a-z_]/', '', strtolower((string)($_POST['scan_type'] ?? 'full')));
            $validTypes = ['full', 'errors', 'php', 'security', 'database', 'api', 'pages', 'header', 'footer', 'seo', 'accessibility', 'ui_ux', 'responsive', 'functionality', 'performance'];
            if (!in_array($scanType, $validTypes, true)) $scanType = 'full';
            $targetUrl = trim((string)($_POST['target_url'] ?? '/'));
            if (!empty($targetUrl) && $targetUrl !== '/') {
                $parsed = parse_url($targetUrl);
                if (!empty($parsed['host']) && !in_array(strtolower($parsed['host']), ['localhost', '127.0.0.1'], true)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Scanning external domains is prohibited for security.']);
                    exit;
                }
            }
            $results = $engine->runScan($scanType, $targetUrl);
            echo json_encode(['success' => true, 'data' => $results]);
            break;

        case 'recheck_bugs':
            $results = $engine->runScan('errors', '/');
            echo json_encode(['success' => true, 'message' => 'Bug re-check complete.', 'data' => $results]);
            break;

        case 'get_latest_scan':
            $scan = $pdo->query("SELECT * FROM qa_scans ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($scan) {
                $issStmt = $pdo->prepare("SELECT * FROM qa_issues WHERE scan_id = ? ORDER BY FIELD(severity, 'critical', 'high', 'medium', 'low', 'info'), id ASC");
                $issStmt->execute([$scan['id']]);
                $issues = $issStmt->fetchAll(PDO::FETCH_ASSOC);
                $fixes = $pdo->query("SELECT id, error_id, finding_id, file_path, issue_summary, status, approved_by, created_at FROM ai_patch_history ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode([
                    'success'           => true,
                    'scan'              => $scan,
                    'issues'            => $issues,
                    'fixes'             => $fixes,
                    'resolved_base_url' => $engine->getResolvedBaseUrl() ?: 'Unreachable',
                    'environment'       => $engine->detectEnvironment(),
                ]);
            } else {
                echo json_encode(['success' => true, 'scan' => null, 'issues' => [], 'fixes' => []]);
            }
            break;

        case 'get_issues':
            $category = trim((string)($_GET['category'] ?? ''));
            $severity = trim((string)($_GET['severity'] ?? ''));
            $status = trim((string)($_GET['status'] ?? ''));

            $sql = "SELECT * FROM qa_issues WHERE 1=1";
            $params = [];
            if ($category !== '' && $category !== 'all') { $sql .= " AND category = ?"; $params[] = $category; }
            if ($severity !== '' && $severity !== 'all') { $sql .= " AND severity = ?"; $params[] = $severity; }
            if ($status !== '' && $status !== 'all') { $sql .= " AND status = ?"; $params[] = $status; }
            $sql .= " ORDER BY FIELD(severity, 'critical', 'high', 'medium', 'low', 'info'), id DESC LIMIT 200";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['success' => true, 'issues' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'propose_patch':
            $issueId = (int)($_POST['issue_id'] ?? 0);
            $sourceType = trim((string)($_POST['source_type'] ?? 'error'));
            if ($issueId <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid issue ID.']);
                exit;
            }
            echo json_encode($engine->proposePatch($issueId, $sourceType));
            break;

        case 'apply_approved_patch':
            $patchId = (int)($_POST['patch_id'] ?? 0);
            if ($patchId <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid patch ID.']);
                exit;
            }
            $adminUser = $_SESSION['user_name'] ?? 'admin';
            echo json_encode($engine->applyApprovedPatch($patchId, $adminUser));
            break;

        case 'apply_fix':
            $issueId = (int)($_POST['issue_id'] ?? 0);
            if ($issueId <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid issue ID.']);
                exit;
            }
            echo json_encode($engine->proposePatch($issueId, 'error'));
            break;

        case 'rollback_patch':
            $patchId = (int)($_POST['patch_id'] ?? 0);
            if ($patchId <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid patch ID.']);
                exit;
            }
            echo json_encode($engine->rollbackPatch($patchId));
            break;

        case 'get_patch_history':
            $patches = $pdo->query("SELECT id, error_id, finding_id, file_path, issue_summary, status, approved_by, test_output, created_at, verified_at FROM ai_patch_history ORDER BY id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'patches' => $patches]);
            break;

        case 'get_security_findings':
            $run = $pdo->query("SELECT * FROM security_scan_runs ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $findings = [];
            if ($run) {
                $fStmt = $pdo->prepare("SELECT * FROM security_findings WHERE scan_id = ? ORDER BY FIELD(severity, 'CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'INFO'), id ASC");
                $fStmt->execute([$run['id']]);
                $findings = $fStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            echo json_encode(['success' => true, 'run' => $run, 'findings' => $findings, 'resolved_url' => $engine->getResolvedBaseUrl()]);
            break;

        case 'run_deep_security':
            $secResults = $engine->scanSecurity();
            $run = $pdo->query("SELECT * FROM security_scan_runs ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $findings = [];
            if ($run) {
                $fStmt = $pdo->prepare("SELECT * FROM security_findings WHERE scan_id = ? ORDER BY FIELD(severity, 'CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'INFO'), id ASC");
                $fStmt->execute([$run['id']]);
                $findings = $fStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            echo json_encode(['success' => true, 'run' => $run, 'findings' => $findings, 'issues' => $secResults['issues'], 'passed' => $secResults['passed']]);
            break;

        case 'verify_security_fix':
            $engine->scanSecurity();
            $latestRun = $pdo->query("SELECT * FROM security_scan_runs ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $fStmt = $pdo->prepare("SELECT * FROM security_findings WHERE scan_id = ? ORDER BY FIELD(severity, 'CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'INFO'), id ASC");
            $fStmt->execute([$latestRun['id'] ?? 0]);
            echo json_encode(['success' => true, 'message' => 'Security controls re-verified live.', 'run' => $latestRun, 'findings' => $fStmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'get_website_errors':
            $errors = $pdo->query("SELECT * FROM website_errors ORDER BY FIELD(severity, 'critical', 'high', 'medium', 'low', 'info'), last_detected DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
            $summary = $pdo->query("SELECT
                COUNT(*) AS total,
                COALESCE(SUM(severity = 'critical' AND status != 'fixed'), 0) AS critical,
                COALESCE(SUM(severity = 'high' AND status != 'fixed'), 0) AS high,
                COALESCE(SUM(severity = 'medium' AND status != 'fixed'), 0) AS medium,
                COALESCE(SUM(status = 'fixed'), 0) AS resolved,
                COALESCE(SUM(CASE WHEN error_type IN ('connection_failure', 'http_error') THEN occurrence_count ELSE 0 END), 0) AS failed_requests
                FROM website_errors")->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'errors' => $errors, 'summary' => array_map('intval', $summary)]);
            break;

        case 'resolve_error':
            $errorId = (int)($_POST['error_id'] ?? 0);
            if ($errorId > 0) {
                $pdo->prepare("UPDATE website_errors SET status = 'fixed' WHERE id = ?")->execute([$errorId]);
            }
            echo json_encode(['success' => true]);
            break;

        case 'save_settings':
            $settings = $_POST['settings'] ?? [];
            if (!is_array($settings)) {
                echo json_encode(['success' => false, 'error' => 'Settings must be an array.']);
                exit;
            }
            $stmt = $pdo->prepare("INSERT INTO qa_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            foreach ($settings as $k => $v) {
                $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$k);
                if ($cleanKey === '') continue;
                $stmt->execute([$cleanKey, trim((string)$v)]);
            }
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully.']);
            break;

        case 'get_history':
            echo json_encode(['success' => true, 'scans' => $pdo->query("SELECT * FROM qa_scans ORDER BY id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'ai_explain':
            $issueId = (int)($_POST['issue_id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM qa_issues WHERE id = ? LIMIT 1");
            $stmt->execute([$issueId]);
            $issue = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$issue) {
                echo json_encode(['success' => false, 'error' => 'Issue not found.']);
                exit;
            }
            echo json_encode([
                'success' => true,
                'ai' => [
                    'summary' => "Analysis of '{$issue['title']}' ({$issue['category']}).",
                    'technical_explanation' => $issue['description'],
                    'remediation_steps' => [
                        "Inspect: {$issue['affected_page']}",
                        "Recommended fix: {$issue['recommendation']}",
                        "Re-run scan to verify resolution.",
                    ],
                ]
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Unknown action.']);
            break;
    }
} catch (\Exception $e) {
    error_log('QA Scanner API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal scanner error. Check server error logs.']);
}
