<?php
/**
 * Category CRUD Management - Premium Light Theme Redesign
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

// Handle CRUD state transitions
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
            $description = sanitize($_POST['description'] ?? '');
            $status = sanitize($_POST['status'] ?? 'active');

            if (empty($name) || empty($slug)) {
                $message = 'Category name and slug are required.';
                $message_type = 'error';
            } else {
                try {
                    $image_path = '';

                    // Check banner graphic upload (strict MIME-to-extension allowlist, no SVG XSS)
                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        $file_tmp = $_FILES['image']['tmp_name'];
                        if ($_FILES['image']['size'] > MAX_UPLOAD_SIZE) {
                            throw new \Exception("Image exceeds maximum allowed upload size.");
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
                            $new_filename = 'cat_' . bin2hex(random_bytes(10)) . '.' . $safe_ext;
                            
                            if (!is_dir(UPLOAD_DIR . 'categories')) {
                                @mkdir(UPLOAD_DIR . 'categories', 0755, true);
                            }
                            
                            $saved = move_uploaded_file($file_tmp, UPLOAD_DIR . 'categories/' . $new_filename);
                            if ($saved) {
                                $image_path = 'uploads/categories/' . $new_filename;
                            } else {
                                throw new \Exception("Failed to save banner image to disk. Check folder permissions.");
                            }
                        } else {
                            throw new \Exception("Invalid image file format. Allowed: JPG, PNG, WEBP, GIF, AVIF (SVG disabled for XSS safety).");
                        }
                    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $err = $_FILES['image']['error'];
                        $err_msgs = [
                            UPLOAD_ERR_INI_SIZE   => 'Image exceeds server upload_max_filesize limit.',
                            UPLOAD_ERR_FORM_SIZE  => 'Image exceeds MAX_FILE_SIZE limit.',
                            UPLOAD_ERR_PARTIAL    => 'Image was only partially uploaded.',
                            UPLOAD_ERR_NO_TMP_DIR => 'Server missing temporary upload directory.',
                            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                            UPLOAD_ERR_EXTENSION  => 'A PHP extension blocked the file upload.',
                        ];
                        throw new \Exception($err_msgs[$err] ?? "File upload error code: $err");
                    }

                    if ($action === 'create') {
                        // Check slug unique
                        $slug_chk = $pdo->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");
                        $slug_chk->execute([$slug]);
                        if ($slug_chk->fetch()) {
                            throw new \Exception("A category with this slug already exists.");
                        }

                        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, image_path, status) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$name, $slug, $description, $image_path, $status]);
                        $message = 'Category created successfully!';
                    } else if ($action === 'update') {
                        $query = "UPDATE categories SET name = ?, slug = ?, description = ?, status = ?";
                        $vals = [$name, $slug, $description, $status];

                        if (!empty($image_path)) {
                            $query .= ", image_path = ?";
                            $vals[] = $image_path;
                        }

                        $query .= " WHERE id = ?";
                        $vals[] = $id;

                        $stmt = $pdo->prepare($query);
                        $stmt->execute($vals);
                        $message = 'Category updated successfully!';
                    }
                } catch (\Exception $e) {
                    $message = $e->getMessage();
                    $message_type = 'error';
                }
            }
        } else if ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            try {
                // Dissociate from existing products
                $pdo->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?")->execute([$id]);
                
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $message = 'Category deleted successfully!';
            } catch (\Exception $e) {
                $message = 'Error deleting category.';
                $message_type = 'error';
            }
        }
    }
}

// Fetch all categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
?>

<style>
/* Reset main content background to light grey */
main.admin-content {
    background-color: #f4f5f7 !important;
}

.categories-container {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 30px;
    margin-top: 20px;
}

@media (max-width: 992px) {
    .categories-container {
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
    font-size: 0.95rem !important;
    font-weight: 600 !important;
    text-transform: capitalize !important;
    letter-spacing: 0px !important;
    color: #111827 !important;
    border-bottom: 1px solid #f3f4f6 !important;
    padding-bottom: 15px !important;
    margin-top: 0;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 0.8rem;
    font-weight: 500;
    color: #374151;
    margin-bottom: 6px;
}

.form-group input[type="text"],
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 0.85rem;
    background: #fff;
    color: #1f2937;
    outline: none;
    transition: border-color 0.2s;
}

