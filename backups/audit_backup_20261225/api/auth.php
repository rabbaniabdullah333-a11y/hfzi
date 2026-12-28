<?php
/**
 * AJAX API: Authentication Gateway (Login & Register)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if ($action === 'login') {
        if (!$email || empty($password)) {
            $response['message'] = 'Please enter a valid email and password.';
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                // Synchronize PHP session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_email'] = $user['email'];

                // Record session
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
                $sess_id = session_id();

                $log_stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent) VALUES (?, ?, ?, ?)");
                $log_stmt->execute([$user['id'], $sess_id, $ip, $ua]);

                $response['success'] = true;
                $response['token'] = 'auth_token_' . bin2hex(random_bytes(16));
                $response['user'] = [
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ];
                $response['message'] = 'Login successful.';
            } else {
                $response['message'] = 'Incorrect email or password.';
            }
        } catch (\Exception $e) {
            error_log("API Auth Login error: " . $e->getMessage());
            $response['message'] = 'System database issue. Please try again.';
        }
    } elseif ($action === 'register') {
        $name = sanitize($_POST['name'] ?? '');

        if (empty($name) || !$email || empty($password)) {
            $response['message'] = 'Please fill in all fields correctly.';
            echo json_encode($response);
            exit;
        }

        if (strlen($password) < 6) {
            $response['message'] = 'Password must be at least 6 characters long.';
            echo json_encode($response);
            exit;
        }

        try {
            // Check email uniqueness
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $response['message'] = 'This email address is already registered.';
                echo json_encode($response);
                exit;
            }

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'customer', 'active')");
            $stmt->execute([$name, $email, $hashed_password]);

            $response['success'] = true;
            $response['message'] = 'Registration successful.';
        } catch (\Exception $e) {
            error_log("API Auth Register error: " . $e->getMessage());
            $response['message'] = 'System database issue. Please try again.';
        }
    } else {
        $response['message'] = 'Authentication action not supported.';
    }
}

echo json_encode($response);
exit;
?>
