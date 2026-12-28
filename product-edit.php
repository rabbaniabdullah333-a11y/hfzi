<?php
/**
 * Dedicated Product Edit Workspace - Premium Light Theme
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: products.php");
    exit;
}

// Fetch current product details
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: products.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'CSRF security token verification failed.';
        $message_type = 'error';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $slug = sanitize($_POST['slug'] ?? '');
        $brand = sanitize($_POST['brand'] ?? 'AURA');
        $category_id = intval($_POST['category_id'] ?? 0);
        $price = floatval($_POST['price'] ?? 0.00);
        $discount = intval($_POST['discount'] ?? 0);

        // Calculate sale price if discount is present
        $sale_price = null;
        if ($discount > 0 && $price > 0) {
            $sale_price = $price - ($price * ($discount / 100));
        }

        $stock = intval($_POST['stock'] ?? 10);
        $short_desc = $_POST['short_description'] ?? '';
        $desc = $_POST['description'] ?? '';

        // Flags
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $is_trending = isset($_POST['is_trending']) ? 1 : 0;
        $is_best_seller = isset($_POST['is_best_seller']) ? 1 : 0;

        // Status
        $submit_action = $_POST['submit_action'] ?? 'publish';
        $status = sanitize($_POST['status'] ?? 'active');
        if ($submit_action === 'draft') {
            $status = 'inactive';
        }

        // Related items
        $related_ids_str = $_POST['related_ids'] ?? '';
        $related_ids_arr = [];
        if (!empty($related_ids_str)) {
            $related_ids_arr = array_filter(array_map('intval', explode(',', $related_ids_str)));
        }
        $related_products_json = !empty($related_ids_arr) ? json_encode(array_values($related_ids_arr)) : null;

        if (empty($name) || empty($slug) || $price <= 0) {
            $message = 'Please enter a valid Product Name, Slug, and Price.';
            $message_type = 'error';
        } else {
            try {
                // Check slug duplicate (excluding this product)
                $slug_chk = $pdo->prepare("SELECT id FROM products WHERE slug = ? AND id != ? LIMIT 1");
                $slug_chk->execute([$slug, $id]);
                if ($slug_chk->fetch()) {
                    throw new \Exception("A product with this slug already exists.");
                }

                $image_path = $product['image_path'];
                $video_path = $product['video_path'];

                // Existing gallery images
                $existing_gallery = json_decode($product['gallery_images'] ?? '[]', true);
                if (!is_array($existing_gallery)) $existing_gallery = [];
                $gallery_paths = [];

                // Create folder if missing
                if (!is_dir(UPLOAD_DIR . 'products')) {
                    if (!mkdir(UPLOAD_DIR . 'products', 0777, true)) {
                        throw new \Exception("Failed to create uploads/products/ directory.");
                    }
                }
                if (!is_writable(UPLOAD_DIR . 'products')) {
                    throw new \Exception("Uploads directory is not writable.");
                }

                $img_mime_map = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp'];
                $vid_mime_map = ['video/mp4'=>'mp4', 'video/webm'=>'webm', 'video/ogg'=>'ogg'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);

                // 1. Cover Image Upload
                $upload_err = isset($_FILES['image']) ? $_FILES['image']['error'] : UPLOAD_ERR_NO_FILE;
                if ($upload_err === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['image']['tmp_name'];
                    if (!is_file($file_tmp)) throw new \Exception("Uploaded file temp not found.");
                    if ($_FILES['image']['size'] > MAX_UPLOAD_SIZE) throw new \Exception("Image file exceeds max upload size.");
                    $file_mime = $finfo->file($file_tmp);
                    if (!isset($img_mime_map[$file_mime]) || @getimagesize($file_tmp) === false) {
                        throw new \Exception("Invalid cover image format: " . ($file_mime ?: 'unknown'));
                    }
                    $new_filename = 'prod_' . bin2hex(random_bytes(10)) . '.' . $img_mime_map[$file_mime];
                    if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'products/' . $new_filename)) {
                        $image_path = 'uploads/products/' . $new_filename;
                    } else {
                        throw new \Exception("Failed to save cover image.");
                    }
                } elseif ($upload_err !== UPLOAD_ERR_NO_FILE) {
                    $err_msgs = [UPLOAD_ERR_INI_SIZE=>'File too large (server limit)', UPLOAD_ERR_FORM_SIZE=>'File too large (form limit)', UPLOAD_ERR_PARTIAL=>'Partial upload', UPLOAD_ERR_NO_TMP_DIR=>'Missing temp dir', UPLOAD_ERR_CANT_WRITE=>'Write failed', UPLOAD_ERR_EXTENSION=>'Blocked by extension'];
                    throw new \Exception("Image upload error: " . ($err_msgs[$upload_err] ?? 'Code '.$upload_err));
                }

                // 2. Gallery Images Upload (Slots 1 to 4)
                for ($i = 1; $i <= 4; $i++) {
                    $slot_key = $i - 1;
                    $existing_slot_path = $existing_gallery[$slot_key] ?? '';
                    $gerr = isset($_FILES["gallery_$i"]) ? $_FILES["gallery_$i"]['error'] : UPLOAD_ERR_NO_FILE;

                    if ($gerr === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES["gallery_$i"]['tmp_name'];
                        $file_mime = $finfo->file($file_tmp);
                        if ($_FILES["gallery_$i"]['size'] > MAX_UPLOAD_SIZE || !isset($img_mime_map[$file_mime]) || @getimagesize($file_tmp) === false) {
                            $gallery_paths[] = $existing_slot_path;
                        } else {
                            $new_filename = 'gallery_' . bin2hex(random_bytes(10)) . '.' . $img_mime_map[$file_mime];
                            if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'products/' . $new_filename)) {
                                $gallery_paths[] = 'uploads/products/' . $new_filename;
                            } else { $gallery_paths[] = $existing_slot_path; }
                        }
                    } else {
                        if (!empty($existing_slot_path)) $gallery_paths[] = $existing_slot_path;
                    }
                }
                $gallery_json = json_encode($gallery_paths);

                // 3. Showcase Video Upload
                $verr = isset($_FILES['video']) ? $_FILES['video']['error'] : UPLOAD_ERR_NO_FILE;
                if ($verr === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['video']['tmp_name'];
                    if ($_FILES['video']['size'] > MAX_UPLOAD_SIZE) throw new \Exception("Video exceeds max upload size.");
                    $file_mime = $finfo->file($file_tmp);
                    if (!isset($vid_mime_map[$file_mime])) {
                        throw new \Exception("Invalid video format: " . ($file_mime ?: 'unknown'));
                    }
                    $new_filename = 'video_' . bin2hex(random_bytes(10)) . '.' . $vid_mime_map[$file_mime];
                    if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'products/' . $new_filename)) {
                        $video_path = 'uploads/products/' . $new_filename;
                    } else {
                        throw new \Exception("Failed to save video file.");
                    }
                } elseif ($verr !== UPLOAD_ERR_NO_FILE) {
                    throw new \Exception("Video upload error (code: $verr).");
                }

                // Update statement
                $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, slug=?, brand=?, price=?, discount=?, sale_price=?, stock=?, short_description=?, description=?, image_path=?, gallery_images=?, video_path=?, is_featured=?, is_trending=?, is_best_seller=?, related_products=?, status=? WHERE id=?");
                $stmt->execute([
                    $category_id ?: null, $name, $slug, $brand, $price, $discount, $sale_price, $stock,
                    $short_desc, $desc, $image_path, $gallery_json, $video_path,
                    $is_featured, $is_trending, $is_best_seller, $related_products_json, $status, $id
                ]);

                header("Location: products.php?updated=1");
                exit;
            } catch (\Exception $e) {
                $message = $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// Fetch categories
$cats = $pdo->query("SELECT id, name FROM categories WHERE status = 'active'")->fetchAll();

// Fetch all products for Related Items
$all_prods = $pdo->query("SELECT id, name, price, image_path FROM products WHERE status = 'active' ORDER BY name ASC")->fetchAll();

// Existing gallery and related
$current_gallery = json_decode($product['gallery_images'] ?? '[]', true);
if (!is_array($current_gallery)) $current_gallery = [];

$current_related_ids = json_decode($product['related_products'] ?? '[]', true);
if (!is_array($current_related_ids)) $current_related_ids = [];

$formatted_date = date('d F Y \a\t g:i A', strtotime($product['updated_at'] ?? $product['created_at']));
?>

<!-- Premium Light Theme Styles -->
<style>
main.admin-content {
    background-color: #f4f5f7 !important;
}
.back-bar { display:flex; align-items:center; justify-content:space-between; margin-bottom:25px; }
.back-bar-left { display:flex; flex-direction:column; gap:4px; }
.back-bar-left a { color:#4b5563 !important; font-weight:500; text-decoration:none; font-size:0.85rem; display:flex; align-items:center; gap:8px; }
.back-bar-left a:hover { color:#111827 !important; }
.back-bar-left h2 { margin:0; font-size:1.3rem; color:#111827; font-weight:700; }
.back-bar-left small { color:#9ca3af; font-size:0.75rem; }
.action-buttons { display:flex; gap:12px; align-items:center; }
.btn-danger-icon { background:transparent; border:none; color:#dc3545; cursor:pointer; font-size:1.1rem; padding:4px; }
.btn-publish { background:#007bff !important; color:#fff !important; border-color:#007bff !important; }
.btn-publish:hover { background:#0056b3 !important; border-color:#0056b3 !important; }
.admin-btn-secondary { background:#fff !important; border-color:#d1d5db !important; color:#374151 !important; }
.admin-btn-secondary:hover { background:#f9fafb !important; color:#111827 !important; }

.dashboard-grid { display:grid; grid-template-columns:360px 1fr; gap:30px; margin-top:20px; }
@media(max-width:992px) { .dashboard-grid { grid-template-columns:1fr; } }

.card-deck {
    background:#ffffff !important;
    border:1px solid #e5e7eb !important;
    border-radius:12px !important;
    padding:30px !important;
    color:#1f2937 !important;
    margin-bottom:25px;
    box-shadow:0 1px 3px rgba(0,0,0,0.05) !important;
}
.card-deck h3 {
    font-size:0.9rem !important; font-weight:600 !important; text-transform:capitalize !important;
    letter-spacing:0px !important; color:#111827 !important;
    border-bottom:1px solid #f3f4f6 !important; padding-bottom:15px !important;
    margin-top:0; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;
}

/* Product Detail Header */
.product-detail-header {
    display:flex; align-items:center; gap:15px; margin-bottom:15px; padding-bottom:15px;
    border-bottom:1px solid #f3f4f6;
}
.product-detail-header img {
    width:50px; height:50px; object-fit:cover; border-radius:8px; border:1px solid #e5e7eb;
}
.product-detail-header .prod-title { font-size:0.95rem; font-weight:700; color:#111827; }
.product-detail-header .prod-slug { font-size:0.75rem; color:#9ca3af; }
.status-badge-light { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:20px; font-size:0.7rem; font-weight:600; }
.status-badge-light.draft { background:#fef3c7; color:#d97706; }
.status-badge-light.active { background:#d1fae5; color:#065f46; }

/* Media */
.media-container { display:grid; grid-template-columns:1fr; gap:15px; }
.cover-preview {
    width:100%; height:220px; border:2px dashed #d1d5db; border-radius:8px;
    display:flex; flex-direction:column; justify-content:center; align-items:center;
    cursor:pointer; background-size:cover; background-position:center; background-color:#f9fafb;
    transition:all 0.2s; position:relative; overflow:hidden;
}
.cover-preview:hover { border-color:#007bff; }
.cover-preview span { font-size:0.75rem; color:#6b7280; }
.cover-preview i { font-size:1.8rem; color:#007bff; margin-bottom:10px; }
.gallery-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; }
.gallery-slot {
    aspect-ratio:1; border:2px dashed #e5e7eb; border-radius:6px;
    display:flex; justify-content:center; align-items:center; cursor:pointer;
    background-size:cover; background-position:center; background-color:#f9fafb;
    transition:all 0.2s; font-size:1.2rem; color:#007bff;
}
.gallery-slot:hover { border-color:#007bff; }

/* Form Styles */
.form-group { margin-bottom:20px; display:flex; flex-direction:column; gap:8px; width:100%; }
.form-group label { font-size:0.8rem; font-weight:600; color:#374151; }
.form-group label span { color:#dc3545; }
.form-group input[type="text"],
.form-group input[type="number"],
.form-group select,
.form-group textarea {
    background-color:#ffffff !important; color:#1f2937 !important;
    border:1px solid #d1d5db !important; border-radius:8px !important;
    padding:12px 16px !important; font-size:0.85rem !important;
    font-family:'Montserrat',sans-serif !important; transition:all 0.2s !important;
    width:100% !important; box-sizing:border-box !important; outline:none !important;
}
.form-group input::placeholder, .form-group textarea::placeholder { color:#9ca3af !important; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus {
    border-color:#007bff !important; box-shadow:0 0 0 3px rgba(0,123,255,0.1) !important;
}
.form-row { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
@media(max-width:768px) { .form-row { grid-template-columns:1fr; } }

/* Discount Addon */
.discount-group { display:flex; align-items:stretch; width:100%; }
.discount-group input { border-top-right-radius:0px !important; border-bottom-right-radius:0px !important; flex:1; }
.discount-addon {
    background-color:#f3f4f6; border:1px solid #d1d5db; border-left:none;
    border-top-right-radius:8px; border-bottom-right-radius:8px;
    display:flex; align-items:center; padding:0 16px;
    color:#4b5563; font-weight:600; font-size:0.9rem;
}

/* Toggle */
.toggle-container { display:flex; justify-content:space-between; align-items:center; }
.toggle-container span { font-size:0.8rem; color:#6b7280; }
.switch { position:relative; display:inline-block; width:50px; height:26px; }
.switch input { opacity:0; width:0; height:0; }
.slider { position:absolute; cursor:pointer; top:0; left:0; right:0; bottom:0; background-color:#e5e7eb; transition:.4s; border-radius:34px; }
.slider:before { position:absolute; content:""; height:18px; width:18px; left:4px; bottom:4px; background-color:white; transition:.4s; border-radius:50%; }
input:checked + .slider { background-color:#007bff; }
input:checked + .slider:before { transform:translateX(24px); }

/* Tabs */
.tab-headers { display:flex; border-bottom:1px solid #e5e7eb; margin-bottom:25px; gap:20px; }
.tab-header { padding:10px 0; color:#6b7280; font-size:0.85rem; text-transform:uppercase; letter-spacing:1px; cursor:pointer; border-bottom:2px solid transparent; transition:all 0.3s; font-weight:600; }
.tab-header.active { color:#007bff; border-color:#007bff; }
.tab-content { display:none; }
.tab-content.active { display:block; }

/* Related Items */
.related-list { display:flex; flex-direction:column; gap:12px; }
.related-item { display:flex; align-items:center; justify-content:space-between; background:#f9fafb; padding:10px 15px; border:1px solid #e5e7eb; border-radius:6px; }
.related-item img { width:35px; height:35px; object-fit:cover; border-radius:4px; margin-right:12px; }
.related-item-info { display:flex; align-items:center; }
.related-item-info span { font-size:0.75rem; font-weight:600; color:#374151; }
.related-item-price { font-size:0.75rem; color:#007bff; font-weight:700; }
.btn-delete-item { color:#dc3545; background:transparent; border:none; cursor:pointer; font-size:0.85rem; }
</style>

<div class="back-bar">
    <div class="back-bar-left">
        <a href="products.php"><i class="fa-solid fa-arrow-left"></i> Back to Catalog</a>
        <h2>Edit Product</h2>
        <small>Last Update <?php echo $formatted_date; ?></small>
    </div>
    <div class="action-buttons">
        <button type="button" class="btn-danger-icon" onclick="return confirm('Delete this product?') && document.getElementById('deleteForm').submit();" title="Delete Product">
            <i class="fa-solid fa-trash-can"></i>
        </button>
        <button type="button" class="admin-btn admin-btn-secondary" onclick="triggerSubmit('draft')">Save Draft</button>
        <button type="button" class="admin-btn btn-publish" onclick="triggerSubmit('publish')">Publish Changes</button>
    </div>
</div>

<!-- Hidden delete form -->
<form id="deleteForm" action="products.php" method="POST" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
</form>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>" style="margin-bottom:20px;"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<form id="productForm" action="product-edit.php?id=<?php echo $product['id']; ?>" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    <input type="hidden" name="submit_action" id="submit_action" value="publish">
    <input type="hidden" name="related_ids" id="related_ids" value="<?php echo implode(',', $current_related_ids); ?>">

    <div class="dashboard-grid">
        <!-- Left Column -->
        <div>
            <!-- Media Card -->
            <div class="card-deck">
                <?php
                $cover_style = !empty($product['image_path']) ? "background-image:url('" . BASE_URL . $product['image_path'] . "');border-style:solid;border-color:#007bff;" : "";
                $hide_icon = !empty($product['image_path']) ? "display:none;" : "";
                ?>
                <h3>Product Media</h3>
                <div class="media-container">
                    <label class="cover-preview" id="coverLabel" style="<?php echo $cover_style; ?>" onclick="document.querySelector('#coverLabel input[type=file]').click()">
                        <i class="fa-regular fa-image" id="coverIcon" style="<?php echo $hide_icon; ?>"></i>
                        <span id="coverText" style="<?php echo $hide_icon; ?>">Upload Cover Image</span>
                        <input type="file" name="image" style="display:none" onchange="previewImage(this,'coverLabel','coverIcon','coverText')">
                    </label>
                    <div class="gallery-grid">
                        <?php for ($i = 1; $i <= 4; $i++):
                            $sp = $current_gallery[$i - 1] ?? '';
                            $ss = $sp ? "background-image:url('" . BASE_URL . $sp . "');border-style:solid;border-color:#007bff;" : "";
                            $si = $sp ? "display:none;" : "";
                        ?>
                            <label class="gallery-slot" id="slotLabel_<?php echo $i; ?>" style="<?php echo $ss; ?>" onclick="document.querySelector('#slotLabel_<?php echo $i; ?> input[type=file]').click()">
                                <i class="fa-solid fa-plus" id="slotIcon_<?php echo $i; ?>" style="<?php echo $si; ?>"></i>
                                <input type="file" name="gallery_<?php echo $i; ?>" style="display:none" onchange="previewImage(this,'slotLabel_<?php echo $i; ?>','slotIcon_<?php echo $i; ?>',null)">
                            </label>
                        <?php endfor; ?>
                    </div>
                    <div style="margin-top:15px;">
                        <label style="font-size:0.75rem;color:#4b5563;display:block;margin-bottom:5px;font-weight:600;">Showcase Video</label>
                        <?php if ($product['video_path']): ?>
                            <small style="color:#007bff;display:block;margin-bottom:6px;"><i class="fa-solid fa-video"></i> <?php echo basename($product['video_path']); ?></small>
                        <?php endif; ?>
                        <input type="file" name="video" style="font-size:0.8rem;">
                    </div>
                </div>
            </div>

            <!-- Visibility -->
            <div class="card-deck">
                <h3>Visibility</h3>
                <div class="toggle-container">
                    <div>
                        <div style="font-weight:600;font-size:0.85rem;color:#374151;margin-bottom:3px;">
                            <?php echo $product['status'] === 'active' ? 'Visible' : 'Hidden'; ?>
                        </div>
                        <span>You can change the visibility of this product for customers</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" id="visibilityToggle" <?php echo $product['status'] === 'active' ? 'checked' : ''; ?> onchange="updateStatus(this)">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>

            <!-- Live Preview -->
            <div class="card-deck">
                <h3>Preview</h3>
                <p style="font-size:0.75rem;color:#6b7280;margin-bottom:15px;">Want to see how your product will look like?</p>
                <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo $product['slug']; ?>" target="_blank" class="admin-btn admin-btn-secondary" style="width:100%;text-align:center;display:block;box-sizing:border-box;">Preview</a>
            </div>

            <!-- Related Items -->
            <div class="card-deck">
                <h3>Related Items
                    <button type="button" style="background:transparent;border:none;color:#007bff;cursor:pointer;font-size:1.1rem;" onclick="showAddRelatedDialog()">
                        <i class="fa-solid fa-plus-circle"></i>
                    </button>
                </h3>
                <p style="font-size:0.73rem;color:#9ca3af;margin-bottom:15px;">Add related items to this product</p>
                <div class="related-list" id="relatedList">
                    <?php if (empty($current_related_ids)): ?>
                        <div style="text-align:center;font-size:0.75rem;color:#9ca3af;padding:10px 0;" id="noRelatedText">No related items linked</div>
                    <?php else:
                        $rel_map = array_column($all_prods, null, 'id');
                        foreach ($current_related_ids as $rid):
                            $rp = $rel_map[$rid] ?? null;
                            if (!$rp) continue;
                    ?>
                        <div class="related-item" id="relatedItem_<?php echo $rid; ?>">
                            <div class="related-item-info">
                                <img src="<?php echo BASE_URL . $rp['image_path']; ?>" onerror="this.src='../assets/images/product_fallback.jpg'">
                                <span><?php echo htmlspecialchars(substr($rp['name'], 0, 22)) . (strlen($rp['name']) > 22 ? '...' : ''); ?></span>
                            </div>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <span class="related-item-price"><?php echo htmlspecialchars($currency) . ' ' . number_format($rp['price']); ?></span>
                                <button type="button" class="btn-delete-item" onclick="removeRelatedItem(<?php echo $rid; ?>)"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Form -->
        <div class="card-deck" style="padding-top:15px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px;">
                <div>
                    <h2 style="margin:0;font-size:1rem;font-weight:700;color:#111827;">Product Details</h2>
                    <p style="margin:4px 0 0;font-size:0.75rem;color:#6b7280;">Key info to describe and display your product.</p>
                </div>
                <span class="status-badge-light <?php echo $product['status'] === 'active' ? 'active' : 'draft'; ?>">
                    <i class="fa-solid fa-circle" style="font-size:0.4rem;"></i>
                    Status: <?php echo $product['status'] === 'active' ? 'Active' : 'Draft'; ?>
                </span>
            </div>

            <div class="tab-headers">
                <div class="tab-header active" onclick="switchTab(event,'general')">General</div>
                <div class="tab-header" onclick="switchTab(event,'advanced')">Advanced</div>
            </div>

            <!-- General Tab -->
            <div class="tab-content active" id="tab-general">
                <div class="form-group">
                    <label>Product Name <span>*</span></label>
                    <input type="text" name="name" required value="<?php echo htmlspecialchars($product['name']); ?>" placeholder="e.g. Natural Glow Face Moisturizer" onkeyup="document.getElementById('form-slug').value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-')">
                </div>

                <div class="form-group">
                    <label>Product Slug <span>*</span></label>
                    <input type="text" name="slug" id="form-slug" required value="<?php echo htmlspecialchars($product['slug']); ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Status <span>*</span></label>
                        <select name="status" id="form-status">
                            <option value="active" <?php echo $product['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $product['status'] === 'inactive' ? 'selected' : ''; ?>>Draft</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Brand <span>*</span></label>
                        <select name="brand">
                            <option value="AURA" <?php echo ($product['brand'] ?? '') === 'AURA' ? 'selected' : ''; ?>>AURA Luxury</option>
                            <option value="Savoy" <?php echo ($product['brand'] ?? '') === 'Savoy' ? 'selected' : ''; ?>>Savoy Craft</option>
                            <option value="Rabbani" <?php echo ($product['brand'] ?? '') === 'Rabbani' ? 'selected' : ''; ?>>Rabbani Custom</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Category <span>*</span></label>
                        <select name="category_id">
                            <option value="">Select main category</option>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $product['category_id'] == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Subcategory</label>
                        <select name="subcategory">
                            <option value="">Select subcategory</option>
                            <option value="Timepieces">Luxury Timepieces</option>
                            <option value="Jewelry">Bespoke Jewelry</option>
                            <option value="Leather">Italian Leather Goods</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Price (PKR) <span>*</span></label>
                        <input type="number" step="0.01" name="price" required value="<?php echo $product['price']; ?>" placeholder="e.g. 29.99 PKR">
                    </div>
                    <div class="form-group">
                        <label>Discount</label>
                        <div class="discount-group">
                            <input type="number" min="0" max="99" name="discount" value="<?php echo $product['discount'] ?? 0; ?>" placeholder="e.g. 15">
                            <span class="discount-addon">%</span>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="6" placeholder="Write a short description highlighting key benefits and features"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Short Catalog Summary</label>
                    <textarea name="short_description" rows="3" placeholder="Brief summary for catalog"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Advanced Tab -->
            <div class="tab-content" id="tab-advanced">
                <div class="form-row">
                    <div class="form-group">
                        <label>Stock Count</label>
                        <input type="number" name="stock" value="<?php echo $product['stock']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Featured Attribute</label>
                        <div style="margin-top:10px;">
                            <label style="display:inline;color:#374151;"><input type="checkbox" name="is_featured" value="1" <?php echo intval($product['is_featured']) === 1 ? 'checked' : ''; ?> style="width:auto;margin-right:8px;"> Feature in main home sections</label>
                        </div>
                    </div>
                </div>
                <div class="form-row" style="margin-top:20px;">
                    <div class="form-group">
                        <label>Trending Attribute</label>
                        <div style="margin-top:10px;">
                            <label style="display:inline;color:#374151;"><input type="checkbox" name="is_trending" value="1" <?php echo intval($product['is_trending']) === 1 ? 'checked' : ''; ?> style="width:auto;margin-right:8px;"> Set in trending items group</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Best Seller Attribute</label>
                        <div style="margin-top:10px;">
                            <label style="display:inline;color:#374151;"><input type="checkbox" name="is_best_seller" value="1" <?php echo intval($product['is_best_seller']) === 1 ? 'checked' : ''; ?> style="width:auto;margin-right:8px;"> Flags as best selling piece</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Related Products Modal -->
<div id="relatedBackdrop" class="modal-backdrop" onclick="closeRelatedDialog()"></div>
<div id="relatedModal" class="admin-modal" style="max-height:70vh;overflow-y:auto;">
    <h3 style="border-bottom:1px solid #e5e7eb;padding-bottom:12px;margin-bottom:15px;color:#111827;">Link Related Product</h3>
    <div style="margin-bottom:20px;">
        <label style="font-size:0.8rem;color:#4b5563;display:block;margin-bottom:8px;font-weight:600;">Select Item</label>
        <select id="relatedSelect" style="width:100%;padding:10px;background:#fff;color:#1f2937;border:1px solid #d1d5db;border-radius:6px;font-size:0.85rem;">
            <option value="">-- Choose Product --</option>
            <?php foreach ($all_prods as $ap):
                if ($ap['id'] == $id) continue;
            ?>
                <option value="<?php echo $ap['id']; ?>"><?php echo htmlspecialchars($ap['name']); ?> — <?php echo htmlspecialchars($currency) . ' ' . number_format($ap['price']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="admin-btn admin-btn-secondary" onclick="closeRelatedDialog()">Cancel</button>
        <button type="button" class="admin-btn btn-publish" onclick="addRelatedItem()">Add Item</button>
    </div>
</div>

<script>
function switchTab(e, tabId) {
    document.querySelectorAll('.tab-header').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    e.currentTarget.classList.add('active');
    document.getElementById('tab-' + tabId).classList.add('active');
}

function previewImage(input, labelId, iconId, textId) {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const el = document.getElementById(labelId);
            el.style.backgroundImage = 'url(' + e.target.result + ')';
            el.style.borderStyle = 'solid';
            el.style.borderColor = '#007bff';
            if (iconId) document.getElementById(iconId).style.display = 'none';
            if (textId) document.getElementById(textId).style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
}

function triggerSubmit(action) {
    document.getElementById('submit_action').value = action;
    if (action === 'draft') {
        document.getElementById('form-status').value = 'inactive';
    } else {
        document.getElementById('form-status').value = 'active';
    }
    document.getElementById('productForm').submit();
}

function updateStatus(toggle) {
    document.getElementById('form-status').value = toggle.checked ? 'active' : 'inactive';
}

const relatedIds = [<?php echo implode(',', array_map('intval', $current_related_ids)); ?>];
const relatedProductsMap = <?php echo json_encode(array_column($all_prods, null, 'id')); ?>;

function showAddRelatedDialog() {
    document.getElementById('relatedBackdrop').classList.add('active');
    document.getElementById('relatedModal').classList.add('active');
}
function closeRelatedDialog() {
    document.getElementById('relatedBackdrop').classList.remove('active');
    document.getElementById('relatedModal').classList.remove('active');
}
function addRelatedItem() {
    const select = document.getElementById('relatedSelect');
    const id = parseInt(select.value);
    if (!id) return;
    if (relatedIds.includes(id)) { alert('Already linked!'); return; }
    relatedIds.push(id);
    document.getElementById('related_ids').value = relatedIds.join(',');
    const prod = relatedProductsMap[id];
    const list = document.getElementById('relatedList');
    const noText = document.getElementById('noRelatedText');
    if (noText) noText.remove();
    const name = prod.name.length > 22 ? prod.name.substring(0, 22) + '...' : prod.name;
    list.insertAdjacentHTML('beforeend', `
        <div class="related-item" id="relatedItem_${id}">
            <div class="related-item-info">
                <img src="<?php echo BASE_URL; ?>${prod.image_path}" onerror="this.src='../assets/images/product_fallback.jpg'">
                <span>${name}</span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span class="related-item-price"><?php echo htmlspecialchars($currency); ?> ${parseFloat(prod.price).toLocaleString()}</span>
                <button type="button" class="btn-delete-item" onclick="removeRelatedItem(${id})"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>`);
    closeRelatedDialog();
}
function removeRelatedItem(id) {
    const idx = relatedIds.indexOf(id);
    if (idx > -1) { relatedIds.splice(idx, 1); document.getElementById('related_ids').value = relatedIds.join(','); }
    const item = document.getElementById('relatedItem_' + id);
    if (item) item.remove();
    if (relatedIds.length === 0) {
        document.getElementById('relatedList').innerHTML = '<div style="text-align:center;font-size:0.75rem;color:#9ca3af;padding:10px 0;" id="noRelatedText">No related items linked</div>';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
