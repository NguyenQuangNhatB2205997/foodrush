<?php
require_once 'includes/db-connect.php';

// Prepare data for the page
// Categories
$categories = [];
$resCat = mysqli_query($conn, "SELECT * FROM categories ORDER BY id ASC");
if ($resCat) {
    while ($row = mysqli_fetch_assoc($resCat)) {
        $categories[] = $row;
    }
}

// Search and Filter
$search = $_GET['search'] ?? '';
$cat_id = $_GET['category'] ?? '';

$where = ["1=1"];
if ($search !== '') {
    $searchTerm = mysqli_real_escape_string($conn, $search);
    $where[] = "(r.name LIKE '%$searchTerm%' OR c.name LIKE '%$searchTerm%' OR EXISTS (SELECT 1 FROM menu_items m WHERE m.restaurant_id = r.id AND (m.name LIKE '%$searchTerm%' OR m.description LIKE '%$searchTerm%')))";
}
if ($cat_id !== '' && $cat_id !== 'all') {
    $catIdClean = mysqli_real_escape_string($conn, $cat_id);
    $where[] = "r.category_id = '$catIdClean'";
}

$whereClause = implode(' AND ', $where);

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Total count
$count_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM restaurants r LEFT JOIN categories c ON r.category_id = c.id WHERE $whereClause");
$total_rows = mysqli_fetch_assoc($count_q)['total'];
$total_pages = ceil($total_rows / $limit);

// Restaurants
$restaurants = [];
$resRest = mysqli_query($conn, "SELECT r.*, c.name as category_name, c.icon as category_icon 
    FROM restaurants r 
    LEFT JOIN categories c ON r.category_id = c.id 
    WHERE $whereClause 
    ORDER BY r.rating DESC 
    LIMIT $limit OFFSET $offset");
if ($resRest) {
    while ($row = mysqli_fetch_assoc($resRest)) {
        $restaurants[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>FoodRush &mdash; Order Delicious Food, Delivered Fast</title>
  <meta name="description" content="FoodRush delivers your favorite meals from top-rated restaurants right to your door. Browse menus, track orders live, and enjoy exclusive deals." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary:   { DEFAULT: '#FF4D24', light: '#FF6B4A', dark: '#E03D18', alpha: 'rgba(255,77,36,0.12)' },
            secondary: '#1A1A1A',
            surface:   { DEFAULT: '#FFFFFF', 2: '#F1F3F5' },
            border:    '#E5E7EB',
          },
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
            heading: ['Poppins', 'sans-serif'],
          },
          boxShadow: { 'primary': '0 8px 24px rgba(255,77,36,.30)' },
          borderRadius: { '2xl': '20px', '3xl': '28px' },
        }
      }
    }
  </script>
  <link rel="stylesheet" href="assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-[#F8F9FA]">

