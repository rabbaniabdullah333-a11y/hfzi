<?php
/**
 * Dedicated Product Creation Workspace - Premium Light Theme
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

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
        
        // Status from submit action (Publish vs Save Draft) or from form dropdown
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
                // Check slug duplicate
                $slug_chk = $pdo->prepare("SELECT id FROM products WHERE slug = ? LIMIT 1");
                $slug_chk->execute([$slug]);
                if ($slug_chk->fetch()) {
                    throw new \Exception("A product with this slug already exists.");
                }

                $image_path = '';
                $video_path = null;
                $gallery_paths = [];

                // Create folder if missing
                if (!is_dir(UPLOAD_DIR . 'products')) {
                    if (!mkdir(UPLOAD_DIR . 'products', 0777, true)) {
                        throw new \Exception("Failed to create uploads/products/ directory.");
                    }
                }
                if (!is_writable(UPLOAD_DIR . 'products')) {
                    throw new \Exception("Uploads directory is not writable. Check permissions.");
                }

                $img_mime_map = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp'];
                $vid_mime_map = ['video/mp4'=>'mp4', 'video/webm'=>'webm', 'video/ogg'=>'ogg'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);

                // 1. Cover Image
                $upload_err = isset($_FILES['image']) ? $_FILES['image']['error'] : UPLOAD_ERR_NO_FILE;
                if ($upload_err === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['image']['tmp_name'];
                    if (!is_file($file_tmp)) {
                        throw new \Exception("Uploaded file temp not found.");
                    }
                    if ($_FILES['image']['size'] > MAX_UPLOAD_SIZE) {
                        throw new \Exception("Image file exceeds maximum allowed upload size.");
                    }
                    $file_mime = $finfo->file($file_tmp);
                    if (!isset($img_mime_map[$file_mime]) || @getimagesize($file_tmp) === false) {
                        throw new \Exception("Invalid file type: " . ($file_mime ?: 'unknown') . ". Allowed: JPEG, PNG, GIF, WebP.");
                    }
                    $new_filename = 'prod_' . bin2hex(random_bytes(10)) . '.' . $img_mime_map[$file_mime];
                    $dest = UPLOAD_DIR . 'products/' . $new_filename;
                    if (move_uploaded_file($file_tmp, $dest)) {
                        $image_path = 'uploads/products/' . $new_filename;
                    } else {
                        throw new \Exception("Failed to save uploaded image. Check directory permissions.");
                    }
                } elseif ($upload_err !== UPLOAD_ERR_NO_FILE) {
                    $err_msgs = [
                        UPLOAD_ERR_INI_SIZE => 'File exceeds server upload_max_filesize limit.',
                        UPLOAD_ERR_FORM_SIZE => 'File exceeds form MAX_FILE_SIZE limit.',
                        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                        UPLOAD_ERR_NO_TMP_DIR => 'Server missing temp upload directory.',
                        UPLOAD_ERR_CANT_WRITE => 'Server failed to write file to disk.',
                        UPLOAD_ERR_EXTENSION => 'PHP extension blocked the upload.',
                    ];
                    throw new \Exception("Image upload error: " . ($err_msgs[$upload_err] ?? 'Unknown error code ' . $upload_err));
                }

                // 2. Gallery Images (Slots 1 to 4)
                for ($i = 1; $i <= 4; $i++) {
                    $gerr = isset($_FILES["gallery_$i"]) ? $_FILES["gallery_$i"]['error'] : UPLOAD_ERR_NO_FILE;
                    if ($gerr === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES["gallery_$i"]['tmp_name'];
                        if ($_FILES["gallery_$i"]['size'] > MAX_UPLOAD_SIZE) {
                            throw new \Exception("Gallery image $i exceeds maximum allowed upload size.");
                        }
                        $file_mime = $finfo->file($file_tmp);
                        if (!isset($img_mime_map[$file_mime]) || @getimagesize($file_tmp) === false) {
                            throw new \Exception("Gallery image $i has invalid format.");
                        }
                        $new_filename = 'gallery_' . bin2hex(random_bytes(10)) . '.' . $img_mime_map[$file_mime];
                        if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'products/' . $new_filename)) {
                            $gallery_paths[] = 'uploads/products/' . $new_filename;
                        } else {
                            throw new \Exception("Failed to save gallery image $i.");
                        }
                    } elseif ($gerr !== UPLOAD_ERR_NO_FILE) {
                        throw new \Exception("Gallery image $i upload error (code: $gerr).");
                    }
                }
                $gallery_json = !empty($gallery_paths) ? json_encode($gallery_paths) : '[]';

                // 3. Showcase Video
                $verr = isset($_FILES['video']) ? $_FILES['video']['error'] : UPLOAD_ERR_NO_FILE;
                if ($verr === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['video']['tmp_name'];
                    if ($_FILES['video']['size'] > MAX_UPLOAD_SIZE) {
                        throw new \Exception("Video file exceeds maximum allowed upload size.");
                    }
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

                // Default fallback if no cover image uploaded
                if (empty($image_path)) {
                    $image_path = 'assets/images/product_fallback.jpg';
                }

                // Insert statement
                $stmt = $pdo->prepare("INSERT INTO products (category_id, name, slug, brand, price, discount, sale_price, stock, short_description, description, image_path, gallery_images, video_path, is_featured, is_trending, is_best_seller, related_products, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $category_id ?: null, $name, $slug, $brand, $price, $discount, $sale_price, $stock,
                    $short_desc, $desc, $image_path, $gallery_json, $video_path,
                    $is_featured, $is_trending, $is_best_seller, $related_products_json, $status
                ]);

                // Redirect on success
                header("Location: products.php?created=1");
                exit;
            } catch (\Exception $e) {
                error_log("ProductAdd Error: " . $e->getMessage());
                $message = $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// Fetch categories
$cats = $pdo->query("SELECT id, name FROM categories WHERE status = 'active'")->fetchAll();

// Fetch all products for Related Items search selection
$all_prods = $pdo->query("SELECT id, name, price, image_path FROM products WHERE status = 'active' ORDER BY name ASC")->fetchAll();
?>

<!-- Clean Light/Premium Theme Dashboard Overrides -->
<style>
/* Reset main content background to light grey */
main.admin-content {
    background-color: #f4f5f7 !important;
}
.back-bar a {
    color: #4b5563 !important;
    font-weight: 500;
}
.back-bar a:hover {
    color: #111827 !important;
}
.dashboard-grid {
    display: grid;
    grid-template-columns: 360px 1fr;
    gap: 30px;
    margin-top: 20px;
}
@media (max-width: 992px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}
.card-deck {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 12px !important;
    padding: 30px !important;
    color: #1f2937 !important;
    margin-bottom: 25px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05) !important;
}
.card-deck h3 {
    font-size: 0.9rem !important;
    font-weight: 600 !important;
    text-transform: capitalize !important;
    letter-spacing: 0px !important;
    color: #111827 !important;
    border-bottom: 1px solid #f3f4f6 !important;
    padding-bottom: 15px !important;
    margin-top: 0;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.back-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
}
.action-buttons {
    display: flex;
    gap: 12px;
    align-items: center;
}
.btn-publish {
    background: #007bff !important;
    color: #fff !important;
    border-color: #007bff !important;
}
.btn-publish:hover {
    background: #0056b3 !important;
    border-color: #0056b3 !important;
}
.admin-btn-secondary {
    background: #ffffff !important;
    border-color: #d1d5db !important;
    color: #374151 !important;
}
.admin-btn-secondary:hover {
    background: #f9fafb !important;
    border-color: #9ca3af !important;
    color: #111827 !important;
}
.media-container {
    display: grid;
    grid-template-columns: 1fr;
    gap: 15px;
}
.cover-preview {
    width: 100%;
    height: 220px;
    border: 2px dashed #d1d5db;
    border-radius: 8px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    background-size: cover;
    background-position: center;
    background-color: #f9fafb;
    transition: all 0.2s;
    position: relative;
    overflow: hidden;
}
.cover-preview:hover {
    border-color: #007bff;
    background-color: #f3f4f6;
}
.cover-preview span {
    font-size: 0.75rem;
    color: #6b7280;
}
.cover-preview i {
    font-size: 1.8rem;
    color: #007bff;
    margin-bottom: 10px;
}
.gallery-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
}
.gallery-slot {
    aspect-ratio: 1;
    border: 2px dashed #e5e7eb;
    border-radius: 6px;
    display: flex;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    background-size: cover;
    background-position: center;
    background-color: #f9fafb;
    transition: all 0.2s;
    font-size: 1.2rem;
    color: #007bff;
}
.gallery-slot:hover {
    border-color: #007bff;
    background-color: #f3f4f6;
}

