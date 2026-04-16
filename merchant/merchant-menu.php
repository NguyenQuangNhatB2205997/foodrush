<?php
/**
 * merchant/merchant-menu.php
 * Module quản lý thực đơn dành riêng cho Merchant.
 * Chỉ cho phép thao tác trên các Menu Items thuộc nhà hàng của Merchant đang đăng nhập.
 */
require_once '../includes/db-connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Merchant') {
    header("Location: ../auth.php");
    exit;
}

$merchant_id = $_SESSION['user_id'];
$merchant_name = $_SESSION['user_name'];

// Lấy ID nhà hàng của Merchant
$res_query = mysqli_query($conn, "SELECT id, name, is_open, category_id FROM restaurants WHERE owner_id = $merchant_id LIMIT 1");
$restaurant = mysqli_fetch_assoc($res_query);

if (!$restaurant) {
    die("Error: No restaurant linked to your merchant account.");
}

$rest_id = $restaurant['id'];
$is_open = $restaurant['is_open'];

// Thống kê items
$stats_q = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total,
        SUM(IF(is_available = 1, 1, 0)) as active,
        SUM(IF(discount_price IS NOT NULL, 1, 0)) as on_sale
    FROM menu_items 
    WHERE restaurant_id = $rest_id
");
$stats = mysqli_fetch_assoc($stats_q);

