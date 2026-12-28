<?php
/**
 * QA Inspector Report Exporter (Clean CSV & Standalone Printable HTML/PDF)
 * Protected: Admin authentication required. No HTML leaked before CSV headers.
 */
require_once __DIR__ . '/../config/config.php';

if (!is_logged_in() || !is_admin()) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$format = strtolower(trim((string)($_GET['format'] ?? 'csv')));
$scanId = (int)($_GET['scan_id'] ?? 0);

if ($scanId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM qa_scans WHERE id = ? LIMIT 1");
    $stmt->execute([$scanId]);
    $scan = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} else {
    $scan = $pdo->query("SELECT * FROM qa_scans ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null;
}

$issues = [];
$summary = [];
if ($scan) {
    $issStmt = $pdo->prepare("SELECT * FROM qa_issues WHERE scan_id = ? ORDER BY FIELD(severity, 'critical', 'high', 'medium', 'low', 'info'), id ASC");
    $issStmt->execute([$scan['id']]);
    $issues = $issStmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($scan['summary_json'])) {
        $decoded = json_decode($scan['summary_json'], true);
        if (is_array($decoded)) {
            $summary = $decoded;
        }
    }
}

function csv_safe_cell($value): string {
    $s = (string)$value;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $s;
    }
    return $s;
}

if ($format === 'csv') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="qa_report_scan_' . ($scan['id'] ?? 'none') . '_' . date('Y-m-d') . '.csv"');
    header('X-Content-Type-Options: nosniff');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Issue ID', 'Category', 'Severity', 'Title', 'Description', 'Affected Page', 'Location', 'Root Cause', 'Recommendation', 'Status', 'Auto Fixable']);

    foreach ($issues as $iss) {
        fputcsv($output, [
            $iss['id'],
            csv_safe_cell(ucfirst($iss['category'])),
            csv_safe_cell(strtoupper($iss['severity'])),
            csv_safe_cell($iss['title']),
            csv_safe_cell($iss['description']),
            csv_safe_cell($iss['affected_page']),
            csv_safe_cell($iss['location']),
            csv_safe_cell($iss['root_cause']),
            csv_safe_cell($iss['recommendation']),
            csv_safe_cell(ucfirst($iss['status'])),
            !empty($iss['auto_fixable']) ? 'Yes' : 'No'
        ]);
    }
    fclose($output);
    exit;
}

$scoreDisplay = ($scan && $scan['score'] !== null) ? ((int)$scan['score'] . '/100') : 'Not Scanned';
$scoreColor = ($scan && $scan['score'] !== null)
    ? ((int)$scan['score'] >= 80 ? '#10b981' : ((int)$scan['score'] >= 50 ? '#f59e0b' : '#ef4444'))
    : '#64748b';
