<?php
require_once '../includes/db-connect.php';

$rest_id = isset($_GET['id']) ? intval($_GET['id']) : 1; 
$res_q = mysqli_query($conn, "SELECT r.* FROM restaurants r WHERE r.id = $rest_id");
$restaurant = mysqli_fetch_assoc($res_q);

if (!$restaurant) {
    header("Location: ../index.php");
    exit;
}

// Prepare custom options for the modal based on restaurant category
$cat_id = intval($restaurant['category_id']);
$custom_options = [
    1 => [ // Pizza
        'sizes' => [['label' => 'Small', 'desc' => '8 inch', 'price' => 0], ['label' => 'Medium', 'desc' => '12 inch', 'price' => 2], ['label' => 'Large', 'desc' => '16 inch', 'price' => 5]],
        'toppings_title' => 'Extra Toppings',
        'toppings' => [['name' => 'Extra Cheese', 'price' => 1.5], ['name' => 'Olives', 'price' => 1.5], ['name' => 'Jalapeños', 'price' => 1.5], ['name' => 'Mushrooms', 'price' => 1.5]]
    ],
    2 => [ // Burgers
        'sizes' => [['label' => 'Single', 'desc' => '1 Patty', 'price' => 0], ['label' => 'Double', 'desc' => '2 Patties', 'price' => 2.5], ['label' => 'Triple', 'desc' => '3 Patties', 'price' => 4]],
        'toppings_title' => 'Add-ons',
        'toppings' => [['name' => 'Bacon', 'price' => 1.0], ['name' => 'Extra Cheese', 'price' => 1.0], ['name' => 'Fried Egg', 'price' => 1.5], ['name' => 'Avocado', 'price' => 1.5]]
    ],
    3 => [ // Sushi
        'sizes' => [['label' => 'Regular', 'desc' => '6 pieces', 'price' => 0], ['label' => 'Large', 'desc' => '10 pieces', 'price' => 4]],
        'toppings_title' => 'Extras',
        'toppings' => [['name' => 'Extra Soy Sauce', 'price' => 0.5], ['name' => 'Spicy Mayo', 'price' => 0.5], ['name' => 'Wasabi', 'price' => 0.5], ['name' => 'Pickled Ginger', 'price' => 0.5]]
    ],
    4 => [ // Noodles
        'sizes' => [['label' => 'Regular', 'desc' => 'Standard', 'price' => 0], ['label' => 'Large', 'desc' => 'Extra portion', 'price' => 2.5]],
        'toppings_title' => 'Add-ons',
        'toppings' => [['name' => 'Extra Noodles', 'price' => 2.0], ['name' => 'Extra Meat', 'price' => 2.5], ['name' => 'Boiled Egg', 'price' => 1.0], ['name' => 'Extra Veggies', 'price' => 1.0]]
    ],
    5 => [ // Chicken
        'sizes' => [['label' => 'Regular', 'desc' => 'Standard', 'price' => 0], ['label' => 'Large meal', 'desc' => 'With fries & drink', 'price' => 3.5]],
        'toppings_title' => 'Sauces & Sides',
        'toppings' => [['name' => 'Extra Hot Sauce', 'price' => 0.5], ['name' => 'Ranch Dip', 'price' => 0.5], ['name' => 'Side Coleslaw', 'price' => 2.0], ['name' => 'Extra Pickles', 'price' => 0.5]]
    ],
    6 => [ // Drinks
        'sizes' => [['label' => 'Regular', 'desc' => '16 oz', 'price' => 0], ['label' => 'Large', 'desc' => '22 oz', 'price' => 1.5]],
        'toppings_title' => 'Toppings',
        'toppings' => [['name' => 'Extra Boba', 'price' => 0.75], ['name' => 'Crystal Jelly', 'price' => 0.75], ['name' => 'Aloe Vera', 'price' => 0.75], ['name' => 'Cheese Foam', 'price' => 1.0]]
    ],
    7 => [ // Desserts
        'sizes' => [['label' => 'Regular', 'desc' => 'Standard', 'price' => 0], ['label' => 'Extra Large', 'desc' => 'To share', 'price' => 3.0]],
        'toppings_title' => 'Toppings',
        'toppings' => [['name' => 'Extra Frosting', 'price' => 1.0], ['name' => 'Chocolate Syrup', 'price' => 0.5], ['name' => 'Sprinkles', 'price' => 0.5], ['name' => 'Caramel Swirl', 'price' => 0.5]]
    ],
    8 => [ // Healthy
        'sizes' => [['label' => 'Small', 'desc' => 'Light meal', 'price' => 0], ['label' => 'Regular', 'desc' => 'Standard', 'price' => 2.0], ['label' => 'Gainz Bowl', 'desc' => 'Extra Protein', 'price' => 4.5]],
        'toppings_title' => 'Add-ons',
        'toppings' => [['name' => 'Extra Quinoa', 'price' => 1.0], ['name' => 'Avocado Slice', 'price' => 1.5], ['name' => 'Roasted Nuts', 'price' => 1.0], ['name' => 'Extra Tahini', 'price' => 0.5]]
    ],
    'default' => [
        'sizes' => [['label' => 'Regular', 'desc' => 'Standard', 'price' => 0], ['label' => 'Large', 'desc' => 'Extra Portion', 'price' => 3]],
        'toppings_title' => 'Sides & Extras',
        'toppings' => [['name' => 'Extra Sauce', 'price' => 1.0], ['name' => 'Side Salad', 'price' => 2.5], ['name' => 'Fries', 'price' => 2.0], ['name' => 'Extra Protein', 'price' => 3.0]]
    ]
];
$catOptions = $custom_options[$cat_id] ?? $custom_options['default'];

