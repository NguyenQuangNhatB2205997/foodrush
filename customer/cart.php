<?php
/**
 * customer/cart.php — Trang Giỏ hàng trung gian
 * Hiển thị danh sách món trong $_SESSION['cart']
 * AJAX tăng/giảm/xóa qua api/cart-action.php
 */
require_once '../includes/db-connect.php';

$cart = $_SESSION['cart'] ?? [];
$cart_restaurant_id = $_SESSION['cart_restaurant_id'] ?? 0;

// Lấy thông tin nhà hàng (tên, phí ship) nếu giỏ hàng không trống
$restaurant = null;
$delivery_fee = 0;
if ($cart_restaurant_id) {
    $rq = mysqli_query($conn, "SELECT * FROM restaurants WHERE id = " . intval($cart_restaurant_id));
    $restaurant = mysqli_fetch_assoc($rq);
    $delivery_fee = $restaurant ? intval($restaurant['delivery_fee']) : 0;
}

// Tính subtotal (cart lưu price dạng dollars)
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['qty'];
}
$total = $subtotal + ($delivery_fee / 100);
$item_count = array_sum(array_column($cart, 'qty'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Your Cart | FoodRush</title>
  <meta name="description" content="Review your FoodRush cart before checkout." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary:   { DEFAULT: '#FF4D24', light: '#FF6B4A', dark: '#E03D18' },
            secondary: '#1A1A1A',
          },
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
            heading: ['Poppins', 'sans-serif'],
          },
        }
      }
    }
  </script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-[#F8F9FA]">

<!-- ══════ NAVBAR ══════ -->
<nav class="navbar" id="navbar">
  <div class="container-app flex items-center gap-3 h-[68px]">
    <a href="../index.php" class="btn btn-ghost btn-icon">
      <i data-lucide="arrow-left" class="w-5 h-5"></i>
    </a>
    <h1 class="font-heading font-bold text-lg flex items-center gap-2">
      <i data-lucide="shopping-bag" class="w-5 h-5 text-primary"></i>
      Your Cart
      <span id="header-count" class="text-sm font-normal text-gray-400">(<?php echo $item_count; ?> items)</span>
    </h1>
    <?php if (!empty($cart)): ?>
    <button onclick="clearCart()" class="ml-auto btn btn-ghost btn-sm text-red-500 hover:text-red-700 gap-1">
      <i data-lucide="trash-2" class="w-4 h-4"></i>
      <span class="hidden sm:inline">Clear all</span>
    </button>
    <?php endif; ?>
  </div>
</nav>

<div class="container-app py-6 max-w-3xl">

  <!-- ══════ EMPTY STATE ══════ -->
  <div id="empty-state" class="<?php echo empty($cart) ? '' : 'hidden'; ?>">
    <div class="card p-10 text-center">
      <div class="w-24 h-24 mx-auto mb-5 rounded-3xl bg-primary/10 flex items-center justify-center">
        <i data-lucide="shopping-basket" class="w-12 h-12 text-primary/40"></i>
      </div>
      <h2 class="font-heading font-bold text-xl mb-2">Your cart is empty</h2>
      <p class="text-gray-500 text-sm mb-6 max-w-xs mx-auto">
        Looks like you haven't added any delicious items yet. Browse our top-rated restaurants to get started!
      </p>
      <a href="../index.php" class="btn btn-primary btn-lg inline-flex gap-2">
        <i data-lucide="search" class="w-4 h-4"></i>
        Browse Restaurants
      </a>
    </div>
  </div>

  <!-- ══════ CART CONTENT ══════ -->
  <div id="cart-content" class="<?php echo empty($cart) ? 'hidden' : ''; ?> space-y-5">

    <!-- Restaurant info -->
    <?php if ($restaurant): ?>
    <div class="card p-4 flex items-center gap-3">
      <img src="<?php echo htmlspecialchars($restaurant['logo_url'] ?: 'https://api.dicebear.com/7.x/shapes/svg?seed='.$restaurant['id'].'&backgroundColor=FF4D24'); ?>"
           class="w-12 h-12 rounded-xl" alt="Logo" />
      <div class="flex-1 min-w-0">
        <div class="font-heading font-bold"><?php echo htmlspecialchars($restaurant['name']); ?></div>
        <div class="text-xs text-gray-500 flex items-center gap-2 mt-0.5">
          <span class="flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> <?php echo htmlspecialchars($restaurant['delivery_time']); ?> min</span>
          <span>&middot;</span>
          <span class="<?php echo $delivery_fee == 0 ? 'text-green-600 font-semibold' : ''; ?>">
            <?php echo $delivery_fee == 0 ? 'Free delivery' : '$'.number_format($delivery_fee/100, 2).' delivery'; ?>
          </span>
        </div>
      </div>
      <a href="restaurant.php?id=<?php echo $restaurant['id']; ?>" class="btn btn-ghost btn-sm border border-gray-200 text-xs gap-1">
        <i data-lucide="plus" class="w-3.5 h-3.5"></i> Add more
      </a>
    </div>
    <?php endif; ?>

    <!-- Cart items list -->
    <div class="card overflow-hidden">
      <div class="p-4 border-b border-gray-100">
        <h2 class="font-heading font-bold text-base flex items-center gap-2">
          <i data-lucide="list" class="w-4 h-4 text-primary"></i>
          Order Items
        </h2>
      </div>
      <ul id="cart-items" class="divide-y divide-gray-100">
        <?php foreach ($cart as $idx => $item):
          $img_url = '';
          // Lấy ảnh món từ DB
          $mq = mysqli_query($conn, "SELECT image_url FROM menu_items WHERE id = " . intval($item['item_id']));
          $mi = mysqli_fetch_assoc($mq);
          if ($mi && !empty($mi['image_url'])) {
            if (strpos($mi['image_url'], 'http') === 0) {
              $img_url = htmlspecialchars($mi['image_url']);
            } else {
              $img_url = '../uploads/' . htmlspecialchars($mi['image_url']);
            }
          } else {
            $img_url = 'https://images.unsplash.com/photo-1574071318508-1cdbab80d002?w=120&h=120&fit=crop';
          }
          $line_total = $item['price'] * $item['qty'];
        ?>
        <li class="cart-item p-4 flex items-center gap-4" data-index="<?php echo $idx; ?>">
          <!-- Thumbnail -->
          <img src="<?php echo $img_url; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>"
               class="w-16 h-16 rounded-xl object-cover flex-shrink-0" />
          
          <!-- Info -->
          <div class="flex-1 min-w-0">
            <h3 class="font-semibold text-sm truncate"><?php echo htmlspecialchars($item['name']); ?></h3>
            <div class="text-primary font-bold text-sm mt-0.5">$<?php echo number_format($item['price'], 2); ?></div>
          </div>

          <!-- Qty controls -->
          <div class="flex items-center gap-1 flex-shrink-0">
            <button onclick="updateQty(<?php echo $idx; ?>, -1)"
                    class="w-8 h-8 rounded-lg border-2 border-gray-200 flex items-center justify-center text-gray-500 hover:border-primary hover:text-primary transition-colors font-bold text-lg">
              &minus;
            </button>
            <span class="item-qty w-8 text-center font-bold text-sm"><?php echo $item['qty']; ?></span>
            <button onclick="updateQty(<?php echo $idx; ?>, 1)"
                    class="w-8 h-8 rounded-lg border-2 border-primary bg-primary/5 flex items-center justify-center text-primary hover:bg-primary hover:text-white transition-colors font-bold text-lg">
              +
            </button>
          </div>

          <!-- Line total -->
          <div class="w-20 text-right flex-shrink-0">
            <div class="item-total font-heading font-bold text-primary">$<?php echo number_format($line_total, 2); ?></div>
          </div>

          <!-- Delete -->
          <button onclick="removeItem(<?php echo $idx; ?>)"
                  class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:bg-red-50 hover:text-red-500 transition-colors flex-shrink-0">
            <i data-lucide="trash-2" class="w-4 h-4"></i>
          </button>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <!-- Order Summary -->
    <div class="card p-5">
      <h2 class="font-heading font-bold text-base mb-4 flex items-center gap-2">
        <i data-lucide="receipt" class="w-4 h-4 text-primary"></i>
        Order Summary
      </h2>
      <div class="space-y-3 text-sm">
        <div class="flex justify-between text-gray-600">
          <span>Subtotal (<span id="sum-count"><?php echo $item_count; ?></span> items)</span>
          <span id="sum-subtotal" class="font-semibold">$<?php echo number_format($subtotal, 2); ?></span>
        </div>
        <div class="flex justify-between text-gray-600">
          <span>Delivery fee</span>
          <span id="sum-fee" class="<?php echo $delivery_fee == 0 ? 'text-green-600 font-semibold' : 'font-semibold'; ?>">
            <?php echo $delivery_fee == 0 ? 'Free' : '$'.number_format($delivery_fee/100, 2); ?>
          </span>
        </div>
        <div class="border-t border-gray-100 pt-3 flex justify-between font-bold text-base">
          <span>Total</span>
          <span id="sum-total" class="text-primary font-heading text-lg">$<?php echo number_format($total, 2); ?></span>
        </div>
      </div>

      <a href="checkout.php" id="checkout-btn"
         class="btn btn-primary w-full btn-lg mt-5 gap-2 justify-center text-base">
        Proceed to Checkout
        <i data-lucide="arrow-right" class="w-5 h-5"></i>
      </a>

      <a href="../index.php"
         class="block text-center text-sm text-gray-500 hover:text-primary mt-3 transition-colors">
        <i data-lucide="arrow-left" class="w-3.5 h-3.5 inline"></i>
        Continue shopping
      </a>
    </div>

  </div><!-- /cart-content -->
</div>

<!-- ══════ MOBILE BOTTOM NAV ══════ -->
<nav class="bottom-nav">
  <a href="../index.php" class="bottom-nav-item" id="bnav-home">
    <i data-lucide="home" class="nav-icon"></i><span>Home</span>
  </a>
  <a href="history-reviews.php" class="bottom-nav-item" id="bnav-orders">
    <i data-lucide="package" class="nav-icon"></i><span>Orders</span>
  </a>
  <a href="cart.php" class="bottom-nav-item active" id="bnav-cart" style="color:var(--primary)">
    <i data-lucide="shopping-bag" class="nav-icon" style="color:var(--primary)"></i>
    <span style="color:var(--primary)">Cart</span>
  </a>
  <a href="profile.php" class="bottom-nav-item" id="bnav-profile">
    <i data-lucide="user" class="nav-icon"></i><span>Profile</span>
  </a>
</nav>

<script>
lucide.createIcons();

const DELIVERY_FEE = <?php echo $delivery_fee; ?> / 100; // chuyển cents → dollars

// ══════════════════════════════════════════
//  AJAX Cart Operations
// ══════════════════════════════════════════

// Gọi API cập nhật cart
function cartAPI(action, data = {}) {
  const fd = new FormData();
  fd.append('action', action);
  for (const [k, v] of Object.entries(data)) fd.append(k, v);

  return fetch('../api/cart-action.php', { method: 'POST', body: fd })
    .then(r => r.json());
}

// ── Tăng / Giảm số lượng ──
function updateQty(index, delta) {
  cartAPI('update', { index, delta }).then(res => {
    if (res.success) refreshUI(res.cart);
  });
}

// ── Xóa 1 món ──
function removeItem(index) {
  // Đặt qty về 0 bằng cách trừ qty hiện tại
  const item = document.querySelector(`.cart-item[data-index="${index}"]`);
  const currentQty = parseInt(item?.querySelector('.item-qty')?.textContent || 1);
  cartAPI('update', { index, delta: -currentQty }).then(res => {
    if (res.success) refreshUI(res.cart);
  });
}

// ── Xóa toàn bộ giỏ hàng ──
function clearCart() {
  if (!confirm('Clear all items from your cart?')) return;
  cartAPI('clear').then(res => {
    if (res.success) refreshUI([]);
  });
}

// ══════════════════════════════════════════
//  Re-render UI sau khi cart thay đổi
// ══════════════════════════════════════════
function refreshUI(cart) {
  const emptyState   = document.getElementById('empty-state');
  const cartContent  = document.getElementById('cart-content');
  const itemsList    = document.getElementById('cart-items');
  const headerCount  = document.getElementById('header-count');

  // Nếu giỏ trống → hiện empty state
  if (!cart || cart.length === 0) {
    cartContent.classList.add('hidden');
    emptyState.classList.remove('hidden');
    headerCount.textContent = '(0 items)';
    return;
  }

  emptyState.classList.add('hidden');
  cartContent.classList.remove('hidden');

  // Render lại danh sách items
  itemsList.innerHTML = cart.map((item, idx) => {
    const lineTotal = (item.price * item.qty).toFixed(2);
    return `
      <li class="cart-item p-4 flex items-center gap-4" data-index="${idx}">
        <div class="w-16 h-16 rounded-xl bg-gray-100 flex items-center justify-center flex-shrink-0">
          <i data-lucide="utensils" class="w-6 h-6 text-gray-300"></i>
        </div>
        <div class="flex-1 min-w-0">
          <h3 class="font-semibold text-sm truncate">${item.name}</h3>
          <div class="text-primary font-bold text-sm mt-0.5">$${Number(item.price).toFixed(2)}</div>
        </div>
        <div class="flex items-center gap-1 flex-shrink-0">
          <button onclick="updateQty(${idx}, -1)"
                  class="w-8 h-8 rounded-lg border-2 border-gray-200 flex items-center justify-center text-gray-500 hover:border-primary hover:text-primary transition-colors font-bold text-lg">&minus;</button>
          <span class="item-qty w-8 text-center font-bold text-sm">${item.qty}</span>
          <button onclick="updateQty(${idx}, 1)"
                  class="w-8 h-8 rounded-lg border-2 border-primary bg-primary/5 flex items-center justify-center text-primary hover:bg-primary hover:text-white transition-colors font-bold text-lg">+</button>
        </div>
        <div class="w-20 text-right flex-shrink-0">
          <div class="item-total font-heading font-bold text-primary">$${lineTotal}</div>
        </div>
        <button onclick="removeItem(${idx})"
                class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:bg-red-50 hover:text-red-500 transition-colors flex-shrink-0">
          <i data-lucide="trash-2" class="w-4 h-4"></i>
        </button>
      </li>
    `;
  }).join('');

  // Cập nhật summary
  const itemCount = cart.reduce((s, i) => s + Number(i.qty), 0);
  const subtotal  = cart.reduce((s, i) => s + Number(i.price) * Number(i.qty), 0);
  const total     = subtotal + DELIVERY_FEE;

  headerCount.textContent = `(${itemCount} items)`;
  document.getElementById('sum-count').textContent = itemCount;
  document.getElementById('sum-subtotal').textContent = '$' + subtotal.toFixed(2);
  document.getElementById('sum-total').textContent = '$' + total.toFixed(2);

  // Re-init Lucide icons cho nội dung mới
  lucide.createIcons();
}
</script>
</body>
</html>
