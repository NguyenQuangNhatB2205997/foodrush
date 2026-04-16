<?php
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Name, Email, and Password are required.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        exit;
    }

    if (strlen($password) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
        exit;
    }

    // Check if email or phone already exists
    $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? OR (phone_number = ? AND phone_number != '')");
    mysqli_stmt_bind_param($stmt, "ss", $email, $phone);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) > 0) {
        echo json_encode(['success' => false, 'message' => 'Email or Phone number already in use.']);
        exit;
    }

    // Default role is Customer for this form
    $role = 'Customer';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Generate standard Notionists Avatar
    $default_avatar = 'https://api.dicebear.com/7.x/notionists/svg?seed=' . urlencode(str_replace(' ', '', strtolower($name)));

    $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, phone_number, password, role, avatar_url) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssss", $name, $email, $phone, $hashed_password, $role, $default_avatar);
    
    if (mysqli_stmt_execute($stmt)) {
        // Log them in immediately
        $_SESSION['user_id'] = mysqli_insert_id($conn);
        $_SESSION['user_name'] = $name;
        $_SESSION['user_role'] = $role;
        $_SESSION['user_avatar'] = $default_avatar;
        
        echo json_encode(['success' => true, 'message' => 'Registration successful.', 'redirect' => 'index.php']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }

} elseif ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
        exit;
    }

    $stmt = mysqli_prepare($conn, "SELECT id, full_name, password, role, avatar_url FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $row['password'])) {
            // Check avatar_url and update if null or empty
            if (empty($row['avatar_url'])) {
                $uid = $row['id'];
                $uname = urlencode(str_replace(' ', '', strtolower($row['full_name'])));
                $new_avatar = 'https://api.dicebear.com/7.x/notionists/svg?seed=' . $uname;
                mysqli_query($conn, "UPDATE users SET avatar_url = '$new_avatar' WHERE id = $uid");
            }

            // Login success
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['full_name'];
            $_SESSION['user_role'] = $row['role'];
            $_SESSION['user_avatar'] = !empty($row['avatar_url']) ? $row['avatar_url'] : $new_avatar;
            
            $redirect = 'index.php';
            if ($row['role'] === 'Merchant') $redirect = 'merchant/merchant-dashboard.php';
            if ($row['role'] === 'Admin') $redirect = 'admin/admin-panel.php';

            echo json_encode(['success' => true, 'message' => 'Login successful.', 'redirect' => $redirect]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Incorrect password.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