/* Form Styles to match Mockup */
.form-group {
    margin-bottom: 20px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    width: 100%;
}
.form-group label {
    font-size: 0.8rem;
    font-weight: 600;
    color: #374151;
}
.form-group label span {
    color: #dc3545;
}
.form-group input[type="text"],
.form-group input[type="number"],
.form-group select,
.form-group textarea {
    background-color: #ffffff !important;
    color: #1f2937 !important;
    border: 1px solid #d1d5db !important;
    border-radius: 8px !important;
    padding: 12px 16px !important;
    font-size: 0.85rem !important;
    font-family: 'Montserrat', sans-serif !important;
    transition: all 0.2s !important;
    width: 100% !important;
    box-sizing: border-box !important;
    outline: none !important;
}
.form-group input::placeholder,
.form-group textarea::placeholder {
    color: #9ca3af !important;
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #007bff !important;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1) !important;
}

/* Grid Layout Rows */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}
@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

/* Discount Input with % Addon */
.discount-group {
    display: flex;
    align-items: stretch;
    width: 100%;
}
.discount-group input {
    border-top-right-radius: 0px !important;
    border-bottom-right-radius: 0px !important;
    flex: 1;
}
.discount-addon {
    background-color: #f3f4f6;
    border: 1px solid #d1d5db;
    border-left: none;
    border-top-right-radius: 8px;
    border-bottom-right-radius: 8px;
    display: flex;
    align-items: center;
    padding: 0 16px;
    color: #4b5563;
    font-weight: 600;
    font-size: 0.9rem;
}

