<?php
/**
 * Website Configuration, Banner, and Video Slider Settings Panel
 * Exact Replication of Reference Designs for Global System Parameters & Banners Management
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';
$current_tab = sanitize($_GET['tab'] ?? ($_POST['tab'] ?? 'parameters'));
if (!empty($_GET['edit'])) {
    $current_tab = 'edit_banner';
}

// Handle settings configuration submit, banner additions, and video actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    
    // CSRF check
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'Security check failed. Token mismatch.';
        $message_type = 'error';
    } else {
        // TAB 1: General Website configs (Global System Parameters — store raw trimmed text; escape on output!)
        if ($action === 'update_general') {
            $site_name = trim((string)($_POST['site_name'] ?? ''));
            $site_email = trim((string)($_POST['site_email'] ?? ''));
            $site_phone = trim((string)($_POST['site_phone'] ?? ''));
            $site_address = trim((string)($_POST['site_address'] ?? ''));
            $currency = trim((string)($_POST['currency'] ?? 'RS'));
            $meta_title = trim((string)($_POST['meta_title'] ?? ''));
            $meta_description = trim((string)($_POST['meta_description'] ?? ''));
            $robots_txt = (string)($_POST['robots_txt'] ?? '');

            try {
                if (!empty($site_email) && !filter_var($site_email, FILTER_VALIDATE_EMAIL)) {
                    throw new \Exception('Please enter a valid site email address.');
                }
                $stmt = $pdo->prepare("UPDATE settings SET site_name = ?, site_email = ?, site_phone = ?, site_address = ?, currency = ?, meta_title = ?, meta_description = ?, robots_txt = ? WHERE id = 1");
                $stmt->execute([$site_name, $site_email, $site_phone, $site_address, $currency, $meta_title, $meta_description, $robots_txt]);
                $message = 'Global System Parameters saved successfully!';
                $current_tab = 'parameters';
            } catch (\Exception $e) {
                error_log('Settings update error: ' . $e->getMessage());
                $message = 'Error updating settings: ' . $e->getMessage();
                $message_type = 'error';
            }
        }
        // TAB 2: Banner additions
        else if ($action === 'create_banner') {
            $title = sanitize($_POST['title'] ?? '');
            $subtitle = sanitize($_POST['subtitle'] ?? '');
            $link_url = sanitize($_POST['link_url'] ?? '#');
            $sort_order = intval($_POST['sort_order'] ?? 0);
            $current_tab = 'banners';
            
            try {
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['image']['tmp_name'];
                    if ($_FILES['image']['size'] > MAX_UPLOAD_SIZE) {
                        throw new \Exception('Banner image exceeds the maximum allowed upload size.');
                    }
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $file_mime = $finfo->file($file_tmp);
                    $mime_ext_map = [
                        'image/jpeg' => 'jpg',
                        'image/pjpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        'image/gif' => 'gif',
                        'image/avif' => 'avif',
                    ];

                    if (isset($mime_ext_map[$file_mime]) && @getimagesize($file_tmp) !== false) {
                        $safe_ext = $mime_ext_map[$file_mime];
                        $new_filename = 'banner_' . bin2hex(random_bytes(10)) . '.' . $safe_ext;

                        if (!is_dir(UPLOAD_DIR . 'banners')) {
                            @mkdir(UPLOAD_DIR . 'banners', 0755, true);
                        }

                        if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'banners/' . $new_filename)) {
                            $image_path = 'uploads/banners/' . $new_filename;
                            
                            $stmt = $pdo->prepare("INSERT INTO banners (title, subtitle, image_path, link_url, sort_order, status) VALUES (?, ?, ?, ?, ?, 'active')");
                            $stmt->execute([$title, $subtitle, $image_path, $link_url, $sort_order]);
                            $message = 'New banner created successfully!';
                        } else {
                            throw new \Exception("Failed to save banner image to disk. Check uploads/banners folder permissions.");
                        }
                    } else {
                        throw new \Exception("Invalid banner image format. Allowed formats: JPG, PNG, WEBP, GIF, AVIF (SVG disabled for XSS safety).");
                    }
                } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $err = $_FILES['image']['error'];
                    $err_msgs = [
                        UPLOAD_ERR_INI_SIZE   => 'Image file exceeds PHP upload_max_filesize limit.',
                        UPLOAD_ERR_FORM_SIZE  => 'Image file exceeds form MAX_FILE_SIZE limit.',
                        UPLOAD_ERR_PARTIAL    => 'Image file was only partially uploaded.',
                        UPLOAD_ERR_NO_TMP_DIR => 'Server missing temporary upload directory.',
                        UPLOAD_ERR_CANT_WRITE => 'Server failed to write file to disk.',
                        UPLOAD_ERR_EXTENSION  => 'A PHP extension blocked the file upload.',
                    ];
                    throw new \Exception($err_msgs[$err] ?? "File upload error code: $err");
                } else {
                    throw new \Exception("Banner image file is required.");
                }
            } catch (\Exception $e) {
                $message = $e->getMessage();
                $message_type = 'error';
            }
        }
        // Update banner
        else if ($action === 'update_banner') {
            $banner_id = intval($_POST['banner_id'] ?? 0);
            $title = sanitize($_POST['title'] ?? '');
            $subtitle = sanitize($_POST['subtitle'] ?? '');
            $link_url = sanitize($_POST['link_url'] ?? '#');
            $sort_order = intval($_POST['sort_order'] ?? 0);
            $current_tab = 'edit_banner';
            $_GET['edit'] = $banner_id;

            try {
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['image']['tmp_name'];
                    if ($_FILES['image']['size'] > MAX_UPLOAD_SIZE) {
                        throw new \Exception('Banner image exceeds the maximum allowed upload size.');
                    }
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $file_mime = $finfo->file($file_tmp);
                    $mime_ext_map = [
                        'image/jpeg' => 'jpg',
                        'image/pjpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        'image/gif' => 'gif',
                        'image/avif' => 'avif',
                    ];

                    if (isset($mime_ext_map[$file_mime]) && @getimagesize($file_tmp) !== false) {
                        $safe_ext = $mime_ext_map[$file_mime];
                        $new_filename = 'banner_' . bin2hex(random_bytes(10)) . '.' . $safe_ext;

                        if (!is_dir(UPLOAD_DIR . 'banners')) {
                            @mkdir(UPLOAD_DIR . 'banners', 0755, true);
                        }

                        if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'banners/' . $new_filename)) {
                            $image_path = 'uploads/banners/' . $new_filename;
                            
                            // Delete old image file
                            $old_stmt = $pdo->prepare("SELECT image_path FROM banners WHERE id = ?");
                            $old_stmt->execute([$banner_id]);
                            $old_img = $old_stmt->fetchColumn();
                            if ($old_img && strpos($old_img, 'uploads/banners/') === 0 && file_exists(__DIR__ . '/../' . $old_img)) {
                                @unlink(__DIR__ . '/../' . $old_img);
                            }

                            $stmt = $pdo->prepare("UPDATE banners SET title = ?, subtitle = ?, image_path = ?, link_url = ?, sort_order = ? WHERE id = ?");
                            $stmt->execute([$title, $subtitle, $image_path, $link_url, $sort_order, $banner_id]);
                            $message = 'Banner updated successfully!';
                        }
                    } else {
                        throw new \Exception("Invalid banner image format. Allowed: JPG, PNG, WEBP, GIF, AVIF.");
                    }
                } else {
                    $stmt = $pdo->prepare("UPDATE banners SET title = ?, subtitle = ?, link_url = ?, sort_order = ? WHERE id = ?");
                    $stmt->execute([$title, $subtitle, $link_url, $sort_order, $banner_id]);
                    $message = 'Banner updated successfully!';
                }
            } catch (\Exception $e) {
                $message = 'Error updating banner: ' . $e->getMessage();
                $message_type = 'error';
            }
        }
        // Delete banner
        else if ($action === 'delete_banner') {
            $banner_id = intval($_POST['banner_id'] ?? 0);
            $current_tab = 'banners';
            try {
                $file_stmt = $pdo->prepare("SELECT image_path FROM banners WHERE id = ?");
                $file_stmt->execute([$banner_id]);
                $filename = $file_stmt->fetchColumn();
                if ($filename && file_exists(__DIR__ . '/../' . $filename)) {
                    unlink(__DIR__ . '/../' . $filename);
                }

                $stmt = $pdo->prepare("DELETE FROM banners WHERE id = ?");
                $stmt->execute([$banner_id]);
                $message = 'Banner removed successfully!';
            } catch (\Exception $e) {
                $message = 'Error deleting banner.';
                $message_type = 'error';
            }
        }
        // TAB 3: Video additions
        else if ($action === 'create_video') {
            $title = sanitize($_POST['title'] ?? '');
            $current_tab = 'videos';
            
            try {
                if (isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['video']['tmp_name'];
                    $file_mime = mime_content_type($file_tmp);

                    if (in_array($file_mime, ALLOWED_VIDEO_TYPES)) {
                        $ext = pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION);
                        $new_filename = 'promo_' . bin2hex(random_bytes(10)) . '.' . $ext;

                        if (!is_dir(UPLOAD_DIR . 'videos')) {
                            mkdir(UPLOAD_DIR . 'videos', 0777, true);
                        }

                        if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'videos/' . $new_filename)) {
                            $video_path = 'uploads/videos/' . $new_filename;

                            $stmt = $pdo->prepare("INSERT INTO videos (title, video_path) VALUES (?, ?)");
                            $stmt->execute([$title, $video_path]);
                            $message = 'Showcase video added successfully!';
                        }
                    } else {
                        throw new \Exception("Invalid showcase video format.");
                    }
                } else {
                    throw new \Exception("Video file is required.");
                }
            } catch (\Exception $e) {
                $message = $e->getMessage();
                $message_type = 'error';
            }
        }
        // Delete video
        else if ($action === 'delete_video') {
            $video_id = intval($_POST['video_id'] ?? 0);
            $current_tab = 'videos';
            try {
                $file_stmt = $pdo->prepare("SELECT video_path FROM videos WHERE id = ?");
                $file_stmt->execute([$video_id]);
                $filename = $file_stmt->fetchColumn();
                if ($filename && file_exists(__DIR__ . '/../' . $filename)) {
                    unlink(__DIR__ . '/../' . $filename);
                }

                $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
                $stmt->execute([$video_id]);
                $message = 'Showcase video removed successfully!';
            } catch (\Exception $e) {
                $message = 'Error deleting video.';
                $message_type = 'error';
            }
        }
    }
}

// Reload site settings
$set_stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1 LIMIT 1");
$set_stmt->execute();
$settings = $set_stmt->fetch();

// Fetch banners list
$banners = $pdo->query("SELECT * FROM banners ORDER BY sort_order ASC, id ASC")->fetchAll();

// Determine banner for editing
$edit_b_id = intval($_GET['edit'] ?? 0);
$edit_b_data = null;
if ($edit_b_id > 0) {
    foreach ($banners as $bn) {
        if ($bn['id'] == $edit_b_id) { $edit_b_data = $bn; break; }
    }
}
if (!$edit_b_data && !empty($banners)) {
    $edit_b_data = $banners[0];
}
if (!$edit_b_data) {
    $edit_b_data = [
        'id' => 0,
        'title' => 'Banner Title',
        'subtitle' => 'Subtitle Description',
        'link_url' => 'https://example.com',
        'sort_order' => 1,
        'image_path' => ''
    ];
}

// Fetch videos list
$videos = $pdo->query("SELECT * FROM videos ORDER BY id DESC")->fetchAll();
?>

<!-- ============================================================
     TOP SUB-NAVIGATION TABS (SETTINGS & CONTENT SUITE)
     ============================================================ -->
<div class="settings-nav-bar">
    <a href="?tab=parameters" class="settings-nav-btn <?php echo $current_tab === 'parameters' ? 'active' : ''; ?>">
        <i class="fa-solid fa-sliders"></i> Global System Parameters
    </a>
    <a href="?tab=banners" class="settings-nav-btn <?php echo $current_tab === 'banners' ? 'active' : ''; ?>">
        <i class="fa-solid fa-images"></i> Banners Management
    </a>
    <a href="?tab=edit_banner" class="settings-nav-btn <?php echo $current_tab === 'edit_banner' ? 'active' : ''; ?>">
        <i class="fa-solid fa-pen-to-square"></i> Edit Banner Slide
    </a>
    <a href="?tab=videos" class="settings-nav-btn <?php echo $current_tab === 'videos' ? 'active' : ''; ?>">
        <i class="fa-solid fa-video"></i> Brand Promo Videos
    </a>
    <a href="theme.php" class="settings-nav-btn" style="margin-left:auto; border-color:rgba(255,184,0,0.3); color:#ffb800;">
        <i class="fa-solid fa-wand-magic-sparkles"></i> Theme Studio <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:0.7rem; margin-left:4px;"></i>
    </a>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>" style="border-radius:12px; margin-bottom:24px;">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- ============================================================
     SECTION 1: GLOBAL SYSTEM PARAMETERS (EXACT IMAGE 3 REPLICATION)
     ============================================================ -->
<div id="sectionParameters" style="display: <?php echo $current_tab === 'parameters' ? 'block' : 'none'; ?>;">
    <div class="gsp-container">
        <!-- Curved Ambient Flare Sweep Accent -->
        <div class="gsp-sweep-flare"></div>

        <!-- Header -->
        <div class="gsp-header">
            <div style="display:flex; align-items:center; gap:16px;">
                <div class="gsp-gear-badge">
                    <i class="fa-solid fa-gear"></i>
                </div>
                <div>
                    <h1 class="gsp-title">Global System <span class="text-orange">Parameters</span></h1>
                    <p class="gsp-subtitle">Configure your store settings and SEO metadata</p>
                </div>
            </div>

            <div style="display:flex; align-items:center; gap:14px;">
                <div class="gsp-status-pill">
                    <i class="fa-solid fa-circle-check"></i> System Ready
                </div>
                <button type="button" onclick="location.reload()" class="gsp-close-btn" title="Refresh">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <form action="settings.php?tab=parameters" method="POST" id="globalParamsForm">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update_general">
            <input type="hidden" name="tab" value="parameters">

            <!-- Card 1: Store Information -->
            <div class="gsp-card">
                <div class="gsp-card-header">
                    <div style="display:flex; align-items:center; gap:14px;">
                        <div class="gsp-section-icon-box">
                            <i class="fa-solid fa-shop"></i>
                        </div>
                        <div>
                            <h3 class="gsp-section-title">Store Information</h3>
                            <p class="gsp-section-sub">Your basic store details</p>
                        </div>
                    </div>

                    <!-- 3D Storefront Artwork Matching Screenshot -->
                    <div class="gsp-store-art" title="Luxury Storefront">
                        <svg width="110" height="74" viewBox="0 0 120 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="roofGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#ff7700" />
                                    <stop offset="25%" stop-color="#ffffff" />
                                    <stop offset="50%" stop-color="#ff7700" />
                                    <stop offset="75%" stop-color="#ffffff" />
                                    <stop offset="100%" stop-color="#ff7700" />
                                </linearGradient>
                                <filter id="glowStore" x="-20%" y="-20%" width="140%" height="140%">
                                    <feDropShadow dx="0" dy="6" stdDeviation="8" flood-color="#ff9900" flood-opacity="0.4" />
                                </filter>
                            </defs>
                            <!-- Building Base -->
                            <rect x="20" y="32" width="80" height="42" rx="4" fill="#1b2130" stroke="#334155" stroke-width="1.5" filter="url(#glowStore)" />
                            <!-- Warm Interior Windows -->
                            <rect x="28" y="44" width="20" height="24" rx="2" fill="#ffd166" />
                            <rect x="72" y="44" width="20" height="24" rx="2" fill="#ffd166" />
                            <!-- Store Door -->
                            <rect x="52" y="42" width="16" height="32" rx="2" fill="#ffaa00" opacity="0.8" />
                            <circle cx="64" cy="58" r="1.5" fill="#000" />
                            <!-- Striped Awning Roof -->
                            <path d="M14 32 L22 18 L98 18 L106 32 Z" fill="url(#roofGrad)" />
                            <path d="M14 32 Q19 36 24 32 Q29 36 34 32 Q39 36 44 32 Q49 36 54 32 Q59 36 64 32 Q69 36 74 32 Q79 36 84 32 Q89 36 94 32 Q99 36 106 32" stroke="#ff7700" stroke-width="2" fill="#ff7700" />
                        </svg>
                    </div>
                </div>

                <div class="gsp-grid-2">
                    <!-- Store Name * -->
                    <div class="gsp-field">
                        <label class="gsp-label">
                            <i class="fa-solid fa-store" style="color:#ff8c00; margin-right:4px;"></i> Store Name <span class="req-star">*</span>
                        </label>
                        <div class="gsp-input-wrap">
                            <i class="fa-solid fa-shop gsp-inner-icon"></i>
                            <input type="text" name="site_name" id="siteNameInput" value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>" required class="gsp-input" placeholder="pktrend">
                        </div>
                    </div>

                    <!-- Store Currency * -->
                    <div class="gsp-field">
                        <label class="gsp-label">
                            <i class="fa-solid fa-coins" style="color:#ff8c00; margin-right:4px;"></i> Store Currency <span class="req-star">*</span>
                        </label>
                        <div class="gsp-input-wrap">
                            <div class="gsp-curr-badge">Rs</div>
                            <select name="currency" id="siteCurrencyInput" class="gsp-input gsp-select-styled">
                                <option value="RS" <?php echo ($settings['currency'] ?? '') === 'RS' ? 'selected' : ''; ?>>Rs - Pakistani Rupee</option>
                                <option value="$" <?php echo ($settings['currency'] ?? '') === '$' ? 'selected' : ''; ?>>$ - US Dollar</option>
                                <option value="PKR" <?php echo ($settings['currency'] ?? '') === 'PKR' ? 'selected' : ''; ?>>PKR - Pakistani Rupee</option>
                                <option value="AED" <?php echo ($settings['currency'] ?? '') === 'AED' ? 'selected' : ''; ?>>AED - UAE Dirham</option>
                                <option value="EUR" <?php echo ($settings['currency'] ?? '') === 'EUR' ? 'selected' : ''; ?>>€ - Euro</option>
                                <option value="GBP" <?php echo ($settings['currency'] ?? '') === 'GBP' ? 'selected' : ''; ?>>£ - British Pound</option>
                            </select>
                            <i class="fa-solid fa-chevron-down gsp-arrow"></i>
                        </div>
                    </div>
                </div>

                <div class="gsp-grid-2" style="margin-top:16px;">
                    <!-- Client Care Email * -->
                    <div class="gsp-field">
                        <label class="gsp-label">
                            <i class="fa-solid fa-envelope" style="color:#ff8c00; margin-right:4px;"></i> Client Care Email <span class="req-star">*</span>
                        </label>
                        <div class="gsp-input-wrap">
                            <i class="fa-solid fa-envelope gsp-inner-icon"></i>
                            <input type="email" name="site_email" id="siteEmailInput" value="<?php echo htmlspecialchars($settings['site_email'] ?? ''); ?>" required class="gsp-input" placeholder="pkrendz333@gmail.com">
                        </div>
                    </div>

                    <!-- Client Care Phone * -->
                    <div class="gsp-field">
                        <label class="gsp-label">
                            <i class="fa-solid fa-phone" style="color:#ff8c00; margin-right:4px;"></i> Client Care Phone <span class="req-star">*</span>
                        </label>
                        <div class="gsp-input-wrap">
                            <i class="fa-solid fa-phone gsp-inner-icon"></i>
                            <input type="text" name="site_phone" id="sitePhoneInput" value="<?php echo htmlspecialchars($settings['site_phone'] ?? ''); ?>" required class="gsp-input" placeholder="03477128889">
                        </div>
                    </div>
                </div>

                <!-- Physical Address Location -->
                <div class="gsp-field" style="margin-top:16px;">
                    <label class="gsp-label">
                        <i class="fa-solid fa-location-dot" style="color:#ff8c00; margin-right:4px;"></i> Physical Address Location
                    </label>
                    <div class="gsp-input-wrap">
                        <i class="fa-solid fa-location-dot gsp-inner-icon"></i>
                        <input type="text" name="site_address" id="siteAddressInput" value="<?php echo htmlspecialchars($settings['site_address'] ?? ''); ?>" class="gsp-input" placeholder="Islamabad, Pakistan">
                        <i class="fa-solid fa-map gsp-right-icon" title="Map Location"></i>
                    </div>
                </div>
            </div>

            <!-- Card 2: SEO Metadata Specifications -->
            <div class="gsp-card">
                <div class="gsp-card-header">
                    <div style="display:flex; align-items:center; gap:14px;">
                        <div class="gsp-section-icon-box" style="color:#ff8c00;">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </div>
                        <div>
                            <h3 class="gsp-section-title">SEO Metadata Specifications</h3>
                            <p class="gsp-section-sub">Improve your store's SEO and search visibility</p>
                        </div>
                    </div>

                    <!-- 3D SEO Badge Artwork with Magnifier & Upward Bar Graph -->
                    <div class="gsp-seo-art" title="SEO Performance">
                        <svg width="110" height="74" viewBox="0 0 120 74" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="seoGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#ffb800" />
                                    <stop offset="100%" stop-color="#ff6600" />
                                </linearGradient>
                            </defs>
                            <!-- SEO Circular Badge -->
                            <circle cx="40" cy="36" r="22" fill="#0d111a" stroke="url(#seoGrad)" stroke-width="2.5" />
                            <text x="40" y="42" font-family="'Inter', sans-serif" font-weight="900" font-size="12" fill="#ffffff" text-anchor="middle">SEO</text>
                            <line x1="56" y1="52" x2="70" y2="66" stroke="#ffaa00" stroke-width="4.5" stroke-linecap="round" />
                            <!-- Bar Chart with Growth Arrow -->
                            <rect x="74" y="44" width="7" height="18" rx="1.5" fill="#ff9900" />
                            <rect x="85" y="34" width="7" height="28" rx="1.5" fill="#ffaa00" />
                            <rect x="96" y="24" width="7" height="38" rx="1.5" fill="#ffcc00" />
                            <!-- Upward Growth Arrow -->
                            <path d="M72 40 L90 22 L106 14" stroke="#ffb800" stroke-width="2.5" stroke-linecap="round" fill="none" />
                            <path d="M98 14 L106 14 L106 22" fill="#ffb800" />
                        </svg>
                    </div>
                </div>

                <!-- Default Title Meta Tag -->
                <div class="gsp-field">
                    <label class="gsp-label">
                        <i class="fa-solid fa-tag" style="color:#ff8c00; margin-right:4px;"></i> Default Title Meta Tag
                    </label>
                    <div class="gsp-input-wrap">
                        <i class="fa-regular fa-envelope gsp-inner-icon"></i>
                        <input type="text" name="meta_title" id="metaTitleInput" maxlength="70" oninput="updateTitleCount(this)" value="<?php echo htmlspecialchars($settings['meta_title'] ?? ''); ?>" required class="gsp-input" placeholder="Pktrendz - Premium Luxury Timepieces & High Jewelry">
                        <div class="gsp-counter" id="titleCount">58/70</div>
                    </div>
                </div>

                <!-- Default Description Meta Tag -->
                <div class="gsp-field" style="margin-top:16px;">
                    <label class="gsp-label">
                        <i class="fa-solid fa-file-lines" style="color:#ff8c00; margin-right:4px;"></i> Default Description Meta Tag
                    </label>
                    <div class="gsp-textarea-wrap">
                        <i class="fa-solid fa-file-lines gsp-inner-icon-textarea"></i>
                        <textarea name="meta_description" id="metaDescInput" rows="2" maxlength="160" oninput="updateDescCount(this)" class="gsp-textarea" placeholder="Discover the finest collection of luxury Swiss watches and bespoke handcrafted diamond jewelry from Pktrendz."><?php echo htmlspecialchars($settings['meta_description'] ?? ''); ?></textarea>
                        <div class="gsp-counter" id="descCount">92/160</div>
                    </div>
                </div>

                <!-- Search Crawlers rules (Robots.txt) -->
                <div class="gsp-field" style="margin-top:16px;">
                    <label class="gsp-label">
                        <i class="fa-solid fa-robot" style="color:#ff8c00; margin-right:4px;"></i> Search Crawlers rules (Robots.txt)
                    </label>
                    <div class="gsp-code-box">
                        <textarea name="robots_txt" id="robotsTxtInput" rows="3" class="gsp-code-area"><?php echo htmlspecialchars($settings['robots_txt'] ?? "User-agent: *\nDisallow: /admin/\nDisallow: /api/"); ?></textarea>
                        <button type="button" class="gsp-copy-btn" onclick="copyRobotsTxt(this)">
                            <i class="fa-regular fa-copy"></i> Copy
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bottom Action Footer -->
            <div class="gsp-footer">
                <button type="button" class="gsp-btn-reset" onclick="resetParametersForm()">
                    <i class="fa-solid fa-rotate-left"></i> Reset
                </button>
                <button type="submit" class="gsp-btn-save">
                    <i class="fa-solid fa-floppy-disk"></i> Save Parameters <i class="fa-solid fa-arrow-right" style="font-size:0.8rem; margin-left:4px;"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================
     SECTION 2: BANNERS MANAGEMENT (EXACT IMAGE 2 REPLICATION)
     ============================================================ -->
<div id="sectionBanners" style="display: <?php echo $current_tab === 'banners' ? 'block' : 'none'; ?>;">
    
    <!-- 2A. Banners List & Creation View -->
    <div id="bannersListView" style="display: <?php echo empty($_GET['edit']) ? 'block' : 'none'; ?>;">
        <div class="bm-container">
            <!-- Curved Gold Accent Sweep -->
            <div class="bm-sweep-accent"></div>

            <!-- Header -->
            <div class="bm-header">
                <div style="display:flex; align-items:center; gap:16px;">
                    <div class="bm-header-icon">
                        <i class="fa-solid fa-images"></i>
                        <span class="bm-icon-plus">+</span>
                    </div>
                    <h1 class="bm-title">BANNERS <span class="text-orange">MANAGEMENT</span></h1>
                </div>
            </div>

            <!-- Creation Form Card -->
            <div class="bm-card">
                <form action="settings.php?tab=banners" method="POST" enctype="multipart/form-data" id="createBannerForm">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="create_banner">
                    <input type="hidden" name="tab" value="banners">

                    <!-- Row 1: Banner title & Subtitle description -->
                    <div class="bm-grid-2">
                        <div class="bm-field">
                            <label class="bm-label"><i class="fa-solid fa-tag" style="color:#ffb800; margin-right:6px;"></i> Banner title</label>
                            <div class="bm-input-wrap">
                                <span class="bm-font-icon">T</span>
                                <input type="text" name="title" required placeholder="e.g. Timeless Horology" class="bm-input">
                            </div>
                        </div>

                        <div class="bm-field">
                            <label class="bm-label"><i class="fa-solid fa-file-lines" style="color:#ffb800; margin-right:6px;"></i> Subtitle description</label>
                            <div class="bm-input-wrap">
                                <i class="fa-solid fa-bars-staggered bm-inner-icon" style="color:#94a3b8;"></i>
                                <input type="text" name="subtitle" placeholder="e.g. Handmade mechanical Swiss calibers" class="bm-input">
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Slider Image file & Slider link URL -->
                    <div class="bm-grid-2" style="margin-top:18px;">
                        <!-- Drag & Drop Slider Image File -->
                        <div class="bm-field">
                            <label class="bm-label"><i class="fa-solid fa-image" style="color:#ffb800; margin-right:6px;"></i> Slider Image file</label>
                            <div class="bm-dropzone" id="bannerDropzone" onclick="document.getElementById('bannerFileInput').click()">
                                <input type="file" name="image" id="bannerFileInput" required accept="image/*" style="display:none;" onchange="handleBannerFileSelect(this)">
                                
                                <div class="bm-dropzone-inner" id="dropzonePrompt">
                                    <i class="fa-solid fa-cloud-arrow-up bm-cloud-icon"></i>
                                    <button type="button" class="bm-btn-choose" onclick="event.stopPropagation(); document.getElementById('bannerFileInput').click()">Choose File</button>
                                    <div class="bm-drop-text">or drag and drop an image</div>
                                    <div class="bm-drop-sub">Recommended size: 1920 × 700 px</div>
                                </div>
                                
                                <div id="dropzonePreview" style="display:none; text-align:center; padding:10px;">
                                    <img id="dropzoneImgTag" src="" style="max-height:85px; border-radius:8px; border:1px solid rgba(255,184,0,0.3); margin-bottom:6px; box-shadow:0 4px 14px rgba(0,0,0,0.5);">
                                    <div id="dropzoneFileName" style="font-size:0.76rem; color:#ffb800; font-weight:600;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Slider Link URL -->
                        <div class="bm-field" style="display:flex; flex-direction:column; justify-content:flex-start;">
                            <label class="bm-label"><i class="fa-solid fa-link" style="color:#ffb800; margin-right:6px;"></i> Slider link URL</label>
                            <div class="bm-input-wrap">
                                <i class="fa-solid fa-link bm-inner-icon" style="color:#94a3b8;"></i>
                                <input type="text" name="link_url" placeholder="https://example.com" value="shop.php" class="bm-input">
                            </div>
                        </div>
                    </div>

                    <!-- Row 3: Sort priority & Create Button -->
                    <div style="display:flex; align-items:flex-end; justify-content:space-between; margin-top:20px; flex-wrap:wrap; gap:16px;">
                        <div class="bm-field" style="width:220px;">
                            <label class="bm-label"><i class="fa-solid fa-star" style="color:#ffb800; margin-right:6px;"></i> Sort priority</label>
                            <div class="bm-input-wrap">
                                <div class="bm-stepper-arrows">
                                    <i class="fa-solid fa-sort" style="color:#ffb800;"></i>
                                </div>
                                <input type="number" name="sort_order" value="0" class="bm-input" style="padding-left:14px;">
                            </div>
                        </div>

                        <button type="submit" class="bm-btn-create">
                            <i class="fa-solid fa-plus"></i> Create Banner
                        </button>
                    </div>
                </form>
            </div>

            <!-- Table Card Matching Screenshot -->
            <div class="bm-card bm-table-card">
                <div class="bm-table-wrap">
                    <table class="bm-table">
                        <thead>
                            <tr>
                                <th style="width:260px;"><i class="fa-solid fa-image" style="margin-right:6px;"></i> VISUAL</th>
                                <th><i class="fa-solid fa-list-ul" style="margin-right:6px;"></i> DETAILS</th>
                                <th style="width:220px; text-align:right;"><i class="fa-solid fa-bolt" style="margin-right:6px;"></i> ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($banners)): ?>
                                <tr><td colspan="3" style="text-align:center; padding:35px; color:#64748b;">No slider banners uploaded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($banners as $b): ?>
                                    <tr>
                                        <td>
                                            <img src="<?php echo BASE_URL . htmlspecialchars($b['image_path']); ?>" class="bm-thumb-img" onerror="this.src='../assets/images/banner_fallback.jpg'">
                                        </td>
                                        <td>
                                            <div class="bm-title-text"><?php echo htmlspecialchars($b['title']); ?></div>
                                            <?php if (!empty($b['subtitle'])): ?>
                                                <div class="bm-sub-text"><?php echo htmlspecialchars($b['subtitle']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:right;">
                                            <div style="display:inline-flex; align-items:center; gap:8px;">
                                                <a href="settings.php?tab=edit_banner&edit=<?php echo $b['id']; ?>" class="bm-btn-edit">
                                                    <i class="fa-solid fa-pen" style="font-size:0.75rem;"></i> Edit
                                                </a>
                                                <form action="settings.php?tab=banners" method="POST" style="margin:0; display:inline;" onsubmit="return confirm('Remove this banner slide?');">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="action" value="delete_banner">
                                                    <input type="hidden" name="banner_id" value="<?php echo $b['id']; ?>">
                                                    <input type="hidden" name="tab" value="banners">
                                                    <button type="submit" class="bm-btn-remove">
                                                        <i class="fa-solid fa-trash-can" style="font-size:0.75rem;"></i> Remove
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================
     SECTION 2B: DEDICATED EDIT BANNER SLIDE (EXACT IMAGE REPLICATION)
     ============================================================ -->
<div id="sectionEditBanner" style="display: <?php echo $current_tab === 'edit_banner' ? 'block' : 'none'; ?>;">
    <div id="editBannerSlideSection" class="eb-wrapper">
        <!-- Cyber-gold corner ambient rays and halftone lighting effects -->
        <div class="eb-corner-glow-tl"></div>
        <div class="eb-corner-glow-tr"></div>
        <div class="eb-corner-glow-bl"></div>
        <div class="eb-corner-glow-br"></div>

        <div class="eb-card">
            <!-- Header -->
            <div class="eb-header">
                <div style="display:flex; align-items:center; gap:16px;">
                    <div class="eb-header-icon">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h2 class="eb-title">Edit Banner Slide</h2>
                        <p class="eb-subtitle">Update your banner slide details</p>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <?php if (!empty($banners) && count($banners) > 1): ?>
                        <div class="eb-switcher-box" style="display:inline-flex; align-items:center; gap:8px;">
                            <span style="font-size:0.78rem; color:#94a3b8; font-weight:600;"><i class="fa-solid fa-layer-group" style="color:#ffb800; margin-right:4px;"></i> Slide:</span>
                            <select onchange="window.location.href='settings.php?tab=edit_banner&edit='+this.value" class="eb-select-slide">
                                <?php foreach ($banners as $bn): ?>
                                    <option value="<?php echo $bn['id']; ?>" <?php echo ($edit_b_data['id'] == $bn['id']) ? 'selected' : ''; ?>>
                                        #<?php echo $bn['id']; ?> - <?php echo htmlspecialchars($bn['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <a href="settings.php?tab=banners" class="eb-back-btn">
                        <i class="fa-solid fa-arrow-left"></i> Back to Banners
                    </a>
                </div>
            </div>

            <form action="settings.php?tab=edit_banner" method="POST" enctype="multipart/form-data" id="editBannerSlideForm" class="eb-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="update_banner">
                <input type="hidden" name="tab" value="edit_banner">
                <input type="hidden" name="banner_id" id="ebIdInput" value="<?php echo htmlspecialchars($edit_b_data['id'] ?? '0'); ?>">

                <!-- Field 1: Banner Title -->
                <div class="eb-field">
                    <label class="eb-label">
                        <i class="fa-solid fa-tag" style="color:#ffb800; margin-right:6px;"></i> Banner Title
                    </label>
                    <div class="eb-input-wrapper">
                        <button type="button" class="eb-clear-icon-btn" onclick="document.getElementById('ebTitleInput').value=''; document.getElementById('ebTitleInput').focus();" title="Clear text">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                        <input type="text" name="title" id="ebTitleInput" value="<?php echo htmlspecialchars($edit_b_data['title'] ?? ''); ?>" required placeholder="Banner Title" class="eb-input" style="padding-left:12px;">
                    </div>
                </div>

                <!-- Field 2: Subtitle Description -->
                <div class="eb-field" style="margin-top:20px;">
                    <label class="eb-label">
                        <i class="fa-solid fa-file-lines" style="color:#ffb800; margin-right:6px;"></i> Subtitle Description
                    </label>
                    <div class="eb-input-wrapper">
                        <input type="text" name="subtitle" id="ebSubtitleInput" value="<?php echo htmlspecialchars($edit_b_data['subtitle'] ?? ''); ?>" placeholder="Subtitle Description" class="eb-input" style="padding-left:16px;">
                    </div>
                </div>

                <!-- Field 3: Change Image (Optional - leave empty to keep current) -->
                <div class="eb-field" style="margin-top:20px;">
                    <label class="eb-label">
                        <i class="fa-solid fa-image" style="color:#ffb800; margin-right:6px;"></i> Change Image (Optional - leave empty to keep current)
                    </label>
                    <div class="eb-dropzone" onclick="document.getElementById('ebFileInput').click()">
                        <input type="file" name="image" id="ebFileInput" accept="image/*" style="display:none;" onchange="handleEditBannerFileSelect(this)">
                        
                        <div class="eb-dropzone-inner">
                            <div class="eb-cloud-icon">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>
                            <button type="button" class="eb-choose-btn" onclick="event.stopPropagation(); document.getElementById('ebFileInput').click()">Choose File</button>
                            <span class="eb-chosen-text" id="ebChosenText">No file chosen</span>
                        </div>
                        <div class="eb-drop-sub">Recommended size: 1920 × 600 px</div>
                        
                        <div id="ebImagePreviewWrap" style="display:<?php echo !empty($edit_b_data['image_path']) ? 'block' : 'none'; ?>; margin-top:14px; text-align:center;">
                            <img id="ebImagePreviewTag" src="<?php echo !empty($edit_b_data['image_path']) ? BASE_URL . htmlspecialchars($edit_b_data['image_path']) : ''; ?>" style="max-height:85px; border-radius:8px; border:1px solid rgba(255,184,0,0.4); box-shadow:0 4px 14px rgba(0,0,0,0.6);">
                        </div>
                    </div>
                </div>

                <!-- Field 4: Link URL -->
                <div class="eb-field" style="margin-top:20px;">
                    <label class="eb-label">
                        <i class="fa-solid fa-link" style="color:#ffb800; margin-right:6px;"></i> Link URL
                    </label>
                    <div class="eb-input-wrapper">
                        <i class="fa-solid fa-link eb-inner-icon"></i>
                        <input type="text" name="link_url" id="ebLinkInput" value="<?php echo htmlspecialchars($edit_b_data['link_url'] ?? 'shop.php'); ?>" placeholder="Enter URL (e.g. https://example.com)" class="eb-input">
                    </div>
                </div>

                <!-- Field 5: Sort Priority -->
                <div class="eb-field" style="margin-top:20px;">
                    <label class="eb-label">
                        <i class="fa-solid fa-star" style="color:#ffb800; margin-right:6px;"></i> Sort Priority
                    </label>
                    <div class="eb-input-wrapper" style="max-width:320px;">
                        <i class="fa-solid fa-arrows-up-down eb-inner-icon" style="color:#fff;"></i>
                        <input type="number" name="sort_order" id="ebSortInput" value="<?php echo htmlspecialchars($edit_b_data['sort_order'] ?? '1'); ?>" class="eb-input">
                    </div>
                </div>

                <!-- Bottom Action Buttons -->
                <div class="eb-footer">
                    <a href="settings.php?tab=banners" class="eb-btn-cancel">
                        <i class="fa-solid fa-xmark"></i> Cancel
                    </a>
                    <button type="submit" class="eb-btn-update">
                        <i class="fa-solid fa-rotate-right"></i> Update Banner
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

</div>

<!-- ============================================================
     SECTION 3: BRAND PROMO VIDEOS
     ============================================================ -->
<div id="sectionVideos" style="display: <?php echo $current_tab === 'videos' ? 'block' : 'none'; ?>;">
    <div class="bm-container">
        <div class="bm-header">
            <div style="display:flex; align-items:center; gap:16px;">
                <div class="bm-header-icon" style="background:linear-gradient(135deg, #10b981, #059669); color:#fff;">
                    <i class="fa-solid fa-video"></i>
                </div>
                <h1 class="bm-title">BRAND PROMO <span class="text-orange" style="color:#10b981;">VIDEOS</span></h1>
            </div>
        </div>

        <div class="bm-card">
            <form action="settings.php?tab=videos" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="create_video">
                <input type="hidden" name="tab" value="videos">
                
                <div class="bm-grid-2">
                    <div class="bm-field">
                        <label class="bm-label">Video Label Title</label>
                        <div class="bm-input-wrap">
                            <input type="text" name="title" required placeholder="e.g. Atelier assembly watch showcase" class="bm-input">
                        </div>
                    </div>
                    <div class="bm-field">
                        <label class="bm-label">Showcase Video File (MP4 format)</label>
                        <div class="bm-input-wrap">
                            <input type="file" name="video" required accept="video/mp4,video/*" class="bm-input" style="padding-top:8px;">
                        </div>
                    </div>
                </div>
                <div style="margin-top:18px; text-align:right;">
                    <button type="submit" class="bm-btn-create" style="background:#10b981; color:#fff;">
                        <i class="fa-solid fa-upload"></i> Upload Video
                    </button>
                </div>
            </form>
        </div>

        <div class="bm-card bm-table-card">
            <div class="bm-table-wrap">
                <table class="bm-table">
                    <thead>
                        <tr>
                            <th>VIDEO TITLE / PATH</th>
                            <th style="width:160px; text-align:right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($videos)): ?>
                            <tr><td colspan="2" style="text-align:center; padding:30px; color:#64748b;">No promotional showcase videos uploaded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($videos as $v): ?>
                                <tr>
                                    <td>
                                        <div class="bm-title-text"><?php echo htmlspecialchars($v['title']); ?></div>
                                        <div class="bm-sub-text"><?php echo htmlspecialchars($v['video_path']); ?></div>
                                    </td>
                                    <td style="text-align:right;">
                                        <form action="settings.php?tab=videos" method="POST" style="margin:0; display:inline;" onsubmit="return confirm('Remove this showcase video?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="delete_video">
                                            <input type="hidden" name="video_id" value="<?php echo $v['id']; ?>">
                                            <input type="hidden" name="tab" value="videos">
                                            <button type="submit" class="bm-btn-remove">
                                                <i class="fa-solid fa-trash-can"></i> Remove
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================
     EDIT BANNER MODAL (FOR TABLE EDIT BUTTON)
     ============================================================ -->
<div id="editBannerModal" class="cn-modal-overlay">
    <div class="cn-modal-card" style="max-width:580px;">
        <div class="cn-modal-header">
            <h3 class="cn-modal-title"><i class="fa-solid fa-pen-to-square" style="color:#ffb800; margin-right:8px;"></i> Edit Banner Slide</h3>
            <button type="button" onclick="closeEditBannerModal()" class="cn-close-pill"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="settings.php?tab=banners" method="POST" enctype="multipart/form-data" class="cn-modal-form">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="update_banner">
            <input type="hidden" name="tab" value="banners">
            <input type="hidden" name="banner_id" id="editBannerId" value="0">

            <div class="cn-field-wrap">
                <label class="cn-label">Banner Title</label>
                <div class="cn-input-wrapper">
                    <input type="text" name="title" id="editBannerTitle" required class="cn-input">
                </div>
            </div>

            <div class="cn-field-wrap" style="margin-top:14px;">
                <label class="cn-label">Subtitle Description</label>
                <div class="cn-input-wrapper">
                    <input type="text" name="subtitle" id="editBannerSubtitle" class="cn-input">
                </div>
            </div>

            <div class="cn-field-wrap" style="margin-top:14px;">
                <label class="cn-label">Change Image (Optional - leave empty to keep current)</label>
                <div class="cn-input-wrapper">
                    <input type="file" name="image" accept="image/*" class="cn-input" style="padding-top:8px;">
                </div>
            </div>

            <div class="cn-fields-grid" style="margin-top:14px;">
                <div class="cn-field-wrap">
                    <label class="cn-label">Link URL</label>
                    <div class="cn-input-wrapper">
                        <input type="text" name="link_url" id="editBannerLink" class="cn-input">
                    </div>
                </div>
                <div class="cn-field-wrap">
                    <label class="cn-label">Sort Priority</label>
                    <div class="cn-input-wrapper">
                        <input type="number" name="sort_order" id="editBannerSort" class="cn-input">
                    </div>
                </div>
            </div>

            <div class="cn-modal-footer">
                <button type="button" class="cn-btn-cancel" onclick="closeEditBannerModal()">Cancel</button>
                <button type="submit" class="cn-btn-create">Update Banner</button>
            </div>
        </form>
    </div>
</div>

<style>
/* ─────────────────────────────────────────────────────────────
   EXACT STYLING: GLOBAL SYSTEM PARAMETERS & BANNERS MANAGEMENT
   ───────────────────────────────────────────────────────────── */

