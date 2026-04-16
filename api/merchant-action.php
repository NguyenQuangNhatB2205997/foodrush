<?php
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Merchant') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$merchant_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'toggle_store') {
    $is_open = intval($_POST['is_open']);
    mysqli_query($conn, "UPDATE restaurants SET is_open = $is_open WHERE owner_id = $merchant_id");
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'order_status') {
    $order_id = intval($_POST['order_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Server-side validation: chỉ cho phép các trạng thái hợp lệ
    $allowed = ['Pending', 'Confirmed', 'Preparing', 'Shipping', 'Delivered', 'Cancelled'];
    if (!in_array($status, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status.']);
        exit;
    }
    
    // Step 1: Verify the order belongs to a restaurant owned by this merchant
    $verify_q = mysqli_query($conn, "SELECT o.id FROM orders o JOIN restaurants r ON o.restaurant_id = r.id WHERE o.id = $order_id AND r.owner_id = $merchant_id LIMIT 1");
    
    if (!$verify_q || mysqli_num_rows($verify_q) === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found or not authorized.']);
        exit;
    }
    
    // Step 2: Update the order status
    $sql = "UPDATE orders SET status = '$status'";
    if ($status === 'Delivered') {
        $sql .= ", payment_status = 'Paid'";
    }
    $sql .= " WHERE id = $order_id";
    
    $updated = mysqli_query($conn, $sql);
    
    if ($updated) {
        // Ghi log vào order_status_logs (audit trail)
        mysqli_query($conn, "INSERT INTO order_status_logs (order_id, status) VALUES ($order_id, '$status')");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    exit;
}

if ($action === 'reply_review') {
    $review_id = intval($_POST['review_id']);
    $reply_text = isset($_POST['reply_text']) ? trim($_POST['reply_text']) : '';
    
    if (empty($reply_text)) {
        echo json_encode(['success' => false, 'message' => 'Please provide a response.']);
        exit;
    }
    
    // Verify the review belongs to this merchant's restaurant
    $verify_q = mysqli_query($conn, "SELECT r.id FROM reviews rev JOIN restaurants r ON rev.restaurant_id = r.id WHERE rev.id = $review_id AND r.owner_id = $merchant_id LIMIT 1");
    if (!$verify_q || mysqli_num_rows($verify_q) === 0) {
        echo json_encode(['success' => false, 'message' => 'Review not found or not authorized.']);
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE reviews SET merchant_reply = ? WHERE id = ?");
    $stmt->bind_param("si", $reply_text, $review_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
