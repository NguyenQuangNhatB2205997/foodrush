<?php
/**
 * admin/menu-items.php — Quản lý menu items (CRUD)
 * Yêu cầu role Admin
 */
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

// ── Lấy danh sách menu items kèm tên nhà hàng ──
$items = [];
$q = mysqli_query($conn, "
    SELECT mi.*, r.name as restaurant_name, c.name as category_name
    FROM menu_items mi
    LEFT JOIN restaurants r ON mi.restaurant_id = r.id
    LEFT JOIN categories c ON mi.category_id = c.id
    ORDER BY mi.id DESC
");
while ($row = mysqli_fetch_assoc($q)) {
    $items[] = $row;
}

// ── Lấy restaurants cho dropdown ──
$restaurants = [];
$rq = mysqli_query($conn, "SELECT id, name FROM restaurants ORDER BY name");
while ($r = mysqli_fetch_assoc($rq)) {
    $restaurants[] = $r;
}

// ── Lấy categories ──
$categories = [];
$cq = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
while ($c = mysqli_fetch_assoc($cq)) {
    $categories[] = $c;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Menu Items Management | Admin</title>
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
      <a href="restaurants.php" class="sidebar-link"><i data-lucide="store" class="w-4 h-4"></i> Restaurants</a>
      <a href="menu-items.php" class="sidebar-link active"><i data-lucide="utensils" class="w-4 h-4"></i> Menu Items</a>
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
        <h1 class="font-heading font-bold text-xl">Menu Items Management</h1>
        <p class="text-sm text-gray-500"><?php echo count($items); ?> items total</p>
      </div>
      <button onclick="openModal()" class="btn btn-primary btn-sm"><i data-lucide="plus" class="w-4 h-4"></i> Add Item</button>
    </header>

    <div class="p-6">
      <!-- ── KPI Cards ── -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="stat-card"><div class="icon-wrap" style="background:#FFF3ED"><i data-lucide="utensils" class="w-6 h-6 text-primary"></i></div><div class="value"><?php echo count($items); ?></div><div class="label">Total Items</div></div>
        <div class="stat-card"><div class="icon-wrap bg-green-50"><i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i></div><div class="value"><?php echo count(array_filter($items, fn($i) => $i['is_available'])); ?></div><div class="label">Available</div></div>
        <div class="stat-card"><div class="icon-wrap bg-red-50"><i data-lucide="x-circle" class="w-6 h-6 text-red-500"></i></div><div class="value"><?php echo count(array_filter($items, fn($i) => !$i['is_available'])); ?></div><div class="label">Unavailable</div></div>
        <div class="stat-card"><div class="icon-wrap bg-purple-50"><i data-lucide="tag" class="w-6 h-6 text-purple-600"></i></div><div class="value"><?php echo count(array_filter($items, fn($i) => $i['discount_price'] !== null)); ?></div><div class="label">On Discount</div></div>
      </div>

      <!-- ── Table ── -->
      <div class="card overflow-hidden">
        <div class="p-5 border-b flex items-center justify-between">
          <h2 class="font-heading font-bold text-base">All Menu Items</h2>
          <div class="relative"><i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-3.5 h-3.5"></i>
            <input type="text" placeholder="Search items&hellip;" class="input-field py-2 pl-8 text-sm w-48" oninput="searchItems(this.value)" /></div>
        </div>
        <div class="overflow-x-auto">
          <table class="data-table">
            <thead>
              <tr><th>#</th><th>Image</th><th>Name</th><th>Restaurant</th><th>Category</th><th>Price</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody id="items-body">
              <?php foreach ($items as $item): ?>
              <tr class="item-row" data-name="<?php echo strtolower(htmlspecialchars($item['name'])); ?>">
                <td class="font-bold text-primary"><?php echo $item['id']; ?></td>
                <td>
                  <?php if ($item['image_url']): ?>
                    <img src="../uploads/<?php echo htmlspecialchars($item['image_url']); ?>" class="w-12 h-12 rounded-xl object-cover" />
                  <?php else: ?>
                    <div class="w-12 h-12 rounded-xl bg-gray-100 flex items-center justify-center"><i data-lucide="image" class="w-5 h-5 text-gray-300"></i></div>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="font-semibold"><?php echo htmlspecialchars($item['name']); ?></div>
                  <div class="text-xs text-gray-400 max-w-[200px] truncate"><?php echo htmlspecialchars($item['description'] ?? ''); ?></div>
                </td>
                <td class="text-sm"><?php echo htmlspecialchars($item['restaurant_name'] ?? 'N/A'); ?></td>
                <td><span class="badge badge-neutral text-xs"><?php echo htmlspecialchars($item['category_name'] ?? '-'); ?></span></td>
                <td>
                  <div class="font-bold text-primary">$<?php echo number_format($item['price'] / 100, 2); ?></div>
                  <?php if ($item['discount_price']): ?>
                    <div class="text-xs text-green-600 font-semibold">Sale: $<?php echo number_format($item['discount_price'] / 100, 2); ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($item['is_available']): ?>
                    <span class="pill pill-completed">Available</span>
                  <?php else: ?>
                    <span class="pill pill-cancelled">Hidden</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="flex gap-1">
                    <button onclick="toggleItem(<?php echo $item['id']; ?>, <?php echo $item['is_available'] ? 0 : 1; ?>)" class="btn btn-ghost btn-sm border border-gray-200 text-xs"><?php echo $item['is_available'] ? 'Hide' : 'Show'; ?></button>
                    <button onclick="deleteItem(<?php echo $item['id']; ?>)" class="btn btn-sm btn-icon" style="background:#FEE2E2;color:#DC2626;"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($items)): ?>
              <tr><td colspan="8" class="text-center text-gray-400 py-10">No menu items found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══ ADD ITEM MODAL ═══ -->
<div id="add-modal" class="modal-overlay">
  <div class="modal-box" style="max-width:520px">
    <div class="p-5 border-b flex items-center justify-between">
      <h2 class="font-heading font-bold text-lg">Add Menu Item</h2>
      <button onclick="closeModal()" class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    <div class="p-5 space-y-4">
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Item Name *</label>
        <input id="f-name" type="text" placeholder="e.g. Margherita Pizza" class="input-field mt-1 text-sm" /></div>
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Description</label>
        <textarea id="f-desc" rows="2" placeholder="Short description..." class="input-field mt-1 text-sm" style="resize:none"></textarea></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Restaurant *</label>
          <select id="f-restaurant" class="input-field mt-1 text-sm">
            <option value="">-- Select --</option>
            <?php foreach ($restaurants as $r): ?>
            <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['name']); ?></option>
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
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Price (cents) *</label>
          <input id="f-price" type="number" min="1" placeholder="1299" class="input-field mt-1 text-sm" /></div>
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Discount Price (cents)</label>
          <input id="f-discount" type="number" min="0" placeholder="Optional" class="input-field mt-1 text-sm" /></div>
      </div>
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Image (optional)</label>
        <input id="f-image" type="file" accept="image/*" class="input-field mt-1 text-sm" /></div>
      <button onclick="addItem()" class="btn btn-primary w-full mt-2"><i data-lucide="plus" class="w-4 h-4"></i> Create Item</button>
    </div>
  </div>