/* Sub Navigation Bar */
.settings-nav-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 24px;
    flex-wrap: wrap;
    background: rgba(14, 18, 26, 0.7);
    padding: 8px 12px;
    border-radius: 14px;
    border: 1px solid rgba(255, 184, 0, 0.15);
}
.settings-nav-btn {
    padding: 9px 18px;
    border-radius: 10px;
    font-size: 0.84rem;
    font-weight: 600;
    color: #94a3b8;
    background: transparent;
    border: 1px solid transparent;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.25s ease;
}
.settings-nav-btn:hover {
    color: #fff;
    background: rgba(255, 255, 255, 0.05);
}
.settings-nav-btn.active {
    background: linear-gradient(135deg, rgba(255,184,0,0.2), rgba(255,184,0,0.06));
    border-color: rgba(255, 184, 0, 0.4);
    color: #ffb800;
    font-weight: 700;
    box-shadow: 0 0 16px rgba(255, 184, 0, 0.25);
}

/* ═════════════════════════════════════════════════════════════
   DESIGN 3: GLOBAL SYSTEM PARAMETERS
   ═════════════════════════════════════════════════════════════ */
.gsp-container {
    background: #090b11;
    border: 1px solid rgba(255, 140, 0, 0.38);
    border-radius: 22px;
    box-shadow: 0 0 45px rgba(255, 120, 0, 0.2), 0 25px 80px rgba(0,0,0,0.96);
    position: relative;
    overflow: hidden;
    padding: 26px 30px 32px;
    color: #e2e8f0;
}
.gsp-sweep-flare {
    position: absolute;
    top: 0;
    right: 0;
    width: 320px;
    height: 140px;
    background: radial-gradient(ellipse at 100% 0%, rgba(255, 140, 0, 0.35) 0%, rgba(255, 140, 0, 0.08) 50%, transparent 80%);
    pointer-events: none;
    z-index: 1;
}
.gsp-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    position: relative;
    z-index: 2;
}
.gsp-gear-badge {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    background: linear-gradient(135deg, #ffb800 0%, #ff5500 100%);
    border: 2px solid rgba(255, 200, 100, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 1.4rem;
    box-shadow: 0 4px 20px rgba(255, 100, 0, 0.55);
    flex-shrink: 0;
}
.gsp-title {
    font-size: 1.45rem;
    font-weight: 700;
    color: #fff;
    margin: 0;
    letter-spacing: -0.2px;
}
.text-orange {
    color: #ff8c00;
}
.gsp-subtitle {
    margin: 3px 0 0;
    color: #94a3b8;
    font-size: 0.83rem;
}
.gsp-status-pill {
    background: rgba(16, 185, 129, 0.15);
    border: 1px solid rgba(16, 185, 129, 0.4);
    color: #10b981;
    font-size: 0.8rem;
    font-weight: 600;
    padding: 6px 14px;
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.gsp-close-btn {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.2s;
}
.gsp-close-btn:hover {
    background: rgba(255, 255, 255, 0.18);
    transform: scale(1.05);
}

/* Card Sections */
.gsp-card {
    background: rgba(15, 19, 28, 0.88);
    border: 1px solid rgba(255, 140, 0, 0.25);
    border-radius: 18px;
    padding: 22px 24px;
    margin-bottom: 22px;
    box-shadow: 0 6px 25px rgba(0,0,0,0.35);
    position: relative;
    z-index: 2;
}
.gsp-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    padding-bottom: 14px;
}
.gsp-section-icon-box {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(255, 140, 0, 0.25), rgba(255, 140, 0, 0.06));
    border: 1px solid rgba(255, 140, 0, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ff8c00;
    font-size: 1.2rem;
    flex-shrink: 0;
}
.gsp-section-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: #fff;
    margin: 0;
}
.gsp-section-sub {
    font-size: 0.78rem;
    color: #94a3b8;
    margin: 2px 0 0 0;
}

/* Inputs & Grids */
.gsp-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.gsp-field {
    display: flex;
    flex-direction: column;
}
.gsp-label {
    font-size: 0.82rem;
    font-weight: 600;
    color: #fff;
    margin-bottom: 7px;
    display: flex;
    align-items: center;
}
.req-star {
    color: #ff8c00;
    margin-left: 2px;
}
.gsp-input-wrap {
    position: relative;
    background: #0f131c;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    display: flex;
    align-items: center;
    transition: all 0.25s ease;
}
.gsp-input-wrap:focus-within {
    border-color: #ff8c00;
    box-shadow: 0 0 14px rgba(255, 140, 0, 0.32);
}
.gsp-inner-icon {
    padding-left: 14px;
    color: #94a3b8;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    flex-shrink: 0;
}
.gsp-curr-badge {
    margin-left: 12px;
    width: 24px;
    height: 24px;
    border-radius: 6px;
    background: linear-gradient(135deg, #ffb800, #ff5500);
    color: #000;
    font-weight: 900;
    font-size: 0.8rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.gsp-input {
    flex: 1;
    background: transparent;
    border: none;
    color: #fff;
    padding: 12px 14px;
    font-size: 0.88rem;
    outline: none;
    width: 100%;
}
.gsp-input::placeholder {
    color: #64748b;
}
.gsp-select-styled {
    appearance: none;
    -webkit-appearance: none;
    cursor: pointer;
    padding-right: 32px;
}
.gsp-select-styled option {
    background: #0f131d;
    color: #fff;
}
.gsp-arrow {
    position: absolute;
    right: 14px;
    pointer-events: none;
    color: #94a3b8;
    font-size: 0.8rem;
}
.gsp-right-icon {
    padding-right: 14px;
    color: #94a3b8;
    font-size: 0.95rem;
}
.gsp-counter {
    padding-right: 14px;
    color: #64748b;
    font-size: 0.75rem;
    font-family: monospace;
}
.gsp-textarea-wrap {
    position: relative;
    background: #0f131c;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    padding: 10px 14px 26px 42px;
    transition: all 0.25s ease;
}
.gsp-textarea-wrap:focus-within {
    border-color: #ff8c00;
    box-shadow: 0 0 14px rgba(255, 140, 0, 0.32);
}
.gsp-inner-icon-textarea {
    position: absolute;
    top: 14px;
    left: 14px;
    color: #94a3b8;
    font-size: 0.95rem;
}
.gsp-textarea {
    width: 100%;
    background: transparent;
    border: none;
    color: #fff;
    font-size: 0.88rem;
    outline: none;
    resize: vertical;
    font-family: inherit;
    line-height: 1.5;
}
.gsp-code-box {
    position: relative;
    background: #0a0d14;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 12px 14px;
}
.gsp-code-area {
    width: 100%;
    background: transparent;
    border: none;
    color: #cbd5e1;
    font-family: 'Consolas', 'Fira Code', monospace;
    font-size: 0.84rem;
    line-height: 1.5;
    outline: none;
    resize: vertical;
}
.gsp-copy-btn {
    position: absolute;
    top: 12px;
    right: 14px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.16);
    color: #fff;
    font-size: 0.78rem;
    padding: 5px 12px;
    border-radius: 8px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
}
.gsp-copy-btn:hover {
    background: rgba(255, 255, 255, 0.18);
    border-color: #ff8c00;
}

/* Footer Action Buttons */
.gsp-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    position: relative;
    z-index: 2;
}
.gsp-btn-reset {
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #cbd5e1;
    padding: 11px 24px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 0.88rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
}
.gsp-btn-reset:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}
.gsp-btn-save {
    background: linear-gradient(135deg, #ff9900 0%, #ff7700 100%);
    color: #000;
    font-weight: 700;
    padding: 12px 28px;
    border-radius: 12px;
    border: none;
    font-size: 0.92rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 0 22px rgba(255, 140, 0, 0.45);
    transition: all 0.25s ease;
}
.gsp-btn-save:hover {
    background: linear-gradient(135deg, #ffaa00 0%, #ff8800 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 26px rgba(255, 140, 0, 0.6);
}

/* ═════════════════════════════════════════════════════════════
   DESIGN 2: BANNERS MANAGEMENT
   ═════════════════════════════════════════════════════════════ */
.bm-container {
    background: #090b11;
    border: 1px solid rgba(255, 184, 0, 0.35);
    border-radius: 22px;
    box-shadow: 0 0 45px rgba(255, 184, 0, 0.18), 0 25px 80px rgba(0,0,0,0.96);
    position: relative;
    overflow: hidden;
    padding: 26px 30px 32px;
    color: #e2e8f0;
}
.bm-sweep-accent {
    position: absolute;
    top: 0;
    right: 0;
    width: 320px;
    height: 120px;
    background: radial-gradient(ellipse at 100% 0%, rgba(255, 184, 0, 0.38) 0%, rgba(255, 184, 0, 0.08) 55%, transparent 80%);
    pointer-events: none;
    z-index: 1;
}
.bm-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    position: relative;
    z-index: 2;
}
.bm-header-icon {
    width: 50px;
    height: 50px;
    border-radius: 13px;
    background: linear-gradient(135deg, #ffb800 0%, #d49000 100%);
    color: #0b0d13;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    position: relative;
    box-shadow: 0 4px 18px rgba(255, 184, 0, 0.45);
    flex-shrink: 0;
}
.bm-icon-plus {
    position: absolute;
    bottom: -2px;
    right: -2px;
    background: #0b0d13;
    color: #ffb800;
    border-radius: 50%;
    width: 18px;
    height: 18px;
    font-size: 0.85rem;
    font-weight: 900;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #ffb800;
}
.bm-title {
    font-size: 1.45rem;
    font-weight: 800;
    color: #fff;
    margin: 0;
    letter-spacing: 0.5px;
}
.bm-card {
    background: rgba(14, 18, 26, 0.95);
    border: 1px solid rgba(255, 184, 0, 0.22);
    border-radius: 18px;
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 6px 25px rgba(0,0,0,0.4);
    position: relative;
    z-index: 2;
}
.bm-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}
.bm-field {
    display: flex;
    flex-direction: column;
}
.bm-label {
    font-size: 0.84rem;
    font-weight: 600;
    color: #fff;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
}
.bm-input-wrap {
    position: relative;
    background: #0f131c;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    display: flex;
    align-items: center;
    transition: all 0.25s ease;
}
.bm-input-wrap:focus-within {
    border-color: #ffb800;
    box-shadow: 0 0 14px rgba(255, 184, 0, 0.32);
}
.bm-font-icon {
    padding-left: 14px;
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    font-size: 1.1rem;
    color: #94a3b8;
}
.bm-inner-icon {
    padding-left: 14px;
    font-size: 0.95rem;
}
.bm-input {
    flex: 1;
    background: transparent;
    border: none;
    color: #fff;
    padding: 12px 14px;
    font-size: 0.88rem;
    outline: none;
    width: 100%;
}
.bm-input::placeholder {
    color: #64748b;
}

/* Drag & Drop Upload Zone */
.bm-dropzone {
    border: 1px dashed rgba(255, 184, 0, 0.45);
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.02);
    padding: 20px 16px;
    text-align: center;
    cursor: pointer;
    transition: all 0.25s ease;
}
.bm-dropzone:hover {
    border-color: #ffb800;
    background: rgba(255, 184, 0, 0.04);
}
.bm-cloud-icon {
    font-size: 2rem;
    color: #fff;
    margin-bottom: 8px;
}
.bm-btn-choose {
    background: #ffb800;
    color: #000;
    font-weight: 700;
    padding: 7px 20px;
    border-radius: 20px;
    font-size: 0.82rem;
    border: none;
    cursor: pointer;
    display: inline-block;
    margin: 4px 0 6px;
    box-shadow: 0 2px 10px rgba(255,184,0,0.3);
}
.bm-drop-text {
    font-size: 0.78rem;
    color: #94a3b8;
}
.bm-drop-sub {
    font-size: 0.72rem;
    color: #64748b;
    margin-top: 3px;
}
.bm-stepper-arrows {
    padding-left: 14px;
}
.bm-btn-create {
    background: #ffb800;
    color: #000;
    font-weight: 700;
    padding: 12px 28px;
    border-radius: 12px;
    border: none;
    font-size: 0.9rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 0 20px rgba(255, 184, 0, 0.4);
    transition: all 0.25s ease;
}
.bm-btn-create:hover {
    background: #ffc424;
    transform: translateY(-1px);
    box-shadow: 0 4px 24px rgba(255, 184, 0, 0.55);
}

