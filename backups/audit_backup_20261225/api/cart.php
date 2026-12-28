<?php
/**
 * AJAX API: Cart & Coupon Manager
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

$response = ['success' => false, 'message' => 'Invalid Request'];

// Initialize cart session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$valid_coupons = [
    'RZONE10' => 10,
    'AURA10'  => 10,
    'LUXE10'  => 10,
    'LUXE20'  => 20,
    'VIP25'   => 25,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');

    // ── Handle Coupon Actions ─────────────────────────
    if ($action === 'apply_coupon') {
        $code = strtoupper(trim(sanitize($_POST['coupon_code'] ?? '')));
        if (empty($code)) {
            $response['message'] = 'Please enter a coupon code.';
            echo json_encode($response);
            exit;
        }

        // 1. Look up coupon in database
        $found = null;
        try {
            $cStmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER(code) = ? AND status = 'active' LIMIT 1");
            $cStmt->execute([$code]);
            $found = $cStmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            $found = null;
        }

        if ($found) {
            // Check expiry date if set
            if (!empty($found['expiry_date']) && strtotime($found['expiry_date']) < strtotime(date('Y-m-d'))) {
                $response['message'] = "Coupon '{$code}' has expired.";
                echo json_encode($response);
                exit;
            }

            // Check usage limit if set
            if (!empty($found['usage_limit']) && intval($found['times_used']) >= intval($found['usage_limit'])) {
                $response['message'] = "Coupon '{$code}' has reached its maximum redemption limit.";
                echo json_encode($response);
                exit;
            }

            $discount_type = $found['discount_type'] ?? 'percentage';
            $discount_val = floatval($found['discount_value']);
            $percent = ($discount_type === 'percentage') ? $discount_val : 0;
            $min_spend = floatval($found['min_spend'] ?? 0);

            $_SESSION['coupon'] = [
                'id'               => intval($found['id']),
                'code'             => $found['code'],
                'title'            => $found['title'],
                'discount_type'    => $discount_type,
                'discount_value'   => $discount_val,
                'discount_percent' => $percent,
                'min_spend'        => $min_spend
            ];

            $descMsg = ($discount_type === 'percentage') ? "{$percent}% discount activated!" : "Flat deduction applied!";
            $response['success'] = true;
            $response['message'] = "Coupon '{$found['code']}' applied! {$descMsg}";
            $response['coupon'] = $_SESSION['coupon'];
        } elseif (isset($valid_coupons[$code])) {
            // Fallback for pre-configured codes
            $_SESSION['coupon'] = [
                'code'             => $code,
                'title'            => 'Promotional Voucher',
                'discount_type'    => 'percentage',
                'discount_value'   => $valid_coupons[$code],
                'discount_percent' => $valid_coupons[$code],
                'min_spend'        => 0
            ];
            $response['success'] = true;
            $response['message'] = "Coupon '{$code}' applied! {$valid_coupons[$code]}% discount added.";
            $response['coupon'] = $_SESSION['coupon'];
        } else {
            $response['message'] = 'Invalid or expired coupon code.';
        }
        $response['total_items'] = array_sum($_SESSION['cart']);
        echo json_encode($response);
        exit;
    } elseif ($action === 'remove_coupon') {
        unset($_SESSION['coupon']);
        $response['success'] = true;
        $response['message'] = 'Coupon removed.';
        $response['total_items'] = array_sum($_SESSION['cart']);
        echo json_encode($response);
        exit;
    }

    $product_id = intval($_POST['product_id'] ?? 0);
    $qty = intval($_POST['qty'] ?? 1);

    if ($product_id <= 0) {
        $response['message'] = 'Invalid product ID.';
        echo json_encode($response);
        exit;
    }

    // Verify product exists and is active
    $stmt = $pdo->prepare("SELECT id, name, stock FROM products WHERE id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        $response['message'] = 'Product not found or unavailable.';
        echo json_encode($response);
        exit;
    }

    switch ($action) {
        case 'add':
            // Add or increment quantity
            if (isset($_SESSION['cart'][$product_id])) {
                $new_qty = $_SESSION['cart'][$product_id] + $qty;
            } else {
                $new_qty = $qty;
            }

            // Check stock limits
            if ($new_qty > $product['stock']) {
                $response['message'] = "Cannot add more. Only {$product['stock']} items available in stock.";
                $response['success'] = false;
            } else {
                $_SESSION['cart'][$product_id] = $new_qty;
                $response['success'] = true;
                $response['message'] = "Added to cart.";
            }
            break;

        case 'update':
            // Update quantity exactly
            if ($qty <= 0) {
                unset($_SESSION['cart'][$product_id]);
                $response['success'] = true;
                $response['message'] = "Removed from cart.";
            } else if ($qty > $product['stock']) {
                $response['message'] = "Insufficient stock. Only {$product['stock']} units left.";
                $response['success'] = false;
            } else {
                $_SESSION['cart'][$product_id] = $qty;
                $response['success'] = true;
                $response['message'] = "Cart updated.";
            }
            break;

        case 'remove':
            // Remove completely
            if (isset($_SESSION['cart'][$product_id])) {
                unset($_SESSION['cart'][$product_id]);
            }
            $response['success'] = true;
            $response['message'] = "Product removed from cart.";
            break;

        default:
            $response['message'] = 'Action not supported.';
            break;
    }

    $response['total_items'] = array_sum($_SESSION['cart']);
    if (isset($_SESSION['coupon'])) {
        $response['coupon'] = $_SESSION['coupon'];
    }
}

echo json_encode($response);
exit;
?>
