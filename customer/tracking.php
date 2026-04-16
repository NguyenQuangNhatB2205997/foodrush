<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id'] ?? 0);

if (!$order_id) {
    header("Location: history-reviews.php");
    exit;
}

// Lấy thông tin đơn hàng + restaurant
$order = null;
$stmt = mysqli_prepare($conn, "SELECT o.*, r.name as restaurant_name, r.logo_url as restaurant_logo, r.address as restaurant_address
                               FROM orders o 
                               JOIN restaurants r ON o.restaurant_id = r.id 
                               WHERE o.id = ? AND o.user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    header("Location: history-reviews.php");
    exit;
}

// Lấy items
$items = [];
$items_q = mysqli_query($conn, "SELECT oi.quantity, oi.unit_price, m.name 
                                FROM order_items oi 
                                JOIN menu_items m ON oi.menu_item_id = m.id 
                                WHERE oi.order_id = $order_id");
while ($i = mysqli_fetch_assoc($items_q)) {
    $items[] = $i;
}

// Lấy status logs (lịch sử trạng thái)
$logs = [];
$logs_q = mysqli_query($conn, "SELECT * FROM order_status_logs WHERE order_id = $order_id ORDER BY created_at ASC, id ASC");
while ($l = mysqli_fetch_assoc($logs_q)) {
    $logs[] = $l;
}

$current_status = $order['status'];
$order_number = 'FR-' . date('Ymd', strtotime($order['order_date'])) . '-' . $order['id'];

// Sắp xếp các bước cho stepper
$step_order = ['Pending', 'Confirmed', 'Preparing', 'Shipping', 'Delivered'];
$step_labels = [
    'Pending' => 'Order Placed',
    'Confirmed' => 'Order Confirmed',
    'Preparing' => 'Preparing Your Food',
    'Shipping' => 'On The Way',
    'Delivered' => 'Delivered'
];
$step_descriptions = [
    'Pending' => 'Your order was received',
    'Confirmed' => 'Restaurant accepted your order',
    'Preparing' => 'Chef is cooking your order',
    'Shipping' => 'Driver picked up your order',
    'Delivered' => 'Delivered successfully'
];
$step_icons = [
    'Pending' => 'check',
    'Confirmed' => 'check',
    'Preparing' => 'check',
    'Shipping' => 'bike',
    'Delivered' => 'home'
];

// Map log data by status
$log_map = [];
foreach ($logs as $log) {
    $log_map[$log['status']] = $log;
}

// Tính active step index
$active_idx = array_search($current_status, $step_order);
if ($active_idx === false) $active_idx = 0;

// ETA (giả lập)
$eta = 12;

$total_display = number_format($order['total_amount'] / 100, 2);
$fee_display = $order['shipping_fee'] > 0 ? '$' . number_format($order['shipping_fee'] / 100, 2) : 'Free';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Live Order Tracking | FoodRush</title>
  <meta name="description" content="Track your FoodRush order in real-time. See exactly where your driver is and get live ETA updates." />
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
  <!-- Leaflet Maps -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <style>
    #map { height: 400px; border-radius: 0; }
    @media (min-width:768px) { #map { height: 100vh; position: sticky; top: 0; } }

    @keyframes driver-pulse {
      0%, 100% { transform: scale(1); }
      50%       { transform: scale(1.15); }
    }
    .driver-marker { animation: driver-pulse 1.5s ease-in-out infinite; }

    @keyframes progress-fill {
      from { width: 0%; }
      to   { width: var(--target); }
    }
    .progress-bar { animation: progress-fill 1s ease .5s both; }

    @keyframes eta-pulse {
      0%, 100% { opacity: 1; }
      50%       { opacity: .6; }
    }
    .eta-pulse { animation: eta-pulse 2s infinite; }
  </style>
</head>
<body class="bg-[#F8F9FA]">

<!-- ══════ NAVBAR ══════ -->
<nav class="navbar">
  <div class="container-app flex items-center justify-between h-[68px]">
    <div class="flex items-center gap-3">
      <a href="history-reviews.php" class="btn btn-ghost btn-icon">
        <i data-lucide="arrow-left" class="w-5 h-5"></i>
      </a>
      <div>
        <h1 class="font-heading font-bold text-base leading-tight">Live Order Tracking</h1>
        <p class="text-xs text-gray-500">Order #<?php echo htmlspecialchars($order_number); ?></p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <button class="btn btn-ghost btn-icon" title="Call Driver">
        <i data-lucide="phone" class="w-5 h-5"></i>
      </button>
      <button class="btn btn-ghost btn-icon" title="Support">
        <i data-lucide="headphones" class="w-5 h-5"></i>
      </button>
    </div>
  </div>
</nav>

<!-- ══════ MAIN GRID ══════ -->
<div class="md:grid md:grid-cols-2 lg:grid-cols-5 min-h-[calc(100vh-68px)]">

  <!-- ═══ MAP (col 3) ═══ -->
  <div class="lg:col-span-3 relative">
    <div id="map"></div>

    <?php if ($current_status === 'Shipping'): ?>
    <!-- ETA Floating Chip -->
    <div class="absolute top-4 left-1/2 -translate-x-1/2 z-[500]">
      <div class="glass rounded-full px-5 py-2.5 flex items-center gap-2 shadow-lg">
        <div class="w-2.5 h-2.5 bg-primary rounded-full eta-pulse"></div>
        <span class="font-bold text-sm">Arriving in <span id="eta-minutes" class="text-primary"><?php echo $eta; ?></span> min</span>
      </div>
    </div>

    <!-- Driver Info Chip -->
    <div class="absolute bottom-4 left-4 right-4 z-[500]">
      <div class="glass rounded-2xl p-4 shadow-lg">
        <div class="flex items-center gap-3">
          <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=driver99&backgroundColor=FF4D24"
               alt="Driver" class="w-12 h-12 rounded-full ring-2" style="--tw-ring-color:#FF4D24" />
          <div class="flex-1">
            <div class="font-bold text-sm">Minh Tran</div>
            <div class="flex items-center gap-1.5 text-xs text-gray-500">
              <i data-lucide="star" class="w-3 h-3 text-amber-400 fill-amber-400"></i>
              <span>4.94 &middot; Honda Wave &middot; <strong class="text-gray-700">51F1 - 23456</strong></span>
            </div>
          </div>
          <div class="flex gap-2">
            <button class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center text-primary hover:bg-primary hover:text-white transition">
              <i data-lucide="phone" class="w-4 h-4"></i>
            </button>
            <button class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center text-primary hover:bg-primary hover:text-white transition">
              <i data-lucide="message-circle" class="w-4 h-4"></i>
            </button>
          </div>
        </div>
        <!-- Progress -->
        <div class="mt-3">
          <div class="flex justify-between text-xs text-gray-500 mb-1">
            <span>&#x1F3EA; Restaurant</span>
            <span>&#x1F3E0; Your Home</span>
          </div>
          <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
            <div class="h-full bg-primary rounded-full progress-bar" style="--target:60%;width:0%"></div>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- ═══ STATUS PANEL (col 2) ═══ -->
  <div class="lg:col-span-2 bg-white p-5 md:p-6 overflow-y-auto">

    <!-- Order Summary Card -->
    <div class="card p-4 mb-6">
      <div class="flex items-center gap-3 mb-3">
        <img src="<?php echo $order['restaurant_logo'] ? '../uploads/'.$order['restaurant_logo'] : 'https://api.dicebear.com/7.x/shapes/svg?seed='.$order['restaurant_id'].'&backgroundColor=FF4D24'; ?>"
             alt="" class="w-10 h-10 rounded-xl" />
        <div>
          <div class="font-bold text-sm"><?php echo htmlspecialchars($order['restaurant_name']); ?></div>
          <div class="text-xs text-gray-500"><?php echo count($items); ?> items &middot; $<?php echo $total_display; ?></div>
        </div>
        <span class="ml-auto badge badge-primary text-xs"><?php echo htmlspecialchars($current_status); ?></span>
      </div>
      <div class="space-y-1.5 text-sm border-t pt-3">
        <?php foreach ($items as $item): ?>
        <div class="flex justify-between text-gray-600">
          <span><?php echo intval($item['quantity']); ?>&times; <?php echo htmlspecialchars($item['name']); ?></span>
          <span>$<?php echo number_format($item['unit_price'] * $item['quantity'] / 100, 2); ?></span>
        </div>
        <?php endforeach; ?>
        <div class="flex justify-between text-gray-600">
          <span>Delivery fee</span><span class="<?php echo $order['shipping_fee'] == 0 ? 'text-green-600' : ''; ?>"><?php echo $fee_display; ?></span>
        </div>
        <div class="flex justify-between font-bold text-base pt-2 border-t">
          <span>Total</span><span class="text-primary">$<?php echo $total_display; ?></span>
        </div>
      </div>
    </div>

    <!-- Delivery Address -->
    <div class="flex items-start gap-3 mb-6 p-4 bg-primary/5 rounded-2xl">
      <div class="w-9 h-9 bg-primary rounded-xl flex items-center justify-center flex-shrink-0">
        <i data-lucide="map-pin" class="w-4 h-4 text-white"></i>
      </div>
      <div>
        <div class="font-bold text-sm">Delivering To</div>
        <div class="text-sm text-gray-600 mt-0.5"><?php echo htmlspecialchars($order['delivery_address']); ?></div>
        <?php if ($order['delivery_notes']): ?>
        <div class="text-xs text-gray-400 mt-1">&#x1F4DD; <?php echo htmlspecialchars($order['delivery_notes']); ?></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- STATUS STEPPER -->
    <div class="mb-6">
      <h2 class="font-heading font-bold text-base mb-5">Order Status</h2>
      <div class="stepper">

        <?php foreach ($step_order as $idx => $step_status): 
          $is_completed = $idx < $active_idx;
          $is_active = $idx === $active_idx;
          $is_last = $idx === count($step_order) - 1;
          $log_entry = $log_map[$step_status] ?? null;
          $step_class = $is_completed ? 'completed' : ($is_active ? 'active' : '');
        ?>
        <div class="step <?php echo $step_class; ?>" <?php echo $is_last ? 'style="padding-bottom:0"' : ''; ?>>
          <div class="step-icon" <?php echo (!$is_completed && !$is_active) ? 'style="border-style:dashed"' : ''; ?>>
            <i data-lucide="<?php echo $step_icons[$step_status]; ?>" class="w-4 h-4 <?php echo (!$is_completed && !$is_active) ? 'text-gray-300' : ''; ?>"></i>
          </div>
          <div class="step-content">
            <div class="step-title" <?php echo (!$is_completed && !$is_active) ? 'style="color:#9CA3AF"' : ''; ?>><?php echo $step_labels[$step_status]; ?></div>
            <div class="step-time">
              <?php if ($log_entry): ?>
                <?php echo date('h:i A', strtotime($log_entry['created_at'])); ?> &mdash; <?php echo $log_entry['note'] ?? $step_descriptions[$step_status]; ?>
              <?php elseif ($is_active): ?>
                Now &mdash; <?php echo $step_descriptions[$step_status]; ?>
              <?php else: ?>
                Waiting...
              <?php endif; ?>
            </div>
            <?php if ($is_active && $current_status === 'Shipping'): ?>
            <div class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-primary bg-primary/10 px-2.5 py-1 rounded-full eta-pulse">
              <i data-lucide="clock" class="w-3 h-3"></i> ETA: <?php echo $eta; ?> minutes
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
        
        <?php if ($current_status === 'Cancelled'): ?>
        <div class="step active" style="padding-bottom:0">
          <div class="step-icon" style="background:#EF4444;border-color:#EF4444;color:#fff">
            <i data-lucide="x" class="w-4 h-4"></i>
          </div>
          <div class="step-content">
            <div class="step-title" style="color:#DC2626">Order Cancelled</div>
            <div class="step-time"><?php echo isset($log_map['Cancelled']) ? date('h:i A', strtotime($log_map['Cancelled']['created_at'])) . ' &mdash; ' . ($log_map['Cancelled']['note'] ?? 'Cancelled') : 'Cancelled'; ?></div>
          </div>
        </div>
        <?php endif; ?>

      </div>
    </div>

    <!-- Help Actions -->
    <div class="grid grid-cols-2 gap-3 mb-6">
      <button class="btn btn-outline btn-sm flex-col h-auto py-3 gap-1">
        <i data-lucide="help-circle" class="w-5 h-5"></i>
        <span class="text-xs">Need Help?</span>
      </button>
      <?php if (in_array($current_status, ['Pending', 'Confirmed'])): ?>
      <button class="btn btn-outline btn-sm flex-col h-auto py-3 gap-1" onclick="if(confirm('Cancel order? This may incur a fee.'))alert('Order cancellation requested.')">
        <i data-lucide="x-circle" class="w-5 h-5"></i>
        <span class="text-xs">Cancel Order</span>
      </button>
      <?php else: ?>
      <button class="btn btn-outline btn-sm flex-col h-auto py-3 gap-1 opacity-50" disabled>
        <i data-lucide="x-circle" class="w-5 h-5"></i>
        <span class="text-xs">Cancel Order</span>
      </button>
      <?php endif; ?>
    </div>

    <!-- Notification Toggle -->
    <div class="card p-4 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 bg-primary/10 rounded-xl flex items-center justify-center">
          <i data-lucide="bell" class="w-4 h-4 text-primary"></i>
        </div>
        <div>
          <div class="font-semibold text-sm">Push Notifications</div>
          <div class="text-xs text-gray-500">Get alerted on arrival</div>
        </div>
      </div>
      <label class="toggle">
        <input type="checkbox" checked onchange="alert('Notification preference saved!')" />
        <span class="toggle-slider"></span>
      </label>
    </div>
  </div>
</div>

<script>
  lucide.createIcons();

  // ── Init Leaflet Map ──
  const map = L.map('map', { zoomControl: false }).setView([10.7769, 106.7009], 14);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  L.control.zoom({ position: 'topright' }).addTo(map);

  // Markers
  const restaurantIcon = L.divIcon({
    html: `<div style="width:40px;height:40px;background:#FF4D24;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid white;box-shadow:0 4px 12px rgba(255,77,36,.4);font-size:18px">&#x1F3EA;</div>`,
    iconSize: [40, 40], iconAnchor: [20, 20], className: ''
  });
  const homeIcon = L.divIcon({
    html: `<div style="width:40px;height:40px;background:#22C55E;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid white;box-shadow:0 4px 12px rgba(34,197,94,.4);font-size:18px">&#x1F3E0;</div>`,
    iconSize: [40, 40], iconAnchor: [20, 20], className: ''
  });
  const driverIcon = L.divIcon({
    html: `<div class="driver-marker" style="width:44px;height:44px;background:#1A1A1A;border-radius:50%;display:flex;align-items:center;justify-content:center;border:3px solid #FF4D24;box-shadow:0 4px 16px rgba(0,0,0,.3);font-size:20px">&#x1F6F5;</div>`,
    iconSize: [44, 44], iconAnchor: [22, 22], className: ''
  });

  const rLat = 10.7769, rLng = 106.6909;
  const hLat = 10.7869, hLng = 106.7109;
  const dLat = 10.7819, dLng = 106.7009;

  L.marker([rLat, rLng], { icon: restaurantIcon }).addTo(map)
    .bindPopup('<b><?php echo htmlspecialchars(addslashes($order["restaurant_name"])); ?></b><br/>Pickup Point').openPopup();
  L.marker([hLat, hLng], { icon: homeIcon }).addTo(map)
    .bindPopup('<b>Your Home</b><br/>Delivery Address');
  
  <?php if ($current_status === 'Shipping'): ?>
  const driverMarker = L.marker([dLat, dLng], { icon: driverIcon }).addTo(map)
    .bindPopup('<b>Minh Tran</b><br/>Your Driver');

  // Route polyline
  L.polyline([
    [rLat, rLng], [10.779, 106.695], [dLat, dLng], [10.784, 106.706], [hLat, hLng]
  ], { color: '#FF4D24', weight: 4, opacity: .8, dashArray: '8 6' }).addTo(map);

  // Simulate driver movement
  let t = 0;
  const path = [[dLat, dLng], [10.784, 106.706], [hLat, hLng]];
  function animateDriver() {
    if (t >= path.length - 1) return;
    const start = path[t], end = path[t + 1];
    let step = 0, steps = 120;
    const interval = setInterval(() => {
      step++;
      const lat = start[0] + (end[0] - start[0]) * (step / steps);
      const lng = start[1] + (end[1] - start[1]) * (step / steps);
      driverMarker.setLatLng([lat, lng]);
      if (step >= steps) {
        clearInterval(interval);
        t++;
        setTimeout(animateDriver, 1000);
      }
    }, 100);
  }
  setTimeout(animateDriver, 2000);

  // Countdown ETA
  let eta = <?php echo $eta; ?>;
  setInterval(() => {
    if (eta > 0) { eta--; document.getElementById('eta-minutes').textContent = eta; }
  }, 30000);
  <?php endif; ?>

  // Fitted bounds
  map.fitBounds([[rLat, rLng], [hLat, hLng]], { padding: [60, 60] });
</script>
<!-- ==================== MOBILE BOTTOM NAV ==================== -->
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
