<?php
// seed-data.php — Chèn dữ liệu mẫu với password hash đúng
// Chạy file này SAU KHI đã chạy setup.php (schema đã được tạo)
require_once 'includes/db-connect.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'seed') {

    // Kiểm tra đã có data chưa
    $check = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users");
    $row = mysqli_fetch_assoc($check);
    if ($row['cnt'] > 0) {
        $message = "Database đã có dữ liệu. Xóa data cũ trước khi seed.";
        $messageType = "orange";
        
        if (isset($_POST['force']) && $_POST['force'] == '1') {
            // Tắt FK check → xóa hết → bật lại
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 0");
            $tables = ['reviews', 'order_status_logs', 'order_items', 'orders', 'saved_addresses', 
                        'vouchers', 'menu_items', 'restaurants', 'categories', 'user_sessions', 'users'];
            foreach ($tables as $t) {
                mysqli_query($conn, "TRUNCATE TABLE $t");
            }
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS = 1");
            $message = "Đã xóa dữ liệu cũ. ";
            $messageType = "green";
        } else {
            goto render;
        }
    }

    // Hash password (tất cả dùng: 12345678)
    $pwd = password_hash('12345678', PASSWORD_DEFAULT);
    
    // ── 1. Users ──
    $users = [
        ['System Admin', 'admin@foodweb.com', $pwd, '0901000001', 'Admin', '100 Admin St, District 1, HCMC'],
        ['Pizza Merchant', 'merchant@foodweb.com', $pwd, '0901000002', 'Merchant', '200 Merchant St, District 3, HCMC'],
        ['Nguyen Van A', 'customer@foodweb.com', $pwd, '0901000003', 'Customer', '123 Nguyen Hue Blvd, District 1, HCMC'],
        ['Tran Thi B', 'customer2@foodweb.com', $pwd, '0901000004', 'Customer', '45 Le Loi St, District 3, HCMC'],
    ];
    $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, phone_number, role, default_address) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($users as $u) {
        mysqli_stmt_bind_param($stmt, "ssssss", $u[0], $u[1], $u[2], $u[3], $u[4], $u[5]);
        mysqli_stmt_execute($stmt);
    }
    
    // ── 2. Categories ──
    $cats = [
        ['Pizza', '🍕'], ['Burgers', '🍔'], ['Sushi', '🍣'], ['Noodles', '🍜'],
        ['Chicken', '🍗'], ['Drinks', '🥤'], ['Desserts', '🍰'], ['Healthy', '🥗']
    ];
    $stmt = mysqli_prepare($conn, "INSERT INTO categories (name, icon) VALUES (?, ?)");
    foreach ($cats as $c) {
        mysqli_stmt_bind_param($stmt, "ss", $c[0], $c[1]);
        mysqli_stmt_execute($stmt);
    }
    
    // ── 3. Restaurants ──
    mysqli_query($conn, "INSERT INTO restaurants (owner_id, name, description, banner_url, rating, review_count, is_open, address, category_id, delivery_time, delivery_fee, min_order) VALUES 
        (2, 'The Pizza Lab', 'Artisan pizzas baked in a wood-fired oven. Fresh ingredients, bold flavors.', 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=1200&h=400&fit=crop', 4.8, 156, 1, '88 Nguyen Du, District 1, HCMC', 1, 25, 0, 5000),
        (2, 'Burger Kingdom', 'Premium smash burgers with 100% Wagyu beef and secret sauce.', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=1200&h=400&fit=crop', 4.6, 89, 1, '45 Le Thanh Ton, District 1, HCMC', 2, 20, 1500, 3000)
    ");
    
    // ── 4. Menu Items ──
    mysqli_query($conn, "INSERT INTO menu_items (restaurant_id, category_id, name, description, price, discount_price, is_available, is_featured) VALUES 
        (1, 1, 'Margherita Classic', 'Fresh mozzarella, San Marzano tomatoes, basil. A timeless Italian classic.', 1299, NULL, 1, 1),
        (1, 1, 'BBQ Chicken Pizza', 'Smoky BBQ sauce, grilled chicken, red onions, cilantro.', 1599, 1399, 1, 1),
        (1, 1, 'Pepperoni Feast', 'Double pepperoni, mozzarella cheese, oregano.', 1499, NULL, 1, 0),
        (1, 1, 'Veggie Supreme', 'Bell peppers, mushrooms, olives, onions, tomatoes.', 1399, NULL, 1, 0),
        (1, 6, 'San Pellegrino', 'Sparkling natural mineral water. 330ml bottle.', 349, NULL, 1, 0),
        (1, 6, 'Fresh Lemonade', 'Freshly squeezed lemons with mint and honey.', 499, NULL, 1, 0),
        (2, 2, 'Classic Smash Burger', 'Double smashed patties, American cheese, pickles, special sauce.', 1199, NULL, 1, 1),
        (2, 2, 'Bacon Avocado Burger', 'Crispy bacon, fresh avocado, Swiss cheese, aioli.', 1499, 1299, 1, 1),
        (2, 2, 'Mushroom Swiss Burger', 'Sauteed mushrooms, melted Swiss cheese, truffle mayo.', 1399, NULL, 1, 0),
        (2, 5, 'Crispy Chicken Tenders', 'Hand-breaded chicken tenders with honey mustard dip.', 899, NULL, 1, 0),
        (2, 6, 'Thick Chocolate Shake', 'Rich chocolate milkshake with whipped cream.', 699, NULL, 1, 0),
        (2, 8, 'Garden Fresh Bowl', 'Mixed greens, cherry tomatoes, cucumber, balsamic vinaigrette.', 999, NULL, 1, 0)
    ");
    
    // ── 5. Vouchers ──
    mysqli_query($conn, "INSERT INTO vouchers (code, discount_amount, discount_type, min_spend, max_uses, used_count, expiry_date, is_active) VALUES 
        ('RUSH20', 20, 'percent', 0, NULL, 842, '2026-06-30', 1),
        ('FREEDELIVERY', 250, 'fixed', 1500, 1000, 355, '2026-05-31', 1),
        ('WELCOME5', 500, 'fixed', 1000, 500, 1204, '2026-12-31', 1),
        ('RUSH30', 30, 'percent', 0, 100, 100, '2026-04-15', 1)
    ");
    
    // ── 6. Saved Addresses ──
    mysqli_query($conn, "INSERT INTO saved_addresses (user_id, label, full_address, is_default) VALUES 
        (3, 'Home', '123 Nguyen Hue Blvd, District 1, Ho Chi Minh City', 1),
        (3, 'Office', '45 Le Loi St, District 3, Ho Chi Minh City', 0),
        (4, 'Home', '78 Tran Hung Dao, District 5, Ho Chi Minh City', 1)
    ");
    
    // ── 7. Orders ──
    mysqli_query($conn, "INSERT INTO orders (user_id, restaurant_id, delivery_address, delivery_notes, total_amount, shipping_fee, status, payment_method, payment_status) VALUES 
        (3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', 'Ring doorbell 2x', 3847, 0, 'Delivered', 'Cash', 'Paid'),
        (3, 2, '123 Nguyen Hue Blvd, District 1, HCMC', NULL, 2698, 1500, 'Delivered', 'Card', 'Paid'),
        (3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', 'Leave at the door', 1948, 0, 'Shipping', 'E-wallet', 'Paid'),
        (4, 2, '78 Tran Hung Dao, District 5, HCMC', NULL, 1199, 1500, 'Pending', 'Cash', 'Unpaid'),
        (3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', NULL, 2997, 0, 'Cancelled', 'Cash', 'Unpaid')
    ");
    
    // ── 8. Order Items ──
    mysqli_query($conn, "INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price) VALUES 
        (1, 1, 1, 1299), (1, 2, 1, 1599), (1, 5, 2, 349),
        (2, 7, 1, 1199), (2, 8, 1, 1499),
        (3, 3, 1, 1499), (3, 6, 1, 499),
        (4, 7, 1, 1199),
        (5, 1, 2, 1299), (5, 6, 1, 499)
    ");
    
    // ── 9. Order Status Logs ──
    mysqli_query($conn, "INSERT INTO order_status_logs (order_id, status, note) VALUES 
        (1, 'Pending', 'Order placed by customer'),
        (1, 'Confirmed', 'Restaurant accepted'),
        (1, 'Preparing', 'Chef is cooking'),
        (1, 'Shipping', 'Driver picked up'),
        (1, 'Delivered', 'Delivered successfully'),
        (2, 'Pending', NULL), (2, 'Confirmed', NULL), (2, 'Preparing', NULL), (2, 'Shipping', NULL), (2, 'Delivered', NULL),
        (3, 'Pending', NULL), (3, 'Confirmed', NULL), (3, 'Preparing', NULL), (3, 'Shipping', 'Driver Minh picked up'),
        (4, 'Pending', 'Order placed'),
        (5, 'Pending', NULL), (5, 'Cancelled', 'Customer requested cancellation')
    ");
    
    // ── 10. Reviews ──
    $comment1 = 'Amazing pizza! The Margherita was perfectly crispy and the BBQ chicken pizza was full of flavor. Will definitely order again!';
    $tags1 = '["Hot & Fresh","Well Packaged","Authentic Taste"]';
    $comment2 = 'Great burgers, the bacon avocado was delicious. Delivery took a bit long but food was still warm.';
    $tags2 = '["Good Value","Hot & Fresh"]';
    
    $stmt = mysqli_prepare($conn, "INSERT INTO reviews (user_id, restaurant_id, order_id, rating, rating_food_quality, rating_delivery_speed, rating_packaging, comment, quick_tags) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $u=3; $r1=1; $o1=1; $rat1=5; $fq1=5; $ds1=4; $pk1=5;
    mysqli_stmt_bind_param($stmt, "iiiiiiiss", $u, $r1, $o1, $rat1, $fq1, $ds1, $pk1, $comment1, $tags1);
    mysqli_stmt_execute($stmt);
    
    $r2=2; $o2=2; $rat2=4; $fq2=4; $ds2=3; $pk2=4;
    mysqli_stmt_bind_param($stmt, "iiiiiiiss", $u, $r2, $o2, $rat2, $fq2, $ds2, $pk2, $comment2, $tags2);
    mysqli_stmt_execute($stmt);
    
    $message .= "Seed data đã được chèn thành công!<br><br>";
    $message .= "<strong>Tài khoản test:</strong><br>";
    $message .= "Admin: admin@foodweb.com / 12345678<br>";
    $message .= "Merchant: merchant@foodweb.com / 12345678<br>";
    $message .= "Customer: customer@foodweb.com / 12345678<br>";
    $message .= "Customer 2: customer2@foodweb.com / 12345678<br><br>";
    $message .= "<a href='index.php' style='color:#FF4D24; font-weight:bold'>→ Về Trang Chủ</a>";
    $messageType = "green";
}

render:
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>FoodRush Seed Data</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Inter', sans-serif; background: #F8F9FA; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
    .card { background: #fff; padding: 40px; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); max-width: 520px; width: 100%; text-align: center; }
    h1 { font-family: 'Poppins', sans-serif; color: #1A1A1A; font-weight: 800; margin-bottom: 10px; }
    .btn { background: #FF4D24; color: #fff; border: none; padding: 12px 24px; border-radius: 12px; font-weight: 700; cursor: pointer; font-size: 16px; margin-top: 15px; transition: 0.2s; }
    .btn:hover { background: #E03D18; }
    .btn-sm { font-size: 13px; padding: 8px 18px; margin-top: 10px; background: #6B7280; }
    .btn-sm:hover { background: #4B5563; }
    .msg { padding: 15px; border-radius: 10px; margin-top: 20px; font-weight: 500; text-align: left; line-height: 1.8; }
  </style>
</head>
<body>
  <div class="card">
    <div style="width: 50px; height: 50px; background: #FF4D24; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
    </div>
    <h1>Seed Data</h1>
    <p style="color: #6B7280; margin-bottom: 10px;">Chèn dữ liệu mẫu đầy đủ vào database (users, restaurants, menu, orders, reviews...)</p>
    <p style="color: #9CA3AF; font-size: 13px;">⚠️ Chạy <a href="setup.php" style="color:#FF4D24">setup.php</a> trước nếu chưa tạo schema.</p>
    
    <form method="POST">
        <input type="hidden" name="action" value="seed">
        <button type="submit" class="btn">🌱 Insert Seed Data</button>
    </form>
    <form method="POST">
        <input type="hidden" name="action" value="seed">
        <input type="hidden" name="force" value="1">
        <button type="submit" class="btn btn-sm">🔄 Force Reset & Re-seed</button>
    </form>
    
    <?php if ($message): ?>
    <div class="msg" style="background: <?php echo $messageType == 'green' ? '#DEF7EC' : ($messageType == 'red' ? '#FDE8E8' : '#FEECDC'); ?>; color: <?php echo $messageType == 'green' ? '#03543F' : ($messageType == 'red' ? '#9B1C1C' : '#8A4A11'); ?>;">
        <?php echo $message; ?>
    </div>
    <?php endif; ?>
  </div>
</body>
</html>
