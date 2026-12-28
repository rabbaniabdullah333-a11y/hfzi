<?php
/**
 * AJAX API: Reviews List Provider
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $stmt = $pdo->query("SELECT r.*, p.name AS product_name FROM reviews r JOIN products p ON r.product_id = p.id WHERE r.status = 'approved' ORDER BY r.id DESC");
    $reviews = $stmt->fetchAll();

    foreach ($reviews as &$rev) {
        $rev['id'] = intval($rev['id']);
        $rev['product_id'] = intval($rev['product_id']);
        $rev['rating'] = intval($rev['rating']);
    }

    echo json_encode($reviews);
} catch (\Exception $e) {
    error_log("API reviews error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to retrieve reviews at this time.']);
}
exit;
?>
