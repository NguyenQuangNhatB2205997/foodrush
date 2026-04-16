<?php
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Merchant') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$merchant_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// Get restaurant id
$res_query = mysqli_query($conn, "SELECT id FROM restaurants WHERE owner_id = $merchant_id LIMIT 1");
$restaurant = mysqli_fetch_assoc($res_query);
if (!$restaurant) {
    echo json_encode(['success' => false, 'message' => 'Restaurant not found']);
    exit;
}
$restaurant_id = $restaurant['id'];

if ($action === 'toggle_avail') {
    $id = intval($_POST['id']);
    $avail = intval($_POST['avail']);
    mysqli_query($conn, "UPDATE menu_items SET is_available = $avail WHERE id = $id AND restaurant_id = $restaurant_id");
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'delete') {
    $id = intval($_POST['id']);
    // Check if referenced in order_items
    $check = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM order_items WHERE menu_item_id = $id");
    $cnt = mysqli_fetch_assoc($check)['cnt'];
    
    if ($cnt > 0) {
        // Soft delete
        mysqli_query($conn, "UPDATE menu_items SET is_available = 0 WHERE id = $id AND restaurant_id = $restaurant_id");
        echo json_encode(['success' => true, 'soft_deleted' => true, 'message' => 'Item is part of existing orders. Availability set to false instead of deleting.']);
    } else {
        // Hard delete
        mysqli_query($conn, "DELETE FROM menu_items WHERE id = $id AND restaurant_id = $restaurant_id");
        echo json_encode(['success' => true, 'hard_deleted' => true]);
    }
    exit;
}

if ($action === 'add' || $action === 'edit') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name'] ?? ''));
    $desc = mysqli_real_escape_string($conn, trim($_POST['desc'] ?? ''));
    $price = intval($_POST['price'] ?? 0);
    $disc = intval($_POST['disc'] ?? 0);
    if ($disc === 0) $disc = 'NULL';
    $cat_name = mysqli_real_escape_string($conn, $_POST['cat_name'] ?? '');

    if (empty($name) || $price <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid input: name is required and price must be greater than 0']);
        exit;
    }

    // Find category ID
    $cat_query = mysqli_query($conn, "SELECT id FROM categories WHERE name = '$cat_name' LIMIT 1");
    $cat = mysqli_fetch_assoc($cat_query);
    $cat_id = $cat ? $cat['id'] : 'NULL';

    $img_query = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['image']['tmp_name'];
        $fname = basename($_FILES['image']['name']);
        $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
        // Validate image
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $new_name = uniqid() . '.' . $ext;
            if (move_uploaded_file($tmp_name, '../uploads/' . $new_name)) {
                $img_query = ", image_url = '$new_name'";
            }
        }
    }

    if ($action === 'add') {
        $img_val = isset($new_name) ? "'$new_name'" : "NULL";
        $sql = "INSERT INTO menu_items (restaurant_id, category_id, name, description, image_url, price, discount_price) 
                VALUES ($restaurant_id, $cat_id, '$name', '$desc', $img_val, $price, $disc)";
        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
        }
    } else {
        $id = intval($_POST['id']);
        $sql = "UPDATE menu_items SET 
                category_id = $cat_id, 
                name = '$name', 
                description = '$desc', 
                price = $price, 
                discount_price = $disc 
                $img_query 
                WHERE id = $id AND restaurant_id = $restaurant_id";
        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
        }
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
