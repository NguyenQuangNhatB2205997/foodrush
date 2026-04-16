<?php
// includes/db-connect.php
// Kết nối MySQL và chọn database food_delivery_db
// Nếu database chưa tồn tại → chuyển hướng sang setup.php (không crash)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host     = 'localhost';
$database = 'food_delivery_db';
$username = 'root';
$password = '';

// Tắt báo lỗi tự động của mysqli để tự xử lý
mysqli_report(MYSQLI_REPORT_OFF);

// Kết nối MySQL Server
$conn = @mysqli_connect($host, $username, $password);

if (!$conn) {
    die("Lỗi kết nối MySQL Server: " . mysqli_connect_error());
}

// Chọn database — nếu chưa tồn tại thì chuyển sang setup.php
if (!@mysqli_select_db($conn, $database)) {
    // Xác định đường dẫn tới setup.php
    $current_file = basename($_SERVER['PHP_SELF']);
    
    // Nếu đang ở setup.php hoặc seed-data.php thì không redirect (tránh vòng lặp)
    if ($current_file === 'setup.php' || $current_file === 'seed-data.php') {
        // Không làm gì, để các file này tự xử lý kết nối
    } else {
        // Tính đường dẫn gốc của project
        $script_dir = dirname($_SERVER['SCRIPT_NAME']);
        // Bỏ các subfolder (customer, merchant, admin, api)
        $base_path = preg_replace('#/(customer|merchant|admin|api)$#', '', $script_dir);
        $base_path = rtrim($base_path, '/');

        $setup_url = $base_path . '/setup.php';

        die("
            <div style='font-family:Inter,sans-serif;text-align:center;padding:60px 20px;'>
                <h2 style='color:#1A1A1A;'>Database chưa được khởi tạo</h2>
                <p style='color:#6B7280;margin:12px 0;'>Database <code>$database</code> chưa tồn tại. Vui lòng chạy Setup trước.</p>
                <a href='$setup_url' style='display:inline-block;margin-top:16px;padding:12px 24px;background:#FF4D24;color:#fff;text-decoration:none;border-radius:12px;font-weight:700;'>
                    Chạy Setup
                </a>
            </div>
        ");
    }
} else {
    // Database đã tồn tại → thiết lập charset tiếng Việt
    mysqli_set_charset($conn, "utf8mb4");
}

// Global fallback banners per category
function getFallbackBanner($cat_id) {
    $banners = [
        1 => 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38', // Pizza
        2 => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd', // Burger
        3 => 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c', // Sushi
        4 => 'https://images.unsplash.com/photo-1552611052-33e04de081de', // Noodles
        5 => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec', // Chicken
        6 => 'https://images.unsplash.com/photo-1544145945-f90425340c7e', // Drinks
        7 => 'https://images.unsplash.com/photo-1551024601-bec78aea704b', // Desserts
        8 => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd', // Healthy
    ];
    return $banners[$cat_id] ?? 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38';
}
?>