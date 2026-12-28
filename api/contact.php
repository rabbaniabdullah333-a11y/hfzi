<?php
/**
 * AJAX API: Contact Submission Form Handler
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Enforce CSRF token validation (prevents bypass by omitting token)
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        http_response_code(403);
        $response['message'] = 'Security verification failed. Please refresh the page and try again.';
        echo json_encode($response);
        exit;
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if (empty($name) || empty($email) || empty($message)) {
        $response['message'] = 'Please complete all required fields (Name, Email, Message).';
        echo json_encode($response);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Please provide a valid email address.';
        echo json_encode($response);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO contact_submissions (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $subject, $message]);
        
        $response['success'] = true;
        $response['message'] = 'Message received successfully.';
    } catch (\Exception $e) {
        error_log("Contact submit error: " . $e->getMessage());
        http_response_code(500);
        $response['message'] = 'Server issue registering message. Please try again.';
    }
}

echo json_encode($response);
exit;
?>
