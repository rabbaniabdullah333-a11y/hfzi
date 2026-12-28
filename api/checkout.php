<?php
/**
 * AJAX API: Checkout & Orders Intake Processor
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If placing order
    if (isset($_POST['place_order'])) {
        if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
            $response['message'] = 'Your shopping bag is empty.';
            echo json_encode($response);
            exit;
        }

        $customer_name = trim((string)($_POST['name'] ?? ''));
        $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $phone = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $country = trim((string)($_POST['country'] ?? ''));
        $payment_method = trim((string)($_POST['payment_method'] ?? 'COD'));

        if (empty($customer_name) || !$email || empty($phone) || empty($address) || empty($city) || empty($country)) {
            $response['message'] = 'Please complete all customer details with a valid email address.';
            echo json_encode($response);
            exit;
        }

        $allowed_methods = ['COD', 'Stripe', 'PayPal', 'JazzCash', 'EasyPaisa'];
        if (!in_array($payment_method, $allowed_methods, true)) {
            $payment_method = 'COD';
        }

        try {
            $pdo->beginTransaction();

            $ids = array_keys($_SESSION['cart']);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND status = 'active' FOR UPDATE");
            $stmt->execute($ids);
            $products = $stmt->fetchAll();

            $subtotal = 0.00;
            $cart_items = [];

            foreach ($products as $prod) {
                $qty = max(1, intval($_SESSION['cart'][$prod['id']] ?? 1));
                if ($prod['stock'] < $qty) {
                    throw new \Exception("Product '{$prod['name']}' has insufficient stock. Only {$prod['stock']} units left.");
                }
                $price = $prod['sale_price'] ?: $prod['price'];
                $subtotal += ($price * $qty);
                $cart_items[] = [
                    'id' => $prod['id'],
                    'name' => $prod['name'],
                    'price' => $price,
                    'qty' => $qty
                ];
            }

            // Calculate coupon discount (enforces min_spend)
            $applied_coupon = $_SESSION['coupon'] ?? null;
            $discount_amount = 0.00;
            if ($applied_coupon) {
                $min_spend = floatval($applied_coupon['min_spend'] ?? 0);
                if ($min_spend <= 0 || $subtotal >= $min_spend) {
                    if (!empty($applied_coupon['discount_type']) && $applied_coupon['discount_type'] === 'fixed') {
                        $discount_amount = min($subtotal, floatval($applied_coupon['discount_value'] ?? 0));
                    } elseif (!empty($applied_coupon['discount_percent'])) {
                        $discount_amount = ($subtotal * floatval($applied_coupon['discount_percent'])) / 100;
                    } elseif (!empty($applied_coupon['discount_value'])) {
                        $discount_amount = ($subtotal * floatval($applied_coupon['discount_value'])) / 100;
                    }
                }
            }
            $grand_total = max(0, $subtotal - $discount_amount);

            // Create order header record
            $user_id = $_SESSION['user_id'] ?? null;
            $payment_status = ($payment_method === 'Stripe' || $payment_method === 'PayPal') ? 'paid' : 'pending';

            $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, email, phone, address, city, country, total_price, payment_method, payment_status, order_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $customer_name, $email, $phone, $address, $city, $country, $grand_total, $payment_method, $payment_status]);
            $placed_order_id = $pdo->lastInsertId();

            // Insert order items & reduce stock
            $item_insert = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
            $stock_deduct = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($cart_items as $item) {
                $item_insert->execute([$placed_order_id, $item['id'], $item['name'], $item['price'], $item['qty']]);
                $stock_deduct->execute([$item['qty'], $item['id']]);
            }

            // Track checkout stage completed
            track_checkout_stage($pdo, 'completed', $customer_name, $email, $phone, $placed_order_id);

            // Record multi-touch marketing attribution
            record_order_attribution($pdo, $placed_order_id, $customer_name, $grand_total, $user_id);

            $pdo->commit();
            
            // Clear cart and coupon session
            $_SESSION['cart'] = [];
            unset($_SESSION['coupon']);

            $response['success'] = true;
            $response['order_id'] = intval($placed_order_id);
            $response['message'] = 'Acquisition completed successfully.';

        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('API checkout error: ' . $e->getMessage());
            $response['message'] = ($e instanceof \PDOException) ? 'Order could not be completed. Please try again.' : $e->getMessage();
        }
    } else {
        // Funnel tracking only
        $stage = sanitize($_POST['stage'] ?? 'opened');
        $name = sanitize($_POST['name'] ?? null);
        $email = sanitize($_POST['email'] ?? null);
        $phone = sanitize($_POST['phone'] ?? null);

        track_checkout_stage($pdo, $stage, $name, $email, $phone);
        $response['success'] = true;
        $response['message'] = 'Funnel stage recorded.';
    }
}

echo json_encode($response);
exit;
?>
