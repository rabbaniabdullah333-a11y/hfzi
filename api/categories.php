<?php
/**
 * AJAX API: Categories List Provider
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE status = 'active' ORDER BY id ASC");
    $categories = $stmt->fetchAll();

    foreach ($categories as &$cat) {
        $cat['id'] = intval($cat['id']);
    }

    echo json_encode($categories);
} catch (\Exception $e) {
    error_log("API categories error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to retrieve categories at this time.']);
}
exit;
?>