/* Banners Table */
.bm-table-card {
    padding: 0;
    overflow: hidden;
}
.bm-table-wrap {
    overflow-x: auto;
}
.bm-table {
    width: 100%;
    border-collapse: collapse;
}
.bm-table thead th {
    background: rgba(255, 255, 255, 0.03);
    color: #94a3b8;
    font-size: 0.76rem;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    padding: 14px 24px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.bm-table tbody td {
    padding: 16px 24px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    vertical-align: middle;
}
.bm-thumb-img {
    width: 140px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    box-shadow: 0 4px 12px rgba(0,0,0,0.5);
    display: block;
}
.bm-title-text {
    font-size: 0.95rem;
    font-weight: 700;
    color: #fff;
}
.bm-sub-text {
    font-size: 0.77rem;
    color: #94a3b8;
    margin-top: 2px;
}
.bm-btn-edit {
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.16);
    color: #fff;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
}
.bm-btn-edit:hover {
    background: rgba(255, 255, 255, 0.15);
}
.bm-btn-remove {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.35);
    color: #ef4444;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s;
}
.bm-btn-remove:hover {
    background: rgba(239, 68, 68, 0.2);
    border-color: #ef4444;
}

/* ═════════════════════════════════════════════════════════════
   DESIGN 4: EDIT BANNER SLIDE (EXACT SCREENSHOT REPLICATION)
   ═════════════════════════════════════════════════════════════ */
