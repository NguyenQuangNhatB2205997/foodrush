<?php
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'submit_review') {
    $restaurant_id = intval($_POST['restaurant_id']);
    $order_id = intval($_POST['order_id']);
    $rating = intval($_POST['rating']);
    $comment = mysqli_real_escape_string($conn, trim($_POST['comment'] ?? ''));
    
    // Sub-category ratings (0 means not rated → store as NULL)
    $rating_food = intval($_POST['rating_food'] ?? 0);
    $rating_speed = intval($_POST['rating_speed'] ?? 0);
    $rating_pack = intval($_POST['rating_pack'] ?? 0);
    $rating_food_sql = $rating_food > 0 ? $rating_food : 'NULL';
    $rating_speed_sql = $rating_speed > 0 ? $rating_speed : 'NULL';
    $rating_pack_sql = $rating_pack > 0 ? $rating_pack : 'NULL';
    
    // Quick tags (JSON array)
    $quick_tags_raw = trim($_POST['quick_tags'] ?? '[]');
    $quick_tags = mysqli_real_escape_string($conn, $quick_tags_raw);
    // If empty array, store as NULL
    $quick_tags_sql = ($quick_tags === '[]' || empty($quick_tags)) ? 'NULL' : "'$quick_tags'";
    
    // Ensure order belongs to user and is delivered
    $check = mysqli_query($conn, "SELECT id FROM orders WHERE id = $order_id AND user_id = $user_id AND status = 'Delivered' LIMIT 1");
    if (mysqli_num_rows($check) === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not valid for review.']);
        exit;
    }
    
    // Check if already reviewed
    $rev_check = mysqli_query($conn, "SELECT id FROM reviews WHERE order_id = $order_id LIMIT 1");
    if (mysqli_num_rows($rev_check) > 0) {
        echo json_encode(['success' => false, 'message' => 'Order has already been reviewed.']);
        exit;
    }
    
    $sql = "INSERT INTO reviews (restaurant_id, user_id, order_id, rating, comment, rating_food_quality, rating_delivery_speed, rating_packaging, quick_tags) 
            VALUES ($restaurant_id, $user_id, $order_id, $rating, '$comment', $rating_food_sql, $rating_speed_sql, $rating_pack_sql, $quick_tags_sql)";
    if (mysqli_query($conn, $sql)) {
        // Update restaurant rating
        $resCount = mysqli_query($conn, "SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE restaurant_id = $restaurant_id");
        if ($resCountRow = mysqli_fetch_assoc($resCount)) {
            $n_rating = floatval($resCountRow['avg']);
            $n_count = intval($resCountRow['cnt']);
            mysqli_query($conn, "UPDATE restaurants SET rating = $n_rating, review_count = $n_count WHERE id = $restaurant_id");
        }
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
