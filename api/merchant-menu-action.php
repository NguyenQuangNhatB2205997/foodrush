<?php
/**
 * api/merchant-menu-action.php
 * Xử lý các nghiệp vụ thêm/sửa/xóa/toggle menu items cho merchant.
 * Bảo mật: Xác thực session và CHỈ CÓ THỂ tương tác với các items thuộc restaurant_id của Merchant IDOR.
 */
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Merchant') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized Access. Merchant only.']);
    exit;
}

$merchant_id = intval($_SESSION['user_id']);
$action = $_POST['action'] ?? '';

// TRONG TẤT CẢ REQUESTS, ĐẦU TIÊN LẤY restaurant_id THUỘC VỀ MERCHANT NÀY:
$r_query = mysqli_query($conn, "SELECT id FROM restaurants WHERE owner_id = $merchant_id LIMIT 1");
if (mysqli_num_rows($r_query) === 0) {
    echo json_encode(['success' => false, 'message' => 'No active restaurant found for your account.']);
    exit;
}
$restaurant_id = mysqli_fetch_assoc($r_query)['id'];

// Hàm hỗ trợ kiểm tra quyền sở hữu món ăn
function verify_item_ownership($conn, $item_id, $restaurant_id) {
    if (!$item_id) return false;
    $chk = mysqli_query($conn, "SELECT id FROM menu_items WHERE id = $item_id AND restaurant_id = $restaurant_id LIMIT 1");
    return mysqli_num_rows($chk) > 0;
}

// ============================================================
// 1. TẠO MỚI MENU ITEM
// ============================================================
if ($action === 'create_item') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : 'NULL';
    $price = intval($_POST['price'] ?? 0);
    $discount_price = !empty($_POST['discount_price']) ? intval($_POST['discount_price']) : 'NULL';

    if (empty($name) || $price <= 0) {
        echo json_encode(['success' => false, 'message' => 'Name and valid base price are required.']);
        exit;
    }

    $image_url_val = 'NULL';
    // Xử lý upload ảnh
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $new_name = 'menu_item_' . $merchant_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $new_name)) {
                $image_url_val = "'$new_name'";
            }
        }
    }

    $name_esc = mysqli_real_escape_string($conn, $name);
    $desc_esc = mysqli_real_escape_string($conn, $description);

    $sql = "INSERT INTO menu_items (restaurant_id, category_id, name, description, image_url, price, discount_price, is_available) 
            VALUES ($restaurant_id, $category_id, '$name_esc', '$desc_esc', $image_url_val, $price, $discount_price, 1)";
            
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true, 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['success' => false, 'message' => 'DB Insert Error: ' . mysqli_error($conn)]);
    }
    exit;
}


// ============================================================
// 2. CẬP NHẬT MENU ITEM
// ============================================================
if ($action === 'update_item') {
    $id = intval($_POST['id'] ?? 0);
    if (!verify_item_ownership($conn, $id, $restaurant_id)) {
        echo json_encode(['success' => false, 'message' => 'IDOR Alert: You do not own this menu item.']);
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : 'NULL';
    $price = intval($_POST['price'] ?? 0);
    $discount_price = !empty($_POST['discount_price']) ? intval($_POST['discount_price']) : 'NULL';

    if (empty($name) || $price <= 0) {
        echo json_encode(['success' => false, 'message' => 'Name and valid base price are required.']);
        exit;
    }

    $name_esc = mysqli_real_escape_string($conn, $name);
    $desc_esc = mysqli_real_escape_string($conn, $description);

    $img_update_sql = "";
    // Xử lý upload ảnh nếu có thay đổi
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $new_name = 'menu_item_' . $merchant_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $new_name)) {
                $img_update_sql = ", image_url = '$new_name'";
            }
        }
    }

    $sql = "UPDATE menu_items SET 
            name = '$name_esc', 
            description = '$desc_esc', 
            category_id = $category_id, 
            price = $price, 
            discount_price = $discount_price
            $img_update_sql
            WHERE id = $id AND restaurant_id = $restaurant_id";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'DB Update Error: ' . mysqli_error($conn)]);
    }
    exit;
}


// ============================================================
// 3. XÓA MENU ITEM TỪ CƠ SỞ DỮ LIỆU
// ============================================================
if ($action === 'delete_item') {
    $id = intval($_POST['id'] ?? 0);
    if (!verify_item_ownership($conn, $id, $restaurant_id)) {
        echo json_encode(['success' => false, 'message' => 'IDOR Alert: You do not own this menu item.']);
        exit;
    }
    
    // Check constraints - ideally we soft delete or ensure order_items allows sets null, but our schema says RESTRICT.
    // If it's attached to past orders, it will fail deleting due to FK constraint. We will catch this error.
    $sql = "DELETE FROM menu_items WHERE id = $id AND restaurant_id = $restaurant_id";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true]);
    } else {
        $error = mysqli_error($conn);
        if (strpos($error, 'foreign key constraint') !== false) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete item because it has been ordered by customers. Please toggle it out of stock instead.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'DB Delete Error: ' . $error]);
        }
    }
    exit;
}


// ============================================================
// 4. TOGGLE TRẠNG THÁI (In Stock / Out of Stock)
// ============================================================
if ($action === 'toggle_availability') {
    $id = intval($_POST['id'] ?? 0);
    $is_available = intval($_POST['is_available'] ?? 0);

    if (!verify_item_ownership($conn, $id, $restaurant_id)) {
        echo json_encode(['success' => false, 'message' => 'IDOR Alert: You do not own this menu item.']);
        exit;
    }

    $sql = "UPDATE menu_items SET is_available = $is_available WHERE id = $id AND restaurant_id = $restaurant_id";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'DB Toggle Error: ' . mysqli_error($conn)]);
    }
    exit;
}


echo json_encode(['success' => false, 'message' => 'Invalid or missing action parameter.']);
?>
