<?php
/**
 * Live Search API — AURA Luxury v3.0
 * GET /api/search.php?q=query
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode(['products' => []]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, name, slug, image_path, price, sale_price
        FROM products
        WHERE status = 'active'
          AND (name LIKE ? OR description LIKE ? OR short_description LIKE ?)
        ORDER BY is_featured DESC, id DESC
        LIMIT 8
    ");
    $like = '%' . $q . '%';
    $stmt->execute([$like, $like, $like]);
    $results = $stmt->fetchAll();
    echo json_encode(['products' => $results]);
} catch (\Exception $e) {
    echo json_encode(['products' => [], 'error' => 'Search unavailable']);
}
