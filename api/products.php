<?php
/**
 * AJAX API: Products List Provider
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $stmt = $pdo->query("SELECT p.*, c.slug AS category_slug, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.id DESC");
    $products = $stmt->fetchAll();

    foreach ($products as &$prod) {
        $prod['id'] = intval($prod['id']);
        $prod['category_id'] = $prod['category_id'] ? intval($prod['category_id']) : null;
        $prod['price'] = floatval($prod['price']);
        $prod['sale_price'] = $prod['sale_price'] ? floatval($prod['sale_price']) : null;
        $prod['stock'] = intval($prod['stock']);
        $prod['is_featured'] = intval($prod['is_featured']);
        $prod['is_trending'] = intval($prod['is_trending']);
        $prod['is_best_seller'] = intval($prod['is_best_seller']);
    }

    echo json_encode($products);
} catch (\Exception $e) {
    http_response_code(500);
    error_log("API products error: " . $e->getMessage());
    echo json_encode(['error' => 'Unable to fetch products. Please try again later.']);
}
exit;
?>
