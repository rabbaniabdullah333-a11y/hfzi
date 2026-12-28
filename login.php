<?php
/**
 * Standalone Admin Login Gateway
 */
require_once __DIR__ . '/../config/config.php';

// Redirect if already logged in as Admin
if (is_logged_in() && is_admin()) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    // Simple session rate limiter (5 failed attempts -> 60s lockout)
    $lockUntil = (int)($_SESSION['admin_login_lock_until'] ?? 0);
    // CSRF check
    $csrf_token = $_POST['csrf_token'] ?? '';
    if ($lockUntil > time()) {
        $wait = $lockUntil - time();
        $error = "Too many failed attempts. Please wait {$wait} seconds before trying again.";
    } elseif (!verify_csrf_token($csrf_token)) {
        $error = 'Security check failed. Please refresh and retry.';
    } else {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';

        if (!$email || empty($password)) {
            $error = 'Please enter a valid administrator email and password.';
        } else {
            try {
                // Fetch administrator
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' AND status = 'active' LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    unset($_SESSION['admin_login_attempts'], $_SESSION['admin_login_lock_until']);
                    session_regenerate_id(true);
                    // Start Admin session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_email'] = $user['email'];

                    // Record login session history
                    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
                    $sess_id = session_id();

                    $log_stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent) VALUES (?, ?, ?, ?)");
                    $log_stmt->execute([$user['id'], $sess_id, $ip, $ua]);

                    header("Location: index.php");
                    exit;
                } else {
                    $_SESSION['admin_login_attempts'] = (int)($_SESSION['admin_login_attempts'] ?? 0) + 1;
                    if ($_SESSION['admin_login_attempts'] >= 5) {
                        $_SESSION['admin_login_lock_until'] = time() + 60;
                        $_SESSION['admin_login_attempts'] = 0;
                    }
                    $error = 'Incorrect administrator credentials or access blocked.';
                }
            } catch (\Exception $e) {
                error_log("Admin Login error: " . $e->getMessage());
                $error = 'System database issue. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rabbani Zone — Admin Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="login-page">

<div class="admin-login-box">
    <div class="login-brand">
        <div style="width:56px;height:56px;border-radius:14px;background:linear-gradient(135deg,#d4af37,#b8962f);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-weight:700;font-size:1.4rem;color:#1a1d23;font-family:var(--font-display);">RZ</div>
        <h2>Rabbani Zone</h2>
        <p>Administrator Portal</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

        <div class="form-group">
            <label for="admin_email">Email</label>
            <input type="email" id="admin_email" name="email" required autocomplete="email" placeholder="admin@example.com">
        </div>

        <div class="form-group" style="margin-bottom:24px;">
            <label for="admin_password">Password</label>
            <input type="password" id="admin_password" name="password" required autocomplete="current-password" placeholder="••••••••">
        </div>

        <button type="submit" name="login" class="btn-primary">Sign In</button>
    </form>

    <div class="login-footer">
        <a href="../index.php"><i class="fa-solid fa-arrow-left"></i> Back to Store</a>
    </div>
</div>

</body>
</html>
