<?php
require_once 'includes/db-connect.php';

// 1. Update Users with DiceBear Notionists avatars
$u_res = mysqli_query($conn, "SELECT id, full_name FROM users");
while ($u = mysqli_fetch_assoc($u_res)) {
    $seed = urlencode($u['full_name']);
    $url = "https://api.dicebear.com/7.x/notionists/svg?seed=$seed";
    mysqli_query($conn, "UPDATE users SET avatar_url = '$url' WHERE id = " . $u['id']);
}

// 2. Arrays of static Unsplash images
$restaurant_banners = [
    'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1200&h=400&fit=crop',
    'https://images.unsplash.com/photo-1552566626-52f8b828add9?w=1200&h=400&fit=crop',
    'https://images.unsplash.com/photo-1514933651103-005eec06c04b?w=1200&h=400&fit=crop',
    'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=1200&h=400&fit=crop',
    'https://images.unsplash.com/photo-1544148103-0773bf10d330?w=1200&h=400&fit=crop'
];

$menu_images = [
    'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=400&h=300&fit=crop', // pizza
    'https://images.unsplash.com/photo-1565299507177-b0ac66763828?w=400&h=300&fit=crop', // burger
    'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=400&h=300&fit=crop', // sushi
    'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop', // burger
    'https://images.unsplash.com/photo-1534080564583-6be75777b70a?w=400&h=300&fit=crop', // pizza 2
    'https://images.unsplash.com/photo-1473093295043-cdd812d0e601?w=400&h=300&fit=crop', // pasta
    'https://images.unsplash.com/photo-1499028344343-cd173ffc68a9?w=400&h=300&fit=crop', // burger 3
    'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=400&h=300&fit=crop', // pizza 3
    'https://images.unsplash.com/photo-1583623025817-d180a2221dce?w=400&h=300&fit=crop', // coffee
    'https://images.unsplash.com/photo-1551024601-bec78aea704b?w=400&h=300&fit=crop', // dessert
    'https://images.unsplash.com/photo-1511690656952-34342bb7c2f2?w=400&h=300&fit=crop', // salad
    'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&h=300&fit=crop', // healthy bowl
    'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=400&h=300&fit=crop', // samosa/appetizer
    'https://images.unsplash.com/photo-1565958011703-44f9829ba187?w=400&h=300&fit=crop', // cake
    'https://images.unsplash.com/photo-1543339308-43e59d6b73a6?w=400&h=300&fit=crop'  // soup
];

// Update Restaurants
$r_res = mysqli_query($conn, "SELECT id FROM restaurants");
$i = 0;
while ($r = mysqli_fetch_assoc($r_res)) {
    $banner = $restaurant_banners[$i % count($restaurant_banners)];
    mysqli_query($conn, "UPDATE restaurants SET banner_url = '$banner' WHERE id = " . $r['id']);
    $i++;
}

// Update Menu Items
$m_res = mysqli_query($conn, "SELECT id FROM menu_items");
$i = 0;
while ($m = mysqli_fetch_assoc($m_res)) {
    $img = $menu_images[$i % count($menu_images)];
    mysqli_query($conn, "UPDATE menu_items SET image_url = '$img' WHERE id = " . $m['id']);
    $i++;
}

echo "Image fix applied successfully!";
?>
