<?php
// includes/functions.php — Hàm tiện ích dùng chung trong project

include_once __DIR__ . '/db-connect.php';

// ============================================================
// 1. LẤY TRẠNG THÁI MỚI NHẤT CỦA ĐƠN HÀNG
//    Dùng bảng order_status_logs để lấy status cuối cùng.
//    Fallback: dùng cột orders.status nếu chưa có log.
// ============================================================
function getLatestStatus($conn, $order_id) {
    $order_id = intval($order_id);
    $sql = "SELECT status FROM order_status_logs 
            WHERE order_id = $order_id 
            ORDER BY created_at DESC, id DESC 
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    if ($result && $row = mysqli_fetch_assoc($result)) {
        return $row['status'];
    }
    // Fallback: lấy từ cột status trong bảng orders
    $fallback = mysqli_query($conn, "SELECT status FROM orders WHERE id = $order_id");
    if ($fallback && $row = mysqli_fetch_assoc($fallback)) {
        return $row['status'];
    }
    return 'Pending';
}

// ============================================================
// 2. FORMAT GIÁ TIỀN (cents → dollar string)
//    Ví dụ: formatPrice(1299) → "$12.99"
// ============================================================
function formatPrice($cents, $symbol = '$') {
    return $symbol . number_format($cents / 100, 2);
}

// ============================================================
// 3. SANITIZE INPUT — Lọc ký tự đặc biệt HTML
//    Dùng cho output an toàn, tránh XSS
// ============================================================
function sanitize($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// ============================================================
// 4. VALIDATE EMAIL — Kiểm tra email đúng định dạng
// ============================================================
function validateEmail($email) {
    return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
}

// ============================================================
// 5. VALIDATE PHONE — Kiểm tra số điện thoại (VN format)
// ============================================================
function validatePhone($phone) {
    $phone = preg_replace('/[\s\-\.]/', '', $phone);
    return preg_match('/^(0|\+84)[0-9]{9,10}$/', $phone);
}

// ============================================================
// 6. KIỂM TRA ĐĂNG NHẬP — redirect nếu chưa login
// ============================================================
function requireLogin($redirect = '../auth.php') {
    if (!isset($_SESSION['user_id'])) {
        header("Location: $redirect");
        exit;
    }
    return $_SESSION['user_id'];
}

// ============================================================
// 7. KIỂM TRA ROLE — redirect nếu không đúng vai trò
// ============================================================
function requireRole($role, $redirect = '../auth.php') {
    requireLogin($redirect);
    if ($_SESSION['user_role'] !== $role) {
        header("Location: $redirect");
        exit;
    }
}

// ============================================================
// 8. QUERY MENU ITEMS có phân trang và tìm kiếm
//    Hỗ trợ filter theo restaurant_id
// ============================================================
function menuQuery($conn, $limit, $offset, $search = '', $restaurant_id = null) {
    $where = ["1=1"];
    
    if ($search !== '') {
        $searchTerm = mysqli_real_escape_string($conn, $search);
        $where[] = "(m.name LIKE '%$searchTerm%' OR m.description LIKE '%$searchTerm%')";
    }
    
    if ($restaurant_id !== null) {
        $restaurant_id = intval($restaurant_id);
        $where[] = "m.restaurant_id = $restaurant_id";
    }
    
    $whereClause = implode(' AND ', $where);
    
    $sql = "SELECT m.*, c.name as category_name 
            FROM menu_items m 
            LEFT JOIN categories c ON m.category_id = c.id 
            WHERE $whereClause
            ORDER BY m.sort_order ASC, m.id DESC
            LIMIT $limit OFFSET $offset";
            
    $result = mysqli_query($conn, $sql);
    $data = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
    }
    return $data;
}

// ============================================================
// 9. THÊM MÓN ĂN MỚI (có upload ảnh)
// ============================================================
function addMenuItem($conn, $name, $price, $description, $category_id, $restaurant_id, $file = null) {
    $name = mysqli_real_escape_string($conn, trim($name));
    $description = mysqli_real_escape_string($conn, trim($description));
    $price = intval($price);
    $category_id = intval($category_id);
    $restaurant_id = intval($restaurant_id);
    
    // Server-side validation
    if (empty($name)) return false;
    if ($price <= 0) return false;
    
    $image_name = 'NULL';
    
    // Xử lý Upload ảnh
    if ($file && $file['error'] == UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $new_name = uniqid('menu_') . '.' . $ext;
            $target_file = __DIR__ . "/../uploads/" . $new_name;
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                $image_name = "'$new_name'";
            }
        }
    }
    
    $sql = "INSERT INTO menu_items (restaurant_id, category_id, name, description, image_url, price) 
            VALUES ($restaurant_id, $category_id, '$name', '$description', $image_name, $price)";
    
    return mysqli_query($conn, $sql);
}

// ============================================================
// 10. XÓA MÓN ĂN
// ============================================================
function deleteMenuItem($conn, $id) {
    $id = intval($id);
    // Kiểm tra nếu có trong order_items thì soft-delete
    $check = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM order_items WHERE menu_item_id = $id");
    $cnt = mysqli_fetch_assoc($check)['cnt'];
    
    if ($cnt > 0) {
        return mysqli_query($conn, "UPDATE menu_items SET is_available = 0 WHERE id = $id");
    }
    return mysqli_query($conn, "DELETE FROM menu_items WHERE id = $id");
}

// ============================================================
// 11. LẤY USER THEO ID
// ============================================================
function getUserById($conn, $user_id) {
    $user_id = intval($user_id);
    $result = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
    return $result ? mysqli_fetch_assoc($result) : null;
}

// ============================================================
// 12. TẠO TOAST MESSAGE qua Session
// ============================================================
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

?>