<!-- ============================== NAVBAR ============================== -->
<nav class="navbar" id="navbar">
  <div class="container-app flex items-center justify-between h-[68px] gap-4">
    <a href="index.php" class="flex items-center gap-2 flex-shrink-0">
      <div class="w-9 h-9 bg-primary rounded-xl flex items-center justify-center">
        <i data-lucide="zap" class="text-white w-5 h-5"></i>
      </div>
      <span class="font-heading font-800 text-xl" style="font-weight:800">
        Food<span style="color:#FF4D24">Rush</span>
      </span>
    </a>
    <div class="hidden md:flex flex-1 max-w-md relative">
      <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
      <input id="nav-search" type="text" placeholder="Search restaurants, dishes&hellip;"
        value="<?php echo htmlspecialchars($search); ?>"
        class="input-field pl-9 pr-4 py-2.5 text-sm rounded-2xl w-full flex-1" />
    </div>
    <div class="flex items-center gap-2">
      <a href="customer/history-reviews.php" class="btn btn-ghost btn-icon hidden md:flex" title="Orders">
        <i data-lucide="package" class="w-5 h-5"></i>
      </a>
      <a href="merchant/merchant-dashboard.php" class="btn btn-ghost btn-sm hidden md:flex gap-1.5" title="Merchant">
        <i data-lucide="store" class="w-4 h-4"></i>
        <span class="hidden lg:inline">Merchant</span>
      </a>
      <button id="cart-btn" class="btn btn-ghost btn-icon relative" title="Cart">
        <i data-lucide="shopping-bag" class="w-5 h-5"></i>
        <span id="cart-count" class="absolute -top-1 -right-1 w-5 h-5 bg-primary text-white text-[10px] font-bold rounded-full flex items-center justify-center">3</span>
      </button>
      <?php if (!isset($_SESSION['user_id'])): ?>
      <a href="auth.php" class="btn btn-primary btn-sm hidden md:flex" id="signin-btn">
        <i data-lucide="log-in" class="w-4 h-4"></i> Sign In
      </a>
      <a href="auth.php" class="btn btn-ghost btn-icon md:hidden" title="Sign In">
        <i data-lucide="log-in" class="w-5 h-5"></i>
      </a>
      <?php else: ?>
      <?php
        // Always load avatar from DB for the logged-in user, so it stays current
        $av_q = mysqli_query($conn, "SELECT avatar_url FROM users WHERE id = " . intval($_SESSION['user_id']));
        $av_row = mysqli_fetch_assoc($av_q);
        $raw_av = $av_row['avatar_url'] ?? '';
        if (!empty($raw_av) && strpos($raw_av, 'http') !== 0) {
            $avatar_src = htmlspecialchars(ltrim($raw_av, './'));
        } elseif (!empty($raw_av)) {
            $avatar_src = htmlspecialchars($raw_av);
        } else {
            $avatar_src = 'https://api.dicebear.com/7.x/avataaars/svg?seed='.$_SESSION['user_id'];
        }
        // Keep session in sync
        $_SESSION['user_avatar'] = $raw_av;
      ?>
      <a href="customer/profile.php" class="ml-1 w-9 h-9 rounded-full overflow-hidden flex-shrink-0 ring-2 ring-primary/30 hidden md:block" title="Profile">
        <img src="<?php echo $avatar_src; ?>" alt="Profile" class="w-full h-full object-cover" />
      </a>
      <a href="logout.php" class="btn btn-ghost btn-sm hidden md:flex" title="Log Out">
        <i data-lucide="log-out" class="w-4 h-4"></i>
      </a>
      <?php endif; ?>
    </div>
  </div>
  <div class="md:hidden px-4 pb-3">
    <div class="relative">
      <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
      <input id="mobile-search" type="text" placeholder="Search restaurants, dishes&hellip;"
        value="<?php echo htmlspecialchars($search); ?>"
        class="input-field pl-9 py-2.5 text-sm rounded-2xl w-full" />
    </div>
  </div>
</nav>

<!-- ============================== HERO ============================== -->
<section class="hero-section min-h-[520px] md:min-h-[620px] flex items-center relative py-16 md:py-0">
  <div class="absolute top-10 right-1/4 w-64 h-64 rounded-full opacity-10" style="background:radial-gradient(circle,#FF4D24,transparent)"></div>
  <div class="absolute bottom-0 left-1/3 w-96 h-40 rounded-full opacity-5" style="background:radial-gradient(circle,#FF8C6B,transparent)"></div>
  <div class="container-app relative z-10 grid md:grid-cols-2 gap-12 items-center">
    <div class="text-white animate-fade-in-up">
      <div class="badge badge-primary mb-5 text-sm px-4 py-2">
        <i data-lucide="zap" class="w-3.5 h-3.5 mr-1"></i>
        30-Minute Delivery Guarantee
      </div>
      <h1 class="font-heading font-black text-4xl md:text-5xl lg:text-6xl leading-tight mb-6">
        Delicious Food,<br/>
        <span class="text-gradient">Delivered Fast</span>
      </h1>
      <p class="text-gray-300 text-lg mb-8 max-w-md">
        Order from 500+ top-rated restaurants and get fresh meals delivered to your door in under 30 minutes.
      </p>
      <div class="bg-white rounded-3xl p-2 flex gap-2 shadow-lg max-w-lg">
        <div class="flex-1 flex items-center gap-2 pl-3">
          <i data-lucide="search" class="text-primary w-5 h-5 flex-shrink-0"></i>
          <input id="hero-search" type="text" placeholder="Search for food or restaurants&hellip;"
            value="<?php echo htmlspecialchars($search); ?>"
            class="flex-1 text-secondary text-sm outline-none font-medium w-full" />
        </div>
        <button onclick="document.getElementById('restaurants').scrollIntoView({behavior:'smooth'})" class="btn btn-primary btn-lg">
          <i data-lucide="search" class="w-4 h-4"></i> Find Food
        </button>
      </div>
      <div class="flex gap-8 mt-10">
        <div><div class="font-heading font-black text-2xl text-white">500+</div><div class="text-gray-400 text-sm">Restaurants</div></div>
        <div><div class="font-heading font-black text-2xl text-white">50K+</div><div class="text-gray-400 text-sm">Happy Customers</div></div>
        <div><div class="font-heading font-black text-2xl text-white">4.9&#x2605;</div><div class="text-gray-400 text-sm">Average Rating</div></div>
      </div>
    </div>
    <div class="hidden md:grid grid-cols-2 gap-4 animate-fade-in-up animate-delay-2">
      <div class="space-y-4 mt-8">
        <div class="restaurant-card overflow-hidden rounded-2xl shadow-lg">
          <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=300&h=200&fit=crop" alt="Pizza" class="w-full h-36 object-cover" />
          <div class="p-3"><div class="font-semibold text-sm">Margherita Pizza</div><div class="text-xs text-gray-500">Italian &bull; 25 min</div></div>
        </div>
        <div class="restaurant-card overflow-hidden rounded-2xl shadow-lg">
          <img src="https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=300&h=200&fit=crop" alt="Salad" class="w-full h-36 object-cover" />
          <div class="p-3"><div class="font-semibold text-sm">Garden Fresh Bowl</div><div class="text-xs text-gray-500">Healthy &bull; 20 min</div></div>
        </div>
      </div>
      <div class="space-y-4">
        <div class="restaurant-card overflow-hidden rounded-2xl shadow-lg">
          <img src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=300&h=200&fit=crop" alt="Burger" class="w-full h-36 object-cover" />
          <div class="p-3"><div class="font-semibold text-sm">Classic Smash Burger</div><div class="text-xs text-gray-500">American &bull; 22 min</div></div>
        </div>
        <div class="bg-primary rounded-2xl p-4 text-white shadow-lg">
          <div class="text-3xl mb-2"><i data-lucide="gift" class="w-8 h-8"></i></div>
          <div class="font-bold text-sm">First Order 20% OFF</div>
          <div class="text-xs text-white/70 mt-1">Use code: RUSH20</div>
          <div class="mt-3 bg-white/20 rounded-lg px-3 py-1.5 text-xs font-bold inline-block">RUSH20</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================== CATEGORIES ============================== -->