</div>

<script>
lucide.createIcons();

function openModal() { document.getElementById('add-modal').classList.add('open'); }
function closeModal() { document.getElementById('add-modal').classList.remove('open'); }
document.getElementById('add-modal').addEventListener('click', function(e) { if (e.target === this) closeModal(); });

function searchItems(q) {
  document.querySelectorAll('.item-row').forEach(r => {
    r.style.display = r.dataset.name.includes(q.toLowerCase()) ? '' : 'none';
  });
}

function addItem() {
  const name = document.getElementById('f-name').value.trim();
  const restaurant = document.getElementById('f-restaurant').value;
  const price = document.getElementById('f-price').value;
  if (!name || !restaurant || !price) { alert('Name, Restaurant, and Price are required.'); return; }

  let fd = new FormData();
  fd.append('action', 'add_menu_item');
  fd.append('name', name);
  fd.append('description', document.getElementById('f-desc').value.trim());
  fd.append('restaurant_id', restaurant);
  fd.append('category_id', document.getElementById('f-category').value);
  fd.append('price', price);
  fd.append('discount_price', document.getElementById('f-discount').value || '');
  
  const fileInput = document.getElementById('f-image');
  if (fileInput.files.length > 0) {
    fd.append('image', fileInput.files[0]);
  }

  fetch('../api/admin-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if (res.success) location.reload();
      else alert(res.message || 'Error');
    });
}

function toggleItem(id, newStatus) {
  let fd = new FormData();
  fd.append('action', 'toggle_menu_item');
  fd.append('id', id);
  fd.append('is_available', newStatus);
  fetch('../api/admin-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if (res.success) location.reload();
      else alert(res.message || 'Error');
    });
}

function deleteItem(id) {
  if (!confirm('Delete this menu item?')) return;
  let fd = new FormData();
  fd.append('action', 'delete_menu_item');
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
