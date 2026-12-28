<?php
/**
 * Customers Directory Panel
 */
require_once __DIR__ . '/includes/header.php';

// Fetch registered customer list
try {
    $stmt = $pdo->prepare("SELECT id, name, email, status, created_at FROM users WHERE role = 'customer' ORDER BY id DESC");
    $stmt->execute();
    $customers = $stmt->fetchAll();
} catch (\Exception $e) {
    $customers = [];
}
?>

<div class="table-title-bar">
    <h2>Client Directory</h2>
</div>

<div class="admin-table-card">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Customer ID</th>
                <th>Client Name</th>
                <th>Email Address</th>
                <th>Account Status</th>
                <th>Registration Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($customers)): ?>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><strong>#<?php echo str_pad($c['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($c['status']); ?>"><?php echo $c['status']; ?></span></td>
                        <td><?php echo date('M d, Y H:i', strtotime($c['created_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center; color:var(--text-muted);">No client accounts registered yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
