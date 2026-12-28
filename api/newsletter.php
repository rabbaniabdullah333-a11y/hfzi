<?php
/**
 * Newsletter Subscribe API — AURA Luxury v3.0
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit; }
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
if (!$email) { echo json_encode(['success'=>false,'message'=>'Please enter a valid email address.']); exit; }
try {
    $check = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = ? LIMIT 1");
    $check->execute([$email]);
    if ($check->fetch()) { echo json_encode(['success'=>true,'message'=>'You are already subscribed!']); exit; }
    $pdo->prepare("INSERT INTO newsletter_subscribers (email) VALUES (?)")->execute([$email]);
    echo json_encode(['success'=>true,'message'=>'Welcome to our inner circle!']);
} catch (\Exception $e) {
    error_log('Newsletter subscribe error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Subscription failed. Please try again.']);
}