.eb-wrapper {
    position: relative;
    padding: 10px 0 20px;
}
.eb-corner-glow-tl {
    position: absolute;
    top: -20px;
    left: -20px;
    width: 280px;
    height: 280px;
    background: radial-gradient(circle at 10% 10%, rgba(255, 184, 0, 0.35) 0%, rgba(255, 184, 0, 0.08) 45%, transparent 75%);
    pointer-events: none;
    z-index: 0;
}
.eb-corner-glow-tr {
    position: absolute;
    top: -20px;
    right: -20px;
    width: 280px;
    height: 280px;
    background: radial-gradient(circle at 90% 10%, rgba(255, 184, 0, 0.35) 0%, rgba(255, 184, 0, 0.08) 45%, transparent 75%);
    pointer-events: none;
    z-index: 0;
}
.eb-corner-glow-bl {
    position: absolute;
    bottom: -20px;
    left: -20px;
    width: 280px;
    height: 280px;
    background: radial-gradient(circle at 10% 90%, rgba(255, 184, 0, 0.3) 0%, rgba(255, 184, 0, 0.06) 45%, transparent 75%);
    pointer-events: none;
    z-index: 0;
}
.eb-corner-glow-br {
    position: absolute;
    bottom: -20px;
    right: -20px;
    width: 280px;
    height: 280px;
    background: radial-gradient(circle at 90% 90%, rgba(255, 184, 0, 0.35) 0%, rgba(255, 184, 0, 0.08) 45%, transparent 75%);
    pointer-events: none;
    z-index: 0;
}
.eb-card {
    background: #0d1118;
    border: 1px solid rgba(255, 184, 0, 0.5);
    border-radius: 22px;
    box-shadow: 0 0 60px rgba(255, 184, 0, 0.18), inset 0 0 60px rgba(0,0,0,0.5), 0 25px 80px rgba(0, 0, 0, 0.98);
    padding: 28px 34px 34px;
    position: relative;
    z-index: 1;
    color: #e2e8f0;
}
.eb-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 26px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    padding-bottom: 18px;
}
.eb-header-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    border: 2px solid #ffb800;
    background: linear-gradient(135deg, rgba(255, 184, 0, 0.25), rgba(255, 184, 0, 0.05));
    color: #ffb800;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    box-shadow: 0 0 16px rgba(255, 184, 0, 0.35);
    flex-shrink: 0;
}
.eb-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: #fff;
    margin: 0;
    letter-spacing: -0.2px;
}
.eb-subtitle {
    font-size: 0.83rem;
    color: #94a3b8;
    margin: 3px 0 0 0;
}
.eb-back-btn {
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 184, 0, 0.4);
    color: #fff;
    padding: 8px 18px;
    border-radius: 20px;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
}
.eb-back-btn:hover {
    background: rgba(255, 184, 0, 0.15);
    color: #ffb800;
    border-color: #ffb800;
}
.eb-field {
    display: flex;
    flex-direction: column;
}
.eb-label {
    font-size: 0.84rem;
    font-weight: 600;
    color: #fff;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
}
.eb-input-wrapper {
    position: relative;
    background: #131821;
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 12px;
    display: flex;
    align-items: center;
    transition: all 0.25s ease;
}
.eb-input-wrapper:focus-within {
    border-color: #ffb800;
    box-shadow: 0 0 14px rgba(255, 184, 0, 0.32);
}
.eb-clear-icon-btn {
    width: 26px;
    height: 26px;
    border-radius: 6px;
    background: #ffffff;
    border: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #000000;
    margin-left: 10px;
    cursor: pointer;
    font-size: 0.82rem;
    font-weight: 900;
    flex-shrink: 0;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.4);
    transition: all 0.2s ease;
}
.eb-clear-icon-btn:hover {
    background: #f1f5f9;
    transform: scale(1.05);
}
.eb-select-slide {
    background: #0d121c;
    color: #ffb800;
    border: 1px solid rgba(255, 184, 0, 0.45);
    border-radius: 18px;
    padding: 6px 14px;
    font-size: 0.8rem;
    font-weight: 600;
    outline: none;
    cursor: pointer;
}
.eb-select-slide option {
    background: #090c14;
    color: #fff;
}
.eb-input {
    flex: 1;
    background: transparent;
    border: none;
    color: #fff;
    padding: 12px 16px;
    font-size: 0.88rem;
    outline: none;
    width: 100%;
}
.eb-input::placeholder {
    color: #64748b;
}
.eb-inner-icon {
    padding-left: 16px;
    color: #94a3b8;
    font-size: 0.95rem;
}