// Lấy danh sách menu items
$items = [];
$iq = mysqli_query($conn, "
    SELECT mi.*, c.name as category_name
    FROM menu_items mi
    LEFT JOIN categories c ON mi.category_id = c.id
    WHERE mi.restaurant_id = $rest_id
    ORDER BY mi.id DESC
");
while ($row = mysqli_fetch_assoc($iq)) {
    $items[] = $row;
}

// Lấy list danh mục cho dropdown Add/Edit form
$categories = [];
$cq = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
while ($c = mysqli_fetch_assoc($cq)) {
    $categories[] = $c;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Menu Management | Merchant | FoodRush</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config={theme:{extend:{colors:{primary:{DEFAULT:'#FF4D24'},secondary:'#1A1A1A'},fontFamily:{sans:['Inter','sans-serif'],heading:['Poppins','sans-serif']}}}}</script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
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
        <div class="font-heading font-bold text-sm leading-tight"><?php echo htmlspecialchars($restaurant['name']); ?></div>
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
    <a href="merchant-dashboard.php" class="relative py-3 font-medium text-sm text-gray-500 hover:text-gray-800 transition-colors">
      Dashboard
    </a>
    <a href="merchant-menu.php" class="relative py-3 font-semibold text-sm text-primary">
      Menu Management
      <div class="absolute bottom-0 left-0 w-full h-0.5 bg-primary rounded-t-full"></div>
    </a>
    <a href="merchant-reviews.php" class="relative py-3 font-medium text-sm text-gray-500 hover:text-gray-800 transition-colors">
      Customer Reviews
    </a>
  </div>
</nav>

<div class="container-app py-6 space-y-6">

  <!-- Header -->
  <div class="flex items-center justify-between">
    <div>
      <h1 class="font-heading font-bold text-xl">Manage Menu Items</h1>
      <p class="text-sm text-gray-500">Add, edit, or toggle availability of your menu offerings.</p>
    </div>
    <button onclick="openModal('add')" class="btn btn-primary btn-sm flex items-center gap-1.5 shadow-md shadow-primary/20">
      <i data-lucide="plus" class="w-4 h-4"></i> Add New Item
    </button>
  </div>

  <!-- KPI Cards -->
  <div class="grid grid-cols-3 gap-4">
    <div class="card p-4 flex items-center gap-3 border-l-4 border-l-gray-300">
      <div class="icon-wrap bg-gray-100"><i data-lucide="layers" class="w-5 h-5 text-gray-500"></i></div>
      <div><div class="text-xs text-gray-500 font-semibold uppercase">Total Items</div><div class="font-heading font-black text-xl leading-tight"><?php echo (int)($stats['total'] ?? 0); ?></div></div>
    </div>
    <div class="card p-4 flex items-center gap-3 border-l-4 border-l-green-400">
      <div class="icon-wrap bg-green-50"><i data-lucide="check-circle" class="w-5 h-5 text-green-500"></i></div>
      <div><div class="text-xs text-gray-500 font-semibold uppercase">In Stock</div><div class="font-heading font-black text-xl leading-tight"><?php echo (int)($stats['active'] ?? 0); ?></div></div>
    </div>
    <div class="card p-4 flex items-center gap-3 border-l-4 border-l-amber-400">
      <div class="icon-wrap bg-amber-50"><i data-lucide="tag" class="w-5 h-5 text-amber-500"></i></div>
      <div><div class="text-xs text-gray-500 font-semibold uppercase">On Sale</div><div class="font-heading font-black text-xl leading-tight"><?php echo (int)($stats['on_sale'] ?? 0); ?></div></div>
    </div>
  </div>

  <!-- Menu List -->
  <div class="card overflow-hidden">
    <div class="overflow-x-auto">
      <table class="data-table w-full">
        <thead class="bg-gray-50 border-b border-gray-100">
          <tr>
            <th class="py-3 px-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Item Details</th>
            <th class="py-3 px-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Category</th>
            <th class="py-3 px-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Price</th>
            <th class="py-3 px-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Stock Status</th>
            <th class="py-3 px-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 bg-white">
          <?php if(empty($items)): ?>
            <tr><td colspan="5" class="py-12 text-center text-gray-400">No menu items found. Click 'Add New Item' to begin.</td></tr>
          <?php else: ?>
            <?php foreach($items as $i): 
               $img = $i['image_url'];
               if (empty($img)) {
                   $img = getFallbackBanner($restaurant['category_id'] ?? 1) . '?w=100&h=100&fit=crop';
               } elseif (!preg_match('/^https?:\/\//', $img)) {
                   $img = '../uploads/' . htmlspecialchars($img);
               }
            ?>
            <tr class="hover:bg-gray-50 transition-colors">
              <td class="py-3 px-4">
                <div class="flex items-center gap-3">
                  <img src="<?php echo $img; ?>" class="w-12 h-12 rounded-xl object-cover border border-gray-100 flex-shrink-0" alt="Item Image" />
                  <div class="min-w-0">
                    <div class="font-semibold text-sm truncate"><?php echo htmlspecialchars($i['name']); ?></div>
                    <div class="text-xs text-gray-400 mt-0.5 truncate max-w-[200px]"><?php echo htmlspecialchars($i['description']); ?></div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-4">
                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-600 border border-gray-200">
                  <?php echo htmlspecialchars($i['category_name'] ?? 'Uncategorized'); ?>
                </span>
              </td>
              <td class="py-3 px-4">
                <div class="text-sm font-bold <?php echo $i['discount_price'] ? 'line-through text-gray-400 text-xs' : 'text-gray-900'; ?>">
                  $<?php echo number_format($i['price']/100, 2); ?>
                </div>
                <?php if($i['discount_price']): ?>
                <div class="text-sm font-bold text-green-600 mt-0.5">
                  $<?php echo number_format($i['discount_price']/100, 2); ?>
                </div>
                <?php endif; ?>
              </td>
              <td class="py-3 px-4 text-center">
                 <label class="toggle inline-block">
                    <input type="checkbox" <?php echo $i['is_available'] ? 'checked' : ''; ?> onchange="toggleItemStatus(<?php echo $i['id']; ?>, this.checked)" />
                    <span class="toggle-slider"></span>
                 </label>
              </td>
              <td class="py-3 px-4 text-right">
                <div class="flex items-center justify-end gap-1.5">
                  <button class="btn btn-icon btn-sm btn-ghost hover:text-primary transition-colors text-gray-400"
                          onclick="openModal('edit', <?php echo htmlspecialchars(json_encode([
                             'id' => $i['id'],
                             'name' => $i['name'],
                             'description' => $i['description'],
                             'price' => $i['price'],
                             'discount_price' => $i['discount_price'],
                             'category_id' => $i['category_id']
                          ])); ?>)" title="Edit">
                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                  </button>
                  <button class="btn btn-icon btn-sm" style="background:#FEE2E2;color:#DC2626;" onclick="deleteItem(<?php echo $i['id']; ?>)" title="Delete">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                  </button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ==================== MENU ITEM MODAL ==================== -->
