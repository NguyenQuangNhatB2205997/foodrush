<?php
// api/address-action.php — CRUD cho saved_addresses
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// ── LẤY DANH SÁCH ĐỊA CHỈ ──
if ($action === 'get_addresses') {
    $result = mysqli_query($conn, "SELECT * FROM saved_addresses WHERE user_id = $user_id ORDER BY is_default DESC, id ASC");
    $addresses = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $addresses[] = $row;
    }
    echo json_encode(['success' => true, 'addresses' => $addresses]);
    exit;
}

// ── THÊM ĐỊA CHỈ MỚI ──
if ($action === 'add_address') {
    $label = trim($_POST['label'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    // Server-side validation
    if (empty($label) || empty($address)) {
        echo json_encode(['success' => false, 'message' => 'Label and address are required.']);
        exit;
    }
    
    $label = mysqli_real_escape_string($conn, $label);
    $address = mysqli_real_escape_string($conn, $address);
    
    // Kiểm tra nếu chưa có địa chỉ nào thì set default
    $count_q = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM saved_addresses WHERE user_id = $user_id");
    $cnt = mysqli_fetch_assoc($count_q)['cnt'];
    $is_default = ($cnt == 0) ? 1 : 0;
    
    $sql = "INSERT INTO saved_addresses (user_id, label, full_address, is_default) VALUES ($user_id, '$label', '$address', $is_default)";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true, 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
    exit;
}

// ── CẬP NHẬT ĐỊA CHỈ ──
if ($action === 'update_address') {
    $id = intval($_POST['id']);
    $label = trim($_POST['label'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if (empty($label) || empty($address)) {
        echo json_encode(['success' => false, 'message' => 'Label and address are required.']);
        exit;
    }
    
    $label = mysqli_real_escape_string($conn, $label);
    $address = mysqli_real_escape_string($conn, $address);
    
    $sql = "UPDATE saved_addresses SET label = '$label', full_address = '$address' WHERE id = $id AND user_id = $user_id";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
    exit;
}

// ── XÓA ĐỊA CHỈ ──
if ($action === 'delete_address') {
    $id = intval($_POST['id']);
    // Kiểm tra quyền sở hữu
    $check = mysqli_query($conn, "SELECT is_default FROM saved_addresses WHERE id = $id AND user_id = $user_id");
    if (mysqli_num_rows($check) === 0) {
        echo json_encode(['success' => false, 'message' => 'Address not found.']);
        exit;
    }
    $was_default = mysqli_fetch_assoc($check)['is_default'];
    
    mysqli_query($conn, "DELETE FROM saved_addresses WHERE id = $id AND user_id = $user_id");
    
    // Nếu xóa default thì set cái đầu tiên còn lại làm default
    if ($was_default) {
        $first = mysqli_query($conn, "SELECT id FROM saved_addresses WHERE user_id = $user_id LIMIT 1");
        if ($row = mysqli_fetch_assoc($first)) {
            mysqli_query($conn, "UPDATE saved_addresses SET is_default = 1 WHERE id = " . $row['id']);
        }
    }
    echo json_encode(['success' => true]);
    exit;
}

// ── ĐẶT ĐỊA CHỈ MẶC ĐỊNH ──
if ($action === 'set_default') {
    $id = intval($_POST['id']);
    // Bỏ default tất cả
    mysqli_query($conn, "UPDATE saved_addresses SET is_default = 0 WHERE user_id = $user_id");
    // Set default cho cái được chọn
    mysqli_query($conn, "UPDATE saved_addresses SET is_default = 1 WHERE id = $id AND user_id = $user_id");
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