/* Upload Dropzone */
.eb-dropzone {
    border: 2px dashed rgba(255, 184, 0, 0.55);
    border-radius: 14px;
    background: #0d1118;
    padding: 26px 20px 18px;
    text-align: center;
    cursor: pointer;
    transition: all 0.25s ease;
    position: relative;
}
.eb-dropzone:hover {
    border-color: #ffb800;
    background: rgba(255, 184, 0, 0.05);
}
.eb-dropzone-inner {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 8px;
}
.eb-cloud-icon {
    color: #ffb800 !important;
    font-size: 1.8rem;
    display: flex;
    align-items: center;
    line-height: 1;
}
.eb-choose-btn {
    background: #ffb800;
    color: #000;
    font-weight: 700;
    padding: 7px 22px;
    border-radius: 20px;
    font-size: 0.82rem;
    border: none;
    cursor: pointer;
    box-shadow: 0 2px 10px rgba(255, 184, 0, 0.35);
}
.eb-chosen-text {
    font-size: 0.82rem;
    color: #94a3b8;
}
.eb-drop-sub {
    font-size: 0.74rem;
    color: #64748b;
    margin-top: 4px;
    text-align: center;
}

/* Footer Action Buttons */
.eb-footer {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: 28px;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}
.eb-btn-cancel {
    background: rgba(255, 255, 255, 0.07);
    border: 1.5px solid rgba(255, 255, 255, 0.22);
    color: #fff !important;
    border-radius: 12px;
    padding: 12px 28px;
    font-weight: 600;
    font-size: 0.88rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
    text-decoration: none;
}
.eb-btn-cancel:hover {
    background: rgba(255, 255, 255, 0.14);
    color: #fff !important;
}
.eb-btn-update {
    background: linear-gradient(135deg, #ffb800 0%, #e59f00 100%);
    color: #000;
    border: none;
    border-radius: 12px;
    padding: 12px 30px;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 0 24px rgba(255, 184, 0, 0.45);
    transition: all 0.25s ease;
}
.eb-btn-update:hover {
    background: linear-gradient(135deg, #ffc424 0%, #ffaa00 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 28px rgba(255, 184, 0, 0.6);
}

@media (max-width: 768px) {
    .gsp-grid-2, .bm-grid-2 {
        grid-template-columns: 1fr;
    }
    .gsp-store-art, .gsp-seo-art {
        display: none;
    }
    .eb-card {
        padding: 20px;
    }
}

/* ═══════════════════════════════════════════════════════════════
   EDIT BANNER SLIDE — FORCE VISIBILITY OVERRIDES
   Ultra-high specificity to defeat main.admin-content #000 bg
   ═══════════════════════════════════════════════════════════════ */
main.admin-content #sectionEditBanner,
body #sectionEditBanner {
    display: block;
    position: relative;
    z-index: 10;
    visibility: visible !important;
    opacity: 1 !important;
}
main.admin-content #sectionEditBanner .eb-wrapper,
body #sectionEditBanner .eb-wrapper {
    visibility: visible !important;
    opacity: 1 !important;
    position: relative !important;
}
main.admin-content #sectionEditBanner .eb-card,
body #sectionEditBanner .eb-card,
main.admin-content #editBannerSlideSection .eb-card,
body #editBannerSlideSection .eb-card {
    background: #0d1118 !important;
    background-color: #0d1118 !important;
    color: #e2e8f0 !important;
    visibility: visible !important;
    opacity: 1 !important;
    border: 1px solid rgba(255, 184, 0, 0.5) !important;
    border-radius: 22px !important;
    padding: 28px 34px 34px !important;
    position: relative !important;
    z-index: 1 !important;
}
main.admin-content #sectionEditBanner .eb-label,
body #sectionEditBanner .eb-label {
    color: #ffffff !important;
    visibility: visible !important;
    display: flex !important;
    font-size: 0.84rem !important;
    font-weight: 600 !important;
}
main.admin-content #sectionEditBanner .eb-label i,
body #sectionEditBanner .eb-label i {
    color: #ffb800 !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-input,
