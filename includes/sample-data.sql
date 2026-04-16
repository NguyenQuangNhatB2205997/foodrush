-- ============================================================
-- FoodRush — Sample / Seed Data (Rich Context)
-- ============================================================

-- ── 1. Users ──
-- Mật khẩu cho tất cả account này là: 12345678 (hash chuẩn)
INSERT INTO users (full_name, email, password, phone_number, role, default_address, avatar_url) VALUES 
('System Admin', 'admin@foodweb.com', '$2y$10$T8Vq483tF29.n.gMBk38A.2p8tIFiJz1yYw1f7.Wf5Pj6KjJqRkK6', '0901000001', 'Admin', '100 Admin St, District 1, HCMC', 'https://loremflickr.com/150/150/admin?random=1'),
('Pizza Merchant', 'merchant@foodweb.com', '$2y$10$T8Vq483tF29.n.gMBk38A.2p8tIFiJz1yYw1f7.Wf5Pj6KjJqRkK6', '0901000002', 'Merchant', '200 Merchant St, District 3, HCMC', 'https://loremflickr.com/150/150/person?random=2'),
('Nguyen Van A', 'customer@foodweb.com', '$2y$10$T8Vq483tF29.n.gMBk38A.2p8tIFiJz1yYw1f7.Wf5Pj6KjJqRkK6', '0901000003', 'Customer', '123 Nguyen Hue Blvd, District 1, HCMC', 'https://loremflickr.com/150/150/girl?random=3'),
('Tran Thi B', 'customer2@foodweb.com', '$2y$10$T8Vq483tF29.n.gMBk38A.2p8tIFiJz1yYw1f7.Wf5Pj6KjJqRkK6', '0901000004', 'Customer', '45 Le Loi St, District 3, HCMC', 'https://loremflickr.com/150/150/boy?random=4'),
('Healthy Merchant', 'merchant2@foodweb.com', '$2y$10$T8Vq483tF29.n.gMBk38A.2p8tIFiJz1yYw1f7.Wf5Pj6KjJqRkK6', '0901000005', 'Merchant', '99 Healthy St, District 2, HCMC', 'https://loremflickr.com/150/150/person?random=5'),
('Le Minh C', 'customer3@foodweb.com', '$2y$10$T8Vq483tF29.n.gMBk38A.2p8tIFiJz1yYw1f7.Wf5Pj6KjJqRkK6', '0901000006', 'Customer', '10 Thao Dien, District 2, HCMC', 'https://loremflickr.com/150/150/girl?random=6');

-- ── 2. Categories ──
INSERT INTO categories (name, icon) VALUES 
('Pizza', '🍕'),
('Burgers', '🍔'),
('Sushi', '🍣'),
('Noodles', '🍜'),
('Chicken', '🍗'),
('Drinks', '🥤'),
('Desserts', '🍰'),
('Healthy', '🥗'),
('Coffee / Tea', '☕');

-- ── 3. Restaurants ──
INSERT INTO restaurants (owner_id, name, description, logo_url, banner_url, rating, review_count, is_open, address, category_id, delivery_time, delivery_fee, min_order) VALUES 
(2, 'The Pizza Lab', 'Artisan pizzas baked in a wood-fired oven. Fresh ingredients, bold flavors.', 'https://loremflickr.com/200/200/logo,pizza?random=1', 'https://loremflickr.com/1200/400/pizza,restaurant?random=1', 4.8, 156, 1, '88 Nguyen Du, District 1, HCMC', 1, 25, 15000, 50000),
(2, 'Burger Kingdom', 'Premium smash burgers with 100% Wagyu beef and secret sauce.', 'https://loremflickr.com/200/200/logo,burger?random=1', 'https://loremflickr.com/1200/400/burger,restaurant?random=1', 4.6, 89, 1, '45 Le Thanh Ton, District 1, HCMC', 2, 20, 15000, 30000),
(5, 'Tokyo Sushi Bar', 'Authentic Japanese sushi and sashimi made by master chefs.', 'https://loremflickr.com/200/200/logo,sushi?random=1', 'https://loremflickr.com/1200/400/sushi,restaurant?random=1', 4.9, 210, 1, '12 Thai Van Lung, District 1, HCMC', 3, 35, 20000, 100000),
(5, 'The Coffee Corner', 'Specialty coffee, milk tea and artisan pastries.', 'https://loremflickr.com/200/200/logo,coffee?random=1', 'https://loremflickr.com/1200/400/coffee,cafe?random=1', 4.5, 305, 1, '1 Pham Ngoc Thach, District 3, HCMC', 9, 10, 5000, 20000),
(5, 'Green Life Salad', 'Fresh, organic and healthy salad bowls for your daily diet.', 'https://loremflickr.com/200/200/logo,salad?random=1', 'https://loremflickr.com/1200/400/salad,restaurant?random=1', 4.7, 120, 1, '99 Nguyen Dinh Chieu, District 3, HCMC', 8, 15, 10000, 40000);

