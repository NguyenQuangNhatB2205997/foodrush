<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_q = mysqli_query($conn, "SELECT full_name, avatar_url FROM users WHERE id = $user_id");
$user_data = mysqli_fetch_assoc($user_q);

// Fix DB missing avatar retroactively just in case
if (empty($user_data['avatar_url'])) {
    $uname = urlencode(str_replace(' ', '', strtolower($user_data['full_name'])));
    $new_avatar = 'https://api.dicebear.com/7.x/notionists/svg?seed=' . $uname;
    mysqli_query($conn, "UPDATE users SET avatar_url = '$new_avatar' WHERE id = $user_id");
    $user_data['avatar_url'] = $new_avatar;
}

// Avatar: handle local uploads vs external URLs
$raw_avatar = $user_data['avatar_url'] ?? '';
if (!empty($raw_avatar) && strpos($raw_avatar, 'http') !== 0) {
    $avatar = htmlspecialchars('../' . ltrim($raw_avatar, './'));
} elseif (!empty($raw_avatar)) {
    $avatar = htmlspecialchars($raw_avatar);
} else {
    $avatar = 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . $user_id;
}

// Stats — dùng đúng tên cột total_amount và status
$stats_q = mysqli_query($conn, "SELECT COUNT(id) as total_orders, SUM(total_amount) as spent FROM orders WHERE user_id = $user_id AND status = 'Delivered'");
$stats = mysqli_fetch_assoc($stats_q);

$review_q = mysqli_query($conn, "SELECT AVG(rating) as avg_rating FROM reviews WHERE user_id = $user_id");
$revs = mysqli_fetch_assoc($review_q);

