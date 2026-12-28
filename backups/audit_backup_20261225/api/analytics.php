<?php
/**
 * Analytics Page View API — AURA Luxury v3.0
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { exit; }
$page = sanitize($_POST['page'] ?? 'unknown');
$ip   = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')[0];
$ua   = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
$ref  = $_SERVER['HTTP_REFERER'] ?? 'Direct';
try {
    $stmt = $pdo->prepare("INSERT INTO analytics_traffic (ip_address, page_viewed, referrer, user_agent, session_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$ip, $page, $ref, $ua, session_id()]);
    echo json_encode(['success'=>true]);
} catch (\Exception $e) { echo json_encode(['success'=>false]); }
