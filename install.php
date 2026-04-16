<?php
/**
 * ============================================================
 *  FoodRush — One-Click Full Installer
 * ============================================================
 *  This script creates the database, all tables, and inserts
 *  ALL data (users, restaurants, menu items, orders, reviews,
 *  merchants, etc.) in a single click.
 *
 *  Run this when deploying to a new device:
 *    1. Start XAMPP (Apache + MySQL)
 *    2. Visit: http://localhost/foodrush/install.php
 *    3. Click "Install Everything"
 * ============================================================
 */

// ── Connection Config ──
$host   = 'localhost';
$user   = 'root';
$pass   = '';
$dbname = 'food_delivery_db';

$message     = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'install') {

    try {
        // ── Step 1: Connect to MySQL Server ──
        $conn = new mysqli($host, $user, $pass);
        if ($conn->connect_error) {
            throw new Exception("Cannot connect to MySQL: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");

        // ── Step 2: Drop & Recreate Database ──
        $conn->query("DROP DATABASE IF EXISTS `$dbname`");
        $conn->query("CREATE DATABASE `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db($dbname);

        // ── Step 3: Execute schema.sql ──
        $schemaPath = __DIR__ . '/includes/schema.sql';
        if (!file_exists($schemaPath)) {
            throw new Exception("Missing file: includes/schema.sql");
        }
        $schemaSQL = file_get_contents($schemaPath);
        if (!$conn->multi_query($schemaSQL)) {
            throw new Exception("Schema error: " . $conn->error);
        }
        // Drain all results
        do {
            if ($r = $conn->store_result()) $r->free();
        } while ($conn->more_results() && $conn->next_result());
        if ($conn->errno) {
            throw new Exception("Schema statement error: " . $conn->error);
        }

        // ── Step 4: Seed all data ──

        // 4.1 — Password hashes
        $pwd_default = password_hash('12345678', PASSWORD_DEFAULT); // admin, original merchant, customers
        $pwd_merchant = password_hash('123456', PASSWORD_DEFAULT);  // new restaurant merchants

        // 4.2 — Users (4 original)
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone_number, role, default_address) VALUES (?, ?, ?, ?, ?, ?)");
        $users = [
            ['System Admin', 'admin@foodweb.com', $pwd_default, '0901000001', 'Admin', '100 Admin St, District 1, HCMC'],
            ['Pizza Merchant', 'merchant@foodweb.com', $pwd_default, '0901000002', 'Merchant', '200 Merchant St, District 3, HCMC'],
            ['Nguyen Van A', 'customer@foodweb.com', $pwd_default, '0901000003', 'Customer', '123 Nguyen Hue Blvd, District 1, HCMC'],
            ['Tran Thi B', 'customer2@foodweb.com', $pwd_default, '0901000004', 'Customer', '45 Le Loi St, District 3, HCMC'],
        ];
        foreach ($users as $u) {
            $stmt->bind_param("ssssss", $u[0], $u[1], $u[2], $u[3], $u[4], $u[5]);
            $stmt->execute();
        }

        // 4.3 — Categories
        $stmt = $conn->prepare("INSERT INTO categories (name, icon) VALUES (?, ?)");
        $cats = [
            ['Pizza','🍕'],['Burgers','🍔'],['Sushi','🍣'],['Noodles','🍜'],
            ['Chicken','🍗'],['Drinks','🥤'],['Desserts','🍰'],['Healthy','🥗']
        ];
        foreach ($cats as $c) {
            $stmt->bind_param("ss", $c[0], $c[1]);
            $stmt->execute();
        }

        // 4.4 — Restaurants (16 total, first 7 owned by merchant user #2)
        $conn->query("INSERT INTO restaurants (owner_id, name, description, banner_url, rating, review_count, is_open, address, category_id, delivery_time, delivery_fee, min_order) VALUES
            (2, 'The Pizza Lab', 'Artisan pizzas baked in a wood-fired oven. Fresh ingredients, bold flavors.', 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=1200&h=400&fit=crop', 4.8, 156, 1, '88 Nguyen Du, District 1, HCMC', 1, 25, 0, 5000),
            (2, 'Burger Kingdom', 'Premium smash burgers with 100% Wagyu beef and secret sauce.', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=1200&h=400&fit=crop', 4.6, 89, 1, '45 Le Thanh Ton, District 1, HCMC', 2, 20, 1500, 3000),
            (2, 'Sakura Sushi', 'Authentic Japanese sushi crafted by master chef Tanaka.', 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=1200&h=400&fit=crop', 4.9, 203, 1, '12 Hai Ba Trung, District 1, HCMC', 3, 30, 2000, 8000),
            (2, 'Noodle Ninja', 'Hand-pulled noodles and rich broths from across Asia.', 'https://images.unsplash.com/photo-1552611052-33e04de081de?w=1200&h=400&fit=crop', 4.5, 67, 1, '99 Pasteur, District 3, HCMC', 4, 20, 1000, 4000),
            (2, 'Crispy Chicken Corner', 'Southern-style fried chicken, crispy outside, juicy inside.', 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=1200&h=400&fit=crop', 4.4, 112, 1, '33 Vo Van Tan, District 3, HCMC', 5, 15, 500, 3000),
            (2, 'Sweet Treats', 'Handcrafted cakes, pastries and desserts made with love.', 'https://images.unsplash.com/photo-1551024601-bec78aea704b?w=1200&h=400&fit=crop', 4.7, 95, 1, '55 Dong Khoi, District 1, HCMC', 7, 25, 1500, 5000),
            (2, 'Green Bowl', 'Fresh salads, grain bowls and superfood smoothies.', 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=1200&h=400&fit=crop', 4.6, 78, 1, '77 Nam Ky Khoi Nghia, District 1, HCMC', 8, 20, 1000, 4000)
        ");

        // Additional 9 restaurants (IDs 8-16): will be re-assigned to individual merchants below
        $conn->query("INSERT INTO restaurants (owner_id, name, description, banner_url, rating, review_count, is_open, address, category_id, delivery_time, delivery_fee, min_order) VALUES
            (2, 'Luigis Oven', 'Family-recipe Italian pizzas since 1985. Thin crust perfection.', 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=1200&h=400&fit=crop', 4.7, 134, 1, '22 Tran Quang Khai, District 1, HCMC', 1, 30, 0, 5000),
            (2, 'Smash Bros Burgers', 'Gourmet smash burgers with house-ground blends and artisan buns.', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=1200&h=400&fit=crop', 4.5, 91, 1, '18 Bui Vien, District 1, HCMC', 2, 20, 1500, 3000),
            (2, 'Tokyo Bites', 'Modern Japanese fusion — sashimi, temaki, and matcha specials.', 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=1200&h=400&fit=crop', 4.8, 178, 1, '5 Le Duan, District 1, HCMC', 3, 35, 2500, 9000),
            (2, 'Wok & Roll', 'Sizzling stir-fry noodles and dim sum from a legendary wok master.', 'https://images.unsplash.com/photo-1552611052-33e04de081de?w=1200&h=400&fit=crop', 4.4, 55, 1, '41 Nguyen Thai Hoc, District 1, HCMC', 4, 20, 1000, 3500),
            (2, 'Firebird Hot Chicken', 'Nashville-style hot chicken with signature spice blends.', 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=1200&h=400&fit=crop', 4.6, 143, 1, '8 Pham Ngu Lao, District 1, HCMC', 5, 15, 500, 3000),
            (2, 'Boba Bliss', 'Premium boba tea, fruit teas, and cheese foam drinks.', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=1200&h=400&fit=crop', 4.7, 210, 1, '63 Nguyen Hue, District 1, HCMC', 6, 10, 0, 2000),
            (2, 'Caffeine Cartel', 'Specialty coffee, cold brews, and espresso-based craft drinks.', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=1200&h=400&fit=crop', 4.5, 88, 1, '29 Dong Du, District 1, HCMC', 6, 10, 0, 2000),
            (2, 'Sugar Rush Bakehouse', 'Artisan cakes, French pastries, and cookie boxes.', 'https://images.unsplash.com/photo-1551024601-bec78aea704b?w=1200&h=400&fit=crop', 4.8, 165, 1, '14 Le Thanh Ton, District 1, HCMC', 7, 25, 1500, 5000),
            (2, 'Fit Foodies', 'Macro-balanced meal preps, protein bowls, and clean eating.', 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=1200&h=400&fit=crop', 4.6, 72, 1, '50 Nguyen Thi Minh Khai, District 3, HCMC', 8, 20, 1000, 4000)
        ");

        // 4.5 — Menu Items for ALL 16 restaurants
        $conn->query("INSERT INTO menu_items (restaurant_id, category_id, name, description, price, discount_price, is_available, is_featured) VALUES
            -- The Pizza Lab (1)
            (1, 1, 'Margherita Classic', 'Fresh mozzarella, San Marzano tomatoes, basil. A timeless Italian classic.', 1299, NULL, 1, 1),
            (1, 1, 'BBQ Chicken Pizza', 'Smoky BBQ sauce, grilled chicken, red onions, cilantro.', 1599, 1399, 1, 1),
            (1, 1, 'Pepperoni Feast', 'Double pepperoni, mozzarella cheese, oregano.', 1499, NULL, 1, 0),
            (1, 1, 'Veggie Supreme', 'Bell peppers, mushrooms, olives, onions, tomatoes.', 1399, NULL, 1, 0),
            (1, 6, 'San Pellegrino', 'Sparkling natural mineral water. 330ml bottle.', 349, NULL, 1, 0),
            (1, 6, 'Fresh Lemonade', 'Freshly squeezed lemons with mint and honey.', 499, NULL, 1, 0),
            -- Burger Kingdom (2)
            (2, 2, 'Classic Smash Burger', 'Double smashed patties, American cheese, pickles, special sauce.', 1199, NULL, 1, 1),
            (2, 2, 'Bacon Avocado Burger', 'Crispy bacon, fresh avocado, Swiss cheese, aioli.', 1499, 1299, 1, 1),
            (2, 2, 'Mushroom Swiss Burger', 'Sauteed mushrooms, melted Swiss cheese, truffle mayo.', 1399, NULL, 1, 0),
            (2, 5, 'Crispy Chicken Tenders', 'Hand-breaded chicken tenders with honey mustard dip.', 899, NULL, 1, 0),
            (2, 6, 'Thick Chocolate Shake', 'Rich chocolate milkshake with whipped cream.', 699, NULL, 1, 0),
            (2, 8, 'Garden Fresh Bowl', 'Mixed greens, cherry tomatoes, cucumber, balsamic vinaigrette.', 999, NULL, 1, 0),
            -- Sakura Sushi (3)
            (3, 3, 'Dragon Roll', 'Eel, avocado, cucumber, topped with tobiko and unagi sauce.', 1899, NULL, 1, 1),
            (3, 3, 'Salmon Nigiri Set', 'Six pieces of premium Norwegian salmon nigiri.', 1599, NULL, 1, 1),
            -- Noodle Ninja (4)
            (4, 4, 'Tonkotsu Ramen', 'Rich pork bone broth, chashu, soft egg, bamboo shoots.', 1399, NULL, 1, 1),
            (4, 4, 'Pad Thai', 'Stir-fried rice noodles, shrimp, peanuts, tamarind sauce.', 1199, NULL, 1, 1),
            -- Crispy Chicken Corner (5)
            (5, 5, 'Original Fried Chicken (3pc)', 'Crispy golden fried chicken, seasoned with 11 spices.', 999, NULL, 1, 1),
            (5, 5, 'Spicy Wings Bucket (8pc)', 'Buffalo-style wings, extra hot. Served with ranch dip.', 1499, 1299, 1, 1),
            -- Sweet Treats (6)
            (6, 7, 'Chocolate Lava Cake', 'Warm molten chocolate cake with vanilla ice cream.', 899, NULL, 1, 1),
            (6, 7, 'Strawberry Cheesecake', 'New York style cheesecake with fresh strawberry topping.', 799, NULL, 1, 1),
            -- Green Bowl (7)
            (7, 8, 'Quinoa Power Bowl', 'Quinoa, roasted chickpeas, avocado, kale, tahini dressing.', 1199, NULL, 1, 1),
            (7, 8, 'Acai Smoothie Bowl', 'Acai blend, granola, banana, coconut flakes, honey drizzle.', 999, NULL, 1, 1),
            -- Luigis Oven (8)
            (8, 1, 'Four Cheese Pizza', 'Mozzarella, gorgonzola, parmesan, fontina on a thin crust.', 1499, NULL, 1, 1),
            (8, 1, 'Prosciutto e Rucola', 'Parma ham, fresh arugula, shaved parmesan, olive oil.', 1699, NULL, 1, 1),
            -- Smash Bros Burgers (9)
            (9, 2, 'The OG Smash', 'Single smash patty, American cheese, grilled onions, ketchup.', 999, NULL, 1, 1),
            (9, 2, 'Truffle Burger', 'Double patty, truffle aioli, caramelized onions, gruyere.', 1699, NULL, 1, 1),
            -- Tokyo Bites (10)
            (10, 3, 'Chirashi Don', 'Assorted sashimi over seasoned sushi rice with miso soup.', 1999, NULL, 1, 1),
            (10, 3, 'Tempura Udon', 'Hot udon noodles with crispy shrimp tempura and dashi broth.', 1399, NULL, 1, 1),
            -- Wok & Roll (11)
            (11, 4, 'Char Siu Noodles', 'BBQ pork, egg noodles, bok choy in rich oyster sauce.', 1199, NULL, 1, 1),
            (11, 4, 'Singapore Laksa', 'Coconut curry broth, rice noodles, shrimp, tofu puffs.', 1299, NULL, 1, 1),
            -- Firebird Hot Chicken (12)
            (12, 5, 'Nashville Hot Sandwich', 'Extra spicy fried chicken, pickles, coleslaw on brioche.', 1299, NULL, 1, 1),
            (12, 5, 'Honey Butter Chicken', 'Crispy chicken drizzled with honey butter glaze. Addictive.', 1199, 999, 1, 1),
            -- Boba Bliss (13)
            (13, 6, 'Passionfruit Green Tea', 'Refreshing jasmine green tea mixed with passionfruit and boba.', 699, NULL, 1, 1),
            (13, 6, 'Brown Sugar Boba Milk', 'Signature brown sugar syrup with fresh milk and tapioca.', 799, NULL, 1, 1),
            -- Caffeine Cartel (14)
            (14, 6, 'Iced Caramel Latte', 'Double espresso, caramel syrup, oat milk over ice.', 749, NULL, 1, 1),
            (14, 6, 'Matcha Frappe', 'Ceremonial grade matcha blended with milk and ice.', 849, NULL, 1, 1),
            -- Sugar Rush Bakehouse (15)
            (15, 7, 'Red Velvet Cupcake Box (6)', 'Classic red velvet cupcakes with cream cheese frosting.', 999, NULL, 1, 1),
            (15, 7, 'Tiramisu Slice', 'Espresso-soaked ladyfingers with mascarpone cream.', 799, NULL, 1, 1),
            -- Fit Foodies (16)
            (16, 8, 'Grilled Chicken Meal Prep', 'Chicken breast, brown rice, steamed broccoli, teriyaki.', 1299, NULL, 1, 1),
            (16, 8, 'Salmon Poke Bowl', 'Fresh salmon, edamame, avocado, cucumber, sesame rice.', 1499, NULL, 1, 1)
        ");

        // 4.6 — Vouchers
        $conn->query("INSERT INTO vouchers (code, discount_amount, discount_type, min_spend, max_uses, used_count, expiry_date, is_active) VALUES
            ('RUSH20', 20, 'percent', 0, NULL, 842, '2026-12-31', 1),
            ('FREEDELIVERY', 250, 'fixed', 1500, 1000, 355, '2026-12-31', 1),
            ('WELCOME5', 500, 'fixed', 1000, 500, 120, '2026-12-31', 1),
            ('RUSH30', 30, 'percent', 0, 100, 10, '2026-12-31', 1)
        ");

        // 4.7 — Saved Addresses
        $conn->query("INSERT INTO saved_addresses (user_id, label, full_address, is_default) VALUES
            (3, 'Home', '123 Nguyen Hue Blvd, District 1, Ho Chi Minh City', 1),
            (3, 'Office', '45 Le Loi St, District 3, Ho Chi Minh City', 0),
            (4, 'Home', '78 Tran Hung Dao, District 5, Ho Chi Minh City', 1)
        ");

        // 4.8 — Sample Orders
        $conn->query("INSERT INTO orders (user_id, restaurant_id, delivery_address, delivery_notes, total_amount, shipping_fee, status, payment_method, payment_status) VALUES
            (3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', 'Ring doorbell 2x', 3847, 0, 'Delivered', 'Cash', 'Paid'),
            (3, 2, '123 Nguyen Hue Blvd, District 1, HCMC', NULL, 2698, 1500, 'Delivered', 'Card', 'Paid'),
            (3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', 'Leave at the door', 1948, 0, 'Shipping', 'E-wallet', 'Paid'),
            (4, 2, '78 Tran Hung Dao, District 5, HCMC', NULL, 1199, 1500, 'Pending', 'Cash', 'Unpaid'),
            (3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', NULL, 2997, 0, 'Cancelled', 'Cash', 'Unpaid')
        ");

        // 4.9 — Order Items
        $conn->query("INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price) VALUES
            (1, 1, 1, 1299), (1, 2, 1, 1599), (1, 5, 2, 349),
            (2, 7, 1, 1199), (2, 8, 1, 1499),
            (3, 3, 1, 1499), (3, 6, 1, 499),
            (4, 7, 1, 1199),
            (5, 1, 2, 1299), (5, 6, 1, 499)
        ");

        // 4.10 — Order Status Logs
        $conn->query("INSERT INTO order_status_logs (order_id, status, note) VALUES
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

        // 4.11 — Reviews
        $comment1 = 'Amazing pizza! The Margherita was perfectly crispy and the BBQ chicken pizza was full of flavor. Will definitely order again!';
        $tags1 = '["Hot & Fresh","Well Packaged","Authentic Taste"]';
        $comment2 = 'Great burgers, the bacon avocado was delicious. Delivery took a bit long but food was still warm.';
        $tags2 = '["Good Value","Hot & Fresh"]';

        $stmt = $conn->prepare("INSERT INTO reviews (user_id, restaurant_id, order_id, rating, rating_food_quality, rating_delivery_speed, rating_packaging, comment, quick_tags) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $u=3; $r1=1; $o1=1; $rat1=5; $fq1=5; $ds1=4; $pk1=5;
        $stmt->bind_param("iiiiiiiss", $u, $r1, $o1, $rat1, $fq1, $ds1, $pk1, $comment1, $tags1);
        $stmt->execute();

        $r2=2; $o2=2; $rat2=4; $fq2=4; $ds2=3; $pk2=4;
        $stmt->bind_param("iiiiiiiss", $u, $r2, $o2, $rat2, $fq2, $ds2, $pk2, $comment2, $tags2);
        $stmt->execute();

        // 4.12 — Create dedicated Merchant accounts for restaurants 2-16
        $merchant_map = [
            2  => ['Merchant Burger Kingdom',    'burgerkingdom@foodrush.com'],
            3  => ['Merchant Sakura Sushi',       'sakurasushi@foodrush.com'],
            4  => ['Merchant Noodle Ninja',       'noodleninja@foodrush.com'],
            5  => ['Merchant Crispy Chicken',     'crispychickencorner@foodrush.com'],
            6  => ['Merchant Sweet Treats',       'sweettreats@foodrush.com'],
            7  => ['Merchant Green Bowl',         'greenbowl@foodrush.com'],
            8  => ['Merchant Luigis Oven',        'luigisoven@foodrush.com'],
            9  => ['Merchant Smash Bros',         'smashbrosburgers@foodrush.com'],
            10 => ['Merchant Tokyo Bites',        'tokyobites@foodrush.com'],
            11 => ['Merchant Wok & Roll',         'wokroll@foodrush.com'],
            12 => ['Merchant Firebird Chicken',   'firebirdhotchicken@foodrush.com'],
            13 => ['Merchant Boba Bliss',         'bobabliss@foodrush.com'],
            14 => ['Merchant Caffeine Cartel',    'caffeinecartel@foodrush.com'],
            15 => ['Merchant Sugar Rush',         'sugarrushbakehouse@foodrush.com'],
            16 => ['Merchant Fit Foodies',        'fitfoodies@foodrush.com'],
        ];

        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'Merchant')");
        foreach ($merchant_map as $rest_id => $info) {
            $stmt->bind_param("sss", $info[0], $info[1], $pwd_merchant);
            $stmt->execute();
            $new_uid = $stmt->insert_id;
            $conn->query("UPDATE restaurants SET owner_id = $new_uid WHERE id = $rest_id");
        }

        // 4.13 — User Avatars (DiceBear)
        $all_users = $conn->query("SELECT id, full_name FROM users");
        while ($u = $all_users->fetch_assoc()) {
            $seed = urlencode($u['full_name']);
            $avatar = "https://api.dicebear.com/7.x/notionists/svg?seed=$seed";
            $conn->query("UPDATE users SET avatar_url = '" . $conn->real_escape_string($avatar) . "' WHERE id = " . $u['id']);
        }

        $conn->close();

        // ── Success ──
        $message  = "<strong>✅ Installation Complete!</strong><br><br>";
        $message .= "• Database: <code>$dbname</code><br>";
        $message .= "• 16 Restaurants with full menus<br>";
        $message .= "• 19 User accounts created<br>";
        $message .= "• Sample orders, reviews, vouchers inserted<br><br>";
        $message .= "<strong>Test Accounts:</strong><br>";
        $message .= "<table style='width:100%;font-size:13px;border-collapse:collapse;margin:8px 0'>";
        $message .= "<tr style='background:#F3F4F6'><th style='padding:8px;text-align:left;border-radius:8px 0 0 0'>Role</th><th style='padding:8px;text-align:left'>Email</th><th style='padding:8px;text-align:left;border-radius:0 8px 0 0'>Password</th></tr>";
        $message .= "<tr><td style='padding:6px 8px'>Admin</td><td style='padding:6px 8px'><code>admin@foodweb.com</code></td><td style='padding:6px 8px'><code>12345678</code></td></tr>";
        $message .= "<tr style='background:#FFF8F6'><td style='padding:6px 8px'>Merchant (Pizza Lab)</td><td style='padding:6px 8px'><code>merchant@foodweb.com</code></td><td style='padding:6px 8px'><code>12345678</code></td></tr>";
        $message .= "<tr><td style='padding:6px 8px'>Merchant (Others)</td><td style='padding:6px 8px'><code>[name]@foodrush.com</code></td><td style='padding:6px 8px'><code>123456</code></td></tr>";
        $message .= "<tr style='background:#FFF8F6'><td style='padding:6px 8px'>Customer</td><td style='padding:6px 8px'><code>customer@foodweb.com</code></td><td style='padding:6px 8px'><code>12345678</code></td></tr>";
        $message .= "</table><br>";
        $message .= "<strong>Merchant Logins:</strong><br>";
        $message .= "<span style='font-size:12px;color:#6B7280'>burgerkingdom@foodrush.com, sakurasushi@foodrush.com, bobabliss@foodrush.com, etc.</span><br><br>";
        $message .= "→ <a href='index.php' style='color:#FF4D24;font-weight:bold'>Go to Homepage</a>";
        $messageType = "green";

    } catch (Exception $e) {
        $message  = "<strong>❌ Installation Failed!</strong><br><br>";
        $message .= "<code style='display:block;background:#FFF5F5;padding:12px;border-radius:8px;margin-top:8px;word-break:break-all;font-size:13px;line-height:1.6'>";
        $message .= htmlspecialchars($e->getMessage());
        $message .= "</code><br>";
        $message .= "<strong>Checklist:</strong><br>";
        $message .= "• Is XAMPP MySQL running?<br>";
        $message .= "• Does <code>includes/schema.sql</code> exist?<br>";
        $message .= "• Is MySQL user <code>root</code> with no password?";
        $messageType = "red";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FoodRush — One-Click Installer</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #FFF5F2 0%, #F8F9FA 50%, #FFF5F2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 20px;
    }
    .card {
      background: #fff;
      padding: 40px;
      border-radius: 24px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.08);
      max-width: 620px;
      width: 100%;
      text-align: center;
    }
    .logo {
      width: 64px; height: 64px;
      background: linear-gradient(135deg, #FF4D24, #FF6B4A);
      border-radius: 20px;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 24px;
      box-shadow: 0 8px 24px rgba(255,77,36,0.3);
    }
    h1 {
      font-family: 'Poppins', sans-serif;
      color: #1A1A1A;
      font-weight: 800;
      font-size: 26px;
      margin-bottom: 8px;
    }
    .subtitle { color: #6B7280; font-size: 14px; margin-bottom: 8px; line-height: 1.6; }
    .info-line { color: #9CA3AF; font-size: 13px; margin-bottom: 24px; }
    .info-line code { background: #F3F4F6; padding: 2px 6px; border-radius: 4px; font-size: 12px; }
    .steps {
      text-align: left;
      background: #F8F9FA;
      border-radius: 16px;
      padding: 20px 24px;
      margin-bottom: 24px;
    }
    .steps h3 { font-family: 'Poppins'; font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
    .steps ol { padding-left: 20px; font-size: 13px; color: #4B5563; line-height: 2; }
    .steps code { background: #fff; padding: 1px 5px; border-radius: 4px; font-size: 12px; border: 1px solid #E5E7EB; }
    .btn {
      background: linear-gradient(135deg, #FF4D24, #FF6B4A); color: #fff; border: none;
      padding: 16px 32px; border-radius: 14px;
      font-weight: 700; cursor: pointer; font-size: 16px;
      font-family: 'Inter', sans-serif;
      transition: all 0.2s;
      display: inline-flex; align-items: center; gap: 8px;
      box-shadow: 0 4px 16px rgba(255,77,36,0.3);
    }
    .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(255,77,36,.4); }
    .btn:active { transform: translateY(0); }
    .warning {
      background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 12px;
      padding: 12px 16px; margin-bottom: 20px;
      font-size: 13px; color: #92400E; text-align: left;
    }
    .msg {
      padding: 20px;
      border-radius: 14px;
      margin-top: 24px;
      font-size: 14px;
      line-height: 1.8;
      text-align: left;
    }
    .msg a { text-decoration: none; }
    .msg a:hover { text-decoration: underline; }
    code { font-family: 'Courier New', monospace; }
  </style>
</head>
<body>
  <div class="card">

    <!-- Logo icon -->
    <div class="logo">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
      </svg>
    </div>

    <h1>FoodRush — Full Installer</h1>
    <p class="subtitle">One-click setup for a new device. Creates the database, all tables, and populates every restaurant, menu, merchant account, and sample data.</p>
    <p class="info-line">
      DB: <code><?php echo $dbname; ?></code> &nbsp;|&nbsp;
      Schema: <code>includes/schema.sql</code> &nbsp;|&nbsp;
      Server: <code><?php echo $host; ?></code>
    </p>

    <div class="steps">
      <h3>Setup Instructions</h3>
      <ol>
        <li>Install <strong>XAMPP</strong> and start <strong>Apache</strong> + <strong>MySQL</strong></li>
        <li>Copy the <code>foodrush</code> folder into <code>htdocs</code></li>
        <li>Open <code>http://localhost/foodrush/install.php</code></li>
        <li>Click the button below — done!</li>
      </ol>
    </div>

    <div class="warning">
      ⚠️ <strong>Warning:</strong> This will <strong>DROP</strong> and recreate the entire <code><?php echo $dbname; ?></code> database. All existing data will be replaced.
    </div>

    <!-- Form submit -->
    <form method="POST">
      <input type="hidden" name="action" value="install">
      <button type="submit" class="btn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
        Install Everything
      </button>
    </form>

    <!-- Result -->
    <?php if ($message): ?>
    <div class="msg" style="background: <?php echo $messageType === 'green' ? '#DEF7EC' : '#FDE8E8'; ?>; color: <?php echo $messageType === 'green' ? '#03543F' : '#9B1C1C'; ?>;">
      <?php echo $message; ?>
    </div>
    <?php endif; ?>

  </div>
</body>
</html>
