<?php
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_POST['action'] ?? '';

if ($action === 'get') {
    echo json_encode(['success' => true, 'cart' => $_SESSION['cart']]);
    exit;
}

if ($action === 'add') {
    $item_id = intval($_POST['item_id']);
    $restaurant_id = intval($_POST['restaurant_id']);
    $name = $_POST['name'];
    $price = floatval($_POST['price']);
    $qty = intval($_POST['qty']);

    // Check if cart is from another restaurant
    if (!empty($_SESSION['cart']) && $_SESSION['cart_restaurant_id'] != $restaurant_id) {
        // Clear cart or return error. Let's return error
        echo json_encode(['success' => false, 'message' => 'You can only order from one restaurant at a time. Clear your cart first.']);
        exit;
    }

    $_SESSION['cart_restaurant_id'] = $restaurant_id;

    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['item_id'] == $item_id && abs($item['price'] - $price) < 0.01) {
            $item['qty'] += $qty;
            $found = true;
            break;
        }
    }
    if (!$found) {
        $_SESSION['cart'][] = [
            'item_id' => $item_id,
            'name' => $name,
            'price' => $price,
            'qty' => $qty
        ];
    }
    echo json_encode(['success' => true, 'cart' => $_SESSION['cart']]);
    exit;
}

if ($action === 'update') {
    $index = intval($_POST['index']);
    $delta = intval($_POST['delta']);
    
    if (isset($_SESSION['cart'][$index])) {
        $_SESSION['cart'][$index]['qty'] += $delta;
        if ($_SESSION['cart'][$index]['qty'] <= 0) {
            array_splice($_SESSION['cart'], $index, 1);
        }
    }
    if (empty($_SESSION['cart'])) {
        unset($_SESSION['cart_restaurant_id']);
    }
    echo json_encode(['success' => true, 'cart' => $_SESSION['cart']]);
    exit;
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    unset($_SESSION['cart_restaurant_id']);
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'place_order') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Please sign in to place an order.']);
        exit;
    }
    if (empty($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $restaurant_id = $_SESSION['cart_restaurant_id'];
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $payment_method_id = $_POST['payment_method_id'] ?? '';

    // Handle new payment method storage
    if ($payment_method_id === 'new') {
        $type = trim($_POST['pm_type'] ?? '');
        $provider = trim($_POST['pm_provider'] ?? '');
        $raw_account = trim($_POST['pm_account'] ?? '');
        $expiry = trim($_POST['pm_expiry'] ?? '');

        if (!empty($type) && !empty($provider) && !empty($raw_account)) {
            $account_mask = '';
            if ($type === 'Credit Card') {
                $digits = preg_replace('/\D/', '', $raw_account);
                $last4 = substr($digits, -4);
                $account_mask = '**** **** **** ' . $last4;
            } else if ($type === 'E-Wallet') {
                $digits = preg_replace('/\D/', '', $raw_account);
                if (strlen($digits) >= 10) {
                    $account_mask = substr($digits, 0, 3) . '****' . substr($digits, -3);
                } else {
                    $account_mask = '****' . substr($digits, -3);
                }
            } else {
                $account_mask = '****';
            }

            $check_def = mysqli_query($conn, "SELECT id FROM user_payment_methods WHERE user_id = $user_id LIMIT 1");
            $is_default = (mysqli_num_rows($check_def) == 0) ? 1 : 0;

            $stmt = mysqli_prepare($conn, "INSERT INTO user_payment_methods (user_id, type, provider, account_mask, expiry_date, is_default) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "issssi", $user_id, $type, $provider, $account_mask, $expiry, $is_default);
            mysqli_stmt_execute($stmt);
        }
    }

    // Server-side validation
    if (empty($address)) {
        echo json_encode(['success' => false, 'message' => 'Delivery address is required.']);
        exit;
    }

    $address = mysqli_real_escape_string($conn, $address);
    $notes = mysqli_real_escape_string($conn, $notes);
    $total = 0;
    
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['qty'];
    }
    
    // Lấy phí giao hàng từ restaurant
    $res_query = mysqli_query($conn, "SELECT delivery_fee FROM restaurants WHERE id = $restaurant_id");
    $res_info = mysqli_fetch_assoc($res_query);
    $fee_cents = $res_info ? intval($res_info['delivery_fee']) : 0;
    
    // Chuyển giá sang cents (cart lưu giá dạng dollars)
    $total_cents = intval($total * 100) + $fee_cents;

    $sql = "INSERT INTO orders (user_id, restaurant_id, total_amount, shipping_fee, status, delivery_address, delivery_notes) 
            VALUES ($user_id, $restaurant_id, $total_cents, $fee_cents, 'Pending', '$address', '$notes')";
    if (mysqli_query($conn, $sql)) {
        $order_id = mysqli_insert_id($conn);
        
        // Insert từng item vào order_items
        foreach ($_SESSION['cart'] as $item) {
            $item_id = intval($item['item_id']);
            $qty = intval($item['qty']);
            $u_price = intval($item['price'] * 100);
            mysqli_query($conn, "INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price) VALUES ($order_id, $item_id, $qty, $u_price)");
        }
        
        // Ghi log trạng thái đơn hàng (audit trail)
        mysqli_query($conn, "INSERT INTO order_status_logs (order_id, status, note) VALUES ($order_id, 'Pending', 'Order placed by customer')");
        
        // Xóa giỏ hàng
        $_SESSION['cart'] = [];
        unset($_SESSION['cart_restaurant_id']);
        
        echo json_encode(['success' => true, 'order_id' => $order_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error placing order: ' . mysqli_error($conn)]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
