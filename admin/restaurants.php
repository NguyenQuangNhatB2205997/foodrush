<?php
/**
 * admin/restaurants.php — Quản lý nhà hàng (CRUD)
 * Yêu cầu role Admin
 */
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

// ── Lấy danh sách nhà hàng ──
$restaurants = [];
$q = mysqli_query($conn, "
    SELECT r.*, u.full_name as owner_name, c.name as category_name,
           (SELECT COUNT(*) FROM orders o WHERE o.restaurant_id = r.id) as order_count
    FROM restaurants r
    LEFT JOIN users u ON r.owner_id = u.id
    LEFT JOIN categories c ON r.category_id = c.id
    ORDER BY r.id DESC
");
while ($row = mysqli_fetch_assoc($q)) {
    $restaurants[] = $row;
}

// ── Lấy danh sách categories cho dropdown ──
$categories = [];
$cq = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
while ($c = mysqli_fetch_assoc($cq)) {
    $categories[] = $c;
}

// ── Lấy danh sách Merchant (role = Merchant) ──
$merchants = [];
$mq = mysqli_query($conn, "SELECT id, full_name, email FROM users WHERE role = 'Merchant' ORDER BY full_name");
while ($m = mysqli_fetch_assoc($mq)) {
    $merchants[] = $m;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Restaurants Management | Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config={theme:{extend:{colors:{primary:{DEFAULT:'#FF4D24'},secondary:'#1A1A1A'},fontFamily:{sans:['Inter','sans-serif'],heading:['Poppins','sans-serif']}}}}</script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-[#F8F9FA]">
<div class="flex min-h-screen">

  <!-- ═══ SIDEBAR ═══ -->
  <aside class="sidebar hidden md:flex flex-col py-6 flex-shrink-0">
    <div class="px-5 mb-8">
      <div class="flex items-center gap-2">
        <div class="w-9 h-9 bg-primary rounded-xl flex items-center justify-center"><i data-lucide="zap" class="text-white w-5 h-5"></i></div>
        <span class="font-heading font-black text-xl text-white">FoodRush</span>
      </div>
      <div class="text-xs text-gray-500 mt-1 ml-11">Super Admin</div>
    </div>
    <nav class="flex-1 px-3 space-y-1">
      <a href="admin-panel.php" class="sidebar-link"><i data-lucide="bar-chart-2" class="w-4 h-4"></i> Analytics</a>
      <a href="admin-panel.php#vouchers" class="sidebar-link"><i data-lucide="tag" class="w-4 h-4"></i> Vouchers</a>
      <a href="restaurants.php" class="sidebar-link active"><i data-lucide="store" class="w-4 h-4"></i> Restaurants</a>
      <a href="menu-items.php" class="sidebar-link"><i data-lucide="utensils" class="w-4 h-4"></i> Menu Items</a>
      <a href="orders.php" class="sidebar-link"><i data-lucide="package" class="w-4 h-4"></i> Orders</a>
      <a href="users.php" class="sidebar-link"><i data-lucide="users" class="w-4 h-4"></i> Users</a>
      <a href="../index.php" class="sidebar-link"><i data-lucide="home" class="w-4 h-4"></i> Home Page</a>
    </nav>
    <div class="px-3 mt-auto pt-4 border-t border-white/10">
      <a href="../logout.php" class="sidebar-link"><i data-lucide="log-out" class="w-4 h-4"></i> Sign Out</a>
    </div>
  </aside>

  <!-- ═══ MAIN ═══ -->
  <div class="flex-1 overflow-auto">
    <header class="bg-white border-b border-gray-100 px-6 py-4 flex items-center justify-between sticky top-0 z-30">
      <div>
        <h1 class="font-heading font-bold text-xl">Restaurants Management</h1>
        <p class="text-sm text-gray-500"><?php echo count($restaurants); ?> restaurants total</p>
      </div>
      <button onclick="openModal()" class="btn btn-primary btn-sm"><i data-lucide="plus" class="w-4 h-4"></i> Add Restaurant</button>
    </header>

    <div class="p-6">
      <!-- ── KPI Cards ── -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="stat-card"><div class="icon-wrap" style="background:#FFF3ED"><i data-lucide="store" class="w-6 h-6 text-primary"></i></div><div class="value"><?php echo count($restaurants); ?></div><div class="label">Total</div></div>
        <div class="stat-card"><div class="icon-wrap bg-green-50"><i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i></div><div class="value"><?php echo count(array_filter($restaurants, fn($r) => $r['is_open'])); ?></div><div class="label">Open Now</div></div>
        <div class="stat-card"><div class="icon-wrap bg-red-50"><i data-lucide="x-circle" class="w-6 h-6 text-red-500"></i></div><div class="value"><?php echo count(array_filter($restaurants, fn($r) => !$r['is_open'])); ?></div><div class="label">Closed</div></div>
        <div class="stat-card"><div class="icon-wrap bg-blue-50"><i data-lucide="package" class="w-6 h-6 text-blue-600"></i></div><div class="value"><?php echo array_sum(array_column($restaurants, 'order_count')); ?></div><div class="label">Total Orders</div></div>
      </div>

      <!-- ── Table ── -->
      <div class="card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="data-table" id="restaurants-table">
            <thead>
              <tr><th>#</th><th>Restaurant</th><th>Owner</th><th>Category</th><th>Rating</th><th>Orders</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($restaurants as $idx => $r): ?>
              <tr>
                <td class="font-bold text-primary"><?php echo $r['id']; ?></td>
                <td>
                  <div class="flex items-center gap-3">
                    <img src="<?php echo htmlspecialchars($r['logo_url'] ?: 'https://api.dicebear.com/7.x/shapes/svg?seed='.$r['id'].'&backgroundColor=FF4D24'); ?>" class="w-10 h-10 rounded-xl" />
                    <div>
                      <div class="font-semibold"><?php echo htmlspecialchars($r['name']); ?></div>
                      <div class="text-xs text-gray-400"><?php echo htmlspecialchars($r['address'] ?? ''); ?></div>
                    </div>
                  </div>
                </td>
                <td class="text-sm"><?php echo htmlspecialchars($r['owner_name'] ?? 'N/A'); ?></td>
                <td><span class="badge badge-neutral text-xs"><?php echo htmlspecialchars($r['category_name'] ?? '-'); ?></span></td>
                <td class="text-amber-500 font-semibold">&#x2605; <?php echo number_format($r['rating'], 1); ?></td>
                <td class="font-semibold"><?php echo number_format($r['order_count']); ?></td>
                <td>
                  <?php if ($r['is_open']): ?>
                    <span class="pill pill-completed">Open</span>
                  <?php else: ?>
                    <span class="pill pill-cancelled">Closed</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="flex gap-1">
                    <button onclick="toggleStatus(<?php echo $r['id']; ?>, <?php echo $r['is_open'] ? 0 : 1; ?>)" class="btn btn-ghost btn-sm border border-gray-200 text-xs"><?php echo $r['is_open'] ? 'Close' : 'Open'; ?></button>
                    <button onclick="deleteRestaurant(<?php echo $r['id']; ?>)" class="btn btn-sm btn-icon" style="background:#FEE2E2;color:#DC2626;"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($restaurants)): ?>
              <tr><td colspan="8" class="text-center text-gray-400 py-10">No restaurants found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══ ADD RESTAURANT MODAL ═══ -->
<div id="add-modal" class="modal-overlay">
  <div class="modal-box" style="max-width:520px">
    <div class="p-5 border-b flex items-center justify-between">
      <h2 class="font-heading font-bold text-lg">Add Restaurant</h2>
      <button onclick="closeModal()" class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <div class="p-5 space-y-4">
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Restaurant Name *</label>
        <input id="f-name" type="text" placeholder="e.g. Pizza Lab" class="input-field mt-1 text-sm" /></div>
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Address</label>
        <input id="f-address" type="text" placeholder="123 Main St" class="input-field mt-1 text-sm" /></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Owner (Merchant)</label>
          <select id="f-owner" class="input-field mt-1 text-sm">
            <option value="">-- Select --</option>
            <?php foreach ($merchants as $m): ?>
            <option value="<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['full_name']); ?></option>
            <?php endforeach; ?>
          </select></div>
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Category</label>
          <select id="f-category" class="input-field mt-1 text-sm">
            <option value="">-- Select --</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
            <?php endforeach; ?>
          </select></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Delivery Time (min)</label>
          <input id="f-time" type="number" min="5" value="30" class="input-field mt-1 text-sm" /></div>
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Delivery Fee (cents)</label>
          <input id="f-fee" type="number" min="0" value="0" class="input-field mt-1 text-sm" /></div>
      </div>
      <button onclick="addRestaurant()" class="btn btn-primary w-full mt-2"><i data-lucide="plus" class="w-4 h-4"></i> Create Restaurant</button>
    </div>
  </div>
</div>

<script>
lucide.createIcons();

function openModal() { document.getElementById('add-modal').classList.add('open'); }
function closeModal() { document.getElementById('add-modal').classList.remove('open'); }
document.getElementById('add-modal').addEventListener('click', function(e) { if (e.target === this) closeModal(); });

function addRestaurant() {
  const name = document.getElementById('f-name').value.trim();
  if (!name) { alert('Restaurant name is required.'); return; }

  let fd = new FormData();
  fd.append('action', 'add_restaurant');
  fd.append('name', name);
  fd.append('address', document.getElementById('f-address').value.trim());
  fd.append('owner_id', document.getElementById('f-owner').value);
  fd.append('category_id', document.getElementById('f-category').value);
  fd.append('delivery_time', document.getElementById('f-time').value);
  fd.append('delivery_fee', document.getElementById('f-fee').value);

  fetch('../api/admin-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if (res.success) location.reload();
      else alert(res.message || 'Error');
    });
}

function toggleStatus(id, newStatus) {
  let fd = new FormData();
  fd.append('action', 'toggle_restaurant');
  fd.append('id', id);
  fd.append('is_open', newStatus);
  fetch('../api/admin-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if (res.success) location.reload();
      else alert(res.message || 'Error');
    });
}

function deleteRestaurant(id) {
  if (!confirm('Delete this restaurant? This cannot be undone.')) return;
  let fd = new FormData();
  fd.append('action', 'delete_restaurant');
  fd.append('id', id);
  fetch('../api/admin-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if (res.success) location.reload();
      else alert(res.message || 'Error');
    });
}
</script>
</body>
</html>