-- ── 4. Menu Items ──
INSERT INTO menu_items (restaurant_id, category_id, name, description, price, discount_price, is_available, is_featured, image_url) VALUES 
-- [Res 1] Pizza Lab items (ids 1-6)
(1, 1, 'Margherita Classic', 'Fresh mozzarella, San Marzano tomatoes, basil. A timeless Italian classic.', 120000, NULL, 1, 1, 'https://loremflickr.com/400/300/pizza,food?random=1'),
(1, 1, 'BBQ Chicken Pizza', 'Smoky BBQ sauce, grilled chicken, red onions, cilantro.', 150000, 135000, 1, 1, 'https://loremflickr.com/400/300/pizza,food?random=2'),
(1, 1, 'Pepperoni Feast', 'Double pepperoni, mozzarella cheese, oregano.', 140000, NULL, 1, 0, 'https://loremflickr.com/400/300/pizza,food?random=3'),
(1, 1, 'Veggie Supreme', 'Bell peppers, mushrooms, olives, onions, tomatoes.', 130000, NULL, 1, 0, 'https://loremflickr.com/400/300/pizza,food?random=4'),
(1, 6, 'San Pellegrino', 'Sparkling natural mineral water. 330ml bottle.', 35000, NULL, 1, 0, 'https://loremflickr.com/400/300/drink,beverage?random=1'),
(1, 6, 'Fresh Lemonade', 'Freshly squeezed lemons with mint and honey.', 45000, NULL, 1, 0, 'https://loremflickr.com/400/300/drink,beverage?random=2'),

-- [Res 2] Burger Kingdom items (ids 7-12)
(2, 2, 'Classic Smash Burger', 'Double smashed patties, American cheese, pickles, special sauce.', 85000, NULL, 1, 1, 'https://loremflickr.com/400/300/burger,food?random=1'),
(2, 2, 'Bacon Avocado Burger', 'Crispy bacon, fresh avocado, Swiss cheese, aioli.', 120000, 105000, 1, 1, 'https://loremflickr.com/400/300/burger,food?random=2'),
(2, 2, 'Mushroom Swiss Burger', 'Sauteed mushrooms, melted Swiss cheese, truffle mayo.', 110000, NULL, 1, 0, 'https://loremflickr.com/400/300/burger,food?random=3'),
(2, 5, 'Crispy Chicken Tenders', 'Hand-breaded chicken tenders with honey mustard dip.', 75000, NULL, 1, 0, 'https://loremflickr.com/400/300/chicken,food?random=1'),
(2, 6, 'Thick Chocolate Shake', 'Rich chocolate milkshake with whipped cream.', 65000, NULL, 1, 0, 'https://loremflickr.com/400/300/milkshake,drink?random=1'),
(2, 8, 'Garden Fresh Bowl', 'Mixed greens, cherry tomatoes, cucumber, balsamic vinaigrette.', 55000, NULL, 1, 0, 'https://loremflickr.com/400/300/salad,food?random=1'),

-- [Res 3] Tokyo Sushi Bar (ids 13-18)
(3, 3, 'Salmon Sashimi (5pcs)', 'Fresh Norwegian salmon, thickly sliced.', 150000, NULL, 1, 1, 'https://loremflickr.com/400/300/sashimi,sushi?random=1'),
(3, 3, 'Spicy Tuna Roll', 'Yellowfin tuna, spicy mayo, scallions.', 120000, 99000, 1, 1, 'https://loremflickr.com/400/300/sushi,roll?random=2'),
(3, 3, 'Dragon Roll', 'Eel, cucumber, topped with avocado and eel sauce.', 180000, NULL, 1, 0, 'https://loremflickr.com/400/300/sushi,food?random=3'),
(3, 3, 'Nigiri Platter', 'Assortment of fresh fish over vinegared rice.', 250000, NULL, 1, 0, 'https://loremflickr.com/400/300/nigiri,sushi?random=4'),
(3, 6, 'Matcha Green Tea', 'Hot traditional Japanese matcha tea.', 40000, NULL, 1, 0, 'https://loremflickr.com/400/300/matcha,drink?random=1'),
(3, 7, 'Mochi Ice Cream', '3 pieces of soft mochi filled with vanilla ice cream.', 60000, NULL, 1, 0, 'https://loremflickr.com/400/300/mochi,dessert?random=1'),