<div id="item-modal" class="modal-overlay">
  <div class="modal-box" style="max-width: 500px;">
    <div class="flex items-center justify-between p-5 border-b border-gray-100 bg-gray-50/50 rounded-t-2xl">
      <h3 class="font-heading font-bold text-lg" id="modal-title">Add New Item</h3>
      <button type="button" onclick="closeModal()" class="w-8 h-8 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:text-black transition">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    
    <div class="p-5">
      <form id="item-form" onsubmit="handleFormSubmit(event)">
        <input type="hidden" id="f-id" name="id" value="" />
        
        <div class="space-y-4">
          <!-- Tên món & Danh mục -->
          <div class="grid grid-cols-2 gap-4">
            <div class="col-span-2 sm:col-span-1">
              <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Item Name <span class="text-red-500">*</span></label>
              <input type="text" id="f-name" name="name" class="input-field mt-1.5" placeholder="e.g. Pepperoni Pizza" required />
            </div>
            <div class="col-span-2 sm:col-span-1">
              <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Category</label>
              <select id="f-category" name="category_id" class="input-field mt-1.5">
                <option value="">-- Optional --</option>
                <?php foreach($categories as $cat): ?>
                  <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Description -->
          <div>
            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Description</label>
            <textarea id="f-desc" name="description" rows="2" class="input-field mt-1.5 resize-none py-2" placeholder="Brief and tasty description..."></textarea>
          </div>

          <!-- Prices -->
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Price (cents) <span class="text-red-500">*</span></label>
              <input type="number" id="f-price" name="price" min="0" step="1" class="input-field mt-1.5" placeholder="e.g. 1599 for $15.99" required />
            </div>
            <div>
              <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Discount Price</label>
              <input type="number" id="f-discount" name="discount_price" min="0" step="1" class="input-field mt-1.5" placeholder="Leave empty if none" />
            </div>
          </div>

          <!-- Image Upload -->
          <div>
            <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Image Thumbnail</label>
            <label for="f-image" class="mt-1.5 flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 hover:border-primary transition-colors">
              <div class="flex flex-col items-center justify-center pt-5 pb-6 text-gray-400">
                <i data-lucide="upload-cloud" class="w-6 h-6 mb-2"></i>
                <p class="text-xs font-medium" id="f-image-label">Click to upload image (JPG/PNG)</p>
              </div>
              <input id="f-image" type="file" name="image" class="hidden" accept="image/*" onchange="updateFileName(this)" />
            </label>
          </div>
        </div>

        <!-- Actions -->
        <div class="pt-5 mt-5 border-t border-gray-100 flex gap-3 justify-end">
          <button type="button" class="btn btn-ghost border border-gray-200 text-gray-600 text-sm" onclick="closeModal()">Cancel</button>
          <button type="submit" class="btn btn-primary text-sm shadow-md flex gap-2">
            <i data-lucide="save" class="w-4 h-4"></i> Save Item
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
lucide.createIcons();

let currentMode = 'add'; // 'add' or 'edit'

function openModal(mode, data = null) {
  currentMode = mode;
  const modal = document.getElementById('item-modal');
  const form = document.getElementById('item-form');
  
  // Xóa form
  form.reset();
  document.getElementById('f-id').value = '';
  document.getElementById('f-image-label').textContent = 'Click to upload image (JPG/PNG)';
  
  if (mode === 'add') {
    document.getElementById('modal-title').textContent = 'Add New Menu Item';
  } else if (mode === 'edit' && data) {
    document.getElementById('modal-title').textContent = 'Edit Menu Item';
    document.getElementById('f-id').value = data.id;
    document.getElementById('f-name').value = data.name;
    document.getElementById('f-category').value = data.category_id || '';
    document.getElementById('f-desc').value = data.description || '';
    document.getElementById('f-price').value = data.price;
    document.getElementById('f-discount').value = data.discount_price || '';
  }

  modal.classList.add('open');
}

function closeModal() {
  document.getElementById('item-modal').classList.remove('open');
}

function updateFileName(input) {
  const lbl = document.getElementById('f-image-label');
  if (input.files && input.files[0]) {
    lbl.textContent = input.files[0].name;
    lbl.classList.replace('text-gray-400', 'text-primary');
  } else {
    lbl.textContent = 'Click to upload image (JPG/PNG)';
    lbl.classList.replace('text-primary', 'text-gray-400');
  }
}

// ── Xử lý lưu form ──
function handleFormSubmit(e) {
  e.preventDefault();
  const form = document.getElementById('item-form');
  const fd = new FormData(form);
  
  // Xác định action: add hoặc edit
  fd.append('action', currentMode === 'add' ? 'create_item' : 'update_item');

  fetch('../api/merchant-menu-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if(res.success) {
        location.reload();
      } else {
        alert("Error: " + (res.message || "Something went wrong."));
      }
    }).catch(err => {
      alert("Network error. Please try again.");
      console.error(err);
    });
}

// ── Bật/tắt trạng thái món ──
function toggleItemStatus(id, isAvailable) {
  let fd = new FormData();
  fd.append('action', 'toggle_availability');
  fd.append('id', id);
  fd.append('is_available', isAvailable ? 1 : 0);
  
  fetch('../api/merchant-menu-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if(!res.success) {
        alert("Error: " + res.message);
        // Có thể reload để reset trạng thái UI
        location.reload();
      }
    });
}

// ── Xóa món ăn ──
function deleteItem(id) {
  if(!confirm("Are you sure you want to delete this item? This action cannot be undone.")) return;
  
  let fd = new FormData();
  fd.append('action', 'delete_item');
  fd.append('id', id);
  
  fetch('../api/merchant-menu-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if(res.success) {
        location.reload();
      } else {
        alert("Error: " + res.message);
      }
    });
}

// Global store toggle cho navbar (dùng giống dashboard)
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
</script>
</body>
</html>
