<?php
http_response_code(404);
$seo_title = 'Page Not Found — AURA Luxury';
$seo_description = 'The page you are looking for does not exist or has been moved.';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding:120px 24px; text-align:center;">
    <div style="font-size:6rem; font-weight:200; color:var(--gold); line-height:1; margin-bottom:16px;">404</div>
    <h2 style="font-weight:300; margin-bottom:12px;">Page Not Found</h2>
    <p style="color:var(--text-secondary); max-width:480px; margin:0 auto 32px;">
        The page you're looking for doesn't exist or has been moved.
        Perhaps our curated collections will guide you.
    </p>
    <a href="index.php" class="btn" style="margin-right:12px;">
        <i class="fa-solid fa-arrow-left"></i> Back to Home
    </a>
    <a href="shop.php" class="btn btn-outline">
        Browse Collections
    </a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