$catScores = $summary['category_scores'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website QA &amp; Inspection Audit Report <?php echo $scan ? '#' . (int)$scan['id'] : ''; ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #fff; color: #1a202c; margin: 0; padding: 40px; }
        .report-header { border-bottom: 3px solid #2563eb; padding-bottom: 20px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: flex-end; }
        .report-title { font-size: 24px; font-weight: bold; color: #0a0d14; margin: 0; }
        .meta-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 24px; }
        .meta-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; }
        .meta-val { font-size: 22px; font-weight: bold; color: #0f172a; }
        .meta-lbl { font-size: 12px; color: #64748b; text-transform: uppercase; margin-top: 4px; }
        .cat-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-bottom: 28px; }
        .cat-box { background: #f1f5f9; border-radius: 8px; padding: 10px; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 12.5px; }
        th { background: #0f172a; color: #fff; text-align: left; padding: 10px 12px; }
        td { border-bottom: 1px solid #e2e8f0; padding: 10px 12px; vertical-align: top; }
        tr:nth-child(even) { background: #f8fafc; }
        .badge { padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; display: inline-block; }
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-high { background: #ffedd5; color: #9a3412; }
        .badge-medium { background: #fef3c7; color: #92400e; }
        .badge-low { background: #e0f2fe; color: #075985; }
        .badge-info { background: #e2e8f0; color: #334155; }
        .print-btn { background: #2563eb; color: #fff; border: none; padding: 10px 20px; font-weight: bold; border-radius: 6px; cursor: pointer; }
        @media print { .no-print { display: none; } body { padding: 16px; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; display:flex; justify-content:space-between; align-items:center;">
        <a href="qa-inspector.php" style="color: #64748b; text-decoration: none;">&larr; Back to QA Inspector</a>
        <div style="display:flex; gap:10px;">
            <a href="export-qa-report.php?format=csv<?php echo $scan ? '&scan_id=' . (int)$scan['id'] : ''; ?>" style="padding:10px 16px; background:#10b981; color:#fff; border-radius:6px; text-decoration:none; font-weight:bold;">Download CSV</a>
            <button type="button" onclick="window.print()" class="print-btn">Print / Save as PDF</button>
        </div>
    </div>

    <div class="report-header">
        <div>
            <h1 class="report-title">Website Quality Assurance &amp; Inspection Audit Report</h1>
            <p style="margin: 6px 0 0; color: #64748b;">
                Scan: <?php echo $scan ? ('#' . (int)$scan['id'] . ' (' . htmlspecialchars($scan['scan_type']) . ' — ' . htmlspecialchars($scan['status']) . ')') : 'No scans recorded'; ?>
                | Target: <?php echo htmlspecialchars($scan['target_url'] ?? 'N/A'); ?>
                | Date: <?php echo htmlspecialchars($scan['created_at'] ?? 'N/A'); ?>
            </p>
        </div>
        <div style="text-align: right;">
            <span style="font-size: 28px; font-weight: bold; color: <?php echo $scoreColor; ?>"><?php echo htmlspecialchars($scoreDisplay); ?></span>
            <div style="font-size: 12px; color: #64748b;">Overall Health Score</div>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-val"><?php echo $scan ? (int)$scan['total_issues'] : 0; ?></div>
            <div class="meta-lbl">Total Issues</div>
        </div>
        <div class="meta-box">
            <div class="meta-val" style="color: #ef4444;"><?php echo $scan ? (int)$scan['critical_count'] : 0; ?></div>
            <div class="meta-lbl">Critical / High</div>
        </div>
        <div class="meta-box">
            <div class="meta-val" style="color: #f59e0b;"><?php echo $scan ? (int)$scan['warning_count'] : 0; ?></div>
            <div class="meta-lbl">Medium Warnings</div>
        </div>
        <div class="meta-box">
            <div class="meta-val" style="color: #10b981;"><?php echo $scan ? (int)$scan['pass_count'] : 0; ?></div>
            <div class="meta-lbl">Passed Checks</div>
        </div>
    </div>

    <div class="cat-grid">
        <?php foreach (['performance' => 'Performance', 'seo' => 'SEO', 'security' => 'Security', 'ui_ux' => 'UI/UX', 'accessibility' => 'Accessibility'] as $k => $lbl): ?>
            <div class="cat-box">
                <div style="font-size:11px;color:#64748b;text-transform:uppercase;font-weight:bold;"><?php echo $lbl; ?></div>
                <div style="font-size:16px;font-weight:bold;margin-top:4px;color:#0f172a;">
                    <?php echo isset($catScores[$k]) && $catScores[$k] !== null ? ((int)$catScores[$k] . '/100') : 'Not Scanned'; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 style="font-size: 17px; color: #0f172a;">Discovered Findings &amp; Remediation Plan</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 90px;">Severity</th>
                <th style="width: 110px;">Category</th>
                <th style="width: 210px;">Issue Title</th>
                <th>Description &amp; Location</th>
                <th>Root Cause &amp; Recommendation</th>
                <th style="width: 80px;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$scan): ?>
                <tr><td colspan="6" style="text-align:center; padding:30px; color:#64748b;">No completed scan found. Run a scan from the QA Inspector dashboard first.</td></tr>
            <?php elseif (empty($issues)): ?>
                <tr><td colspan="6" style="text-align:center; padding:30px; color:#10b981; font-weight:bold;">No issues detected in the checks executed by this scan.</td></tr>
            <?php else: ?>
                <?php foreach ($issues as $iss): ?>
                    <tr>
                        <td><span class="badge badge-<?php echo htmlspecialchars(strtolower($iss['severity'])); ?>"><?php echo htmlspecialchars(strtoupper($iss['severity'])); ?></span></td>
                        <td><strong><?php echo htmlspecialchars(ucfirst($iss['category'])); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($iss['title']); ?></strong></td>
                        <td>
                            <div><?php echo htmlspecialchars($iss['description']); ?></div>
                            <small style="color:#64748b; display:block; margin-top:4px;"><strong>Target:</strong> <?php echo htmlspecialchars($iss['affected_page']); ?></small>
                        </td>
                        <td>
                            <div><strong>Cause:</strong> <?php echo htmlspecialchars($iss['root_cause'] ?? 'N/A'); ?></div>
                            <div style="color:#0284c7; margin-top:4px;"><strong>Fix:</strong> <?php echo htmlspecialchars($iss['recommendation'] ?? 'N/A'); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars(ucfirst($iss['status'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
