<?php
// api/voucher-validate.php — Validate voucher code tại checkout
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

$code = strtoupper(trim($_POST['code'] ?? ''));
$subtotal = intval($_POST['subtotal'] ?? 0); // subtotal in cents

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a voucher code.']);
    exit;
}

// Tìm voucher
$code_esc = mysqli_real_escape_string($conn, $code);
$result = mysqli_query($conn, "SELECT * FROM vouchers WHERE code = '$code_esc' LIMIT 1");

if (!$result || mysqli_num_rows($result) === 0) {
    echo json_encode(['success' => false, 'message' => 'Voucher code not found.']);
    exit;
}

$voucher = mysqli_fetch_assoc($result);

// Kiểm tra trạng thái hoạt động
if (!$voucher['is_active']) {
    echo json_encode(['success' => false, 'message' => 'This voucher is no longer active.']);
    exit;
}

// Kiểm tra hạn sử dụng
if (strtotime($voucher['expiry_date']) < time()) {
    echo json_encode(['success' => false, 'message' => 'This voucher has expired.']);
    exit;
}

// Kiểm tra số lần sử dụng
if ($voucher['max_uses'] !== null && $voucher['used_count'] >= $voucher['max_uses']) {
    echo json_encode(['success' => false, 'message' => 'This voucher has reached its usage limit.']);
    exit;
}

// Kiểm tra min spend
if ($subtotal < $voucher['min_spend']) {
    $min = number_format($voucher['min_spend'] / 100, 2);
    echo json_encode(['success' => false, 'message' => "Minimum order of \$$min required."]);
    exit;
}

// Tính discount
$discount = 0;
if ($voucher['discount_type'] === 'percent') {
    $discount = intval($subtotal * $voucher['discount_amount'] / 100);
} else {
    // fixed amount (đã lưu dạng cents)
    $discount = intval($voucher['discount_amount']);
}

// Đảm bảo discount không vượt quá subtotal
if ($discount > $subtotal) {
    $discount = $subtotal;
}

echo json_encode([
    'success' => true, 
    'voucher_id' => $voucher['id'],
    'code' => $voucher['code'],
    'discount' => $discount,
    'discount_display' => '$' . number_format($discount / 100, 2),
    'type' => $voucher['discount_type'],
    'message' => 'Voucher applied successfully!'
]);
?>