// Get rating
$revCount = mysqli_query($conn, "SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE restaurant_id = $rest_id");
$revs = mysqli_fetch_assoc($revCount);
$rating = number_format($revs['avg'] ?: $restaurant['rating'], 1);
$review_count = number_format($revs['cnt'] ?: $restaurant['review_count']);

// Get menu items
$items_q = mysqli_query($conn, "
    SELECT m.*, c.name as category_name 
    FROM menu_items m 
    LEFT JOIN categories c ON m.category_id = c.id 
    WHERE m.restaurant_id = $rest_id AND m.is_available = 1
");

$menu = [];
while ($row = mysqli_fetch_assoc($items_q)) {
    $cat = $row['category_name'] ?: 'Other';
    if (!isset($menu[$cat])) {
        $menu[$cat] = [];
    }
    $menu[$cat][] = $row;
}

// Get reviews for this restaurant
$reviews = [];
$reviews_q = mysqli_query($conn, "
    SELECT rv.*, u.full_name, u.avatar_url as user_avatar
    FROM reviews rv
    JOIN users u ON rv.user_id = u.id
    WHERE rv.restaurant_id = $rest_id AND rv.is_hidden = 0
    ORDER BY rv.created_at DESC
    LIMIT 20
");
if ($reviews_q) {
    while ($row = mysqli_fetch_assoc($reviews_q)) {
        $o_id = $row['order_id'];
        $item_str = [];
        $resItems = mysqli_query($conn, "SELECT oi.quantity, m.name 
                                         FROM order_items oi 
                                         JOIN menu_items m ON oi.menu_item_id = m.id 
                                         WHERE oi.order_id = $o_id");
        if ($resItems) {
            while($i = mysqli_fetch_assoc($resItems)){
                $item_str[] = $i['quantity'] . "x " . $i['name'];
            }
        }
        $row['items_str'] = implode(' · ', $item_str);
        
        $reviews[] = $row;
    }
}
$review_summary_q = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total,
        AVG(rating) as avg_rating,
        SUM(rating = 5) as r5, SUM(rating = 4) as r4, SUM(rating = 3) as r3, SUM(rating = 2) as r2, SUM(rating = 1) as r1
    FROM reviews WHERE restaurant_id = $rest_id AND is_hidden = 0
");
$review_summary = mysqli_fetch_assoc($review_summary_q);
$total_reviews = intval($review_summary['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>The Pizza Lab &mdash; Restaurant Detail | FoodRush</title>
  <meta name="description" content="Order from The Pizza Lab on FoodRush. Browse their full menu, customize your food, and get it delivered fast." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: { DEFAULT: '#FF4D24', light: '#FF6B4A', dark: '#E03D18' },
            secondary: '#1A1A1A',
          },
          fontFamily: { sans: ['Inter','sans-serif'], heading: ['Poppins','sans-serif'] },
        }
      }
    }
  </script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-[#F8F9FA]">

<!-- ==================== NAVBAR ==================== -->
<nav class="navbar">
  <div class="container-app flex items-center justify-between h-[68px] gap-4">
    <a href="../index.php" class="flex items-center gap-2">
      <div class="w-9 h-9 bg-primary rounded-xl flex items-center justify-center">
        <i data-lucide="zap" class="text-white w-5 h-5"></i>
      </div>
      <span class="font-heading font-black text-xl">Food<span style="color:#FF4D24">Rush</span></span>
    </a>
    <div class="hidden md:flex flex-1 max-w-sm relative">
      <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
      <input type="text" placeholder="Search in The Pizza Lab&hellip;" class="input-field pl-9 py-2.5 text-sm rounded-2xl" />
    </div>
    <div class="flex items-center gap-2">
      <button id="cart-toggle-btn" class="btn btn-primary gap-2 relative">
        <i data-lucide="shopping-bag" class="w-4 h-4"></i>
        <span class="hidden sm:inline">Cart</span>
        <span id="cart-badge" class="ml-1 w-5 h-5 bg-white text-primary text-[10px] font-black rounded-full flex items-center justify-center">0</span>
      </button>
    </div>
  </div>
</nav>

<!-- ==================== RESTAURANT BANNER ==================== -->
<div class="relative h-52 md:h-72">
  <img src="<?php echo htmlspecialchars($restaurant['banner_url'] ?: getFallbackBanner($restaurant['category_id'])); ?>"
       alt="<?php echo htmlspecialchars($restaurant['name']); ?> Banner" class="w-full h-full object-cover" />
  <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
  <a href="../index.php" class="absolute top-4 left-4 btn btn-ghost glass w-10 h-10 rounded-full p-0">
    <i data-lucide="arrow-left" class="w-5 h-5 text-white"></i>
  </a>
</div>

<!-- ==================== RESTAURANT INFO ==================== -->
<div class="bg-white border-b border-gray-100 relative z-10">
  <div class="container-app py-5">
    <div class="flex items-start gap-4">
      <img src="<?php echo htmlspecialchars($restaurant['logo_url'] ?: 'https://api.dicebear.com/7.x/shapes/svg?seed='.$restaurant['id'].'&backgroundColor=FF4D24'); ?>"
           alt="Logo" class="w-16 h-16 rounded-2xl shadow-md flex-shrink-0 -mt-8 ring-4 ring-white relative z-20" />
      <div class="flex-1 min-w-0">
        <div class="flex items-center flex-wrap gap-2">
          <h1 class="font-heading font-black text-2xl"><?php echo htmlspecialchars($restaurant['name']); ?></h1>
          <span class="badge <?php echo $restaurant['is_open'] ? 'badge-success' : 'badge-neutral'; ?>"><i data-lucide="circle" class="w-2.5 h-2.5 fill-current"></i> <?php echo $restaurant['is_open'] ? 'Open Now' : 'Closed'; ?></span>
        </div>
        <p class="text-gray-500 text-sm mt-1"><?php echo htmlspecialchars($restaurant['address']); ?></p>
        <div class="flex flex-wrap items-center gap-4 mt-3 text-sm">
          <span class="flex items-center gap-1 font-semibold">
            <i data-lucide="star" class="w-4 h-4 text-amber-400 fill-amber-400"></i>
            <strong><?php echo $rating; ?></strong> <span class="text-gray-400">(<?php echo $review_count; ?> reviews)</span>
          </span>
          <span class="flex items-center gap-1 text-gray-500">
            <i data-lucide="clock" class="w-4 h-4"></i> <?php echo htmlspecialchars($restaurant['delivery_time']); ?> min
          </span>
          <span class="flex items-center gap-1 font-semibold <?php echo $restaurant['delivery_fee'] == 0 ? 'text-green-600' : 'text-gray-500'; ?>">
            <i data-lucide="truck" class="w-4 h-4"></i> <?php echo $restaurant['delivery_fee'] == 0 ? 'Free delivery' : '$'.number_format($restaurant['delivery_fee']/100,2).' fee'; ?>
          </span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ==================== MAIN CONTENT: MENU + CART ==================== -->
<div class="container-app py-6 grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

  <!-- LEFT: Menu Tabs -->
  <div class="lg:col-span-2">
    <?php if(empty($menu)): ?>
      <p class="text-gray-500">No items available right now.</p>
    <?php else: ?>
    
    <div class="tabs-bar mb-6" id="menu-tabs">
      <?php $i = 0; foreach ($menu as $cat_name => $items): ?>
        <button class="tab-btn <?php echo $i===0?'active':''; ?>" onclick="switchTab(this,'tab-<?php echo md5($cat_name); ?>')"><?php echo htmlspecialchars($cat_name); ?></button>
      <?php $i++; endforeach; ?>
    </div>

    <?php $i = 0; foreach ($menu as $cat_name => $items): ?>
    <div id="tab-<?php echo md5($cat_name); ?>" class="tab-content space-y-3 <?php echo $i===0?'':'hidden'; ?>">
      <h2 class="font-heading font-bold text-lg mb-4"><?php echo htmlspecialchars($cat_name); ?></h2>
      
      <?php foreach ($items as $item): 
          $img = $item['image_url'];
          if (empty($img)) {
              $img = getFallbackBanner($restaurant['category_id']) . '?w=120&h=120&fit=crop';
          } elseif (!preg_match('/^https?:\/\//', $img)) {
              $img = '../uploads/' . $img;
          }
          $price = $item['price'] / 100;
          $desc = addslashes((string)$item['description']);
          $name = addslashes((string)$item['name']);
      ?>
      <div class="food-card" onclick="openModal('<?php echo htmlspecialchars($name); ?>','<?php echo htmlspecialchars($desc); ?>','<?php echo htmlspecialchars($img); ?>',<?php echo $price; ?>, <?php echo $item['id']; ?>)">
        <img src="<?php echo htmlspecialchars($img); ?>" alt="" class="w-24 h-24 rounded-xl object-cover flex-shrink-0" />
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between">
            <h3 class="font-bold text-base"><?php echo htmlspecialchars($item['name']); ?></h3>
            <button onclick="event.stopPropagation(); addToCart(<?php echo $item['id']; ?>, <?php echo $rest_id; ?>, '<?php echo htmlspecialchars(addslashes($item['name'])); ?>', <?php echo $price; ?>)" class="w-8 h-8 bg-primary text-white rounded-full flex items-center justify-center flex-shrink-0 hover:bg-primary-dark transition">
              <i data-lucide="plus" class="w-4 h-4"></i>
            </button>
          </div>
          <p class="text-gray-500 text-sm mt-1 line-clamp-2"><?php echo htmlspecialchars($item['description']); ?></p>
          <div class="flex items-center gap-3 mt-2">
            <span class="font-heading font-bold text-primary">$<?php echo number_format($price, 2); ?></span>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php $i++; endforeach; ?>
    
    <?php endif; ?>
  </div>

  <!-- RIGHT: Sticky Cart -->
  <div class="cart-panel p-5">
    <h2 class="font-heading font-bold text-lg mb-4 flex items-center gap-2">
      <i data-lucide="shopping-bag" class="w-5 h-5 text-primary"></i>
      Your Order
    </h2>

    <!-- Empty state: Lucide icon, NO emoji, NO corrupted text -->
    <div id="cart-empty" class="py-10 text-center text-gray-400">
      <div class="w-16 h-16 mx-auto mb-3 rounded-2xl bg-gray-100 flex items-center justify-center">
        <i data-lucide="shopping-basket" class="w-8 h-8 text-gray-300"></i>
      </div>
      <p class="text-sm font-medium">Your cart is empty</p>
      <p class="text-xs mt-1">Add items to get started!</p>
    </div>

    <ul id="cart-list" class="space-y-3 hidden"></ul>

    <div id="cart-summary" class="hidden mt-4 pt-4 border-t border-gray-100">
      <div class="space-y-2 text-sm text-gray-600">
        <div class="flex justify-between"><span>Subtotal</span><span id="subtotal">$0.00</span></div>
        <div class="flex justify-between"><span>Delivery fee</span><span id="delivery-fee" class="text-green-600">Free</span></div>
        <div class="flex justify-between font-bold text-base text-gray-900 pt-2 border-t">
          <span>Total</span><span id="total" class="text-primary">$0.00</span>
        </div>
      </div>
      <a href="cart.php" class="btn btn-primary w-full mt-4 btn-lg">
        <i data-lucide="arrow-right" class="w-4 h-4"></i>
        Proceed to Checkout
      </a>
      <p class="text-xs text-center text-gray-400 mt-2"><?php echo $restaurant['delivery_fee'] == 0 ? 'Free delivery on this order!' : 'Delivery fee: $'.number_format($restaurant['delivery_fee']/100, 2); ?></p>
    </div>
  </div>
</div>

<!-- ==================== CUSTOMER REVIEWS ==================== -->
<section class="py-8 bg-white border-t border-gray-100">
  <div class="container-app">
    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="font-heading font-bold text-xl flex items-center gap-2">
          <i data-lucide="message-square" class="w-5 h-5 text-primary"></i>
          Customer Reviews
        </h2>
        <p class="text-sm text-gray-500 mt-0.5"><?php echo $total_reviews; ?> review<?php echo $total_reviews !== 1 ? 's' : ''; ?></p>
      </div>
      <?php if ($total_reviews > 0): ?>
      <div class="text-center">
        <div class="font-heading font-black text-3xl text-primary"><?php echo $rating; ?></div>
        <div class="flex gap-0.5 justify-center mt-1">
          <?php for($s=1; $s<=5; $s++): ?>
            <i data-lucide="star" class="w-4 h-4 <?php echo $s <= round(floatval($rating)) ? 'text-amber-400 fill-amber-400' : 'text-gray-200'; ?>"></i>
          <?php endfor; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($total_reviews > 0): ?>
    <!-- Rating Breakdown -->
    <div class="card p-5 mb-6">
      <div class="space-y-2">
        <?php for($s=5; $s>=1; $s--):
          $cnt = intval($review_summary['r'.$s] ?? 0);
          $pct = $total_reviews > 0 ? ($cnt / $total_reviews * 100) : 0;
        ?>
        <div class="flex items-center gap-3 text-sm">
          <span class="w-6 text-right font-semibold text-gray-600"><?php echo $s; ?></span>
          <i data-lucide="star" class="w-3.5 h-3.5 text-amber-400 fill-amber-400 flex-shrink-0"></i>
          <div class="flex-1 h-2.5 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all" style="width:<?php echo $pct; ?>%;background:linear-gradient(90deg,#FF4D24,#FF6B4A)"></div>
          </div>
          <span class="w-8 text-right text-gray-400 text-xs"><?php echo $cnt; ?></span>
        </div>
        <?php endfor; ?>
      </div>
    </div>

    <!-- Individual Reviews -->
    <div class="space-y-4" id="reviews-container">
      <?php foreach ($reviews as $rv):
        $rv_avatar = $rv['user_avatar'] ?? '';
        if (!empty($rv_avatar) && strpos($rv_avatar, 'http') !== 0) {
            $rv_avatar = '../' . ltrim($rv_avatar, './');
        } elseif (empty($rv_avatar)) {
            $rv_avatar = 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . $rv['user_id'];
        }
        $tags = !empty($rv['quick_tags']) ? json_decode($rv['quick_tags'], true) : [];
      ?>
      <div class="card p-5">
        <div class="flex items-start gap-3">
          <img src="<?php echo htmlspecialchars($rv_avatar); ?>" alt="" class="w-10 h-10 rounded-full object-cover flex-shrink-0" />
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
              <div>
                <span class="font-bold text-sm"><?php echo htmlspecialchars($rv['full_name']); ?></span>
                <span class="text-xs text-gray-400 ml-2"><?php echo date('M d, Y', strtotime($rv['created_at'])); ?></span>
                <?php if (!empty($rv['items_str'])): ?>
                  <div class="text-xs text-gray-500 font-medium mt-0.5">Ordered: <?php echo htmlspecialchars($rv['items_str']); ?></div>
                <?php endif; ?>
              </div>
              <div class="flex gap-0.5 flex-shrink-0">
                <?php for($s=1; $s<=5; $s++): ?>
                  <i data-lucide="star" class="w-3.5 h-3.5 <?php echo $s <= $rv['rating'] ? 'text-amber-400 fill-amber-400' : 'text-gray-200'; ?>"></i>
                <?php endfor; ?>
              </div>
            </div>
            <?php if (!empty($rv['comment'])): ?>
              <p class="text-sm text-gray-600 mt-2 leading-relaxed"><?php echo htmlspecialchars($rv['comment']); ?></p>
            <?php endif; ?>
            <?php if (!empty($tags) && is_array($tags)): ?>
            <div class="flex flex-wrap gap-1.5 mt-3">
              <?php foreach ($tags as $tag): ?>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary"><?php echo htmlspecialchars($tag); ?></span>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ($rv['rating_food_quality'] || $rv['rating_delivery_speed'] || $rv['rating_packaging']): ?>
            <div class="flex gap-4 mt-3 text-xs text-gray-500">
              <?php if ($rv['rating_food_quality']): ?>
                <span class="flex items-center gap-1"><i data-lucide="utensils" class="w-3 h-3"></i> Food: <?php echo $rv['rating_food_quality']; ?>/5</span>
              <?php endif; ?>
              <?php if ($rv['rating_delivery_speed']): ?>
                <span class="flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> Speed: <?php echo $rv['rating_delivery_speed']; ?>/5</span>
              <?php endif; ?>
              <?php if ($rv['rating_packaging']): ?>
                <span class="flex items-center gap-1"><i data-lucide="package" class="w-3 h-3"></i> Packaging: <?php echo $rv['rating_packaging']; ?>/5</span>
              <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php
              $review_photos = !empty($rv['photo_urls']) ? json_decode($rv['photo_urls'], true) : [];
              if (!empty($review_photos) && is_array($review_photos)):
            ?>
            <div class="flex flex-wrap gap-2 mt-3">
              <?php foreach ($review_photos as $photo_url):
                $photo_src = (strpos($photo_url, 'http') === 0) ? $photo_url : '../' . ltrim($photo_url, './');
              ?>
              <img src="<?php echo htmlspecialchars($photo_src); ?>" alt="Review photo"
                   class="w-20 h-20 rounded-xl object-cover cursor-pointer border-2 border-gray-100 hover:border-primary hover:shadow-md transition-all"
                   onclick="openPhotoLightbox('<?php echo htmlspecialchars($photo_src); ?>')" />
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($rv['merchant_reply'])): ?>
            <div class="mt-4 bg-[#F8F9FA] rounded-xl p-4 border border-gray-100 relative">
              <!-- Decorative little triangle pointing up -->
              <div class="absolute -top-2 left-6 w-4 h-4 bg-[#F8F9FA] border-t border-l border-gray-100 transform rotate-45"></div>
              <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wide mb-1.5 flex items-center gap-1.5 mt-[-2px]">
                <i data-lucide="building-2" class="w-3.5 h-3.5 text-primary"></i> 
                Response from Owner
              </h4>
              <p class="text-sm text-gray-600 leading-relaxed"><?php echo nl2br(htmlspecialchars($rv['merchant_reply'])); ?></p>
            </div>
            <?php endif; ?>

          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="card p-10 text-center">
      <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-gray-100 flex items-center justify-center">
        <i data-lucide="message-circle" class="w-8 h-8 text-gray-300"></i>
      </div>
      <p class="font-semibold text-gray-600">No reviews yet</p>
      <p class="text-sm text-gray-400 mt-1">Be the first to review this restaurant!</p>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ==================== FOOD CUSTOMIZER MODAL ==================== -->
<div id="food-modal" class="modal-overlay">
  <div class="modal-box" style="display:flex;flex-direction:column;max-height:90vh">

    <!-- Hero image + close -->
    <div class="relative flex-shrink-0">
      <img id="modal-img" src="" alt="" class="w-full h-52 object-cover" />
      <button onclick="closeModal()" class="absolute top-3 right-3 w-10 h-10 bg-black/50 rounded-full flex items-center justify-center text-white hover:bg-black/70 transition">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>

    <!-- Scrollable content area -->
    <div class="flex-1 overflow-y-auto p-5">

      <h2 id="modal-name" class="font-heading font-black text-xl mb-1"></h2>
      <p id="modal-desc" class="text-gray-500 text-sm mb-2"></p>
          <span id="modal-price" class="font-bold text-primary text-lg"></span>

      <!-- ── SECTION 1: Choose Size ── -->
      <div class="mt-5">
        <h3 class="font-bold text-sm mb-3 flex items-center gap-2">
          <span class="w-5 h-5 bg-primary text-white rounded-full flex items-center justify-center text-xs font-bold">1</span>
          Choose Size
          <span class="text-primary text-xs font-semibold ml-1">Required</span>
        </h3>

        <!--
          FIX: Size cards now use styled S/M/L letter circles.
          No emoji, no corrupted bytes. Clean HTML entities only.
        -->
        <div class="grid grid-cols-3 gap-3">
          <?php foreach ($catOptions['sizes'] as $i => $s): ?>
          <label>
            <input type="radio" name="size" value="<?php echo htmlspecialchars($s['label']); ?>" data-price="<?php echo $s['price']; ?>" class="peer sr-only" <?php echo $i===0?'checked':''; ?> />
            <div class="size-card p-3 <?php echo $i===0?'border-primary bg-primary/5':'border-gray-200'; ?> border-2 rounded-2xl cursor-pointer text-center
                        peer-checked:border-primary peer-checked:bg-primary/5 transition-all hover:border-gray-300 hover:shadow-sm">
              <div class="w-10 h-10 mx-auto mb-2 rounded-full <?php echo $i===0?'bg-primary/10':'bg-gray-100'; ?> flex items-center justify-center">
                <span class="font-black text-base <?php echo $i===0?'text-primary':'text-gray-500'; ?>"><?php echo substr($s['label'], 0, 1); ?></span>
              </div>
              <div class="font-semibold text-sm"><?php echo htmlspecialchars($s['label']); ?></div>
              <div class="text-xs text-gray-400"><?php echo htmlspecialchars($s['desc']); ?></div>
              <div class="text-xs font-semibold text-primary mt-1">+<?php echo '$' . number_format($s['price'], 2); ?></div>
            </div>
          </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ── SECTION 2: Extra Toppings ── -->
      <div class="mt-5">
        <h3 class="font-bold text-sm mb-3 flex items-center gap-2">
          <span class="w-5 h-5 bg-gray-200 text-gray-600 rounded-full flex items-center justify-center text-xs font-bold">2</span>
          <?php echo htmlspecialchars($catOptions['toppings_title']); ?>
          <span class="text-gray-400 text-xs ml-1">Optional</span>
        </h3>

        <div class="flex flex-col gap-2">
          <?php foreach ($catOptions['toppings'] as $t): ?>
          <label class="flex items-center gap-3 p-3 border border-gray-200 rounded-xl cursor-pointer
                        hover:border-primary hover:bg-primary/5 transition-all
                        has-[:checked]:border-primary has-[:checked]:bg-primary/5">
            <input type="checkbox" class="topping-check accent-[#FF4D24] w-4 h-4 flex-shrink-0" data-price="<?php echo $t['price']; ?>" />
            <span class="text-sm font-medium flex-1"><?php echo htmlspecialchars($t['name']); ?></span>
            <span class="text-xs text-gray-400 flex-shrink-0">+<?php echo '$' . number_format($t['price'], 2); ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- ── SECTION 3: Special Instructions ── -->
      <div class="mt-5">
        <h3 class="font-bold text-sm mb-2 flex items-center gap-2">
          <i data-lucide="message-square" class="w-4 h-4 text-gray-400"></i>
          Special Instructions
        </h3>
        <!-- FIX: resize:none prevents textarea from breaking modal layout -->
        <textarea class="input-field text-sm" rows="2"
                  style="resize:none"
                  placeholder="e.g. Extra crispy, no onions&hellip;"></textarea>
      </div>

    </div><!-- end scrollable area -->

    <!-- ── Sticky bottom: Qty + Add to Cart ── -->
    <!--
      FIX: Sticky position with z-index so it always stays above scrollable content.
      &minus; = proper minus sign (not corrupted âˆ' bytes)
      &mdash; = proper em dash in button text (not corrupted â€")
    -->
    <div class="flex-shrink-0 bg-white border-t border-gray-100 p-4" style="z-index:10">
      <div class="flex items-center gap-3">
        <div class="qty-control flex-shrink-0">
          <button class="qty-btn" onclick="changeQty(-1)">&minus;</button>
          <span id="modal-qty" class="qty-val">1</span>
          <button class="qty-btn" onclick="changeQty(1)">+</button>
        </div>
        <button id="add-to-cart-btn" onclick="addFromModal()" class="btn btn-primary flex-1 btn-lg">
          <i data-lucide="shopping-bag" class="w-4 h-4"></i>
          Add to Cart &mdash; <span id="modal-total-price">$0.00</span>
        </button>
      </div>
    </div>

  </div>
</div>

<script>
  lucide.createIcons();

  let cart = [];
  let modalQty = 1;
  let modalBasePrice = 0;
  let modalName = '';
  let modalItemId = 0;

  // Load initial cart
  fetch('../api/cart-action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=get'
  }).then(r => r.json()).then(res => {
    if (res.success && res.cart) {
      cart = res.cart;
      renderCart();
    }
  });

  function addToCart(item_id, rest_id, name, price, qty = 1) {
    let fd = new FormData();
    fd.append('action', 'add');
    fd.append('item_id', item_id);
    fd.append('restaurant_id', rest_id);
    fd.append('name', name);
    fd.append('price', price);
    fd.append('qty', qty);

    fetch('../api/cart-action.php', { method: 'POST', body: fd })
      .then(r => r.json()).then(res => {
        if (res.success) {
          cart = res.cart;
          renderCart();
        } else {
          alert(res.message);
        }
      });
  }

  function renderCart() {
    const list    = document.getElementById('cart-list');
    const empty   = document.getElementById('cart-empty');
    const summary = document.getElementById('cart-summary');
    const badge   = document.getElementById('cart-badge');

    if (!cart || cart.length === 0) {
      list.classList.add('hidden');
      empty.classList.remove('hidden');
      summary.classList.add('hidden');
      badge.textContent = '0';
      return;
    }
    list.classList.remove('hidden');
    empty.classList.add('hidden');
    summary.classList.remove('hidden');

    list.innerHTML = cart.map((item, idx) => `
      <li class="flex items-center gap-3 text-sm">
        <span class="flex-1 font-medium truncate">${item.name}</span>
        <div class="qty-control">
          <button class="qty-btn text-sm" onclick="changeCartQty(${idx}, -1)">&minus;</button>
          <span class="qty-val text-sm">${item.qty}</span>
          <button class="qty-btn text-sm" onclick="changeCartQty(${idx}, 1)">+</button>
        </div>
        <span class="font-bold text-primary w-16 text-right">$${(item.price * item.qty).toFixed(2)}</span>
      </li>
    `).join('');

    const total = cart.reduce((s, i) => s + Number(i.price) * Number(i.qty), 0);
    const deliveryFee = <?php echo intval($restaurant['delivery_fee']); ?> / 100;
    const deliveryFeeEl = document.getElementById('delivery-fee');
    if (deliveryFee === 0) {
        deliveryFeeEl.textContent = 'Free';
        deliveryFeeEl.className = 'text-green-600';
    } else {
        deliveryFeeEl.textContent = '$' + deliveryFee.toFixed(2);
        deliveryFeeEl.className = '';
    }
    document.getElementById('subtotal').textContent = `$${total.toFixed(2)}`;
    document.getElementById('total').textContent    = `$${(total + deliveryFee).toFixed(2)}`;
    badge.textContent = cart.reduce((s, i) => s + Number(i.qty), 0);
  }

  function changeCartQty(idx, delta) {
    let fd = new FormData();
    fd.append('action', 'update');
    fd.append('index', idx);
    fd.append('delta', delta);

    fetch('../api/cart-action.php', { method: 'POST', body: fd })
      .then(r => r.json()).then(res => {
        if (res.success) {
          cart = res.cart;
          renderCart();
        }
      });
  }

  // To support original static modal UI signature loosely...
  function openModal(name, desc, img, price, id = 0) {
    modalName      = name;
    modalBasePrice = price;
    modalQty       = 1;
    modalItemId    = id || 1; // Fallback if no ID is provided logic
    document.getElementById('modal-name').textContent  = name;
    document.getElementById('modal-desc').textContent  = desc;
    document.getElementById('modal-img').src           = img;
    document.getElementById('modal-price').textContent = '$' + price.toFixed(2);
    document.getElementById('modal-qty').textContent   = 1;
    document.getElementById('modal-total-price').textContent = '$' + price.toFixed(2);
    document.getElementById('food-modal').classList.add('open');
    lucide.createIcons();
  }

  function closeModal() {
    document.getElementById('food-modal').classList.remove('open');
  }

  function changeQty(delta) {
    modalQty = Math.max(1, modalQty + delta);
    document.getElementById('modal-qty').textContent = modalQty;
    recalcModal();
  }

  // ── Tính lại tổng tiền modal (base + size + toppings) x qty ──
  function recalcModal() {
    let price = modalBasePrice;

    // Cộng giá Size
    const sizeRadio = document.querySelector('input[name="size"]:checked');
    if (sizeRadio) {
      price += parseFloat(sizeRadio.getAttribute('data-price') || 0);
    }

    // Cộng giá Toppings
    document.querySelectorAll('.topping-check:checked').forEach(cb => {
      price += parseFloat(cb.getAttribute('data-price') || 0);
    });

    const total = price * modalQty;
    document.getElementById('modal-total-price').textContent = '$' + total.toFixed(2);
  }

  // ── Bắt sự kiện change ──
  // Size radio buttons
  document.querySelectorAll('input[name="size"]').forEach(radio => {
    radio.addEventListener('change', () => {
      // Cập nhật UI: reset tất cả size card
      document.querySelectorAll('.size-card').forEach(card => {
        card.classList.remove('border-primary', 'bg-primary/5');
        card.classList.add('border-gray-200');
      });
      // Highlight size được chọn
      const checkedCard = document.querySelector('input[name="size"]:checked')?.closest('label')?.querySelector('.size-card');
      if (checkedCard) {
        checkedCard.classList.remove('border-gray-200');
        checkedCard.classList.add('border-primary', 'bg-primary/5');
      }
      recalcModal();
    });
  });

  // Topping checkboxes
  document.querySelectorAll('.topping-check').forEach(cb => {
    cb.addEventListener('change', recalcModal);
  });

  function addFromModal() {
    // Calculate the full price including size and toppings
    let fullPrice = modalBasePrice;
    const sizeRadio = document.querySelector('input[name="size"]:checked');
    if (sizeRadio) {
      fullPrice += parseFloat(sizeRadio.getAttribute('data-price') || 0);
    }
    document.querySelectorAll('.topping-check:checked').forEach(cb => {
      fullPrice += parseFloat(cb.getAttribute('data-price') || 0);
    });
    addToCart(modalItemId, <?php echo $rest_id; ?>, modalName, fullPrice, modalQty);
    closeModal();
  }

  function switchTab(btn, tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.add('hidden'));
    btn.classList.add('active');
    document.getElementById(tab).classList.remove('hidden');
  }

  document.getElementById('food-modal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });

  document.getElementById('cart-toggle-btn').addEventListener('click', () => {
    document.querySelector('.cart-panel').scrollIntoView({ behavior: 'smooth' });
  });

  // Photo lightbox
  function openPhotoLightbox(src) {
    const lb = document.getElementById('photo-lightbox');
    document.getElementById('lightbox-img').src = src;
    lb.classList.add('open');
  }
  function closePhotoLightbox() {
    document.getElementById('photo-lightbox').classList.remove('open');
  }
</script>

<!-- Photo Lightbox Modal -->
<div id="photo-lightbox" class="modal-overlay" onclick="closePhotoLightbox()" style="z-index:9999">
  <div class="flex items-center justify-center w-full h-full p-4" onclick="event.stopPropagation()">
    <button onclick="closePhotoLightbox()" class="absolute top-4 right-4 w-10 h-10 bg-black/50 rounded-full flex items-center justify-center text-white hover:bg-black/70 transition z-50">
      <i data-lucide="x" class="w-5 h-5"></i>
    </button>
    <img id="lightbox-img" src="" alt="Review photo" class="max-w-full max-h-[85vh] rounded-2xl shadow-2xl object-contain" onclick="event.stopPropagation()" />
  </div>
</div>

<!-- ==================== MOBILE BOTTOM NAV ==================== -->
<nav class="bottom-nav">
  <a href="../index.php" class="bottom-nav-item" id="bnav-home">
    <i data-lucide="home" class="nav-icon"></i>
    <span>Home</span>
  </a>
  <a href="history-reviews.php" class="bottom-nav-item" id="bnav-orders">
    <i data-lucide="package" class="nav-icon"></i>
    <span>Orders</span>
  </a>
  <a href="cart.php" class="bottom-nav-item active" id="bnav-cart" style="color:var(--primary)">
    <i data-lucide="shopping-bag" class="nav-icon" style="color:var(--primary)"></i>
    <span style="color:var(--primary)">Cart</span>
  </a>
  <a href="profile.php" class="bottom-nav-item" id="bnav-profile">
    <i data-lucide="user" class="nav-icon"></i>
    <span>Profile</span>
  </a>
  <a href="../auth.php" class="bottom-nav-item" id="bnav-signin">
    <i data-lucide="log-in" class="nav-icon"></i>
    <span>Sign In</span>
  </a>
</nav>
</body>
</html>