<section class="py-10 bg-white border-b border-gray-100">
  <div class="container-app">
    <div class="flex items-center justify-between mb-6">
      <h2 class="font-heading font-bold text-xl">Browse Categories</h2>
      <button onclick="resetFilters()" class="text-primary text-sm font-semibold flex items-center gap-1 hover:underline">View all <i data-lucide="chevron-right" class="w-4 h-4"></i></button>
    </div>
    <div id="categories-slider" class="flex gap-3 overflow-x-auto pb-2 scroll-smooth" style="-ms-overflow-style:none;scrollbar-width:none">

      <div class="category-chip <?php echo (empty($cat_id) || $cat_id == 'all') ? 'active' : ''; ?> flex-shrink-0" onclick="filterCategory(this,'all')">
        <span class="text-2xl leading-none">&#x1F37D;&#xFE0F;</span>
        <span class="label">All</span>
      </div>
      <?php foreach ($categories as $cat): ?>
      <div class="category-chip <?php echo ($cat_id == $cat['id']) ? 'active' : ''; ?> flex-shrink-0" onclick="filterCategory(this,'<?php echo $cat['id']; ?>')">
        <span class="text-2xl leading-none"><?php echo htmlspecialchars($cat['icon']); ?></span>
        <span class="label"><?php echo htmlspecialchars($cat['name']); ?></span>
      </div>
      <?php endforeach; ?>

    </div>
  </div>
</section>

<!-- ============================== FILTER BAR ============================== -->
<section class="py-5 bg-white">
  <div class="container-app flex items-center gap-3 overflow-x-auto pb-1" id="filter-bar" style="-ms-overflow-style:none;scrollbar-width:none">
    <span class="text-sm font-semibold text-gray-500 flex-shrink-0">Filter:</span>
    <button onclick="applyFilter(this,'top_rated')" data-filter="top_rated" class="filter-btn flex-shrink-0 flex items-center gap-1.5 px-4 py-2 text-sm bg-white border border-gray-200 rounded-full font-semibold hover:border-primary hover:text-primary transition-colors">
      <i data-lucide="star" class="w-3.5 h-3.5"></i> Top Rated
    </button>
    <button onclick="applyFilter(this,'under_30')" data-filter="under_30" class="filter-btn flex-shrink-0 flex items-center gap-1.5 px-4 py-2 text-sm bg-white border border-gray-200 rounded-full font-semibold hover:border-primary hover:text-primary transition-colors">
      <i data-lucide="clock" class="w-3.5 h-3.5"></i> Under 30 min
    </button>
    <button onclick="applyFilter(this,'free_delivery')" data-filter="free_delivery" class="filter-btn flex-shrink-0 flex items-center gap-1.5 px-4 py-2 text-sm bg-white border border-gray-200 rounded-full font-semibold hover:border-primary hover:text-primary transition-colors">
      <i data-lucide="tag" class="w-3.5 h-3.5"></i> Free Delivery
    </button>
    <button onclick="applyFilter(this,'deals')" data-filter="deals" class="filter-btn flex-shrink-0 flex items-center gap-1.5 px-4 py-2 text-sm bg-white border border-gray-200 rounded-full font-semibold hover:border-primary hover:text-primary transition-colors">
      <i data-lucide="percent" class="w-3.5 h-3.5"></i> Deals
    </button>
  </div>