/* Toggle Switch */
.toggle-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #374151;
}
.toggle-container span {
    font-size: 0.8rem;
    color: #6b7280;
}
.switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 26px;
}
.switch input { 
    opacity: 0;
    width: 0;
    height: 0;
}
.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #e5e7eb;
    transition: .4s;
    border-radius: 34px;
}
.slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}
input:checked + .slider {
    background-color: #007bff;
}
input:checked + .slider:before {
    transform: translateX(24px);
}

/* Tabs */
.tab-headers {
    display: flex;
    border-bottom: 1px solid #e5e7eb;
    margin-bottom: 25px;
    gap: 20px;
}
.tab-header {
    padding: 10px 0;
    color: #6b7280;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    transition: all 0.3s;
    font-weight: 600;
}
.tab-header.active {
    color: #007bff;
    border-color: #007bff;
}
.tab-content {
    display: none;
}
.tab-content.active {
    display: block;
}

/* Related Items List */
.related-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.related-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f9fafb;
    padding: 10px 15px;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
}
.related-item img {
    width: 35px;
    height: 35px;
    object-fit: cover;
    border-radius: 4px;
    margin-right: 12px;
}
.related-item-info {
    display: flex;
    align-items: center;
}
.related-item-info span {
    font-size: 0.75rem;
    font-weight: 600;
    color: #374151;
}
.related-item-price {
    font-size: 0.75rem;
    color: #007bff;
    font-weight: 700;
}
.btn-delete-item {
    color: #dc3545;
    background: transparent;
    border: none;
    cursor: pointer;
    font-size: 0.85rem;
}
</style>

