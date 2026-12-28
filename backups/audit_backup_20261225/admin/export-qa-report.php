<?php
/**
 * QA Inspector Report Exporter (CSV & Printable HTML)
 */
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../config/db.php';

$format = sanitize($_GET['format'] ?? 'csv');
$scanId = (int)($_GET['scan_id'] ?? 0);

if ($scanId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM qa_scans WHERE id = ?");
    $stmt->execute([$scanId]);
    $scan = $stmt->fetch(PDO::FETCH_ASSOC);

    $issStmt = $pdo->prepare("SELECT * FROM qa_issues WHERE scan_id = ? ORDER BY FIELD(severity, 'critical', 'high', 'medium', 'low', 'info'), id ASC");
    $issStmt->execute([$scanId]);
    $issues = $issStmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $scan = $pdo->query("SELECT * FROM qa_scans ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $issues = [];
    if ($scan) {
        $issStmt = $pdo->prepare("SELECT * FROM qa_issues WHERE scan_id = ? ORDER BY FIELD(severity, 'critical', 'high', 'medium', 'low', 'info'), id ASC");
        $issStmt->execute([$scan['id']]);
        $issues = $issStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if ($format === 'csv') {
    // Clear buffer and output CSV
    ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=qa_report_scan_' . ($scan['id'] ?? 'latest') . '_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Issue ID', 'Category', 'Severity', 'Title', 'Description', 'Affected Page', 'Location', 'Root Cause', 'Recommendation', 'Status', 'Auto Fixable']);

    foreach ($issues as $iss) {
        fputcsv($output, [
            $iss['id'],
            ucfirst($iss['category']),
            strtoupper($iss['severity']),
            $iss['title'],
            $iss['description'],
            $iss['affected_page'],
            $iss['location'],
            $iss['root_cause'],
            $iss['recommendation'],
            ucfirst($iss['status']),
            $iss['auto_fixable'] ? 'Yes' : 'No'
        ]);
    }
    fclose($output);
    exit;
}

// Format: Printable HTML view (allows user to Save as PDF via browser)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Website QA & Inspection Audit Report #<?php echo $scan['id'] ?? 0; ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #fff; color: #1a202c; margin: 0; padding: 40px; }
        .report-header { border-bottom: 3px solid #ffb800; padding-bottom: 20px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: flex-end; }
        .report-title { font-size: 26px; font-weight: bold; color: #0a0d14; margin: 0; }
        .meta-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 30px; }
        .meta-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; }
        .meta-val { font-size: 22px; font-weight: bold; color: #0f172a; }
        .meta-lbl { font-size: 12px; color: #64748b; text-transform: uppercase; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13px; }
        th { background: #0f172a; color: #fff; text-align: left; padding: 10px 12px; }
        td { border-bottom: 1px solid #e2e8f0; padding: 10px 12px; vertical-align: top; }
        tr:nth-child(even) { background: #f8fafc; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; display: inline-block; }
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-high { background: #ffedd5; color: #9a3412; }
        .badge-medium { background: #fef3c7; color: #92400e; }
        .badge-low { background: #e0f2fe; color: #075985; }
        .print-btn { background: #ffb800; border: none; padding: 10px 20px; font-weight: bold; border-radius: 6px; cursor: pointer; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; display:flex; justify-content:space-between; align-items:center;">
        <a href="qa-inspector.php" style="color: #64748b; text-decoration: none;">&larr; Back to QA Inspector</a>
        <button onclick="window.print()" class="print-btn">Print / Save as PDF</button>
    </div>

    <div class="report-header">
        <div>
            <h1 class="report-title">Website Quality Assurance & Inspection Audit Report</h1>
            <p style="margin: 5px 0 0; color: #64748b;">Target: <?php echo htmlspecialchars($scan['target_url'] ?? '/'); ?> | Generated on: <?php echo htmlspecialchars($scan['created_at'] ?? date('Y-m-d H:i:s')); ?></p>
        </div>
        <div style="text-align: right;">
            <span style="font-size: 32px; font-weight: bold; color: <?php echo ($scan['score'] ?? 100) >= 80 ? '#10b981' : '#f59e0b'; ?>">
                <?php echo $scan['score'] ?? 100; ?>/100
            </span>
            <div style="font-size: 12px; color: #64748b;">Overall Health Score</div>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-box">
            <div class="meta-val"><?php echo $scan['total_issues'] ?? count($issues); ?></div>
            <div class="meta-lbl">Total Issues</div>
        </div>
        <div class="meta-box">
            <div class="meta-val" style="color: #ef4444;"><?php echo $scan['critical_count'] ?? 0; ?></div>
            <div class="meta-lbl">Critical / High Issues</div>
        </div>
        <div class="meta-box">
            <div class="meta-val" style="color: #f59e0b;"><?php echo $scan['warning_count'] ?? 0; ?></div>
            <div class="meta-lbl">Warnings / Medium</div>
        </div>
        <div class="meta-box">
            <div class="meta-val" style="color: #10b981;"><?php echo $scan['pass_count'] ?? 0; ?></div>
            <div class="meta-lbl">Passed Checks</div>
        </div>
    </div>

    <h2 style="font-size: 18px; color: #0f172a; margin-top: 30px;">Discovered Findings & Remediation Plan</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 100px;">Severity</th>
                <th style="width: 120px;">Category</th>
                <th style="width: 220px;">Issue Title</th>
                <th>Description & Location</th>
                <th>Root Cause & Recommendation</th>
                <th style="width: 80px;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($issues)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 30px; color: #10b981; font-weight: bold;">
                        No issues detected! All tested modules and pages passed QA inspection.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($issues as $iss): ?>
                    <tr>
                        <td><span class="badge badge-<?php echo strtolower($iss['severity']); ?>"><?php echo strtoupper($iss['severity']); ?></span></td>
                        <td><strong><?php echo ucfirst($iss['category']); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($iss['title']); ?></strong></td>
                        <td>
                            <div><?php echo htmlspecialchars($iss['description']); ?></div>
                            <small style="color: #64748b; display: block; margin-top: 4px;"><strong>Target:</strong> <?php echo htmlspecialchars($iss['affected_page']); ?></small>
                        </td>
                        <td>
                            <div><strong>Cause:</strong> <?php echo htmlspecialchars($iss['root_cause'] ?? 'N/A'); ?></div>
                            <div style="margin-top: 4px; color: #0284c7;"><strong>Fix:</strong> <?php echo htmlspecialchars($iss['recommendation'] ?? 'N/A'); ?></div>
                        </td>
                        <td><?php echo ucfirst($iss['status']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
