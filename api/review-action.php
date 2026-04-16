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
    
    // Handle photo uploads
    $photo_urls = [];
    if (!empty($_FILES['photos']['name'][0])) {
        $upload_dir = '../uploads/reviews/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 10 * 1024 * 1024; // 10 MB
        $max_photos = 5;
        
        $count = min(count($_FILES['photos']['name']), $max_photos);
        for ($i = 0; $i < $count; $i++) {
            if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
            if (!in_array($_FILES['photos']['type'][$i], $allowed_types)) continue;
            if ($_FILES['photos']['size'][$i] > $max_size) continue;
            
            $ext = pathinfo($_FILES['photos']['name'][$i], PATHINFO_EXTENSION);
            $filename = 'review_' . $order_id . '_' . uniqid() . '.' . $ext;
            $dest = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['photos']['tmp_name'][$i], $dest)) {
                $photo_urls[] = 'uploads/reviews/' . $filename;
            }
        }
    }
    $photo_urls_sql = !empty($photo_urls) ? "'" . mysqli_real_escape_string($conn, json_encode($photo_urls)) . "'" : 'NULL';

    $sql = "INSERT INTO reviews (restaurant_id, user_id, order_id, rating, comment, rating_food_quality, rating_delivery_speed, rating_packaging, quick_tags, photo_urls) 
            VALUES ($restaurant_id, $user_id, $order_id, $rating, '$comment', $rating_food_sql, $rating_speed_sql, $rating_pack_sql, $quick_tags_sql, $photo_urls_sql)";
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
