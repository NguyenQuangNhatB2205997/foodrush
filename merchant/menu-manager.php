<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Merchant') {
    header("Location: ../auth.php");
    exit;
}
$merchant_id = $_SESSION['user_id'];
// Get merchant's first restaurant
$res_query = mysqli_query($conn, "SELECT id FROM restaurants WHERE owner_id = $merchant_id LIMIT 1");
$restaurant = mysqli_fetch_assoc($res_query);
$restaurant_id = $restaurant ? $restaurant['id'] : 0;

$menu_items = [];
if ($restaurant_id) {
    $item_query = mysqli_query($conn, "SELECT m.*, c.name as cat_name FROM menu_items m LEFT JOIN categories c ON m.category_id = c.id WHERE m.restaurant_id = $restaurant_id ORDER BY m.id DESC");
    while($row = mysqli_fetch_assoc($item_query)) {
        $menu_items[] = [
            'id' => $row['id'],
            'name' => htmlspecialchars($row['name']),
            'desc' => htmlspecialchars($row['description']),
            'cat' => htmlspecialchars($row['cat_name'] ?? 'Popular'),
            'category_id' => $row['category_id'],
            'price' => floatval($row['price']/100),
            'disc' => $row['discount_price'] ? floatval($row['discount_price']/100) : null,
            'avail' => $row['is_available'] == 1,
            'img' => $row['image_url'] ? '../uploads/'.htmlspecialchars($row['image_url']) : 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=60&h=60&fit=crop'
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Menu Manager | FoodRush Merchant</title>
  <meta name="description" content="Manage your restaurant menu â€” edit prices, descriptions and toggle item availability." />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config={theme:{extend:{colors:{primary:{DEFAULT:'#FF4D24'},secondary:'#1A1A1A'},fontFamily:{sans:['Inter','sans-serif'],heading:['Poppins','sans-serif']}}}}</script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-[#F8F9FA]">
<nav class="navbar">
  <div class="container-app flex items-center justify-between h-[68px]">
    <div class="flex items-center gap-3">
      <a href="merchant-dashboard.php" class="btn btn-ghost btn-icon"><i data-lucide="arrow-left" class="w-5 h-5"></i></a>
      <h1 class="font-heading font-bold text-lg">Menu Manager</h1>
    </div>
    <button onclick="openAddModal()" class="btn btn-primary btn-sm">
      <i data-lucide="plus" class="w-4 h-4"></i> Add Item
    </button>
  </div>
</nav>

<div class="container-app py-6">
  <!-- Search & Filter -->
  <div class="flex flex-col sm:flex-row gap-3 mb-6">
    <div class="relative flex-1">
      <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-4 h-4"></i>
      <input type="text" placeholder="Search menu items&hellip;" class="input-field pl-9 text-sm" oninput="filterMenu(this.value)" />
    </div>
    <select class="input-field text-sm w-full sm:w-44" onchange="filterCategory(this.value)">
      <option value="">All Categories</option>
      <option value="Popular">Popular</option>
      <option value="Starters">Starters</option>
      <option value="Mains">Mains</option>
      <option value="Drinks">Drinks</option>
    </select>
    <select class="input-field text-sm w-full sm:w-40">
      <option>All Status</option>
      <option>In Stock</option>
      <option>Out of Stock</option>
    </select>
  </div>

  <!-- Table -->
  <div class="card overflow-x-auto">
    <table class="data-table" id="menu-table">
      <thead>
        <tr>
          <th>Item</th>
          <th>Category</th>
          <th>Price</th>
          <th>Discount</th>
          <th>Stock</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="menu-body">
        <!-- JS Rendered -->
      </tbody>
    </table>
  </div>
</div>

<!-- Edit Modal -->
<div id="edit-modal" class="modal-overlay">
  <div class="modal-box p-6" style="border-radius:20px">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-heading font-bold text-lg" id="modal-title">Edit Item</h2>
      <button onclick="closeEditModal()" class="btn btn-ghost btn-icon"><i data-lucide="x" class="w-5 h-5"></i></button>
    </div>
    <div class="space-y-3">
      <input type="hidden" id="e-id" value="" />
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Item Name</label>
        <input id="e-name" type="text" class="input-field mt-1 text-sm" /></div>
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Image Upload</label>
        <input id="e-img" type="file" accept="image/*" class="input-field mt-1 text-sm p-1" /></div>
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Description</label>
        <textarea id="e-desc" rows="2" class="input-field mt-1 text-sm"></textarea></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Price ($)</label>
          <input id="e-price" type="number" step="0.01" class="input-field mt-1 text-sm" /></div>
        <div><label class="text-xs font-semibold text-gray-500 uppercase">Discount ($)</label>
          <input id="e-disc" type="number" step="0.01" placeholder="0.00" class="input-field mt-1 text-sm" /></div>
      </div>
      <div><label class="text-xs font-semibold text-gray-500 uppercase">Category</label>
        <select id="e-cat" class="input-field mt-1 text-sm">
          <option>Popular</option><option>Starters</option><option>Mains</option><option>Drinks</option>
        </select></div>
    </div>
    <div class="flex gap-3 mt-5">
      <button onclick="closeEditModal()" class="btn btn-ghost flex-1 border border-gray-200">Cancel</button>
      <button onclick="saveEdit()" class="btn btn-primary flex-1">Save Changes</button>
    </div>
  </div>
</div>

<script>
lucide.createIcons();
let editingIdx = null;
const menuItems = <?php echo json_encode($menu_items); ?>;

function renderTable(items) {
  const body = document.getElementById('menu-body');
  if (!items.length) { body.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-gray-400">No items found</td></tr>`; return; }
  body.innerHTML = items.map((item, idx) => `
    <tr class="menu-row" data-cat="${item.cat}" data-name="${item.name.toLowerCase()}">
      <td>
        <div class="flex items-center gap-3">
          <img src="${item.img}" alt="" class="w-12 h-12 rounded-xl object-cover flex-shrink-0" />
          <div>
            <div class="font-semibold text-sm">${item.name}</div>
            <div class="text-xs text-gray-400 line-clamp-1 max-w-[180px]">${item.desc}</div>
          </div>
        </div>
      </td>
      <td><span class="badge badge-neutral">${item.cat}</span></td>
      <td><span class="font-bold text-sm">$${item.price.toFixed(2)}</span></td>
      <td>${item.disc ? `<span class="font-bold text-green-600 text-sm">$${item.disc.toFixed(2)}</span>` : '<span class="text-gray-300 text-sm">â€”</span>'}</td>
      <td>
        <label class="toggle">
          <input type="checkbox" ${item.avail ? 'checked' : ''} onchange="toggleAvail(${idx}, this.checked)" />
          <span class="toggle-slider"></span>
        </label>
      </td>
      <td>
        <div class="flex items-center gap-2">
          <button onclick="openEditModal(${idx})" class="btn btn-ghost btn-sm border border-gray-200">
            <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
          </button>
          <button onclick="deleteItem(${idx})" class="btn btn-sm" style="background:#FEE2E2;color:#DC2626;">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </td>
    </tr>
  `).join('');
  lucide.createIcons();
}

renderTable(menuItems);

function filterMenu(q) {
  document.querySelectorAll('.menu-row').forEach(r => {
    r.style.display = r.dataset.name.includes(q.toLowerCase()) ? '' : 'none';
  });
}
function filterCategory(cat) {
  document.querySelectorAll('.menu-row').forEach(r => {
    r.style.display = (!cat || r.dataset.cat === cat) ? '' : 'none';
  });
}
function toggleAvail(idx, val) {
  const item = menuItems[idx];
  let fd = new FormData(); fd.append('action', 'toggle_avail'); fd.append('id', item.id); fd.append('avail', val ? 1 : 0);
  fetch('../api/menu-action.php', { method:'POST', body:fd });
  item.avail = val;
}
function deleteItem(idx) {
  if (!confirm('Delete "'+menuItems[idx].name+'"?')) return;
  const item = menuItems[idx];
  let fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
  fetch('../api/menu-action.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(res=>{
      if(res.success) { location.reload(); }
      else alert(res.message);
    });
}
function openEditModal(idx) {
  editingIdx = idx;
  const item = menuItems[idx];
  document.getElementById('modal-title').textContent = 'Edit: ' + item.name;
  document.getElementById('e-id').value = item.id;
  document.getElementById('e-name').value = item.name;
  document.getElementById('e-desc').value = item.desc;
  document.getElementById('e-price').value = item.price;
  document.getElementById('e-disc').value = item.disc || '';
  // Set correct dropdown value or fallback
  let select = document.getElementById('e-cat');
  let optionExists = [...select.options].some(o => o.text === item.cat);
  if(optionExists) select.value = [...select.options].find(o => o.text === item.cat).value;
  
  document.getElementById('e-img').value = '';
  document.getElementById('edit-modal').classList.add('open');
}
function openAddModal() {
  editingIdx = null;
  document.getElementById('modal-title').textContent = 'Add New Item';
  document.getElementById('e-id').value = '';
  document.getElementById('e-img').value = '';
  ['e-name','e-desc','e-price','e-disc'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('edit-modal').classList.add('open');
}
function closeEditModal() { document.getElementById('edit-modal').classList.remove('open'); }
function saveEdit() {
    const name = document.getElementById('e-name').value.trim();
  if (!name) { alert('Name is required'); return; }
  
  const price = parseFloat(document.getElementById('e-price').value);
  if (isNaN(price) || price <= 0) { alert('Price must be a number greater than 0'); return; }
  
  let fd = new FormData();
  fd.append('action', document.getElementById('e-id').value ? 'edit' : 'add');
  fd.append('id', document.getElementById('e-id').value);
  fd.append('name', name);
  fd.append('desc', document.getElementById('e-desc').value);
  fd.append('price', price * 100); // stored in cents
  fd.append('disc', parseFloat(document.getElementById('e-disc').value)*100 || 0);
  fd.append('cat_name', document.getElementById('e-cat').options[document.getElementById('e-cat').selectedIndex].text);
  
  let fileInput = document.getElementById('e-img');
  if(fileInput.files.length > 0) fd.append('image', fileInput.files[0]);

  fetch('../api/menu-action.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(res=>{
      if(res.success) { location.reload(); } // easiest way to sync state quickly
      else alert(res.message);
    }).catch(e=>{ alert("Error occurred"); });
}
</script>
</body>
</html>