<div class="back-bar">
    <a href="products.php"><i class="fa-solid fa-arrow-left"></i> Back to Catalog</a>
    <div class="action-buttons">
        <button type="button" class="admin-btn admin-btn-secondary" onclick="triggerSubmit('draft')">Save Draft</button>
        <button type="button" class="admin-btn btn-publish" onclick="triggerSubmit('publish')">Publish Product</button>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>" style="margin-bottom:20px;"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<form id="productForm" action="product-add.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    <input type="hidden" name="submit_action" id="submit_action" value="publish">
    <input type="hidden" name="related_ids" id="related_ids" value="">

    <div class="dashboard-grid">
        <!-- Left Sidepanel -->
        <div>
            <!-- Media Showcase Card -->
            <div class="card-deck">
                <h3>Product Media</h3>
                <div class="media-container">
                    <label class="cover-preview" id="coverLabel" onclick="document.querySelector('#coverLabel input[type=file]').click()">
                        <i class="fa-regular fa-image" id="coverIcon"></i>
                        <span id="coverText">Upload Cover Image</span>
                        <input type="file" name="image" style="display:none" onchange="previewImage(this, 'coverLabel', 'coverIcon', 'coverText')">
                    </label>
                    <div class="gallery-grid">
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                            <label class="gallery-slot" id="slotLabel_<?php echo $i; ?>" onclick="document.querySelector('#slotLabel_<?php echo $i; ?> input[type=file]').click()">
                                <i class="fa-solid fa-plus" id="slotIcon_<?php echo $i; ?>"></i>
                                <input type="file" name="gallery_<?php echo $i; ?>" style="display:none" onchange="previewImage(this, 'slotLabel_<?php echo $i; ?>', 'slotIcon_<?php echo $i; ?>', null)">
                            </label>
                        <?php endfor; ?>
                    </div>
                    <div style="margin-top: 15px;">
                        <label style="font-size:0.75rem; color:#4b5563; display:block; margin-bottom:5px; font-weight:600;">Showcase Video File</label>
                        <input type="file" name="video" style="font-size: 0.8rem;">
                    </div>
                </div>
            </div>

            <!-- Visibility Toggle -->
            <div class="card-deck">
                <h3>Visibility</h3>
                <div class="toggle-container">
                    <span>Set search visibility for buyers</span>
                    <label class="switch">
                        <input type="checkbox" id="visibilityToggle" checked onchange="updateStatus(this)">
                        <span class="slider"></span>
                    </label>
                </div>
            </div>

            <!-- Preview Card -->
            <div class="card-deck">
                <h3>Live Preview</h3>
                <p style="font-size:0.75rem; color:#6b7280; margin-bottom:15px;">Want to see how this product layout compiles for customers?</p>
                <button type="button" class="admin-btn admin-btn-secondary" style="width:100%; text-align:center;" onclick="alert('The product must be published to check compiled frontend layout previews!')">View Sandbox Preview</button>
            </div>

            <!-- Related Items -->
            <div class="card-deck">
                <h3>Related Items <button type="button" style="background:transparent; border:none; color:#007bff; cursor:pointer;" onclick="showAddRelatedDialog()"><i class="fa-solid fa-plus-circle"></i></button></h3>
                <div class="related-list" id="relatedList">
                    <div style="text-align:center; font-size:0.75rem; color:#6b7280; padding:10px 0;" id="noRelatedText">No related items linked</div>
                </div>
            </div>
        </div>

        <!-- Right Form Fields -->
        <div class="card-deck" style="padding-top:15px;">
            <div class="tab-headers">
                <div class="tab-header active" onclick="switchTab(event,'general')">General</div>
                <div class="tab-header" onclick="switchTab(event,'advanced')">Advanced</div>
            </div>

            <!-- General Tab -->
            <div class="tab-content active" id="tab-general">
                <div class="form-group">
                    <label>Product Name <span>*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Natural Glow Face Moisturizer" onkeyup="document.getElementById('form-slug').value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-')">
                </div>
                
                <div class="form-group">
                    <label>Product Slug <span>*</span></label>
                    <input type="text" name="slug" id="form-slug" required placeholder="e.g. natural-glow-face-moisturizer">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Status <span>*</span></label>
                        <select name="status" id="form-status">
                            <option value="active">Active</option>
                            <option value="inactive">Draft</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Brand <span>*</span></label>
                        <select name="brand">
                            <option value="AURA">AURA Luxury</option>
                            <option value="Savoy">Savoy Craft</option>
                            <option value="Rabbani">Rabbani Custom</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Category <span>*</span></label>
                        <select name="category_id">
                            <option value="">Select main category</option>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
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
                        <label>Price <span>*</span></label>
                        <input type="number" step="0.01" name="price" required placeholder="e.g. 29.99 PKR">
                    </div>
                    <div class="form-group">
                        <label>Discount</label>
                        <div class="discount-group">
                            <input type="number" min="0" max="99" name="discount" placeholder="e.g. 15">
                            <span class="discount-addon">%</span>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="6" placeholder="Write a short description highlighting key benefits and features"></textarea>
                </div>

                <div class="form-group">
                    <label>Short Catalog Summary</label>
                    <textarea name="short_description" rows="3" placeholder="Brief summary for catalog description"></textarea>
                </div>
            </div>

            <!-- Advanced Tab -->
            <div class="tab-content" id="tab-advanced">
                <div class="form-row">
                    <div class="form-group">
                        <label>Available Stock Count</label>
                        <input type="number" name="stock" value="10" required>
                    </div>
                    <div class="form-group">
                        <label>Featured Attribute</label>
                        <div style="margin-top:10px;">
                            <label style="display:inline; color:#374151;"><input type="checkbox" name="is_featured" value="1" style="width:auto; margin-right:8px;"> Feature in main home sections</label>
                        </div>
                    </div>
                </div>

                <div class="form-row" style="margin-top:20px;">
                    <div class="form-group">
                        <label>Trending Collection Attribute</label>
                        <div style="margin-top:10px;">
                            <label style="display:inline; color:#374151;"><input type="checkbox" name="is_trending" value="1" style="width:auto; margin-right:8px;"> Set in trending items group</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Best Seller Attribute</label>
                        <div style="margin-top:10px;">
                            <label style="display:inline; color:#374151;"><input type="checkbox" name="is_best_seller" value="1" style="width:auto; margin-right:8px;"> Flags as best selling custom piece</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal for choosing related products -->