</section>

<!-- ============================== PROMO BANNER ============================== -->
<section class="py-6">
  <div class="container-app">
    <div class="relative overflow-hidden rounded-3xl bg-primary-gradient p-6 md:p-8 flex items-center gap-6">
      <div class="text-white flex-1">
        <div class="badge mb-3" style="background:rgba(255,255,255,.2);color:#fff">
          <i data-lucide="zap" class="w-3 h-3 mr-1"></i> Limited Time
        </div>
        <h2 class="font-heading font-black text-2xl md:text-3xl mb-2">Get 30% OFF Your<br/>Next 3 Orders!</h2>
        <p class="text-white/80 text-sm mb-4">Use code <strong>RUSH30</strong> at checkout. Valid until Sunday midnight.</p>
        <a href="customer/checkout.php" class="btn btn-lg font-bold" style="background:#fff;color:#FF4D24">
          Claim Offer <i data-lucide="arrow-right" class="w-4 h-4 ml-1"></i>
        </a>
      </div>
      <!-- Clean SVG voucher graphic — no emoji, no encoding issues -->
      <div class="hidden md:flex items-center justify-center flex-shrink-0 w-40 h-40 relative">
        <div class="w-36 h-36 rounded-3xl flex flex-col items-center justify-center gap-2" style="background:rgba(255,255,255,.18);border:2px dashed rgba(255,255,255,.5)">
          <i data-lucide="ticket-percent" class="w-14 h-14 text-white"></i>
          <div class="text-white font-black text-xl leading-none">30%</div>
          <div class="text-white/80 text-xs font-semibold">OFF</div>
        </div>
      </div>
      <div class="absolute -top-10 -right-10 w-44 h-44 rounded-full bg-white/10"></div>
      <div class="absolute -bottom-8 right-24 w-28 h-28 rounded-full bg-white/10"></div>
    </div>
  </div>
</section>

