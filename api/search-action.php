<?php
/**
 * api/search-action.php
 * API trả về danh sách nhà hàng dạng JSON
 * Dùng cho: Live Search (debounce) + Filter buttons (AJAX)
 * Params (GET):
 *   - search: từ khóa tìm kiếm
 *   - category: ID danh mục
 *   - filter: top_rated | under_30 | free_delivery | deals
 *   - page: trang hiện tại
 */
require_once '../includes/db-connect.php';
header('Content-Type: application/json');

$search   = trim($_GET['search'] ?? '');
$cat_id   = trim($_GET['category'] ?? '');
$filter   = trim($_GET['filter'] ?? '');
$page     = max(1, intval($_GET['page'] ?? 1));
$limit    = 12;
$offset   = ($page - 1) * $limit;

// ── Build WHERE ──
$where = ["1=1"];

// Tìm kiếm theo tên nhà hàng, category, hoặc món ăn
if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where[] = "(r.name LIKE '%$s%' OR c.name LIKE '%$s%' OR EXISTS (SELECT 1 FROM menu_items m WHERE m.restaurant_id = r.id AND (m.name LIKE '%$s%' OR m.description LIKE '%$s%')))";
}

// Lọc theo category
if ($cat_id !== '' && $cat_id !== 'all') {
    $cat_clean = mysqli_real_escape_string($conn, $cat_id);
    $where[] = "r.category_id = '$cat_clean'";
}

// Lọc theo filter nhanh
switch ($filter) {
    case 'top_rated':
        $where[] = "r.rating >= 4.5";
        break;
    case 'under_30':
        $where[] = "r.delivery_time <= 30";
        break;
    case 'free_delivery':
        $where[] = "r.delivery_fee = 0";
        break;
    case 'deals':
        // Nhà hàng có ít nhất 1 món đang giảm giá (discount_price IS NOT NULL)
        $where[] = "EXISTS (SELECT 1 FROM menu_items m WHERE m.restaurant_id = r.id AND m.discount_price IS NOT NULL AND m.is_available = 1)";
        break;
}

$whereClause = implode(' AND ', $where);

// ── Count total ──
$count_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM restaurants r LEFT JOIN categories c ON r.category_id = c.id WHERE $whereClause");
$total_rows  = mysqli_fetch_assoc($count_q)['total'];
$total_pages = ceil($total_rows / $limit);

// ── Fetch restaurants ──
$sql = "SELECT r.*, c.name as category_name, c.icon as category_icon 
        FROM restaurants r 
        LEFT JOIN categories c ON r.category_id = c.id 
        WHERE $whereClause 
        ORDER BY r.rating DESC 
        LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $sql);
$restaurants = [];

while ($row = mysqli_fetch_assoc($result)) {
    $restaurants[] = [
        'id'            => intval($row['id']),
        'name'          => $row['name'],
        'banner_url'    => $row['banner_url'] ?: getFallbackBanner($row['category_id']) . '?w=500&h=220&fit=crop',
        'logo_url'      => $row['logo_url'] ?: 'https://api.dicebear.com/7.x/shapes/svg?seed='.$row['id'].'&backgroundColor=FF4D24',
        'is_open'       => (bool)$row['is_open'],
        'rating'        => number_format($row['rating'], 1),
        'review_count'  => number_format($row['review_count']),
        'delivery_time' => intval($row['delivery_time']),
        'delivery_fee'  => intval($row['delivery_fee']),
        'category_name' => $row['category_name'] ?? 'General',
        'category_icon' => $row['category_icon'] ?? '🍽️',
        'category_id'   => intval($row['category_id'] ?? 0),
    ];
}

echo json_encode([
    'success'      => true,
    'restaurants'  => $restaurants,
    'total'        => intval($total_rows),
    'total_pages'  => intval($total_pages),
    'current_page' => $page,
]);
?>
