<?php
/**
 * Administrator & User Accounts CRUD
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

// Handle account CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    
    // CSRF check
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'Security check failed. Token mismatch.';
        $message_type = 'error';
    } else {
        if ($action === 'create' || $action === 'update') {
            $id = intval($_POST['id'] ?? 0);
            $name = sanitize($_POST['name'] ?? '');
            $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
            $password = $_POST['password'] ?? '';
            $role = sanitize($_POST['role'] ?? 'customer');
            $status = sanitize($_POST['status'] ?? 'active');

            if (empty($name) || !$email) {
                $message = 'Valid name and email address are required.';
                $message_type = 'error';
            } else {
                try {
                    if ($action === 'create') {
                        if (empty($password) || strlen($password) < 6) {
                            throw new \Exception("Password is required and must be at least 6 characters.");
                        }
                        
                        // Check duplicate email
                        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                        $check->execute([$email]);
                        if ($check->fetch()) {
                            throw new \Exception("Email is already registered.");
                        }

                        $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$name, $email, $hashed_pass, $role, $status]);
                        $message = 'User account created successfully!';
                    } else if ($action === 'update') {
                        // Prevent administrator from deactivating or demoting themselves
                        if ($id === $_SESSION['user_id'] && ($role !== 'admin' || $status !== 'active')) {
                            throw new \Exception("You cannot change your own administrative role or status.");
                        }

                        $query = "UPDATE users SET name = ?, email = ?, role = ?, status = ?";
                        $vals = [$name, $email, $role, $status];

                        if (!empty($password)) {
                            if (strlen($password) < 6) {
                                throw new \Exception("New password must be at least 6 characters.");
                            }
                            $query .= ", password = ?";
                            $vals[] = password_hash($password, PASSWORD_DEFAULT);
                        }

                        $query .= " WHERE id = ?";
                        $vals[] = $id;

                        $stmt = $pdo->prepare($query);
                        $stmt->execute($vals);
                        $message = 'User account updated successfully!';
                    }
                } catch (\Exception $e) {
                    $message = $e->getMessage();
                    $message_type = 'error';
                }
            }
        } else if ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            try {
                // Prevent self deletion
                if ($id === $_SESSION['user_id']) {
                    throw new \Exception("You cannot delete your own account.");
                }

                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $message = 'User account deleted successfully!';
            } catch (\Exception $e) {
                $message = $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// Fetch all system users
$system_users = $pdo->query("SELECT * FROM users ORDER BY role ASC, id DESC")->fetchAll();
?>

<div class="table-title-bar" style="margin-bottom:30px;">
    <h2>Administrative & User Accounts</h2>
    <button class="admin-btn" onclick="openAddModal()">Add Account</button>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="admin-table-card">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Account ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($system_users as $u): ?>
                <tr>
                    <td><strong>#<?php echo str_pad($u['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                    <td><?php echo htmlspecialchars($u['name']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td>
                        <span style="border: 1px solid <?php echo $u['role'] === 'admin' ? 'var(--gold)' : 'var(--text-muted)'; ?>; padding:2px 6px; font-size:0.7rem; color:<?php echo $u['role'] === 'admin' ? 'var(--gold)' : 'var(--text-secondary)'; ?>; text-transform:uppercase;">
                            <?php echo $u['role']; ?>
                        </span>
                    </td>
                    <td><span class="status-badge status-<?php echo strtolower($u['status']); ?>"><?php echo $u['status']; ?></span></td>
                    <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                    <td>
                        <button class="admin-btn" style="padding: 4px 10px; font-size:0.7rem;" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($u)); ?>)">Edit</button>
                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                            <form action="users.php" method="POST" style="display:inline-block;" onsubmit="return confirm('Permanently delete this account?');">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                <button type="submit" class="admin-btn admin-btn-danger" style="padding: 4px 10px; font-size:0.7rem;">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal Form -->
<div id="user-modal" class="admin-modal">
    <h3 id="modal-title" style="text-transform:uppercase; border-bottom:1px solid var(--border); padding-bottom:10px; color:var(--gold);">Account Details</h3>
    
    <form action="users.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <input type="hidden" name="action" id="form-action" value="create">
        <input type="hidden" name="id" id="form-id" value="">

        <div class="form-group">
            <label>Name</label>
            <input type="text" name="name" id="form-name" required placeholder="e.g. John Doe">
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" id="form-email" required placeholder="e.g. admin@luxury.com">
        </div>

        <div class="form-group">
            <label>Password (<span id="pass-indicator">Required</span>)</label>
            <input type="password" name="password" id="form-password" placeholder="••••••••">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Security Role</label>
                <select name="role" id="form-role">
                    <option value="customer">Customer Portal</option>
                    <option value="admin">Administrator (Full Access)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Visibility status</label>
                <select name="status" id="form-status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>

        <div style="text-align:right; margin-top:30px;">
            <button type="button" class="admin-btn admin-btn-secondary" onclick="toggleAdminModal('user-modal')">Cancel</button>
            <button type="submit" class="admin-btn">Save Account</button>
        </div>
    </form>
</div>

<script>
function openAddModal() {
    document.getElementById('modal-title').textContent = 'Add Account';
    document.getElementById('form-action').value = 'create';
    document.getElementById('form-id').value = '';
    
    document.getElementById('form-name').value = '';
    document.getElementById('form-email').value = '';
    document.getElementById('form-password').value = '';
    document.getElementById('form-role').value = 'customer';
    document.getElementById('form-status').value = 'active';
    document.getElementById('pass-indicator').textContent = 'Required, min 6 chars';

    toggleAdminModal('user-modal');
}

function openEditModal(user) {
    document.getElementById('modal-title').textContent = 'Edit Account: ' + user.name;
    document.getElementById('form-action').value = 'update';
    document.getElementById('form-id').value = user.id;
    
    document.getElementById('form-name').value = user.name;
    document.getElementById('form-email').value = user.email;
    document.getElementById('form-password').value = '';
    document.getElementById('form-role').value = user.role;
    document.getElementById('form-status').value = user.status;
    document.getElementById('pass-indicator').textContent = 'Leave empty to keep current';

    toggleAdminModal('user-modal');
}
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
