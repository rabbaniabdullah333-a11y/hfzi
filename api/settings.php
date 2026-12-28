<?php
/**
 * AJAX API: Settings Provider
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    $settings = $stmt->fetch();
    
    if ($settings) {
        echo json_encode([
            'site_name' => $settings['site_name'],
            'site_email' => $settings['site_email'],
            'site_phone' => $settings['site_phone'],
            'site_address' => $settings['site_address'],
            'currency' => $settings['currency'],
            'meta_title' => $settings['meta_title'],
            'meta_description' => $settings['meta_description']
        ]);
    } else {
        echo json_encode(['error' => 'Settings not found']);
    }
} catch (\Exception $e) {
    error_log("API settings error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to retrieve settings at this time.']);
}
exit;
?>