-- [Res 4] The Coffee Corner (ids 19-24)
(4, 9, 'Ca Phe Sua Da', 'Traditional Vietnamese iced milk coffee.', 35000, NULL, 1, 1, 'https://loremflickr.com/400/300/coffee,vietnam?random=1'),
(4, 9, 'Caramel Macchiato', 'Espresso with steamed milk and caramel drizzle.', 55000, NULL, 1, 1, 'https://loremflickr.com/400/300/coffee,latte?random=2'),
(4, 9, 'Peach Tea with Lemongrass', 'Refreshing iced tea with real peach chunks.', 50000, 45000, 1, 0, 'https://loremflickr.com/400/300/tea,drink?random=3'),
(4, 7, 'Tiramisu Slice', 'Classic Italian dessert with mascarpone and cocoa.', 65000, NULL, 1, 0, 'https://loremflickr.com/400/300/tiramisu,dessert?random=1'),
(4, 7, 'Butter Croissant', 'Flaky, buttery French pastry baked fresh daily.', 35000, NULL, 1, 0, 'https://loremflickr.com/400/300/croissant,bakery?random=2'),
(4, 9, 'Iced Americano', 'Double shot of espresso over ice and water.', 40000, NULL, 1, 0, 'https://loremflickr.com/400/300/americano,coffee?random=4'),

-- [Res 5] Green Life Salad (ids 25-30)
(5, 8, 'Chicken Caesar Salad', 'Grilled chicken, romaine, parmesan, croutons.', 85000, NULL, 1, 1, 'https://loremflickr.com/400/300/caesar,salad?random=1'),
(5, 8, 'Quinoa Avocado Bowl', 'Superfood mix with quinoa, avocado, black beans.', 110000, 95000, 1, 1, 'https://loremflickr.com/400/300/quinoa,bowl?random=2'),
(5, 8, 'Detox Green Salad', 'Kale, spinach, green apples, walnuts, lemon dressing.', 90000, NULL, 1, 0, 'https://loremflickr.com/400/300/green,salad?random=3'),
(5, 6, 'Berry Detox Smoothie', 'Mixed berries, banana, almond milk, chia seeds.', 65000, NULL, 1, 0, 'https://loremflickr.com/400/300/smoothie,drink?random=1'),
(5, 6, 'Fresh Orange Juice', '100% natural cold-pressed oranges.', 45000, NULL, 1, 0, 'https://loremflickr.com/400/300/orangejuice,drink?random=2'),
(5, 7, 'Greek Yogurt Granola', 'Thick yogurt topped with honey and toasted granola.', 55000, NULL, 1, 0, 'https://loremflickr.com/400/300/yogurt,food?random=1');

-- ── 5. Vouchers ──
INSERT INTO vouchers (code, discount_amount, discount_type, min_spend, max_uses, used_count, expiry_date, is_active) VALUES 
('RUSH20', 20, 'percent', 0, NULL, 842, '2026-06-30', 1),
('FREEDELIVERY', 15000, 'fixed', 50000, 1000, 355, '2026-05-31', 1),
('WELCOME5', 50000, 'fixed', 150000, 500, 1204, '2026-12-31', 1),
('RUSH30', 30, 'percent', 0, 100, 100, '2026-04-15', 1);

-- ── 6. Saved Addresses ──
INSERT INTO saved_addresses (user_id, label, full_address, is_default) VALUES 
(3, 'Home', '123 Nguyen Hue Blvd, District 1, Ho Chi Minh City', 1),
(3, 'Office', '45 Le Loi St, District 3, Ho Chi Minh City', 0),
(4, 'Home', '78 Tran Hung Dao, District 5, Ho Chi Minh City', 1),
(6, 'Home', '10 Thao Dien, District 2, Ho Chi Minh City', 1);