.form-group input[type="text"]:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #007bff;
}

.cover-preview {
    width: 100%;
    height: 160px;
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
    background-color: #f0f7ff;
}

.cover-preview i {
    font-size: 1.8rem;
    color: #007bff;
    margin-bottom: 8px;
}

.cover-preview span {
    font-size: 0.75rem;
    color: #4b5563;
}

/* Table Card Overrides & Scrollbars */
.admin-table-card {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 12px !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05) !important;
    max-height: 400px;
    overflow-y: scroll !important;
    overflow-x: auto !important;
    scrollbar-width: thin;
    scrollbar-color: #94a3b8 #f1f5f9;
    position: relative;
}

/* Custom Vertical & Horizontal Scrollbar (ورٹیکل اسکرول بار) */
.admin-table-card::-webkit-scrollbar {
    width: 9px;
    height: 9px;
}
.admin-table-card::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 8px;
    border-left: 1px solid #e2e8f0;
}
.admin-table-card::-webkit-scrollbar-thumb {
    background: #94a3b8;
    border-radius: 8px;
    border: 2px solid #f1f5f9;
}
.admin-table-card::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}

.admin-table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
}

.admin-table th {
    position: sticky;
    top: 0;
    z-index: 5;
    background: #f9fafb !important;
    color: #374151 !important;
    font-size: 0.75rem !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    padding: 14px 20px !important;
    border-bottom: 1px solid #e5e7eb !important;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}

.admin-table td {
    padding: 14px 20px !important;
    border-bottom: 1px solid #f3f4f6 !important;
    color: #4b5563 !important;
    font-size: 0.85rem !important;
    vertical-align: middle;
}

.admin-table td strong {
    color: #111827 !important;
    font-weight: 600 !important;
}

.admin-table tr:hover td {
    background: #f9fafb;
}

.category-thumbnail {
    width: 64px;
    height: 40px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid #e5e7eb;
}

/* Status Badges */
.status-badge {
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-active {
    background: #def7ec;
    color: #03543f;
}

.status-inactive {
    background: #fde8e8;
    color: #9b1c1c;
}

/* Button overrides */
.btn-primary {
    background: #007bff !important;
    color: #fff !important;
    border: 1px solid #007bff !important;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-primary:hover {
    background: #0056b3 !important;
    border-color: #0056b3 !important;
}

.btn-secondary {
    background: #ffffff !important;
    border: 1px solid #d1d5db !important;
    color: #374151 !important;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-secondary:hover {
    background: #f9fafb !important;
    color: #111827 !important;
}

.btn-action-edit {
    background: #f3f4f6;
    border: 1px solid #e5e7eb;
    color: #374151;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.72rem;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-action-edit:hover {
    background: #e5e7eb;
    color: #111827;
}

.btn-action-delete {
    background: #fde8e8;
    border: 1px solid #fbd5d5;
    color: #9b1c1c;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 0.72rem;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-action-delete:hover {
    background: #f8b4b4;
    color: #7f1d1d;
}
</style>

<div class="table-title-bar" style="margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
    <h2 style="color:#111827; font-size:1.4rem; font-weight:700;">Product Categories</h2>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>" style="margin-bottom:20px;"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="categories-container">
    <!-- LEFT: FORM CARD -->
    <div class="card-deck" style="height: fit-content;">
        <h3 id="form-card-title">Add New Category</h3>
        
        <form action="categories.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" id="form-action" value="create">
            <input type="hidden" name="id" id="form-id" value="">

            <!-- Category Banner Image Slot -->
            <div class="form-group">
                <label>Category Banner</label>
                <div class="cover-preview" id="coverPreview" onclick="document.getElementById('categoryImage').click()">
                    <div id="coverPlaceholder" style="display:flex; flex-direction:column; align-items:center; justify-content:center;">
                        <i class="fa-solid fa-image"></i>
                        <span>Upload Banner Image</span>
                    </div>
                </div>
                <input type="file" name="image" id="categoryImage" accept="image/*" style="display:none;" onchange="previewBanner(this)">
            </div>

            <div class="form-group">
                <label>Category Name *</label>
                <input type="text" name="name" id="form-name" required placeholder="e.g. Timepieces" 
                       onkeyup="document.getElementById('form-slug').value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-')">
            </div>

            <div class="form-group">
                <label>Category Slug *</label>
                <input type="text" name="slug" id="form-slug" required placeholder="e.g. timepieces">
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="form-desc" rows="3" placeholder="Describe this collection..."></textarea>
            </div>

            <div class="form-group">
                <label>Visibility Status</label>
                <select name="status" id="form-status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div style="display:flex; gap:10px; margin-top:30px;">
                <button type="button" class="btn-secondary" style="flex:1;" onclick="resetForm()">Reset</button>
                <button type="submit" class="btn-primary" style="flex:1;">Save Category</button>
            </div>
        </form>
    </div>

    <!-- RIGHT: LIST TABLE -->
    <div class="admin-table-card">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Banner</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat): 
                        $banner = !empty($cat['image_path']) ? BASE_URL . $cat['image_path'] : BASE_URL . 'assets/images/category_fallback.jpg';
                    ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($banner); ?>" class="category-thumbnail" onerror="this.src='<?php echo BASE_URL; ?>assets/images/category_fallback.jpg'">
                            </td>
                            <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                            <td><code><?php echo htmlspecialchars($cat['slug']); ?></code></td>
                            <td style="max-width:250px; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">
                                <?php echo htmlspecialchars($cat['description']); ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($cat['status']); ?>">
                                    <?php echo ucfirst($cat['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex; gap:6px;">
                                    <button class="btn-action-edit" onclick="populateEditForm(<?php echo htmlspecialchars(json_encode($cat)); ?>)">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <form action="categories.php" method="POST" style="margin:0;" onsubmit="return confirm('Are you sure you want to delete this category? Associated products will become uncategorized.');">
                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit" class="btn-action-delete">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:#9ca3af;">No categories found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function previewBanner(input) {
    const preview = document.getElementById('coverPreview');
    const placeholder = document.getElementById('coverPlaceholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.style.backgroundImage = `url('${e.target.result}')`;
            if (placeholder) placeholder.style.display = 'none';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function populateEditForm(cat) {
    document.getElementById('form-card-title').textContent = 'Edit Category: ' + cat.name;
    document.getElementById('form-action').value = 'update';
    document.getElementById('form-id').value = cat.id;
    
    document.getElementById('form-name').value = cat.name;
    document.getElementById('form-slug').value = cat.slug;
    document.getElementById('form-desc').value = cat.description || '';
    document.getElementById('form-status').value = cat.status;

    // Reset file input value so new selection triggers onchange
    const fileInput = document.getElementById('categoryImage');
    if (fileInput) fileInput.value = '';

    // Set banner preview if exists
    const preview = document.getElementById('coverPreview');
    const placeholder = document.getElementById('coverPlaceholder');
    if (cat.image_path) {
        preview.style.backgroundImage = `url('<?php echo BASE_URL; ?>${cat.image_path}')`;
        if (placeholder) placeholder.style.display = 'none';
    } else {
        preview.style.backgroundImage = 'none';
        if (placeholder) placeholder.style.display = 'flex';
    }
    
    // Scroll to form on mobile
    document.getElementById('form-card-title').scrollIntoView({ behavior: 'smooth' });
}

function resetForm() {
    document.getElementById('form-card-title').textContent = 'Add New Category';
    document.getElementById('form-action').value = 'create';
    document.getElementById('form-id').value = '';
    
    document.getElementById('form-name').value = '';
    document.getElementById('form-slug').value = '';
    document.getElementById('form-desc').value = '';
    document.getElementById('form-status').value = 'active';

    const fileInput = document.getElementById('categoryImage');
    if (fileInput) fileInput.value = '';

    const preview = document.getElementById('coverPreview');
    const placeholder = document.getElementById('coverPlaceholder');
    preview.style.backgroundImage = 'none';
    if (placeholder) placeholder.style.display = 'flex';
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