$total_orders = $stats['total_orders'] ?? 0;
$total_spent = ($stats['spent'] ?? 0) / 100;
$avg_rating = $revs['avg_rating'] ? number_format($revs['avg_rating'], 1) : '0.0';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Orders — dùng đúng tên cột
$orders = [];
$resOrders = mysqli_query($conn, "
    SELECT o.*, r.name as restaurant_name, r.logo_url as restaurant_logo 
    FROM orders o 
    JOIN restaurants r ON o.restaurant_id = r.id 
    WHERE o.user_id = $user_id 
    ORDER BY o.order_date DESC 
    LIMIT $limit OFFSET $offset
");
if ($resOrders) {
    while ($row = mysqli_fetch_assoc($resOrders)) {
        // get items
        $o_id = $row['id'];
        $items = [];
        $resItems = mysqli_query($conn, "SELECT oi.quantity, m.name 
                                         FROM order_items oi 
                                         JOIN menu_items m ON oi.menu_item_id = m.id 
                                         WHERE oi.order_id = $o_id");
        $item_str = [];
        while($i = mysqli_fetch_assoc($resItems)){
            $item_str[] = $i['quantity'] . "× " . $i['name'];
        }
        $row['items_str'] = implode(' · ', $item_str);
        
        // check if reviewed
        $rev_check = mysqli_query($conn, "SELECT id FROM reviews WHERE order_id = $o_id LIMIT 1");
        $row['has_reviewed'] = mysqli_num_rows($rev_check) > 0;
        
        $orders[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Orders & Reviews | FoodRush</title>
  <meta name="description" content="View your order history and write reviews for restaurants on FoodRush." />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: { extend: {
        colors: { primary:{ DEFAULT:'#FF4D24', light:'#FF6B4A', dark:'#E03D18' }, secondary:'#1A1A1A' },
        fontFamily: { sans:['Inter','sans-serif'], heading:['Poppins','sans-serif'] }
      }}
    }
  </script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <style>
    /* Star rating */
    .star-group { display: flex; gap: 6px; justify-content: center; }
    .star-btn {
      font-size: 36px; cursor: pointer;
      transition: transform .15s, filter .15s;
      filter: grayscale(1) opacity(.4);
      line-height: 1;
    }
    .star-btn.lit { filter: none; transform: scale(1.15); }
    .star-btn:hover ~ .star-btn { filter: grayscale(1) opacity(.4); transform: scale(1); }
    .star-group:hover .star-btn { filter: none; transform: scale(1.1); }
    .star-group:hover .star-btn:hover ~ .star-btn { filter: grayscale(1) opacity(.4); transform: scale(1); }

    /* Photo upload zone */
    .photo-drop {
      border: 2px dashed #E5E7EB;
      border-radius: 16px;
      padding: 24px;
      text-align: center;
      cursor: pointer;
      transition: border-color .2s, background .2s;
    }
    .photo-drop:hover, .photo-drop.drag-over {
      border-color: #FF4D24;
      background: rgba(255,77,36,.04);
    }

    /* Order card status bar */
    .status-bar { height: 4px; border-radius: 99px; background: #F1F3F5; overflow: hidden; }
    .status-fill { height: 100%; background: #22C55E; border-radius: 99px; transition: width .6s; }

    /* Review modal animation */
    .review-modal-inner {
      transform: translateY(30px);
      opacity: 0;
      transition: transform .35s cubic-bezier(.4,0,.2,1), opacity .35s;
    }
    .modal-overlay.open .review-modal-inner {
      transform: translateY(0);
      opacity: 1;
    }

    /* Filter tabs */
    .filter-tab { padding: 8px 20px; border-radius: 99px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; transition: all .2s; background: transparent; color: #9CA3AF; }
    .filter-tab.active { background: #FF4D24; color: #fff; }

    /* Skeleton pulse */
    @keyframes skeleton-pulse { 0%,100%{opacity:.6} 50%{opacity:.3} }
    .skeleton { background: #F1F3F5; border-radius: 8px; animation: skeleton-pulse 1.5s infinite; }
  </style>
</head>
<body class="bg-[#F8F9FA]">

<!-- ══════ NAVBAR ══════ -->
<nav class="navbar">
  <div class="container-app flex items-center justify-between h-[68px]">
    <div class="flex items-center gap-3">
      <a href="../index.php" class="btn btn-ghost btn-icon">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
      </a>
      <div>
        <h1 class="font-heading font-bold text-base leading-tight">Orders & Reviews</h1>
        <p class="text-xs text-gray-500">Tap any order to write a review</p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <button class="btn btn-ghost btn-icon" title="Search orders" onclick="document.getElementById('search-bar').classList.toggle('hidden')">
        <i data-lucide="search" class="w-5 h-5"></i>
      </button>
      <a href="profile.php" class="w-9 h-9 rounded-full overflow-hidden ring-2 ring-primary/30">
        <img src="<?php echo $avatar; ?>" alt="" class="w-full h-full object-cover" />
      </a>
    </div>
  </div>
  <!-- Search bar (hidden by default) -->
  <div id="search-bar" class="hidden px-4 pb-3">
    <div class="relative">
      <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
      <input type="text" placeholder="Search orders, restaurants&hellip;" class="input-field pl-9 text-sm" oninput="filterSearch(this.value)" />
    </div>
  </div>
</nav>

<!-- ══════ SUMMARY STATS ══════ -->
<div class="container-app py-4">
  <div class="grid grid-cols-3 gap-3">
    <div class="card p-4 text-center">
      <div class="font-heading font-black text-2xl text-primary"><?php echo $total_orders; ?></div>
      <div class="text-xs text-gray-500 mt-0.5">Total Orders</div>
    </div>
    <div class="card p-4 text-center">
      <div class="font-heading font-black text-2xl text-amber-500"><?php echo $avg_rating; ?>&#x2605;</div>
      <div class="text-xs text-gray-500 mt-0.5">Avg. Rating</div>
    </div>
    <div class="card p-4 text-center">
      <div class="font-heading font-black text-2xl text-green-600">$<?php echo number_format($total_spent, 2); ?></div>
      <div class="text-xs text-gray-500 mt-0.5">Total Spent</div>
    </div>
  </div>
</div>

<!-- ══════ FILTER TABS ══════ -->
<div class="container-app mb-4">
  <div class="flex gap-2 overflow-x-auto pb-1" style="-ms-overflow-style:none;scrollbar-width:none">
    <button class="filter-tab active flex-shrink-0" onclick="filterOrders('all',this)">All Orders</button>
    <button class="filter-tab flex-shrink-0" onclick="filterOrders('completed',this)">Completed</button>
    <button class="filter-tab flex-shrink-0" onclick="filterOrders('pending',this)">In Progress</button>
    <button class="filter-tab flex-shrink-0" onclick="filterOrders('cancelled',this)">Cancelled</button>
    <button class="filter-tab flex-shrink-0" onclick="filterOrders('reviewed',this)">Reviewed</button>
  </div>
</div>

<!-- ══════ ORDER LIST ══════ -->
<div class="container-app space-y-4 pb-24" id="order-list">

  <?php if (empty($orders)): ?>
    <div class="text-center text-gray-500 py-10">You have no orders yet.</div>
  <?php else: ?>
  <?php foreach ($orders as $o): 
      $status_class = 'completed';
      if ($o['status'] == 'Pending' || $o['status'] == 'Confirmed' || $o['status'] == 'Preparing' || $o['status'] == 'Shipping') $status_class = 'pending';
      if ($o['status'] == 'Cancelled') $status_class = 'cancelled';
      if ($o['status'] == 'Delivered' && $o['has_reviewed']) $status_class = 'reviewed';
      
      $logo = $o['restaurant_logo'] ? '../uploads/'.$o['restaurant_logo'] : 'https://api.dicebear.com/7.x/shapes/svg?seed='.$o['restaurant_id'].'&backgroundColor=FF4D24';
  ?>
  <div class="card overflow-hidden order-card" data-status="<?php echo $status_class; ?>" data-name="<?php echo htmlspecialchars($o['restaurant_name']); ?>">
    <?php if ($o['status'] == 'Preparing' || $o['status'] == 'Confirmed'): ?>
    <div class="bg-amber-50 border-b border-amber-100 px-4 py-2 flex items-center justify-between">
      <div class="flex items-center gap-2 text-amber-700 text-sm font-bold">
        <span class="w-2 h-2 bg-amber-400 rounded-full animate-pulse"></span> Preparing Your Order
      </div>
    </div>
    <?php elseif ($o['status'] == 'Shipping'): ?>
    <div class="bg-blue-50 border-b border-blue-100 px-4 py-2 flex items-center gap-2 text-blue-700 text-sm font-bold">
      <i data-lucide="bike" class="w-4 h-4"></i> On The Way
    </div>
    <?php elseif ($o['status'] == 'Cancelled'): ?>
    <div class="bg-red-50 border-b border-red-100 px-4 py-2 flex items-center gap-2 text-red-600 text-sm font-bold">
      <i data-lucide="x-circle" class="w-4 h-4"></i> Order Cancelled
    </div>
    <?php endif; ?>
    
    <div class="p-4">
      <div class="flex items-start gap-3">
        <img src="<?php echo htmlspecialchars($logo); ?>" alt="" class="w-12 h-12 rounded-xl flex-shrink-0" />
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between">
            <div>
              <div class="font-bold text-base"><?php echo htmlspecialchars($o['restaurant_name']); ?></div>
              <div class="text-xs text-gray-500 mt-0.5">#FR-<?php echo $o['id']; ?> &middot; <?php echo date('M d, Y', strtotime($o['order_date'])); ?></div>
            </div>
            <span class="pill pill-<?php echo strtolower($o['status']); ?> flex-shrink-0"><?php echo htmlspecialchars($o['status']); ?></span>
          </div>
          <div class="text-sm text-gray-600 mt-2"><?php echo htmlspecialchars($o['items_str']); ?></div>
          <div class="font-bold text-primary mt-1">$<?php echo number_format($o['total_amount']/100, 2); ?></div>
        </div>
      </div>
      
      <?php if ($o['status'] == 'Delivered'): ?>
        <div class="mt-4 flex gap-2">
          <?php if (!$o['has_reviewed']): ?>
            <button onclick="openReview(this, <?php echo $o['restaurant_id']; ?>, <?php echo $o['id']; ?>, '<?php echo htmlspecialchars(addslashes($o['restaurant_name'])); ?>','<?php echo htmlspecialchars(addslashes($logo)); ?>')" class="btn btn-primary btn-sm flex-1">
              <i data-lucide="star" class="w-3.5 h-3.5"></i> Write Review
            </button>
          <?php else: ?>
            <button class="btn btn-sm border border-gray-200 flex-1 text-center bg-gray-100 text-gray-400" disabled>
              <i data-lucide="check" class="w-3.5 h-3.5"></i> Reviewed
            </button>
          <?php endif; ?>
          <a href="restaurant.php?id=<?php echo $o['restaurant_id']; ?>" class="btn btn-sm border border-gray-200 flex-1 text-center" style="background:#fff">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Reorder
          </a>
        </div>
      <?php elseif ($o['status'] == 'Shipping'): ?>
        <div class="mt-4">
          <a href="tracking.php?order_id=<?php echo $o['id']; ?>" class="btn btn-primary btn-sm w-full">
            <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Track Order
          </a>
        </div>
      <?php elseif ($o['status'] == 'Cancelled'): ?>
        <div class="mt-4">
          <a href="restaurant.php?id=<?php echo $o['restaurant_id']; ?>" class="btn btn-sm border border-gray-200 w-full text-center" style="background:#fff">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Try Again &rarr; Reorder
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>

  <!-- Pagination -->
  <div class="flex justify-between items-center mt-6 py-4">
    <?php if ($page > 1): ?>
      <a href="?page=<?php echo $page - 1; ?>" class="btn border border-gray-200 btn-sm bg-white"><i data-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev</a>
    <?php else: ?>
      <div></div>
    <?php endif; ?>
    
    <?php if (count($orders) == $limit): ?>
      <a href="?page=<?php echo $page + 1; ?>" class="btn border border-gray-200 btn-sm bg-white">Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i></a>
    <?php endif; ?>
  </div>

</div><!-- /order-list -->

<!-- ══════════════════════════ REVIEW MODAL ══════════════════════════ -->
<div id="review-modal" class="modal-overlay">
  <div class="modal-box review-modal-inner" style="border-radius:28px;max-height:95vh;overflow-y:auto">

    <!-- Header -->
    <div class="flex items-center justify-between p-5 border-b">
      <div class="flex items-center gap-3" id="review-restaurant-info">
        <img id="review-logo" src="" alt="" class="w-11 h-11 rounded-xl" />
        <div>
          <div class="font-bold" id="review-restaurant-name">Restaurant</div>
          <div class="text-xs text-gray-500">Share your experience</div>
        </div>
      </div>
      <button onclick="closeReview()" class="btn btn-ghost btn-icon">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>

    <div class="p-5 space-y-6">

      <!-- ── Overall Star Rating ── -->
      <div class="text-center">
        <div class="font-bold text-sm mb-3">Overall Experience</div>
        <div class="star-group" id="star-group" onmouseleave="renderStars(selectedStar)">
          <span class="star-btn" data-val="1" onclick="selectStar(1)" onmouseenter="renderStars(1)">&#x2B50;</span>
          <span class="star-btn" data-val="2" onclick="selectStar(2)" onmouseenter="renderStars(2)">&#x2B50;</span>
          <span class="star-btn" data-val="3" onclick="selectStar(3)" onmouseenter="renderStars(3)">&#x2B50;</span>
          <span class="star-btn" data-val="4" onclick="selectStar(4)" onmouseenter="renderStars(4)">&#x2B50;</span>
          <span class="star-btn" data-val="5" onclick="selectStar(5)" onmouseenter="renderStars(5)">&#x2B50;</span>
        </div>
        <div id="star-label" class="text-sm text-gray-500 mt-2 h-5">Tap to rate</div>
      </div>

      <!-- ── Category Ratings ── -->
      <div>
        <div class="font-bold text-sm mb-3">Rate by Category</div>
        <div class="space-y-3">
          <div class="flex items-center justify-between">
            <span class="text-sm text-gray-600 flex items-center gap-2"><i data-lucide="utensils" class="w-4 h-4 text-primary"></i>Food Quality</span>
            <div class="flex gap-1" id="cat-food">
              <button class="cat-star text-xl transition" data-cat="food" data-val="1" onclick="catStar('food',1)">&#x2606;</button>
              <button class="cat-star text-xl transition" data-cat="food" data-val="2" onclick="catStar('food',2)">&#x2606;</button>
              <button class="cat-star text-xl transition" data-cat="food" data-val="3" onclick="catStar('food',3)">&#x2606;</button>
              <button class="cat-star text-xl transition" data-cat="food" data-val="4" onclick="catStar('food',4)">&#x2606;</button>
              <button class="cat-star text-xl transition" data-cat="food" data-val="5" onclick="catStar('food',5)">&#x2606;</button>
            </div>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-sm text-gray-600 flex items-center gap-2"><i data-lucide="clock" class="w-4 h-4 text-primary"></i>Delivery Speed</span>
            <div class="flex gap-1" id="cat-speed">
              <button class="cat-star text-xl" data-cat="speed" data-val="1" onclick="catStar('speed',1)">&#x2606;</button>
              <button class="cat-star text-xl" data-cat="speed" data-val="2" onclick="catStar('speed',2)">&#x2606;</button>
              <button class="cat-star text-xl" data-cat="speed" data-val="3" onclick="catStar('speed',3)">&#x2606;</button>
              <button class="cat-star text-xl" data-cat="speed" data-val="4" onclick="catStar('speed',4)">&#x2606;</button>
              <button class="cat-star text-xl" data-cat="speed" data-val="5" onclick="catStar('speed',5)">&#x2606;</button>
            </div>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-sm text-gray-600 flex items-center gap-2"><i data-lucide="package" class="w-4 h-4 text-primary"></i>Packaging</span>
            <div class="flex gap-1" id="cat-pack">
              <button class="cat-star text-xl" data-cat="pack" data-val="1" onclick="catStar('pack',1)">&#x2606;</button>
              <button class="cat-star text-xl" data-cat="pack" data-val="2" onclick="catStar('pack',2)">&#x2606;</button>
              <button class="cat-star text-xl" data-cat="pack" data-val="3" onclick="catStar('pack',3)">&#x2606;</button>
              <button class="cat-star text-xl" data-cat="pack" data-val="4" onclick="catStar('pack',4)">&#x2606;</button>
              <button class="cat-star text-xl" data-cat="pack" data-val="5" onclick="catStar('pack',5)">&#x2606;</button>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Text Review ── -->
      <div>
        <label class="font-bold text-sm block mb-2">Write Your Review</label>
        <textarea id="review-text" rows="4" class="input-field text-sm resize-none" placeholder="Tell others about your experience &mdash; food quality, delivery, presentation&hellip;"></textarea>
        <div class="flex justify-between text-xs text-gray-400 mt-1">
          <span id="char-count">0 / 500</span>
          <span>Min. 20 characters recommended</span>
        </div>
      </div>

      <!-- ── Photo Upload ── -->
      <div>
        <label class="font-bold text-sm block mb-2">Add Photos <span class="text-gray-400 font-normal">(optional)</span></label>
        <div class="photo-drop" id="photo-drop" onclick="document.getElementById('photo-input').click()"
          ondragover="event.preventDefault();this.classList.add('drag-over')"
          ondragleave="this.classList.remove('drag-over')"
          ondrop="handleDrop(event)">
          <i data-lucide="camera" class="w-8 h-8 text-gray-300 mx-auto mb-2"></i>
          <p class="text-sm text-gray-400 font-medium">Tap to upload photos</p>
          <p class="text-xs text-gray-300 mt-1">JPG, PNG up to 10 MB each &middot; Max 5 photos</p>
          <input id="photo-input" type="file" multiple accept="image/*" class="hidden" onchange="handlePhotos(this.files)" />
        </div>
        <div id="photo-preview" class="flex flex-wrap gap-2 mt-3"></div>
      </div>

      <!-- ── Quick Tags ── -->
      <div>
        <label class="font-bold text-sm block mb-2">Quick Tags</label>
        <div class="flex flex-wrap gap-2" id="quick-tags">
          <span class="tag-chip" onclick="toggleTag(this)">&#x1F525; Hot &amp; Fresh</span>
          <span class="tag-chip" onclick="toggleTag(this)">&#x26A1; Super Fast</span>
          <span class="tag-chip" onclick="toggleTag(this)">&#x1F4E6; Well Packaged</span>
          <span class="tag-chip" onclick="toggleTag(this)">&#x1F4B0; Good Value</span>
          <span class="tag-chip" onclick="toggleTag(this)">&#x1F468;&#x200D;&#x1F373; Authentic Taste</span>
          <span class="tag-chip" onclick="toggleTag(this)">&#x1F60A; Friendly Driver</span>
        </div>
      </div>

      <!-- ── Submit ── -->
      <button id="submit-review-btn" onclick="submitReview()" class="btn btn-primary w-full btn-lg font-bold" style="border-radius:14px">
        <i data-lucide="send" class="w-4 h-4"></i> Submit Review
      </button>
    </div>

  </div>
</div>

<script>
  lucide.createIcons();

  /* ── Filter orders ── */
  function filterOrders(status, btn) {
    document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.order-card').forEach(c => {
      const match = status === 'all' || c.dataset.status === status;
      c.style.display = match ? '' : 'none';
    });
  }

  function filterSearch(q) {
    document.querySelectorAll('.order-card').forEach(c => {
      c.style.display = c.dataset.name.toLowerCase().includes(q.toLowerCase()) ? '' : 'none';
    });
  }

  /* ── Review Modal ── */
  let selectedStar = 0;
  let reviewingRestaurantId = null;
  let reviewingOrderId = null;
  const starLabels = ['', 'Poor', 'Fair', 'Good', 'Great', 'Excellent!'];
  const catRatings = { food:0, speed:0, pack:0 };

  function openReview(btn, rId, oId, name, logo) {
    reviewingRestaurantId = rId;
    reviewingOrderId = oId;
    document.getElementById('review-restaurant-name').textContent = name;
    document.getElementById('review-logo').src = logo;
    selectedStar = 0;
    renderStars(0);
    document.getElementById('review-text').value = '';
    document.getElementById('char-count').textContent = '0 / 500';
    document.getElementById('photo-preview').innerHTML = '';
    document.querySelectorAll('.tag-chip').forEach(t => t.classList.remove('active'));
    document.getElementById('review-modal').classList.add('open');
    lucide.createIcons();
  }

  function closeReview() {
    document.getElementById('review-modal').classList.remove('open');
  }

  /* Close on overlay click */
  document.getElementById('review-modal').addEventListener('click', function(e) {
    if (e.target === this) closeReview();
  });

  /* Star rating */
  function renderStars(n) {
    document.querySelectorAll('.star-btn').forEach((s, i) => {
      s.classList.toggle('lit', i < n);
    });
    document.getElementById('star-label').textContent = n > 0 ? starLabels[n] : 'Tap to rate';
    document.getElementById('star-label').style.color = n >= 4 ? '#22C55E' : n >= 3 ? '#F59E0B' : n > 0 ? '#EF4444' : '#9CA3AF';
  }

  function selectStar(n) {
    selectedStar = n;
    renderStars(n);
  }

  /* Category stars */
  function catStar(cat, val) {
    catRatings[cat] = val;
    document.querySelectorAll(`.cat-star[data-cat="${cat}"]`).forEach(s => {
      s.textContent = parseInt(s.dataset.val) <= val ? '\u2B50' : '\u2606';
    });
  }

  /* Char counter */
  document.getElementById('review-text').addEventListener('input', function() {
    document.getElementById('char-count').textContent = `${this.value.length} / 500`;
    if (this.value.length > 500) this.value = this.value.slice(0, 500);
  });

  /* Quick tags toggle */
  function toggleTag(el) { el.classList.toggle('active'); }

  /* Photo handling */
  function handleDrop(e) {
    e.preventDefault();
    document.getElementById('photo-drop').classList.remove('drag-over');
    handlePhotos(e.dataTransfer.files);
  }

  function handlePhotos(files) {
    const preview = document.getElementById('photo-preview');
    [...files].slice(0, 5).forEach(file => {
      const reader = new FileReader();
      reader.onload = e => {
        const wrapper = document.createElement('div');
        wrapper.className = 'relative';
        wrapper.innerHTML = `
          <img src="${e.target.result}" class="w-16 h-16 rounded-xl object-cover border-2 border-white shadow" />
          <button onclick="this.parentElement.remove()" class="absolute -top-1.5 -right-1.5 w-5 h-5 bg-red-500 text-white rounded-full text-xs font-bold flex items-center justify-center">&times;</button>
        `;
        preview.appendChild(wrapper);
      };
      reader.readAsDataURL(file);
    });
  }

  /* Submit */
  function submitReview() {
    if (selectedStar === 0) {
      document.getElementById('star-group').style.animation = 'shake .4s ease';
      setTimeout(() => document.getElementById('star-group').style.animation = '', 400);
      return alert('Please add a star rating!');
    }
    const btn = document.getElementById('submit-review-btn');
    btn.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full mr-2"></span> Submitting&hellip;';
    btn.disabled = true;
    
    // Collect selected quick tags
    const tags = [];
    document.querySelectorAll('.tag-chip.active').forEach(t => {
      tags.push(t.textContent.trim());
    });
    
    let fd = new FormData();
    fd.append('action', 'submit_review');
    fd.append('restaurant_id', reviewingRestaurantId);
    fd.append('order_id', reviewingOrderId);
    fd.append('rating', selectedStar);
    fd.append('comment', document.getElementById('review-text').value);
    fd.append('rating_food', catRatings.food);
    fd.append('rating_speed', catRatings.speed);
    fd.append('rating_pack', catRatings.pack);
    fd.append('quick_tags', JSON.stringify(tags));
    
    // Append photo files
    const photoInput = document.getElementById('photo-input');
    if (photoInput.files.length > 0) {
      for (let i = 0; i < photoInput.files.length; i++) {
        fd.append('photos[]', photoInput.files[i]);
      }
    }
    
    fetch('../api/review-action.php', { method: 'POST', body: fd })
      .then(r=>r.json()).then(res=>{
        if(res.success) {
          closeReview();
          location.reload();
        } else {
          alert(res.message);
          btn.innerHTML = '<i data-lucide="send" class="w-4 h-4"></i> Submit Review';
          btn.disabled = false;
        }
      });
  }
</script>
<!-- ══════ MOBILE BOTTOM NAV ══════ -->
<nav class="bottom-nav">
  <a href="../index.php" class="bottom-nav-item" id="bnav-home">
    <i data-lucide="home" class="nav-icon"></i>
    <span>Home</span>
  </a>
  <a href="history-reviews.php" class="bottom-nav-item active" id="bnav-orders">
    <i data-lucide="package" class="nav-icon"></i>
    <span>Orders</span>
  </a>
  <a href="cart.php" class="bottom-nav-item" id="bnav-cart" style="color:var(--primary)">
    <div class="relative">
      <i data-lucide="shopping-bag" class="nav-icon" style="color:var(--primary)"></i>
    </div>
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
