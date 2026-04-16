<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Merchant') {
    header("Location: ../auth.php");
    exit;
}

$merchant_id = $_SESSION['user_id'];
$merchant_name = $_SESSION['user_name'];
$res_query = mysqli_query($conn, "SELECT * FROM restaurants WHERE owner_id = $merchant_id LIMIT 1");
$restaurant = mysqli_fetch_assoc($res_query);
$rest_id = $restaurant['id'] ?? 0;
$is_open = $restaurant ? $restaurant['is_open'] : 0;

// Get ALL restaurant IDs owned by this merchant
$all_rest_ids = [];
$all_rest_q = mysqli_query($conn, "SELECT id FROM restaurants WHERE owner_id = $merchant_id");
while ($r = mysqli_fetch_assoc($all_rest_q)) {
    $all_rest_ids[] = intval($r['id']);
}
$rest_ids_str = !empty($all_rest_ids) ? implode(',', $all_rest_ids) : '0';

// Fetch active orders (Pending, Preparing, Shipping) from ALL owned restaurants
$active_orders = [];
$pending_count = 0;
if (!empty($all_rest_ids)) {
    $orders_q = mysqli_query($conn, "
        SELECT o.*, u.full_name as customer_name, r.name as restaurant_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN restaurants r ON o.restaurant_id = r.id
        WHERE o.restaurant_id IN ($rest_ids_str) AND o.status IN ('Pending', 'Preparing', 'Shipping')
        ORDER BY o.order_date ASC
    ");
    while ($row = mysqli_fetch_assoc($orders_q)) {
        if ($row['status'] == 'Pending') $pending_count++;
        $o_id = $row['id'];
        $items_q = mysqli_query($conn, "SELECT oi.quantity, m.name FROM order_items oi JOIN menu_items m ON oi.menu_item_id = m.id WHERE oi.order_id = $o_id");
        $item_list = [];
        while($i = mysqli_fetch_assoc($items_q)) {
            $item_list[] = $i['quantity'] . "x " . $i['name'];
        }
        $row['items_str'] = implode(' · ', $item_list);
        $active_orders[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Merchant Dashboard | FoodRush</title>
  <meta name="description" content="Manage your restaurant on FoodRush â€” view incoming orders, track revenue, and toggle store status." />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config={theme:{extend:{colors:{primary:{DEFAULT:'#FF4D24'},secondary:'#1A1A1A'},fontFamily:{sans:['Inter','sans-serif'],heading:['Poppins','sans-serif']}}}}</script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-[#F8F9FA]">

<!-- TOPBAR & TABS -->
<nav class="navbar relative z-10 bg-white">
  <div class="container-app flex items-center justify-between h-[68px]">
    <div class="flex items-center gap-3">
      <div class="w-9 h-9 bg-primary rounded-xl flex items-center justify-center">
        <i data-lucide="zap" class="text-white w-5 h-5"></i>
      </div>
      <div>
        <div class="font-heading font-bold text-sm leading-tight"><?php echo htmlspecialchars($restaurant['name'] ?? 'My Restaurant'); ?></div>
        <div class="text-xs text-gray-500">Merchant Panel</div>
      </div>
    </div>
    <!-- Store Toggle & Avatar -->
    <div class="flex items-center gap-3">
      <span class="text-sm font-semibold text-gray-600 hidden sm:inline" id="store-label">Store: <?php echo $is_open ? 'Open' : 'Closed'; ?></span>
      <label class="toggle">
        <input type="checkbox" id="store-toggle" <?php echo $is_open ? 'checked' : ''; ?> onchange="toggleStore(this)" />
        <span class="toggle-slider"></span>
      </label>
      <a href="../logout.php" class="btn btn-ghost btn-icon btn-sm text-gray-500 hover:text-red-500 ml-2" title="Sign Out">
        <i data-lucide="log-out" class="w-4 h-4"></i>
      </a>
    </div>
  </div>
  <!-- Sub-Tabs -->
  <div class="container-app border-t border-gray-100 flex gap-6 mt-[-1px]">
    <a href="merchant-dashboard.php" class="relative py-3 font-semibold text-sm text-primary">
      Dashboard
      <div class="absolute bottom-0 left-0 w-full h-0.5 bg-primary rounded-t-full"></div>
    </a>
    <a href="merchant-menu.php" class="relative py-3 font-medium text-sm text-gray-500 hover:text-gray-800 transition-colors">
      Menu Management
    </a>
    <a href="merchant-reviews.php" class="relative py-3 font-medium text-sm text-gray-500 hover:text-gray-800 transition-colors">
      Customer Reviews
    </a>
  </div>
</nav>

<div class="container-app py-6 space-y-6">
  <!-- KPI Cards -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="stat-card">
      <div class="icon-wrap bg-primary/10">
        <i data-lucide="shopping-bag" class="w-6 h-6 text-primary"></i>
      </div>
      <div class="value">24</div>
      <div class="label">Today's Orders</div>
      <div class="trend trend-up"><i data-lucide="trending-up" class="w-4 h-4"></i>+12% vs yesterday</div>
    </div>
    <div class="stat-card">
      <div class="icon-wrap bg-green-50">
        <i data-lucide="dollar-sign" class="w-6 h-6 text-green-600"></i>
      </div>
      <div class="value">$842</div>
      <div class="label">Today's Revenue</div>
      <div class="trend trend-up"><i data-lucide="trending-up" class="w-4 h-4"></i>+8% vs yesterday</div>
    </div>
    <div class="stat-card">
      <div class="icon-wrap bg-amber-50">
        <i data-lucide="clock" class="w-6 h-6 text-amber-500"></i>
      </div>
      <div class="value">18 min</div>
      <div class="label">Avg. Prep Time</div>
      <div class="trend trend-down"><i data-lucide="trending-down" class="w-4 h-4"></i>-2 min improved</div>
    </div>
    <div class="stat-card">
      <div class="icon-wrap bg-blue-50">
        <i data-lucide="star" class="w-6 h-6 text-blue-500"></i>
      </div>
      <div class="value">4.8</div>
      <div class="label">Avg. Rating</div>
      <div class="trend trend-up"><i data-lucide="trending-up" class="w-4 h-4"></i>+0.1 this week</div>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Incoming Orders -->
    <div class="lg:col-span-2">
      <div class="flex items-center justify-between mb-4">
        <h2 class="font-heading font-bold text-lg">Incoming Orders</h2>
        <span class="badge badge-danger"><span id="pending-count"><?php echo $pending_count; ?></span> Pending</span>
      </div>
      <div class="space-y-4" id="incoming-orders">
        
        <?php if(empty($active_orders)): ?>
          <div class="text-gray-500 text-center py-10">No active orders right now.</div>
        <?php else: ?>
        <?php foreach($active_orders as $o): ?>
        
        <?php if($o['status'] == 'Pending'): ?>
        <div class="card p-4 border-l-4 border-l-amber-400" id="order-<?php echo $o['id']; ?>">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="flex items-center gap-2 mb-1">
                <span class="font-bold text-sm">#FR-<?php echo $o['id']; ?></span>
                <span class="pill pill-pending">New Order</span>
              </div>
              <div class="text-sm text-gray-600"><?php echo htmlspecialchars($o['items_str']); ?></div>
              <div class="text-sm font-bold text-primary mt-1">$<?php echo number_format($o['total_amount']/100, 2); ?> &middot; <?php echo htmlspecialchars($o['customer_name']); ?></div>
              <div class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                <i data-lucide="clock" class="w-3 h-3"></i> Received <?php echo date('H:i', strtotime($o['order_date'])); ?>
              </div>
            </div>
            <div class="flex flex-col gap-2 flex-shrink-0">
              <button onclick="updateOrderStatus(<?php echo $o['id']; ?>, 'Preparing')" class="btn btn-primary btn-sm">
                <i data-lucide="check" class="w-3.5 h-3.5"></i> Accept
              </button>
              <button onclick="updateOrderStatus(<?php echo $o['id']; ?>, 'Cancelled')" class="btn btn-sm" style="background:#FEE2E2;color:#DC2626;">
                <i data-lucide="x" class="w-3.5 h-3.5"></i> Reject
              </button>
            </div>
          </div>
        </div>
        
        <?php elseif($o['status'] == 'Preparing'): ?>
        <div class="card p-4 border-l-4 border-l-purple-400" id="order-<?php echo $o['id']; ?>">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="flex items-center gap-2 mb-1">
                <span class="font-bold text-sm">#FR-<?php echo $o['id']; ?></span>
                <span class="pill pill-preparing">Preparing</span>
              </div>
              <div class="text-sm text-gray-600"><?php echo htmlspecialchars($o['items_str']); ?></div>
              <div class="text-sm font-bold text-primary mt-1">$<?php echo number_format($o['total_amount']/100, 2); ?> &middot; <?php echo htmlspecialchars($o['customer_name']); ?></div>
              <div class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                <i data-lucide="clock" class="w-3 h-3"></i> Accepted
              </div>
            </div>
            <button onclick="updateOrderStatus(<?php echo $o['id']; ?>, 'Shipping')" class="btn btn-sm btn-primary flex-shrink-0">
              <i data-lucide="check-check" class="w-3.5 h-3.5"></i> Mark Ready
            </button>
          </div>
        </div>
        
        <?php elseif($o['status'] == 'Shipping'): ?>
        <div class="card p-4 border-l-4 border-l-blue-400" id="order-<?php echo $o['id']; ?>">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="flex items-center gap-2 mb-1">
                <span class="font-bold text-sm">#FR-<?php echo $o['id']; ?></span>
                <span class="pill pill-shipping">Shipping</span>
              </div>
              <div class="text-sm text-gray-600"><?php echo htmlspecialchars($o['items_str']); ?></div>
              <div class="text-sm font-bold text-primary mt-1">$<?php echo number_format($o['total_amount']/100, 2); ?> &middot; <?php echo htmlspecialchars($o['customer_name']); ?></div>
              <div class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                <i data-lucide="bike" class="w-3 h-3"></i> En Route
              </div>
            </div>
            <button onclick="updateOrderStatus(<?php echo $o['id']; ?>, 'Delivered')" class="btn btn-sm btn-primary flex-shrink-0">
              <i data-lucide="check-check" class="w-3.5 h-3.5"></i> Mark Delivered
            </button>
          </div>
        </div>
        <?php endif; ?>
        
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Revenue Chart -->
    <div class="card p-5">
      <h2 class="font-heading font-bold text-base mb-4">Weekly Revenue</h2>
      <canvas id="revenueChart" height="220"></canvas>
      <div class="mt-4 pt-4 border-t space-y-2 text-sm">
        <div class="flex justify-between"><span class="text-gray-500">This week</span><span class="font-bold">$5,842</span></div>
        <div class="flex justify-between"><span class="text-gray-500">Last week</span><span class="font-bold text-gray-400">$5,100</span></div>
        <div class="flex justify-between text-green-600 font-semibold"><span>Growth</span><span>+14.5%</span></div>
      </div>
    </div>
  </div>
</div>

<script>
  lucide.createIcons();

  // Revenue Chart
  new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
      labels: ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],
      datasets: [{
        label: 'Revenue ($)',
        data: [620, 780, 540, 890, 1020, 1340, 652],
        backgroundColor: ctx => {
          const g = ctx.chart.ctx.createLinearGradient(0,0,0,220);
          g.addColorStop(0,'rgba(255,77,36,.85)');
          g.addColorStop(1,'rgba(255,77,36,.15)');
          return g;
        },
        borderRadius: 8, borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, grid: { color: '#F1F3F5' }, ticks: { font: { size: 11 } } },
        x: { grid: { display: false }, ticks: { font: { size: 11 } } }
      }
    }
  });

  function toggleStore(el) {
    let fd = new FormData();
    fd.append('action', 'toggle_store');
    fd.append('is_open', el.checked ? 1 : 0);
    fetch('../api/merchant-action.php', { method: 'POST', body: fd })
      .then(r => r.json()).then(res => {
         if(res.success) {
           const label = document.getElementById('store-label');
           if(label) label.textContent = 'Store: ' + (el.checked ? 'Open' : 'Closed');
         } else {
           el.checked = !el.checked;
           alert("Error toggling store.");
         }
      });
  }

  function updateOrderStatus(order_id, status) {
    let fd = new FormData();
    fd.append('action', 'order_status');
    fd.append('order_id', order_id);
    fd.append('status', status);
    fetch('../api/merchant-action.php', { method: 'POST', body: fd })
      .then(r => r.json()).then(res => {
         if (res.success) {
           location.reload();
         } else {
           alert("Error updating order status.");
         }
      });
  }
</script>
</body>
</html>
