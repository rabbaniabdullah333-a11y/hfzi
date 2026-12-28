<?php
/**
 * Product CRUD Management
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

if (isset($_GET['created'])) {
    $message = 'Product created successfully!';
    $message_type = 'success';
} else if (isset($_GET['updated'])) {
    $message = 'Product updated successfully!';
    $message_type = 'success';
}

// Handle Product Add / Edit Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    
    // CSRF check
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'CSRF security token verification failed.';
        $message_type = 'error';
    } else {
        if ($action === 'create' || $action === 'update') {
            $id = intval($_POST['id'] ?? 0);
            $name = sanitize($_POST['name'] ?? '');
            $slug = sanitize($_POST['slug'] ?? '');
            $short_desc = $_POST['short_description'] ?? ''; // Keep HTML tags for short description
            $desc = $_POST['description'] ?? ''; // Keep HTML tags if rich text editor is used
            $price = floatval($_POST['price'] ?? 0.00);
            $sale_price = !empty($_POST['sale_price']) ? floatval($_POST['sale_price']) : null;
            $category_id = intval($_POST['category_id'] ?? 0);
            $stock = intval($_POST['stock'] ?? 0);
            $is_featured = isset($_POST['is_featured']) ? 1 : 0;
            $is_trending = isset($_POST['is_trending']) ? 1 : 0;
            $is_best_seller = isset($_POST['is_best_seller']) ? 1 : 0;
            $status = sanitize($_POST['status'] ?? 'active');

            if (empty($name) || empty($slug) || $price <= 0) {
                $message = 'Please fill in Name, Slug, and valid Price.';
                $message_type = 'error';
            } else {
                try {
                    // Uploads processor helper
                    $image_path = '';
                    $video_path = null;

                    // 1. Process Main Image Upload
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES['image']['tmp_name'];
                        $file_mime = mime_content_type($file_tmp);
                        
                        if (in_array($file_mime, ALLOWED_IMAGE_TYPES)) {
                            $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                            $new_filename = 'prod_' . bin2hex(random_bytes(10)) . '.' . $ext;
                            
                            if (!is_dir(UPLOAD_DIR . 'products')) {
                                mkdir(UPLOAD_DIR . 'products', 0777, true);
                            }
                            
                            if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'products/' . $new_filename)) {
                                $image_path = 'uploads/products/' . $new_filename;
                            }
                        } else {
                            throw new \Exception("Invalid image file format.");
                        }
                    }

                    // 2. Process Video Upload
                    if (isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES['video']['tmp_name'];
                        $file_mime = mime_content_type($file_tmp);
                        
                        if (in_array($file_mime, ALLOWED_VIDEO_TYPES)) {
                            $ext = pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION);
                            $new_filename = 'video_' . bin2hex(random_bytes(10)) . '.' . $ext;
                            
                            if (!is_dir(UPLOAD_DIR . 'products')) {
                                mkdir(UPLOAD_DIR . 'products', 0777, true);
                            }

                            if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'products/' . $new_filename)) {
                                $video_path = 'uploads/products/' . $new_filename;
                            }
                        } else {
                            throw new \Exception("Invalid video file format.");
                        }
                    }

                    if ($action === 'create') {
                        // Check slug duplicate
                        $slug_chk = $pdo->prepare("SELECT id FROM products WHERE slug = ? LIMIT 1");
                        $slug_chk->execute([$slug]);
                        if ($slug_chk->fetch()) {
                            throw new \Exception("A product with this slug already exists.");
                        }

                        // Insert statement
                        $stmt = $pdo->prepare("INSERT INTO products (category_id, name, slug, short_description, description, price, sale_price, image_path, video_path, stock, is_featured, is_trending, is_best_seller, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$category_id ?: null, $name, $slug, $short_desc, $desc, $price, $sale_price, $image_path, $video_path, $stock, $is_featured, $is_trending, $is_best_seller, $status]);
                        $message = 'Product created successfully!';
                    } else if ($action === 'update') {
                        // Build update statement
                        $query = "UPDATE products SET category_id = ?, name = ?, slug = ?, short_description = ?, description = ?, price = ?, sale_price = ?, stock = ?, is_featured = ?, is_trending = ?, is_best_seller = ?, status = ?";
                        $vals = [$category_id ?: null, $name, $slug, $short_desc, $desc, $price, $sale_price, $stock, $is_featured, $is_trending, $is_best_seller, $status];

                        if (!empty($image_path)) {
                            $query .= ", image_path = ?";
                            $vals[] = $image_path;
                        }
                        if ($video_path !== null) {
                            $query .= ", video_path = ?";
                            $vals[] = $video_path;
                        }

                        $query .= " WHERE id = ?";
                        $vals[] = $id;

                        $stmt = $pdo->prepare($query);
                        $stmt->execute($vals);
                        $message = 'Product updated successfully!';
                    }
                } catch (\Exception $e) {
                    $message = $e->getMessage();
                    $message_type = 'error';
                }
            }
        } else if ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            try {
                $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                $stmt->execute([$id]);
                $message = 'Product deleted successfully!';
            } catch (\Exception $e) {
                $message = 'Error deleting product. It might be referenced in orders.';
                $message_type = 'error';
            }
        }
    }
}

// --- CSV Import Handler ---
$import_results = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_csv') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'CSRF token verification failed.';
        $message_type = 'error';
    } elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Please upload a valid CSV file.';
        $message_type = 'error';
    } else {
        $tmp = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($tmp, 'r');
        if (!$handle) {
            $message = 'Could not read uploaded file.';
            $message_type = 'error';
        } else {
            // Read header row
            $headers = fgetcsv($handle);
            if (!$headers) {
                $message = 'Empty or invalid CSV file.';
                $message_type = 'error';
            } else {
                $headers = array_map('trim', $headers);

                // Ensure required columns exist
                $required = ['name', 'price'];
                $missing = array_diff($required, $headers);
                if (!empty($missing)) {
                    $message = 'CSV missing required columns: ' . implode(', ', $missing);
                    $message_type = 'error';
                } else {
                    // Preload categories for name lookup
                    $cat_map = [];
                    $cat_rows = $pdo->query("SELECT id, name FROM categories")->fetchAll();
                    foreach ($cat_rows as $cr) {
                        $cat_map[strtolower(trim($cr['name']))] = $cr['id'];
                    }

                    $success_count = 0;
                    $error_rows = [];
                    $row_num = 1; // header is row 1

                    $insert_sql = "INSERT INTO products (category_id, name, slug, brand, price, sale_price, stock, short_description, description, is_featured, is_trending, is_best_seller, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $insert_stmt = $pdo->prepare($insert_sql);

                    while (($row = fgetcsv($handle)) !== false) {
                        $row_num++;
                        $data = array_combine($headers, array_map('trim', $row));

                        if (empty($data['name'])) {
                            $error_rows[] = "Row $row_num: empty name";
                            continue;
                        }

                        try {
                            $name = sanitize($data['name']);
                            $slug = !empty($data['slug']) ? sanitize($data['slug']) : preg_replace('/[^a-z0-9]+/', '-', strtolower($name)) . '-' . bin2hex(random_bytes(4));
                            $price = floatval($data['price'] ?? 0);

                            if ($price <= 0) {
                                $error_rows[] = "Row $row_num ('$name'): invalid price";
                                continue;
                            }

                            // Resolve category
                            $category_id = null;
                            if (!empty($data['category_id']) && is_numeric($data['category_id'])) {
                                $category_id = intval($data['category_id']);
                            } elseif (!empty($data['category'])) {
                                $cat_key = strtolower(trim($data['category']));
                                $category_id = $cat_map[$cat_key] ?? null;
                            }

                            $brand = sanitize($data['brand'] ?? 'Rabbani Zone');
                            $sale_price = !empty($data['sale_price']) ? floatval($data['sale_price']) : null;
                            $stock = intval($data['stock'] ?? 10);
                            $short_desc = $data['short_description'] ?? '';
                            $desc = $data['description'] ?? '';
                            $is_featured = in_array(strtolower($data['is_featured'] ?? ''), ['1', 'yes', 'true']) ? 1 : 0;
                            $is_trending = in_array(strtolower($data['is_trending'] ?? ''), ['1', 'yes', 'true']) ? 1 : 0;
                            $is_best_seller = in_array(strtolower($data['is_best_seller'] ?? ''), ['1', 'yes', 'true']) ? 1 : 0;
                            $status = in_array(strtolower($data['status'] ?? ''), ['inactive', 'draft']) ? 'inactive' : 'active';

                            // Check slug duplicate
                            $chk = $pdo->prepare("SELECT id FROM products WHERE slug = ? LIMIT 1");
                            $chk->execute([$slug]);
                            if ($chk->fetch()) {
                                $slug .= '-' . bin2hex(random_bytes(3));
                            }

                            $insert_stmt->execute([$category_id, $name, $slug, $brand, $price, $sale_price, $stock, $short_desc, $desc, $is_featured, $is_trending, $is_best_seller, $status]);
                            $success_count++;
                        } catch (\Exception $e) {
                            $error_rows[] = "Row $row_num ('{$data['name']}'): " . $e->getMessage();
                        }
                    }

                    fclose($handle);
                    $import_results = ['success' => $success_count, 'errors' => $error_rows];
                    $message = "CSV import complete: $success_count product(s) added, " . count($error_rows) . " error(s).";
                    $message_type = $success_count > 0 ? 'success' : 'error';
                }
            }
        }
    }
}

// Sample CSV download
if (isset($_GET['download_sample'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sample_products_import.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['name', 'slug', 'category', 'category_id', 'brand', 'price', 'sale_price', 'stock', 'short_description', 'description', 'is_featured', 'is_trending', 'is_best_seller', 'status']);
    fputcsv($out, ['Classic Leather Watch', '', 'Watches', '', 'Rabbani Zone', '150.00', '120.00', '50', 'Premium leather strap watch', 'Full description here...', '1', '0', '1', 'active']);
    fputcsv($out, ['Gold Pendant Set', 'gold-pendant-set', 'Jewelry', '', 'Rabbani Zone', '250.00', '', '30', 'Elegant 24k gold pendant', '', '0', '1', '0', 'active']);
    fputcsv($out, ['Smart Band Pro', '', '', '2', 'Rabbani Zone', '80.00', '65.00', '100', 'Fitness smart band', '', '1', '1', '0', 'active']);
    fclose($out);
    exit;
}

// --- Quick-Add Handler ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_add') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'CSRF token verification failed.';
        $message_type = 'error';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $stock = intval($_POST['stock'] ?? 10);
        $status = sanitize($_POST['status'] ?? 'active');

        if (empty($name) || $price <= 0) {
            $message = 'Please enter a product name and a valid price.';
            $message_type = 'error';
        } else {
            try {
                $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($name)) . '-' . bin2hex(random_bytes(4));
                $chk = $pdo->prepare("SELECT id FROM products WHERE slug = ? LIMIT 1");
                $chk->execute([$slug]);
                if ($chk->fetch()) {
                    $slug .= '-' . bin2hex(random_bytes(3));
                }

                // Process image upload (strict MIME-to-extension allowlist)
                $image_path = 'assets/images/product_fallback.jpg';
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['image']['tmp_name'];
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $file_mime = $finfo->file($file_tmp);
                    $img_mime_map = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp'];
                    if ($_FILES['image']['size'] <= MAX_UPLOAD_SIZE && isset($img_mime_map[$file_mime]) && @getimagesize($file_tmp) !== false) {
                        if (!is_dir(UPLOAD_DIR . 'products')) {
                            mkdir(UPLOAD_DIR . 'products', 0755, true);
                        }
                        $new_filename = 'prod_' . bin2hex(random_bytes(10)) . '.' . $img_mime_map[$file_mime];
                        if (move_uploaded_file($file_tmp, UPLOAD_DIR . 'products/' . $new_filename)) {
                            $image_path = 'uploads/products/' . $new_filename;
                        }
                    }
                }

                $stmt = $pdo->prepare("INSERT INTO products (category_id, name, slug, price, stock, status, image_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$category_id ?: null, $name, $slug, $price, $stock, $status, $image_path]);
                $message = 'Product "' . htmlspecialchars($name) . '" created successfully!';
                $message_type = 'success';
            } catch (\Exception $e) {
                $message = 'Error creating product: ' . $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// --- Inline Image Update Handler ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_image') {
    $response = ['success' => false, 'message' => ''];
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'CSRF verification failed.';
    } else {
        $product_id = intval($_POST['product_id'] ?? 0);
        if ($product_id <= 0) {
            $response['message'] = 'Invalid product ID.';
    } elseif (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $err = $_FILES['file']['error'] ?? 'no file';
        $err_msgs = [UPLOAD_ERR_INI_SIZE=>'File too large (server limit)', UPLOAD_ERR_FORM_SIZE=>'File too large', UPLOAD_ERR_PARTIAL=>'Partial upload', UPLOAD_ERR_NO_FILE=>'No file selected', UPLOAD_ERR_NO_TMP_DIR=>'Missing temp dir', UPLOAD_ERR_CANT_WRITE=>'Write failed', UPLOAD_ERR_EXTENSION=>'Blocked'];
        $response['message'] = 'Upload error: ' . ($err_msgs[$err] ?? 'Code '.$err);
    } else {
        $file_tmp = $_FILES['file']['tmp_name'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $file_mime = $finfo->file($file_tmp);
        $img_mime_map = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp'];
        if ($_FILES['file']['size'] > MAX_UPLOAD_SIZE) {
            $response['message'] = 'File exceeds maximum upload size.';
        } elseif (!isset($img_mime_map[$file_mime]) || @getimagesize($file_tmp) === false) {
            $response['message'] = 'Invalid format: ' . ($file_mime ?: 'unknown');
        } else {
            $new_filename = 'prod_' . bin2hex(random_bytes(10)) . '.' . $img_mime_map[$file_mime];
            if (!is_dir(UPLOAD_DIR . 'products')) {
                if (!mkdir(UPLOAD_DIR . 'products', 0755, true)) {
                    $response['message'] = 'Failed to create upload directory.';
                    header('Content-Type: application/json');
                    echo json_encode($response);
                    exit;
                }
            }
            if (!is_writable(UPLOAD_DIR . 'products')) {
                $response['message'] = 'Upload directory not writable.';
            } elseif (move_uploaded_file($file_tmp, UPLOAD_DIR . 'products/' . $new_filename)) {
                $img_path = 'uploads/products/' . $new_filename;
                $stmt = $pdo->prepare("UPDATE products SET image_path = ? WHERE id = ?");
                $stmt->execute([$img_path, $product_id]);
                $response['success'] = true;
                $response['message'] = 'Image updated.';
                $response['image_url'] = BASE_URL . $img_path;
            } else {
                $response['message'] = 'Failed to save file - check directory permissions.';
            }
        }
    }
    }
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Fetch categories for selecting
$cats = $pdo->query("SELECT id, name FROM categories WHERE status = 'active'")->fetchAll();

// Fetch products directory listing
$prods = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
?>

<!-- Title and action -->
<div class="table-title-bar" style="margin-bottom:20px;">
    <h2>Product Catalog</h2>
    <div style="display:flex; gap:10px; align-items:center;">
        <button type="button" class="admin-btn admin-btn-secondary" onclick="toggleCsvImport()" style="font-size:0.8rem;">&#128229; CSV Import</button>
        <button type="button" class="admin-btn admin-btn-secondary" onclick="openQuickAdd()" style="font-size:0.8rem;">+ Quick Add</button>
        <a href="product-add.php" class="admin-btn">Add Product</a>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- CSV Import Card (collapsible) -->
<div id="csvImportCard" style="display:none; background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:25px; margin-bottom:25px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
    <h3 style="margin:0 0 15px 0; font-size:0.9rem; color:#111827;">Bulk CSV Import</h3>
    <p style="font-size:0.8rem; color:#6b7280; margin-bottom:15px;">
        Upload a CSV file with product data. 
        <a href="?download_sample=1" style="color:#007bff; text-decoration:underline;">Download sample CSV</a>
        to see the required format.
    </p>
    <form method="POST" enctype="multipart/form-data" style="display:flex; gap:15px; align-items:flex-end; flex-wrap:wrap;">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <input type="hidden" name="action" value="import_csv">
        <div style="flex:1; min-width:250px;">
            <label style="font-size:0.75rem; color:#4b5563; display:block; margin-bottom:5px; font-weight:600;">Select CSV File</label>
            <input type="file" name="csv_file" accept=".csv" required style="font-size:0.85rem; padding:8px; border:1px solid #d1d5db; border-radius:6px; width:100%; box-sizing:border-box;">
        </div>
        <button type="submit" class="admin-btn" style="padding:10px 24px;">Import Products</button>
    </form>
    <?php if (!empty($import_results)): ?>
        <div style="margin-top:15px; padding:12px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; font-size:0.8rem;">
            <strong style="color:#166534;"><?php echo $import_results['success']; ?> product(s)</strong> imported successfully.
            <?php if (!empty($import_results['errors'])): ?>
                <div style="margin-top:8px; color:#dc2626;">
                    <strong><?php echo count($import_results['errors']); ?> error(s):</strong>
                    <ul style="margin:5px 0 0 15px; padding:0;">
                        <?php foreach ($import_results['errors'] as $err): ?>
                            <li><?php echo htmlspecialchars($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.img-upload-cell { position:relative; display:inline-block; cursor:pointer; }
.img-upload-cell .img-upload-overlay {
    position:absolute; inset:0; background:rgba(0,0,0,0.45);
    display:flex; align-items:center; justify-content:center;
    opacity:0; transition:opacity 0.2s; border-radius:4px;
    color:#fff; font-size:1rem;
}
.img-upload-cell:hover .img-upload-overlay { opacity:1; }
</style>

<script>
function toggleCsvImport() {
    var card = document.getElementById('csvImportCard');
    card.style.display = card.style.display === 'none' ? 'block' : 'none';
}

// Inline image upload
function uploadProductImage(productId, cellEl) {
    var input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = function() {
        var file = input.files[0];
        if (!file) return;
        var fd = new FormData();
        fd.append('action', 'update_image');
        fd.append('csrf_token', '<?php echo generate_csrf_token(); ?>');
        fd.append('product_id', productId);
        fd.append('file', file);
        var img = cellEl.querySelector('img');
        if (img) img.style.opacity = '0.4';
        fetch('products.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success && img) {
                    img.src = data.image_url + '?t=' + Date.now();
                    img.style.opacity = '1';
                } else {
                    alert(data.message || 'Upload failed.');
                    if (img) img.style.opacity = '1';
                }
            })
            .catch(function() { alert('Upload failed.'); if (img) img.style.opacity = '1'; });
    };
    input.click();
}

// Quick-Add Modal
function openQuickAdd() {
    document.getElementById('quickAddBackdrop').classList.add('active');
    document.getElementById('quickAddModal').classList.add('active');
    document.getElementById('quickAddName').focus();
}
function closeQuickAdd() {
    document.getElementById('quickAddBackdrop').classList.remove('active');
    document.getElementById('quickAddModal').classList.remove('active');
}
function quickAddSubmit() {
    var name = document.getElementById('quickAddName').value.trim();
    var price = document.getElementById('quickAddPrice').value.trim();
    if (!name) { alert('Please enter a product name.'); return; }
    if (!price || parseFloat(price) <= 0) { alert('Please enter a valid price.'); return; }
    document.getElementById('quickAddForm').submit();
}
</script>

<!-- Quick-Add Modal -->
<div id="quickAddBackdrop" class="modal-backdrop" onclick="closeQuickAdd()"></div>
<div id="quickAddModal" class="admin-modal" style="max-width:520px;">
    <h3 style="border-bottom:1px solid #e5e7eb; padding-bottom:12px; margin-bottom:20px; color:#111827;">Quick Add Product</h3>
    <form id="quickAddForm" method="POST" action="products.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <input type="hidden" name="action" value="quick_add">
        <div class="form-group">
            <label>Product Name <span>*</span></label>
            <input type="text" id="quickAddName" name="name" required placeholder="e.g. Classic Leather Watch">
        </div>
        <div class="form-group">
            <label>Price <span>*</span></label>
            <input type="number" step="0.01" id="quickAddPrice" name="price" required placeholder="e.g. 149.99">
        </div>
        <div class="form-group">
            <label>Product Image</label>
            <input type="file" name="image" accept="image/*" style="padding:8px; border:1px solid #d1d5db; border-radius:6px; background:#fff; width:100%; box-sizing:border-box;">
        </div>
        <div class="form-row" style="grid-template-columns:1fr 1fr; gap:15px;">
            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">-- Select --</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Stock</label>
                <input type="number" name="stock" value="10" min="0">
            </div>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="active">Active</option>
                <option value="inactive">Draft</option>
            </select>
        </div>
    </form>
    <div style="text-align:right; display:flex; gap:10px; justify-content:flex-end; margin-top:20px;">
        <button type="button" class="admin-btn admin-btn-secondary" onclick="closeQuickAdd()">Cancel</button>
        <button type="button" class="admin-btn" onclick="quickAddSubmit()">Create Product</button>
    </div>
</div>

<!-- Products Grid Table -->
<div class="admin-table-card">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Image</th>
                <th>Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Flags</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($prods as $p): ?>
                <tr>
                    <td>
                        <div class="img-upload-cell" onclick="uploadProductImage(<?php echo $p['id']; ?>, this)" title="Click to change image">
                            <img src="<?php echo BASE_URL . $p['image_path']; ?>" style="width:50px;height:50px;object-fit:cover;border:1px solid var(--border);border-radius:4px;display:block;" onerror="this.src='../assets/images/product_fallback.jpg'">
                            <div class="img-upload-overlay"><i class="fa-solid fa-camera"></i></div>
                        </div>
                    </td>
                    <td><strong><?php echo htmlspecialchars($p['name']); ?></strong><br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($p['slug']); ?></small></td>
                    <td><?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?></td>
                    <td style="color:var(--gold); font-weight:600;">
                        <?php if ($p['sale_price']): ?>
                            <span style="text-decoration:line-through; font-size:0.75rem; color:var(--text-muted);"><?php echo $currency . number_format($p['price'], 2); ?></span>
                            <span><?php echo $currency . number_format($p['sale_price'], 2); ?></span>
                        <?php else: ?>
                            <span><?php echo $currency . number_format($p['price'], 2); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $p['stock']; ?> units</td>
                    <td>
                        <?php if ($p['is_featured']): ?><span style="border: 1px solid var(--gold); padding:2px 5px; font-size:0.6rem; color:var(--gold); text-transform:uppercase;">Feat</span><?php endif; ?>
                        <?php if ($p['is_trending']): ?><span style="border: 1px solid #17a2b8; padding:2px 5px; font-size:0.6rem; color:#17a2b8; text-transform:uppercase;">Trend</span><?php endif; ?>
                        <?php if ($p['is_best_seller']): ?><span style="border: 1px solid var(--success); padding:2px 5px; font-size:0.6rem; color:var(--success); text-transform:uppercase;">Seller</span><?php endif; ?>
                    </td>
                    <td><span class="status-badge status-<?php echo strtolower($p['status']); ?>"><?php echo $p['status']; ?></span></td>
                    <td>
                        <a href="product-edit.php?id=<?php echo $p['id']; ?>" class="admin-btn" style="padding: 4px 10px; font-size:0.7rem;">Edit</a>
                        <form action="products.php" method="POST" style="display:inline-block;" onsubmit="return confirm('Delete this product permanently?');">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                            <button type="submit" class="admin-btn admin-btn-danger" style="padding: 4px 10px; font-size:0.7rem;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>



<?php
require_once __DIR__ . '/includes/footer.php';
?>