<div id="relatedBackdrop" class="modal-backdrop" onclick="closeRelatedDialog()"></div>
<div id="relatedModal" class="admin-modal" style="max-height: 70vh; overflow-y: auto;">
    <h3 style="border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 15px; color:#111827;">Link Related Product</h3>
    <div style="margin-bottom:20px;">
        <label style="font-size:0.8rem; color:#4b5563; display:block; margin-bottom:8px;">Search / Select Item</label>
        <select id="relatedSelect" style="width:100%; padding:10px; background:#fff; color:#333; border:1px solid #d1d5db; border-radius:6px; font-size:0.85rem;">
            <option value="">-- Choose Product --</option>
            <?php foreach ($all_prods as $ap): ?>
                <option value="<?php echo $ap['id']; ?>" data-price="<?php echo htmlspecialchars($ap['price']); ?>" data-image="<?php echo htmlspecialchars(BASE_URL . $ap['image_path']); ?>"><?php echo htmlspecialchars($ap['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div style="text-align:right; gap:10px; display:flex; justify-content:flex-end;">
        <button type="button" class="admin-btn admin-btn-secondary" onclick="closeRelatedDialog()">Cancel</button>
        <button type="button" class="admin-btn" onclick="addRelatedItem()">Add Item</button>
    </div>
</div>

<script>
// Tab switcher
function switchTab(e, tabId) {
    document.querySelectorAll('.tab-header').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    
    e.currentTarget.classList.add('active');
    document.getElementById('tab-' + tabId).classList.add('active');
}

// Media upload preview handler
function previewImage(input, labelId, iconId, textId) {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const labelEl = document.getElementById(labelId);
            labelEl.style.backgroundImage = 'url(' + e.target.result + ')';
            labelEl.style.borderStyle = 'solid';
            labelEl.style.borderColor = '#007bff';
            
            if (iconId) document.getElementById(iconId).style.display = 'none';
            if (textId) document.getElementById(textId).style.display = 'none';
        }
        reader.readAsDataURL(file);
    }
}

// Form submit trigger (Draft / Publish status handling)
function triggerSubmit(action) {
    document.getElementById('submit_action').value = action;
    
    // Auto sync status select based on submit buttons as well
    if (action === 'draft') {
        document.getElementById('form-status').value = 'inactive';
    } else {
        document.getElementById('form-status').value = 'active';
    }
    
    document.getElementById('productForm').submit();
}

// Link status select dropdown to toggle switch
function updateStatus(toggle) {
    const statusSelect = document.getElementById('form-status');
    if (toggle.checked) {
        statusSelect.value = 'active';
    } else {
        statusSelect.value = 'inactive';
    }
}

// Related Items UI handling
const relatedIds = [];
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
    
    if (isNaN(id)) return;
    if (relatedIds.includes(id)) {
        alert('This product is already linked as related!');
        return;
    }
    
    relatedIds.push(id);
    document.getElementById('related_ids').value = relatedIds.join(',');
    
    const prod = relatedProductsMap[id];
    const relatedList = document.getElementById('relatedList');
    
    const noRelText = document.getElementById('noRelatedText');
    if (noRelText) noRelText.remove();
    
    const itemHtml = `
        <div class="related-item" id="relatedItem_${id}">
            <div class="related-item-info">
                <img src="${prod.image_path.startsWith('http') ? prod.image_path : '<?php echo BASE_URL; ?>' + prod.image_path}" onerror="this.src='../assets/images/product_fallback.jpg'">
                <span>${prod.name}</span>
            </div>
            <div>
                <span class="related-item-price"><?php echo htmlspecialchars($currency); ?> ${parseFloat(prod.price).toLocaleString()}</span>
                <button type="button" class="btn-delete-item" onclick="removeRelatedItem(${id})" style="margin-left: 10px;"><i class="fa-solid fa-trash-can"></i></button>
            </div>
        </div>
    `;
    relatedList.insertAdjacentHTML('beforeend', itemHtml);
    closeRelatedDialog();
}

function removeRelatedItem(id) {
    const idx = relatedIds.indexOf(id);
    if (idx > -1) {
        relatedIds.splice(idx, 1);
        document.getElementById('related_ids').value = relatedIds.join(',');
    }
    
    const item = document.getElementById('relatedItem_' + id);
    if (item) item.remove();
    
    if (relatedIds.length === 0) {
        document.getElementById('relatedList').innerHTML = `
            <div style="text-align:center; font-size:0.75rem; color:#6b7280; padding:10px 0;" id="noRelatedText">No related items linked</div>
        `;
    }
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