<!-- ============================== TOP RESTAURANTS ============================== -->
<section id="restaurants" class="py-10">
  <div class="container-app">
    <div class="flex items-center justify-between mb-6">
      <div>
        <p class="section-label mb-1">Curated For You</p>
        <h2 class="section-title">Top Rated <span class="text-gradient">Restaurants</span></h2>
      </div>
      <button onclick="resetFilters()" class="btn btn-outline btn-sm">View All <i data-lucide="arrow-right" class="w-4 h-4"></i></button>
    </div>
    <div id="restaurant-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">

      <?php if (empty($restaurants)): ?>
        <p class="text-gray-500 col-span-full py-10 text-center">No restaurants found. Try a different search.</p>
      <?php else: ?>
      <?php foreach($restaurants as $idx => $r): ?>
      <a href="customer/restaurant.php?id=<?php echo $r['id']; ?>" class="restaurant-card block animate-fade-in-up" style="animation-delay: <?php echo ($idx%4)*0.1; ?>s" data-category="<?php echo $r['category_id']; ?>">
        <div class="relative">
          <div class="banner-wrap"><img class="banner" src="<?php echo htmlspecialchars($r['banner_url'] ?: getFallbackBanner($r['category_id']) . '?w=500&h=220&fit=crop'); ?>" alt="<?php echo htmlspecialchars($r['name']); ?>" /></div>
          <?php if($r['is_open'] == 0): ?>
          <div class="absolute top-3 left-3">
            <span class="badge" style="background:#1A1A1A;color:#fff">Closed</span>
          </div>
          <?php endif; ?>
        </div>
        <div class="p-4">
          <div class="flex items-center gap-2 mb-1">
            <img src="<?php echo htmlspecialchars($r['logo_url'] ?: 'https://api.dicebear.com/7.x/shapes/svg?seed='.$r['id'].'&backgroundColor=FF4D24'); ?>" alt="" class="w-8 h-8 rounded-full" />
            <h3 class="font-heading font-bold text-base"><?php echo htmlspecialchars($r['name']); ?></h3>
            <span class="ml-auto badge <?php echo $r['is_open'] ? 'badge-success' : 'badge-neutral'; ?> text-xs"><?php echo $r['is_open'] ? 'Open' : 'Closed'; ?></span>
          </div>
          <p class="text-sm text-gray-500 mb-3"><?php echo htmlspecialchars($r['category_icon'] ?? '🍽️'); ?> <?php echo htmlspecialchars($r['category_name'] ?? 'General'); ?></p>
          <div class="flex items-center justify-between text-sm">
            <span class="flex items-center gap-1 font-semibold"><i data-lucide="star" class="w-3.5 h-3.5 text-amber-400 fill-amber-400"></i><?php echo number_format($r['rating'],1); ?> (<?php echo number_format($r['review_count']); ?>)</span>
            <span class="text-gray-400">&middot;</span>
            <span class="text-gray-500"><i data-lucide="clock" class="w-3 h-3 inline"></i> <?php echo htmlspecialchars($r['delivery_time']); ?> min</span>
            <span class="text-gray-400">&middot;</span>
            <span class="<?php echo $r['delivery_fee'] == 0 ? 'text-primary' : 'text-gray-500'; ?> font-semibold"><?php echo $r['delivery_fee'] == 0 ? 'Free delivery' : '$'.number_format($r['delivery_fee']/100, 2).' fee'; ?></span>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
      <?php endif; ?>

    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="flex justify-center items-center gap-2 mt-10">
      <?php 
        $query_string = $_GET;
        if($page > 1) {
            $query_string['page'] = $page - 1;
            $prev_url = '?' . http_build_query($query_string);
            echo "<a href='$prev_url' class='btn btn-outline btn-sm'><i data-lucide='chevron-left' class='w-4 h-4'></i> Prev</a>";
        }
        for ($i = 1; $i <= $total_pages; $i++) {
            $query_string['page'] = $i;
            $url = '?' . http_build_query($query_string);
            $activeClass = ($i == $page) ? 'bg-primary text-white border-primary' : 'bg-white text-gray-700 border-gray-200';
            echo "<a href='$url' class='w-9 h-9 flex items-center justify-center rounded-xl border-2 font-semibold text-sm transition-colors hover:border-primary $activeClass'>$i</a>";
        }
        if($page < $total_pages) {
            $query_string['page'] = $page + 1;
            $next_url = '?' . http_build_query($query_string);
            echo "<a href='$next_url' class='btn btn-outline btn-sm'>Next <i data-lucide='chevron-right' class='w-4 h-4'></i></a>";
        }
      ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============================== HOW IT WORKS ============================== -->
<section class="py-16 bg-white">
  <div class="container-app text-center">
    <p class="section-label mb-2">Simple Process</p>
    <h2 class="section-title mb-4">How <span class="text-gradient">FoodRush</span> Works</h2>
    <p class="text-gray-500 max-w-xl mx-auto mb-12">Three easy steps to get your favorite food delivered fresh and hot to your doorstep.</p>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 relative">
      <div class="hidden md:block absolute top-12 left-1/4 right-1/4 h-0.5 bg-gradient-to-r from-primary to-primary-light"></div>
      <div class="text-center animate-fade-in-up">
        <div class="w-24 h-24 mx-auto rounded-3xl bg-primary/10 flex items-center justify-center mb-5 transition-transform hover:scale-110">
          <i data-lucide="search" class="w-10 h-10 text-primary"></i>
        </div>
        <div class="font-heading font-bold text-lg mb-2">Choose Restaurant</div>
        <p class="text-gray-500 text-sm">Browse hundreds of local restaurants and discover your next favorite meal</p>
      </div>
      <div class="text-center animate-fade-in-up animate-delay-2">
        <div class="w-24 h-24 mx-auto rounded-3xl bg-primary/10 flex items-center justify-center mb-5 transition-transform hover:scale-110">
          <i data-lucide="shopping-cart" class="w-10 h-10 text-primary"></i>
        </div>
        <div class="font-heading font-bold text-lg mb-2">Place Your Order</div>
        <p class="text-gray-500 text-sm">Customize your food, apply vouchers, and securely choose your payment method</p>
      </div>
      <div class="text-center animate-fade-in-up animate-delay-4">
        <div class="w-24 h-24 mx-auto rounded-3xl bg-primary/10 flex items-center justify-center mb-5 transition-transform hover:scale-110">
          <i data-lucide="bike" class="w-10 h-10 text-primary"></i>
        </div>
        <div class="font-heading font-bold text-lg mb-2">Fast Delivery</div>
        <p class="text-gray-500 text-sm">Track your order in real-time and enjoy fresh food delivered in under 30 minutes</p>
      </div>
    </div>
  </div>