body #sectionEditBanner .eb-input {
    color: #ffffff !important;
    background: transparent !important;
    visibility: visible !important;
    font-size: 0.88rem !important;
}
main.admin-content #sectionEditBanner .eb-input::placeholder,
body #sectionEditBanner .eb-input::placeholder {
    color: #64748b !important;
}
main.admin-content #sectionEditBanner .eb-input-wrapper,
body #sectionEditBanner .eb-input-wrapper {
    background: #131821 !important;
    background-color: #131821 !important;
    border: 1px solid rgba(255, 255, 255, 0.14) !important;
    border-radius: 12px !important;
    display: flex !important;
    align-items: center !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-input-wrapper:focus-within,
body #sectionEditBanner .eb-input-wrapper:focus-within {
    border-color: #ffb800 !important;
    box-shadow: 0 0 14px rgba(255, 184, 0, 0.32) !important;
}
main.admin-content #sectionEditBanner .eb-dropzone,
body #sectionEditBanner .eb-dropzone {
    background: #111826 !important;
    background-color: #111826 !important;
    border: 2px dashed rgba(255,184,0,0.55) !important;
    border-radius: 14px !important;
    padding: 26px 20px 18px !important;
    visibility: visible !important;
    cursor: pointer !important;
}
main.admin-content #sectionEditBanner .eb-dropzone-inner,
body #sectionEditBanner .eb-dropzone-inner {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
}
main.admin-content #sectionEditBanner .eb-cloud-icon,
body #sectionEditBanner .eb-cloud-icon,
main.admin-content #sectionEditBanner .eb-cloud-icon i,
body #sectionEditBanner .eb-cloud-icon i {
    color: #ffb800 !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-choose-btn,
