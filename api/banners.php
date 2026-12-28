<?php
/**
 * AJAX API: Banners List Provider
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $stmt = $pdo->query("SELECT * FROM banners WHERE status = 'active' ORDER BY sort_order ASC");
    $banners = $stmt->fetchAll();

    foreach ($banners as &$banner) {
        $banner['id'] = intval($banner['id']);
        $banner['sort_order'] = intval($banner['sort_order']);
    }

    echo json_encode($banners);
} catch (\Exception $e) {
    error_log("API banners error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to retrieve banners at this time.']);
}
exit;
?>
