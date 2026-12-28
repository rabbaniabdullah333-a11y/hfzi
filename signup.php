<?php
/**
 * Customer Registration — LUXE SHOP
 */
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Please refresh and try again.';
    } else {
        $name         = sanitize($_POST['name'] ?? '');
        $email        = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password     = $_POST['password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';
        if (empty($name) || !$email || empty($password)) {
            $error = 'Please fill in all fields.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm_pass) {
            $error = 'Passwords do not match.';
        } else {
            try {
                $c = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $c->execute([$email]);
                if ($c->fetch()) {
                    $error = 'This email address is already registered.';
                } else {
                    $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,'customer','active')")
                        ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    $success = 'Account created successfully! You can now log in.';
                }
            } catch (\Exception $e) {
                $error = 'System error. Please try again.';
            }
        }
    }
}

$seo_title = 'Create Account — ' . ($site_name ?? 'Rabbani Zone');
$seo_description = 'Join ' . ($site_name ?? 'Rabbani Zone') . ' and unlock exclusive member pricing, early access to new collections, and personalized concierge services.';
$seo_robots = 'noindex, nofollow';
$seo_breadcrumbs = [['name' => 'Register', 'url' => 'signup.php']];
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="auth-bg">
        <img src="assets/images/brand_story.jpg" alt="" aria-hidden="true" loading="lazy" onerror="this.src='assets/images/hero_fallback.jpg'">
        <div class="auth-bg-overlay"></div>
    </div>
    <div class="auth-wrapper">
        <!-- Left Brand -->
        <div class="auth-brand-col">
            <div class="auth-brand-content">
                <a href="index.php" class="auth-logo">
                    <span class="font-accent" style="font-size:2rem;letter-spacing:8px;color:var(--gold);">AURA</span>
                    <span style="font-size:.5rem;letter-spacing:4px;text-transform:uppercase;color:var(--text-muted);display:block;margin-top:4px;">The Art of Excellence</span>
                </a>
                <h2 class="auth-brand-heading">Join the <em>AURA</em><br>Inner Circle</h2>
                <p class="auth-brand-text">Create your account to unlock exclusive member pricing, priority access to new collections, and personalised concierge services.</p>
                <div class="auth-brand-trust">
                    <div class="auth-trust-item"><i class="fa-solid fa-crown"></i><span>Exclusive VIP Member Deals</span></div>
                    <div class="auth-trust-item"><i class="fa-solid fa-bell"></i><span>Early Access to New Collections</span></div>
                    <div class="auth-trust-item"><i class="fa-solid fa-percent"></i><span>Birthday & Anniversary Offers</span></div>
                    <div class="auth-trust-item"><i class="fa-solid fa-shield-halved"></i><span>Secure & Private Account</span></div>
                </div>
            </div>
        </div>
        <!-- Right Form -->
        <div class="auth-form-col">
            <div class="auth-form-card glass-card">
                <div class="auth-form-header">
                    <h3>Create <em>Account</em></h3>
                    <p>Join thousands of AURA collectors worldwide</p>
                </div>
                <?php if (!empty($error)): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success); ?>
                    <div style="margin-top:12px;"><a href="login.php" class="btn btn-solid btn-sm">Login Now <i class="fa-solid fa-arrow-right"></i></a></div>
                </div>
                <?php else: ?>
                <form action="signup.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="form-group">
                        <label for="su_name">Full Name</label>
                        <div class="input-icon-wrap">
                            <i class="fa-solid fa-user"></i>
                            <input type="text" id="su_name" name="name" required autocomplete="name" placeholder="Your full name" value="<?php echo htmlspecialchars((string)($name ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="su_email">Email Address</label>
                        <div class="input-icon-wrap">
                            <i class="fa-solid fa-envelope"></i>
                            <input type="email" id="su_email" name="email" required autocomplete="email" placeholder="your@email.com" value="<?php echo htmlspecialchars((string)($email ?: ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="su_pass">Password</label>
                            <div class="input-icon-wrap">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" id="su_pass" name="password" required minlength="6" autocomplete="new-password" placeholder="Min 6 characters">
                                <button type="button" class="input-eye-btn" aria-label="Toggle password visibility" onclick="var i=document.getElementById('su_pass');i.type=i.type==='password'?'text':'password';this.innerHTML=i.type==='password'?'<i class=\'fa-solid fa-eye\'></i>':'<i class=\'fa-solid fa-eye-slash\'></i>'"><i class="fa-solid fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="su_conf">Confirm Password</label>
                            <div class="input-icon-wrap">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" id="su_conf" name="confirm_password" required minlength="6" autocomplete="new-password" placeholder="Repeat password">
                            </div>
                        </div>
                    </div>
                    <label class="auth-remember" style="margin-bottom:20px;">
                        <input type="checkbox" required> I agree to the <a href="faq.php" style="color:var(--gold);">Store Policies &amp; Terms</a>
                    </label>
                    <button type="submit" name="signup" class="btn btn-solid btn-full auth-submit-btn">
                        <i class="fa-solid fa-user-plus"></i> Create My Account
                    </button>
                </form>
                <?php endif; ?>
                <p class="auth-switch" style="margin-top:20px;">Already have an account? <a href="login.php">Sign In <i class="fa-solid fa-arrow-right"></i></a></p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