</section>

<!-- ============================== APP DOWNLOAD ============================== -->
<section class="py-12" style="background:linear-gradient(135deg,#1A1A1A 0%,#2D1810 100%)">
  <div class="container-app grid md:grid-cols-2 gap-10 items-center">
    <div class="text-white">
      <p class="section-label mb-3" style="color:#FF6B4A">Mobile App</p>
      <h2 class="font-heading font-black text-3xl md:text-4xl mb-4">Order Even Faster<br/>On Our App</h2>
      <p class="text-gray-300 mb-8">Get exclusive app-only deals, faster reordering, and real-time push notifications for your delivery status.</p>
      <div class="flex flex-wrap gap-3">
        <button class="flex items-center gap-3 bg-white text-secondary px-5 py-3 rounded-2xl font-semibold text-sm hover:bg-gray-100 transition">
          <i data-lucide="apple" class="w-6 h-6"></i>
          <div class="text-left"><div class="text-xs text-gray-500">Download on the</div><div class="font-bold">App Store</div></div>
        </button>
        <button class="flex items-center gap-3 bg-white text-secondary px-5 py-3 rounded-2xl font-semibold text-sm hover:bg-gray-100 transition">
          <i data-lucide="play-circle" class="w-6 h-6"></i>
          <div class="text-left"><div class="text-xs text-gray-500">Get it on</div><div class="font-bold">Google Play</div></div>
        </button>
      </div>
    </div>
    <div class="flex justify-center md:justify-end gap-4 items-center">
      <div class="w-20 h-20 rounded-3xl bg-white/10 flex items-center justify-center flex-shrink-0">
        <i data-lucide="smartphone" class="w-10 h-10 text-white"></i>
      </div>
      <div class="space-y-3 self-center">
        <div class="glass-dark rounded-2xl p-4 text-white text-sm w-44">
          <div class="flex items-center gap-2 mb-1"><i data-lucide="check-circle" class="w-4 h-4 text-green-400"></i> Order confirmed!</div>
          <div class="text-gray-400 text-xs">Your pizza is being prepared&hellip;</div>
        </div>
        <div class="glass-dark rounded-2xl p-4 text-white text-sm w-44">
          <div class="flex items-center gap-2 mb-1"><i data-lucide="bike" class="w-4 h-4 text-primary"></i> On the way!</div>
          <div class="text-gray-400 text-xs">Arriving in 12 minutes</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================== FOOTER ============================== -->
<footer class="footer py-12">
  <div class="container-app grid grid-cols-2 md:grid-cols-4 gap-8">
    <div class="col-span-2 md:col-span-1">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-9 h-9 bg-primary rounded-xl flex items-center justify-center"><i data-lucide="zap" class="text-white w-5 h-5"></i></div>
        <span class="font-heading font-black text-xl text-white">FoodRush</span>
      </div>
      <p class="text-gray-400 text-sm mb-4">Delivering happiness, one meal at a time.</p>
      <div class="flex gap-3">
        <a href="#" class="w-9 h-9 bg-white/10 rounded-xl flex items-center justify-center hover:bg-primary transition"><i data-lucide="instagram" class="w-4 h-4 text-white"></i></a>
        <a href="#" class="w-9 h-9 bg-white/10 rounded-xl flex items-center justify-center hover:bg-primary transition"><i data-lucide="facebook" class="w-4 h-4 text-white"></i></a>
        <a href="#" class="w-9 h-9 bg-white/10 rounded-xl flex items-center justify-center hover:bg-primary transition"><i data-lucide="twitter" class="w-4 h-4 text-white"></i></a>
      </div>
    </div>
    <div>
      <h4 class="font-heading font-bold text-white mb-4">Company</h4>
      <ul class="space-y-2 text-sm text-gray-400">
        <li><a href="#" class="hover:text-primary transition">About Us</a></li>
        <li><a href="#" class="hover:text-primary transition">Careers</a></li>
        <li><a href="#" class="hover:text-primary transition">Press</a></li>
        <li><a href="#" class="hover:text-primary transition">Blog</a></li>
      </ul>
    </div>
    <div>
      <h4 class="font-heading font-bold text-white mb-4">For Business</h4>
      <ul class="space-y-2 text-sm text-gray-400">
        <li><a href="merchant/merchant-dashboard.php" class="hover:text-primary transition">Become a Partner</a></li>
        <li><a href="admin/admin-panel.php" class="hover:text-primary transition">Admin Panel</a></li>
        <li><a href="#" class="hover:text-primary transition">Advertise</a></li>
      </ul>
    </div>
    <div>
      <h4 class="font-heading font-bold text-white mb-4">Help</h4>
      <ul class="space-y-2 text-sm text-gray-400">
        <li><a href="#" class="hover:text-primary transition">FAQ</a></li>
        <li><a href="#" class="hover:text-primary transition">Contact Us</a></li>
        <li><a href="#" class="hover:text-primary transition">Privacy Policy</a></li>
        <li><a href="#" class="hover:text-primary transition">Terms of Service</a></li>
      </ul>
    </div>
  </div>
  <div class="container-app mt-10 pt-6 border-t border-white/10 flex flex-col md:flex-row items-center justify-between gap-3 text-sm text-gray-500">
    <span>&copy; 2026 FoodRush. All rights reserved.</span>
    <span>Made with <i data-lucide="heart" class="w-4 h-4 inline text-primary fill-primary"></i> for hungry people everywhere</span>
  </div>