body #sectionEditBanner .eb-choose-btn {
    background: #ffb800 !important;
    color: #000 !important;
    font-weight: 700 !important;
    padding: 7px 22px !important;
    border-radius: 20px !important;
    border: none !important;
    visibility: visible !important;
    display: inline-block !important;
}
main.admin-content #sectionEditBanner .eb-chosen-text,
body #sectionEditBanner .eb-chosen-text {
    color: #94a3b8 !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-drop-sub,
body #sectionEditBanner .eb-drop-sub {
    color: #64748b !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-title,
body #sectionEditBanner .eb-title {
    color: #ffffff !important;
    font-size: 1.4rem !important;
    font-weight: 700 !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-subtitle,
body #sectionEditBanner .eb-subtitle {
    color: #94a3b8 !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-header-icon,
body #sectionEditBanner .eb-header-icon {
    border: 2px solid #ffb800 !important;
    background: linear-gradient(135deg, rgba(255, 184, 0, 0.25), rgba(255, 184, 0, 0.05)) !important;
    color: #ffb800 !important;
    visibility: visible !important;
    display: flex !important;
}
main.admin-content #sectionEditBanner .eb-header-icon i,
body #sectionEditBanner .eb-header-icon i {
    color: #ffb800 !important;
}
main.admin-content #sectionEditBanner .eb-back-btn,
body #sectionEditBanner .eb-back-btn {
    color: #ffffff !important;
    background: rgba(255,255,255,0.06) !important;
    border: 1px solid rgba(255,184,0,0.4) !important;
    visibility: visible !important;
    display: inline-flex !important;
}
main.admin-content #sectionEditBanner .eb-back-btn i,
body #sectionEditBanner .eb-back-btn i {
    color: #ffffff !important;
}
main.admin-content #sectionEditBanner .eb-header,
body #sectionEditBanner .eb-header {
    border-bottom: 1px solid rgba(255,255,255,0.1) !important;
    display: flex !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-footer,
