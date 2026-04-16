<?php
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'update_profile') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $addr = trim($_POST['addr'] ?? '');
    
    if (empty($name) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Name and Email are required.']);
        exit;
    }
    
    // Check if email belongs to someone else
    $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
    mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
        echo json_encode(['success' => false, 'message' => 'Email is already in use by another account.']);
        exit;
    }
    
    $stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, email = ?, phone_number = ?, default_address = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssssi", $name, $email, $phone, $addr, $user_id);
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['user_name'] = $name;
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
    exit;
}

if ($action === 'upload_avatar') {
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['avatar']['tmp_name'];
        $fname = basename($_FILES['avatar']['name']);
        $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
        
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $new_name = 'avatar_' . $user_id . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($tmp_name, '../uploads/' . $new_name)) {
                
                $url = 'uploads/' . $new_name;
                $stmt = mysqli_prepare($conn, "UPDATE users SET avatar_url = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $url, $user_id);
                mysqli_stmt_execute($stmt);
                
                // ── FIX #4: Cập nhật session để Navbar/Header đồng bộ ngay ──
                $_SESSION['user_avatar'] = $url;
                
                echo json_encode(['success' => true, 'url' => $url]);
                exit;
            }
        }
    }
    echo json_encode(['success' => false, 'message' => 'File upload failed.']);
    exit;
}

if ($action === 'add_payment_method') {
    $type = trim($_POST['type'] ?? '');
    $provider = trim($_POST['provider'] ?? '');
    $raw_account = trim($_POST['account'] ?? '');
    $expiry = trim($_POST['expiry'] ?? '');

    if (empty($type) || empty($provider) || empty($raw_account)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
        exit;
    }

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

    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
    exit;
}

if ($action === 'delete_payment_method') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "DELETE FROM user_payment_methods WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