</footer>

<!-- ============================== MOBILE BOTTOM NAV ============================== -->
<nav class="bottom-nav">
  <a href="index.php" class="bottom-nav-item active" id="bnav-home">
    <i data-lucide="home" class="nav-icon"></i>
    <span>Home</span>
  </a>
  <a href="customer/history-reviews.php" class="bottom-nav-item" id="bnav-orders">
    <i data-lucide="package" class="nav-icon"></i>
    <span>Orders</span>
  </a>
  <a href="customer/cart.php" class="bottom-nav-item" id="bnav-cart" style="color:var(--primary)">
    <div class="relative">
      <i data-lucide="shopping-bag" class="nav-icon" style="color:var(--primary)"></i>
      <span class="absolute -top-1.5 -right-1.5 w-4 h-4 bg-primary text-white text-[9px] font-black rounded-full flex items-center justify-center">3</span>
    </div>
    <span style="color:var(--primary)">Cart</span>
  </a>
  <a href="customer/profile.php" class="bottom-nav-item" id="bnav-profile">
    <i data-lucide="user" class="nav-icon"></i>
    <span>Profile</span>
  </a>
  <a href="auth.php" class="bottom-nav-item" id="bnav-signin">
    <i data-lucide="log-in" class="nav-icon"></i>
    <span>Sign In</span>
  </a>
</nav>