-- ── 7. Orders ──
INSERT INTO orders (user_id, restaurant_id, delivery_address, delivery_notes, total_amount, shipping_fee, status, payment_method, payment_status) VALUES 
(3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', 'Ring doorbell 2x', 360000, 15000, 'Delivered', 'Cash', 'Paid'),
(3, 2, '123 Nguyen Hue Blvd, District 1, HCMC', NULL, 205000, 15000, 'Delivered', 'Card', 'Paid'),
(3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', 'Leave at the door', 150000, 15000, 'Shipping', 'E-wallet', 'Paid'),
(4, 2, '78 Tran Hung Dao, District 5, HCMC', NULL, 85000, 15000, 'Pending', 'Cash', 'Unpaid'),
(3, 1, '123 Nguyen Hue Blvd, District 1, HCMC', NULL, 255000, 15000, 'Cancelled', 'Cash', 'Unpaid'),
(6, 3, '10 Thao Dien, District 2, HCMC', 'No wasabi please', 299000, 20000, 'Delivered', 'E-wallet', 'Paid'),
(4, 4, '78 Tran Hung Dao, District 5, HCMC', 'Less ice', 125000, 5000, 'Delivered', 'Card', 'Paid'),
(6, 5, '10 Thao Dien, District 2, HCMC', NULL, 180000, 10000, 'Shipping', 'Cash', 'Unpaid'),
(4, 3, '78 Tran Hung Dao, District 5, HCMC', 'Extra soy sauce', 450000, 20000, 'Preparing', 'Card', 'Paid'),
(3, 5, '123 Nguyen Hue Blvd, District 1, HCMC', NULL, 95000, 10000, 'Pending', 'Cash', 'Unpaid');

-- ── 8. Order Items ──
INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price) VALUES 
(1, 1, 1, 120000), (1, 2, 1, 150000), (1, 6, 2, 45000),
(2, 7, 1, 85000), (2, 8, 1, 120000),
(3, 2, 1, 150000),
(4, 7, 1, 85000),
(5, 4, 1, 130000), (5, 1, 1, 120000), (5, 5, 1, 5000),
(6, 13, 1, 150000), (6, 14, 1, 99000), (6, 17, 1, 50000),
(7, 19, 1, 35000), (7, 23, 1, 35000), (7, 20, 1, 55000),
(8, 25, 1, 85000), (8, 26, 1, 95000),
(9, 16, 1, 250000), (9, 15, 1, 180000), (9, 18, 1, 20000),
(10, 26, 1, 95000);

-- ── 9. Order Status Logs ──
INSERT INTO order_status_logs (order_id, status, note) VALUES 
(1, 'Pending', 'Order placed by customer'), (1, 'Confirmed', 'Restaurant accepted'), (1, 'Preparing', 'Chef is cooking'), (1, 'Shipping', 'Driver picked up'), (1, 'Delivered', 'Delivered successfully'),
(2, 'Pending', NULL), (2, 'Confirmed', NULL), (2, 'Preparing', NULL), (2, 'Shipping', NULL), (2, 'Delivered', NULL),
(3, 'Pending', NULL), (3, 'Confirmed', NULL), (3, 'Preparing', NULL), (3, 'Shipping', 'Driver Minh picked up'),
(4, 'Pending', 'Order placed'),
(5, 'Pending', NULL), (5, 'Cancelled', 'Customer requested cancellation'),
(6, 'Pending', NULL), (6, 'Confirmed', NULL), (6, 'Preparing', NULL), (6, 'Shipping', NULL), (6, 'Delivered', 'Delivered nicely'),
(7, 'Pending', NULL), (7, 'Confirmed', NULL), (7, 'Preparing', NULL), (7, 'Shipping', NULL), (7, 'Delivered', NULL),
(8, 'Pending', NULL), (8, 'Confirmed', NULL), (8, 'Preparing', NULL), (8, 'Shipping', 'Driver Toan picked up'),
(9, 'Pending', NULL), (9, 'Confirmed', NULL), (9, 'Preparing', 'Making rolls right now'),
(10, 'Pending', 'Freshly placed.');

-- ── 10. Reviews ──
INSERT INTO reviews (user_id, restaurant_id, order_id, rating, rating_food_quality, rating_delivery_speed, rating_packaging, comment, quick_tags, photo_urls) VALUES 
(3, 1, 1, 5, 5, 4, 5, 'Amazing pizza! The Margherita was perfectly crispy and the BBQ chicken pizza was full of flavor. Will definitely order again!', '["Hot & Fresh","Well Packaged","Authentic Taste"]', '["https://loremflickr.com/400/300/lunch,pizza?random=1"]'),
(3, 2, 2, 4, 4, 3, 4, 'Great burgers, the bacon avocado was delicious. Delivery took a bit long but food was still warm.', '["Good Value","Hot & Fresh"]', NULL),
(6, 3, 6, 5, 5, 5, 5, 'The sushi was impeccably fresh! Best delivery sashimi I have ever had.', '["Fast Delivery","Authentic Taste"]', '["https://loremflickr.com/400/300/sashimi,review?random=2"]'),
(4, 4, 7, 5, 5, 4, 4, 'Coffee was still hot and didn''t spill. The croissant was buttery and amazing.', '["Well Packaged"]', NULL);