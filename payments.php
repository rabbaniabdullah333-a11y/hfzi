<?php
/**
 * Payments Ledger and Gateway Stats Panel
 */
require_once __DIR__ . '/includes/header.php';

// Change Payment state handler
$message = '';
$message_type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $order_id = intval($_POST['order_id'] ?? 0);
    $payment_status = trim((string)($_POST['payment_status'] ?? 'pending'));
    $allowed_statuses = ['pending', 'paid', 'failed', 'refunded'];

    // CSRF check
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'Security check failed.';
        $message_type = 'error';
    } elseif ($order_id <= 0 || !in_array($payment_status, $allowed_statuses, true)) {
        $message = 'Invalid order ID or payment status.';
        $message_type = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
            $stmt->execute([$payment_status, $order_id]);
            $message = "Payment status updated for order #{$order_id}.";
        } catch (\Exception $e) {
            error_log('Payment update error: ' . $e->getMessage());
            $message = 'Unable to update payment status.';
            $message_type = 'error';
        }
    }
}

// 1. Query Gateway aggregations
try {
    $stats = $pdo->query("SELECT payment_method, 
                            SUM(CASE WHEN payment_status = 'paid' THEN total_price ELSE 0 END) as paid_sum,
                            SUM(CASE WHEN payment_status = 'pending' THEN total_price ELSE 0 END) as pending_sum,
                            SUM(CASE WHEN payment_status = 'failed' THEN total_price ELSE 0 END) as failed_sum
                            FROM orders GROUP BY payment_method")->fetchAll();
} catch (\Exception $e) {
    $stats = [];
}

// 2. Query transactions ledger
try {
    $transactions = $pdo->query("SELECT id, customer_name, total_price, payment_method, payment_status, created_at FROM orders ORDER BY id DESC LIMIT 50")->fetchAll();
} catch (\Exception $e) {
    $transactions = [];
}
?>

<div class="table-title-bar">
    <h2>Payment Gateway Management</h2>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type === 'error' ? 'error' : 'success'; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Payment statistics cards -->
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:20px; margin-bottom: 40px;">
    <?php 
    $gateways = ['COD', 'Stripe', 'PayPal', 'JazzCash', 'EasyPaisa'];
    foreach ($gateways as $gate): 
        $paid = 0.00; $pending = 0.00; $failed = 0.00;
        foreach ($stats as $row) {
            if ($row['payment_method'] === $gate) {
                $paid = floatval($row['paid_sum']);
                $pending = floatval($row['pending_sum']);
                $failed = floatval($row['failed_sum']);
                break;
            }
        }
    ?>
        <div style="background: var(--bg-card); border: 1px solid var(--border); padding: 25px; transition: all 0.3s ease;">
            <h3 style="font-size:0.8rem; text-transform:uppercase; color:var(--gold); border-bottom:1px solid var(--border); padding-bottom:10px; margin-bottom:15px; letter-spacing:1px;">
                <i class="fa-solid fa-credit-card" style="margin-right:10px;"></i> <?php echo $gate; ?> stats
            </h3>
            
            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.8rem;">
                <span style="color:var(--text-muted);">Total Paid:</span>
                <strong style="color:var(--success);"><?php echo $currency . number_format($paid, 2); ?></strong>
            </div>
            
            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.8rem;">
                <span style="color:var(--text-muted);">Total Pending:</span>
                <strong style="color:var(--gold);"><?php echo $currency . number_format($pending, 2); ?></strong>
            </div>

            <div style="display:flex; justify-content:space-between; font-size:0.8rem;">
                <span style="color:var(--text-muted);">Total Failed:</span>
                <strong style="color:var(--danger);"><?php echo $currency . number_format($failed, 2); ?></strong>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Transactions ledger table -->
<div class="admin-table-card">
    <div class="table-title-bar">
        <h3>Transactions ledger</h3>
    </div>
    
    <table class="admin-table">
        <thead>
            <tr>
                <th>Order Ref</th>
                <th>Client Name</th>
                <th>Gateway Method</th>
                <th>Total Value</th>
                <th>Payment State</th>
                <th>Acquired Date</th>
                <th>Action Toggle</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($transactions)): ?>
                <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td><strong>#<?php echo str_pad($tx['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                        <td><?php echo htmlspecialchars($tx['customer_name']); ?></td>
                        <td><strong><?php echo htmlspecialchars($tx['payment_method']); ?></strong></td>
                        <td style="color:var(--gold); font-weight:600;"><?php echo $currency . number_format($tx['total_price'], 2); ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($tx['payment_status']); ?>"><?php echo $tx['payment_status']; ?></span></td>
                        <td><?php echo date('M d, Y H:i', strtotime($tx['created_at'])); ?></td>
                        <td>
                            <form action="payments.php" method="POST" style="margin:0; background:transparent; padding:0; border:0; display:inline-flex; gap:10px;">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="order_id" value="<?php echo $tx['id']; ?>">
                                <select name="payment_status" style="font-size:0.75rem; padding: 2px; background:#1c1c1c; border:1px solid #333; color:#fff;">
                                    <option value="pending" <?php echo $tx['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="paid" <?php echo $tx['payment_status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                    <option value="failed" <?php echo $tx['payment_status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                </select>
                                <button type="submit" name="update_payment" class="admin-btn" style="padding: 2px 8px; font-size: 0.65rem;">Toggle</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align:center; color:var(--text-muted);">No payment transactions ledger entries.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