<script>
  lucide.createIcons();

  // ── Scroll effect cho navbar ──
  window.addEventListener('scroll', () => {
    document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 10);
  });

  // ── Cart button ──
  document.getElementById('cart-btn').addEventListener('click', () => { window.location.href = 'customer/cart.php'; });

  // ══════════════════════════════════════════
  //  LIVE SEARCH + FILTER (AJAX, no reload)
  // ══════════════════════════════════════════
  let currentFilter   = '';
  let currentCategory = '<?php echo htmlspecialchars($cat_id); ?>';
  let currentSearch   = '<?php echo htmlspecialchars($search); ?>';
  let debounceTimer   = null;

  // ── Hàm gọi API search-action.php ──
  function fetchRestaurants() {
    const params = new URLSearchParams();
    if (currentSearch)   params.set('search', currentSearch);
    if (currentCategory && currentCategory !== 'all') params.set('category', currentCategory);
    if (currentFilter)   params.set('filter', currentFilter);

    const grid = document.getElementById('restaurant-grid');
    grid.innerHTML = '<p class="text-gray-400 col-span-full py-10 text-center"><svg class="animate-spin inline w-5 h-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>Searching...</p>';

    fetch('api/search-action.php?' + params.toString())
      .then(r => r.json())
      .then(data => {
        if (!data.success) { grid.innerHTML = '<p class="text-red-400 col-span-full py-10 text-center">Error loading data.</p>'; return; }
        renderRestaurants(data.restaurants);
      })
      .catch(() => {
        grid.innerHTML = '<p class="text-red-400 col-span-full py-10 text-center">Network error.</p>';
      });
  }

  // ── Render danh sách nhà hàng từ JSON ──
  function renderRestaurants(list) {
    const grid = document.getElementById('restaurant-grid');
    if (list.length === 0) {
      grid.innerHTML = '<p class="text-gray-500 col-span-full py-10 text-center">No restaurants found. Try a different search.</p>';
      return;
    }
    grid.innerHTML = list.map((r, idx) => `
      <a href="customer/restaurant.php?id=${r.id}" class="restaurant-card block animate-fade-in-up" style="animation-delay:${(idx%4)*0.1}s" data-category="${r.category_id}">
        <div class="relative">
          <div class="banner-wrap"><img class="banner" src="${r.banner_url}" alt="${r.name}" /></div>
          ${!r.is_open ? '<div class="absolute top-3 left-3"><span class="badge" style="background:#1A1A1A;color:#fff">Closed</span></div>' : ''}
        </div>
        <div class="p-4">
          <div class="flex items-center gap-2 mb-1">
            <img src="${r.logo_url}" alt="" class="w-8 h-8 rounded-full" />
            <h3 class="font-heading font-bold text-base">${r.name}</h3>
            <span class="ml-auto badge ${r.is_open ? 'badge-success' : 'badge-neutral'} text-xs">${r.is_open ? 'Open' : 'Closed'}</span>
          </div>
          <p class="text-sm text-gray-500 mb-3">${r.category_icon} ${r.category_name}</p>
          <div class="flex items-center justify-between text-sm">
            <span class="flex items-center gap-1 font-semibold"><i data-lucide="star" class="w-3.5 h-3.5 text-amber-400 fill-amber-400"></i>${r.rating} (${r.review_count})</span>
            <span class="text-gray-400">&middot;</span>
            <span class="text-gray-500"><i data-lucide="clock" class="w-3 h-3 inline"></i> ${r.delivery_time} min</span>
            <span class="text-gray-400">&middot;</span>
            <span class="${r.delivery_fee === 0 ? 'text-primary' : 'text-gray-500'} font-semibold">${r.delivery_fee === 0 ? 'Free delivery' : '$'+(r.delivery_fee/100).toFixed(2)+' fee'}</span>
          </div>
        </div>
      </a>
    `).join('');
    lucide.createIcons();
  }

  // ── Live Search: bắt sự kiện input + debounce 300ms ──
  function handleSearchInput(e) {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      currentSearch = e.target.value.trim();
      // Đồng bộ giá trị giữa tất cả ô search
      document.querySelectorAll('#nav-search, #mobile-search, #hero-search').forEach(el => {
        if (el && el !== e.target) el.value = currentSearch;
      });
      fetchRestaurants();
    }, 300);
  }

  // Gắn sự kiện cho TẤT CẢ ô search
  ['nav-search', 'mobile-search', 'hero-search'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', handleSearchInput);
  });

  // ── Category chip: AJAX thay vì chuyển trang ──
  function filterCategory(el, cat) {
    document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    currentCategory = cat;
    fetchRestaurants();
    document.getElementById('restaurants').scrollIntoView({ behavior: 'smooth' });
  }

  // ── Filter buttons (Top Rated, Under 30 min, ...) ──
  function applyFilter(btn, filter) {
    // Toggle: click lần 2 = bỏ filter
    if (currentFilter === filter) {
      currentFilter = '';
      btn.classList.remove('bg-primary', 'text-white', 'border-primary');
      btn.classList.add('bg-white', 'border-gray-200');
    } else {
      // Reset tất cả nút
      document.querySelectorAll('.filter-btn').forEach(b => {
        b.classList.remove('bg-primary', 'text-white', 'border-primary');
        b.classList.add('bg-white', 'border-gray-200');
      });
      // Highlight nút được chọn
      currentFilter = filter;
      btn.classList.remove('bg-white', 'border-gray-200');
      btn.classList.add('bg-primary', 'text-white', 'border-primary');
    }
    fetchRestaurants();
    document.getElementById('restaurants').scrollIntoView({ behavior: 'smooth' });
  }

  // ── View All / Reset ──
  function resetFilters() {
    currentSearch = '';
    currentCategory = '';
    currentFilter = '';
    document.querySelectorAll('#nav-search, #mobile-search, #hero-search').forEach(el => { if(el) el.value = ''; });
    document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('active'));
    document.querySelector('.category-chip')?.classList.add('active');
    document.querySelectorAll('.filter-btn').forEach(b => {
      b.classList.remove('bg-primary', 'text-white', 'border-primary');
      b.classList.add('bg-white', 'border-gray-200');
    });
    fetchRestaurants();
    document.getElementById('restaurants').scrollIntoView({ behavior: 'smooth' });
  }
</script>
</body>
</html>
