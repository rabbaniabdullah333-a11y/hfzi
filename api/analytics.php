<?php
/**
 * Analytics Page View API — AURA Luxury v3.0
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}
$page = substr(trim((string)($_POST['page'] ?? 'unknown')), 0, 190);
$rawIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$ip = filter_var($rawIp, FILTER_VALIDATE_IP) ? $rawIp : '0.0.0.0';
$ua   = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
$ref  = $_SERVER['HTTP_REFERER'] ?? 'Direct';
try {
    $stmt = $pdo->prepare("INSERT INTO analytics_traffic (ip_address, page_viewed, referrer, user_agent, session_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$ip, $page, $ref, $ua, session_id()]);
    echo json_encode(['success'=>true]);
} catch (\Exception $e) { echo json_encode(['success'=>false]); }
