<?php
// api/admin-action.php — CRUD voucher + stats cho Admin Panel
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

// ── LẤY THỐNG KÊ TỔNG QUAN ──
if ($action === 'get_stats') {
    $users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users"))['cnt'];
    $orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM orders"))['cnt'];
    $revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE status = 'Delivered'"))['total'] ?? 0;
    $restaurants = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM restaurants WHERE is_open = 1"))['cnt'];
    
    echo json_encode([
        'success' => true,
        'users' => intval($users),
        'orders' => intval($orders),
        'revenue' => intval($revenue),
        'restaurants' => intval($restaurants)
    ]);
    exit;
}

// ── LẤY DANH SÁCH VOUCHER ──
if ($action === 'get_vouchers') {
    $result = mysqli_query($conn, "SELECT * FROM vouchers ORDER BY id DESC");
    $vouchers = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $vouchers[] = $row;
    }
    echo json_encode(['success' => true, 'vouchers' => $vouchers]);
    exit;
}

// ── TẠO VOUCHER MỚI ──
if ($action === 'create_voucher') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $type = $_POST['type'] ?? 'percent';
    $discount = floatval($_POST['discount'] ?? 0);
    $min_spend = intval($_POST['min_spend'] ?? 0);
    $max_uses = !empty($_POST['max_uses']) ? intval($_POST['max_uses']) : null;
    $expiry = $_POST['expiry'] ?? '';
    
    // Server-side validation
    if (empty($code) || $discount <= 0 || empty($expiry)) {
        echo json_encode(['success' => false, 'message' => 'Code, discount, and expiry date are required.']);
        exit;
    }
    
    // Validate code format
    if (!preg_match('/^[A-Z0-9]{3,20}$/', $code)) {
        echo json_encode(['success' => false, 'message' => 'Code must be 3-20 uppercase alphanumeric characters.']);
        exit;
    }
    
    // Kiểm tra trùng code
    $code_esc = mysqli_real_escape_string($conn, $code);
    $check = mysqli_query($conn, "SELECT id FROM vouchers WHERE code = '$code_esc'");
    if (mysqli_num_rows($check) > 0) {
        echo json_encode(['success' => false, 'message' => 'Voucher code already exists.']);
        exit;
    }
    
    // Validate type
    if (!in_array($type, ['percent', 'fixed'])) {
        $type = 'percent';
    }
    
    // Nếu percent thì discount = percentage value, nếu fixed thì nhân 100 để lưu cents
    $disc_val = ($type === 'fixed') ? intval($discount * 100) : intval($discount);
    $min_cents = intval($min_spend * 100);
    $max_sql = $max_uses !== null ? $max_uses : 'NULL';
    $expiry_esc = mysqli_real_escape_string($conn, $expiry);
    
    $sql = "INSERT INTO vouchers (code, discount_amount, discount_type, min_spend, max_uses, expiry_date, is_active) 
            VALUES ('$code_esc', $disc_val, '$type', $min_cents, $max_sql, '$expiry_esc', 1)";
    
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true, 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    exit;
}

// ── BẬT/TẮT VOUCHER ──
if ($action === 'toggle_voucher') {
    $id = intval($_POST['id']);
    $v = mysqli_fetch_assoc(mysqli_query($conn, "SELECT is_active FROM vouchers WHERE id = $id"));
    if (!$v) {
        echo json_encode(['success' => false, 'message' => 'Voucher not found.']);
        exit;
    }
    $new_state = $v['is_active'] ? 0 : 1;
    mysqli_query($conn, "UPDATE vouchers SET is_active = $new_state WHERE id = $id");
    echo json_encode(['success' => true, 'is_active' => $new_state]);
    exit;
}

// ── XÓA VOUCHER ──
if ($action === 'delete_voucher') {
    $id = intval($_POST['id']);
    $check = mysqli_query($conn, "SELECT id FROM vouchers WHERE id = $id");
    if (mysqli_num_rows($check) === 0) {
        echo json_encode(['success' => false, 'message' => 'Voucher not found.']);
        exit;
    }
    mysqli_query($conn, "DELETE FROM vouchers WHERE id = $id");
    echo json_encode(['success' => true]);
    exit;
}
// ── THÊM NHÀ HÀNG ──
if ($action === 'add_restaurant') {
    $name = trim($_POST['name'] ?? '');
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Restaurant name is required.']);
        exit;
    }
    $address = trim($_POST['address'] ?? '');
    $owner_id = intval($_POST['owner_id'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $delivery_time = intval($_POST['delivery_time'] ?? 30);
    $delivery_fee = intval($_POST['delivery_fee'] ?? 0);

    $stmt = mysqli_prepare($conn, "INSERT INTO restaurants (name, address, owner_id, category_id, delivery_time, delivery_fee, is_open, rating) VALUES (?, ?, ?, ?, ?, ?, 1, 0)");
    mysqli_stmt_bind_param($stmt, "ssiiii", $name, $address, $owner_id, $category_id, $delivery_time, $delivery_fee);
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true, 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    exit;
}

// ── BẬT/TẮT NHÀ HÀNG ──
if ($action === 'toggle_restaurant') {
    $id = intval($_POST['id']);
    $is_open = intval($_POST['is_open']);
    mysqli_query($conn, "UPDATE restaurants SET is_open = $is_open WHERE id = $id");
    echo json_encode(['success' => true]);
    exit;
}

// ── XÓA NHÀ HÀNG ──
if ($action === 'delete_restaurant') {
    $id = intval($_POST['id']);
    // Xóa menu items trước (foreign key)
    mysqli_query($conn, "DELETE FROM menu_items WHERE restaurant_id = $id");
    mysqli_query($conn, "DELETE FROM restaurants WHERE id = $id");
    echo json_encode(['success' => true]);
    exit;
}

// ── THÊM MENU ITEM ──
if ($action === 'add_menu_item') {
    $name = trim($_POST['name'] ?? '');
    $restaurant_id = intval($_POST['restaurant_id'] ?? 0);
    $price = intval($_POST['price'] ?? 0);
    if (empty($name) || !$restaurant_id || !$price) {
        echo json_encode(['success' => false, 'message' => 'Name, restaurant, and price are required.']);
        exit;
    }
    $desc = trim($_POST['description'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $discount = !empty($_POST['discount_price']) ? intval($_POST['discount_price']) : null;
    $image_url = null;

    // Xử lý upload ảnh
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $new_name = 'menu_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $new_name)) {
                $image_url = $new_name;
            }
        }
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO menu_items (name, description, price, discount_price, restaurant_id, category_id, image_url, is_available) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
    mysqli_stmt_bind_param($stmt, "ssiiiss", $name, $desc, $price, $discount, $restaurant_id, $category_id, $image_url);
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true, 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    exit;
}

// ── BẬT/TẮT MENU ITEM ──
if ($action === 'toggle_menu_item') {
    $id = intval($_POST['id']);
    $is_available = intval($_POST['is_available']);
    mysqli_query($conn, "UPDATE menu_items SET is_available = $is_available WHERE id = $id");
    echo json_encode(['success' => true]);
    exit;
}

// ── XÓA MENU ITEM ──
if ($action === 'delete_menu_item') {
    $id = intval($_POST['id']);
    mysqli_query($conn, "DELETE FROM menu_items WHERE id = $id");
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