body #sectionEditBanner .eb-footer {
    border-top: 1px solid rgba(255,255,255,0.08) !important;
    display: flex !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-btn-cancel,
body #sectionEditBanner .eb-btn-cancel {
    background: rgba(255, 255, 255, 0.07) !important;
    border: 1.5px solid rgba(255, 255, 255, 0.22) !important;
    color: #fff !important;
    border-radius: 12px !important;
    padding: 12px 28px !important;
    visibility: visible !important;
    display: inline-flex !important;
}
main.admin-content #sectionEditBanner .eb-btn-update,
body #sectionEditBanner .eb-btn-update {
    background: linear-gradient(135deg, #ffb800 0%, #e59f00 100%) !important;
    color: #000 !important;
    border: none !important;
    border-radius: 12px !important;
    padding: 12px 30px !important;
    visibility: visible !important;
    display: inline-flex !important;
    box-shadow: 0 0 24px rgba(255, 184, 0, 0.45) !important;
}
main.admin-content #sectionEditBanner .eb-clear-icon-btn,
body #sectionEditBanner .eb-clear-icon-btn {
    background: #ffffff !important;
    color: #000000 !important;
    visibility: visible !important;
    display: inline-flex !important;
}
main.admin-content #sectionEditBanner .eb-inner-icon,
body #sectionEditBanner .eb-inner-icon {
    color: #94a3b8 !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-select-slide,
body #sectionEditBanner .eb-select-slide {
    background: #0d121c !important;
    color: #ffb800 !important;
    border: 1px solid rgba(255, 184, 0, 0.45) !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-field,
body #sectionEditBanner .eb-field {
    display: flex !important;
    flex-direction: column !important;
    visibility: visible !important;
}
main.admin-content #sectionEditBanner .eb-form,
body #sectionEditBanner .eb-form {
    visibility: visible !important;
    opacity: 1 !important;
    display: block !important;
}
main.admin-content #sectionEditBanner .eb-corner-glow-tl,
main.admin-content #sectionEditBanner .eb-corner-glow-tr,
main.admin-content #sectionEditBanner .eb-corner-glow-bl,
main.admin-content #sectionEditBanner .eb-corner-glow-br,
body #sectionEditBanner .eb-corner-glow-tl,
body #sectionEditBanner .eb-corner-glow-tr,
body #sectionEditBanner .eb-corner-glow-bl,
body #sectionEditBanner .eb-corner-glow-br {
    visibility: visible !important;
    opacity: 1 !important;
}
main.admin-content #sectionEditBanner #ebImagePreviewWrap,
body #sectionEditBanner #ebImagePreviewWrap {
    visibility: visible !important;
}
main.admin-content #sectionEditBanner #ebImagePreviewTag,
body #sectionEditBanner #ebImagePreviewTag {
    visibility: visible !important;
    max-height: 85px !important;
}
</style>

<script>
// Live Counters for SEO Meta
function updateTitleCount(input) {
    var c = document.getElementById('titleCount');
    if (c) c.textContent = input.value.length + '/70';
}
function updateDescCount(input) {
    var c = document.getElementById('descCount');
    if (c) c.textContent = input.value.length + '/160';
}

// Copy Robots.txt
function copyRobotsTxt(btn) {
    var txt = document.getElementById('robotsTxtInput').value;
    navigator.clipboard.writeText(txt).then(function() {
        var original = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check" style="color:#10b981;"></i> Copied!';
        setTimeout(function() {
            btn.innerHTML = original;
        }, 2000);
    });
}

// Reset Parameters Form
function resetParametersForm() {
    if (confirm('Reset parameters back to saved values?')) {
        document.getElementById('globalParamsForm').reset();
        var t = document.getElementById('metaTitleInput');
        if (t) updateTitleCount(t);
        var d = document.getElementById('metaDescInput');
        if (d) updateDescCount(d);
    }
}

// Banner Drag and Drop & Preview (Create Form)
function handleBannerFileSelect(input) {
    var prompt = document.getElementById('dropzonePrompt');
    var preview = document.getElementById('dropzonePreview');
    var img = document.getElementById('dropzoneImgTag');
    var name = document.getElementById('dropzoneFileName');

    if (input.files && input.files[0]) {
        var file = input.files[0];
        name.textContent = file.name;
        var reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            prompt.style.display = 'none';
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}

// Drag & Drop handlers for Create
var dropzone = document.getElementById('bannerDropzone');
if (dropzone) {
    ['dragenter', 'dragover'].forEach(function(eventName) {
        dropzone.addEventListener(eventName, function(e) {
            e.preventDefault();
            e.stopPropagation();
            dropzone.style.borderColor = '#ffb800';
            dropzone.style.background = 'rgba(255, 184, 0, 0.08)';
        }, false);
    });
    ['dragleave', 'drop'].forEach(function(eventName) {
        dropzone.addEventListener(eventName, function(e) {
            e.preventDefault();
            e.stopPropagation();
            dropzone.style.borderColor = 'rgba(255, 184, 0, 0.45)';
            dropzone.style.background = 'rgba(255, 255, 255, 0.02)';
        }, false);
    });
    dropzone.addEventListener('drop', function(e) {
        var dt = e.dataTransfer;
        var files = dt.files;
        if (files && files.length > 0) {
            document.getElementById('bannerFileInput').files = files;
            handleBannerFileSelect(document.getElementById('bannerFileInput'));
        }
    }, false);
}

// Dedicated Edit Banner Slide View Handlers
function openEditBannerSlide(b) {
    if (b && b.id) {
        window.location.href = 'settings.php?tab=edit_banner&edit=' + b.id;
        return;
    }
}

function closeEditBannerSlide() {
    window.location.href = 'settings.php?tab=banners';
}

function handleEditBannerFileSelect(input) {
    var chosenText = document.getElementById('ebChosenText');
    var previewWrap = document.getElementById('ebImagePreviewWrap');
    var previewTag = document.getElementById('ebImagePreviewTag');

    if (input.files && input.files[0]) {
        var file = input.files[0];
        if (chosenText) chosenText.textContent = file.name;
        var reader = new FileReader();
        reader.onload = function(e) {
            if (previewTag) previewTag.src = e.target.result;
            if (previewWrap) previewWrap.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}

// Fallback Modal Handlers (also available)
function openEditBannerModal(banner) {
    openEditBannerSlide(banner);
}
function closeEditBannerModal() {
    closeEditBannerSlide();
}

// Initialize live character counters on load
document.addEventListener('DOMContentLoaded', function() {
    var t = document.getElementById('metaTitleInput');
    if (t) updateTitleCount(t);
    var d = document.getElementById('metaDescInput');
    if (d) updateDescCount(d);
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
