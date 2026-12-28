<?php
/**
 * AJAX API: Orders List Provider (Protected)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

// Authentication and Authorization Check
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

try {
    if (is_admin()) {
        $stmt = $pdo->query("SELECT * FROM orders ORDER BY id DESC");
    } else {
        $user_id = intval($_SESSION['user_id']);
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
        $stmt->execute([$user_id]);
    }
    $orders = $stmt->fetchAll();

    foreach ($orders as &$ord) {
        $ord['id'] = intval($ord['id']);
        $ord['user_id'] = $ord['user_id'] ? intval($ord['user_id']) : null;
        $ord['total_price'] = floatval($ord['total_price']);
    }

    echo json_encode($orders);
} catch (\Exception $e) {
    error_log("API orders error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to retrieve orders at this time.']);
}
exit;
?>
