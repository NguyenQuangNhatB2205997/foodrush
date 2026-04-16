<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_q = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_q);

$cart = $_SESSION['cart'] ?? [];
$rest_id = $_SESSION['cart_restaurant_id'] ?? 0;

$delivery_fee = 0;
$restaurant_name = 'No Restaurant Selected';
$logo_url = 'https://api.dicebear.com/7.x/shapes/svg?seed=placeholder';

if ($rest_id > 0) {
    $res_q = mysqli_query($conn, "SELECT name, logo_url, delivery_fee FROM restaurants WHERE id = $rest_id");
    if ($res = mysqli_fetch_assoc($res_q)) {
        $restaurant_name = $res['name'];
        $logo_url = $res['logo_url'] ? '../uploads/'.$res['logo_url'] : 'https://api.dicebear.com/7.x/shapes/svg?seed='.$rest_id;
        $delivery_fee = $res['delivery_fee'] / 100;
    }
}
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['qty'];
}
$total = $subtotal + $delivery_fee;

// Lấy danh sách địa chỉ đã lưu
$addrs = [];
$addr_q = mysqli_query($conn, "SELECT * FROM saved_addresses WHERE user_id = $user_id ORDER BY is_default DESC, id ASC");
while ($a = mysqli_fetch_assoc($addr_q)) {
    $addrs[] = $a;
}

// Lấy danh sách payment methods
$payments = [];
$res_payments = mysqli_query($conn, "SELECT * FROM user_payment_methods WHERE user_id = $user_id ORDER BY is_default DESC, id ASC");
if ($res_payments) {
    while ($p = mysqli_fetch_assoc($res_payments)) {
        $payments[] = $p;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Checkout | FoodRush</title>
  <meta name="description" content="Review your order, enter your delivery address, apply vouchers and choose your payment method." />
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

  <style>
    /* ── Payment option card ── */
    .pay-card {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px 16px;
      min-height: 80px; /* NEW: Thêm chiều cao tối thiểu để bằng nhau */
      border: 1.5px solid #E5E7EB;     /* gray-200, 1.5px */
      border-radius: 14px;
      cursor: pointer;
      background: #fff;
      transition: border-color .18s, background .18s, box-shadow .18s;
      position: relative;
    }
    .pay-card:hover {
      border-color: #FF4D24;
      box-shadow: 0 0 0 3px rgba(255,77,36,.08);
    }
    .pay-card input[type="radio"] {
      position: absolute;
      opacity: 0;
      width: 0; height: 0;
      pointer-events: none;
    }
    .pay-card input[type="radio"]:checked ~ .pay-inner {
      /* inner content highlight handled via JS toggle */
    }
    /* Selected state applied via JS class */
    .pay-card.selected {
      border-color: #FF4D24;
      border-width: 2px;
      background: rgba(255,77,36,.04);
    }
    .pay-card.selected .pay-icon-wrap {
      background: rgba(255,77,36,.12);
      color: #FF4D24;
    }
    .pay-card.selected .pay-check {
      display: flex;
    }
    /* Icon wrapper */
    .pay-icon-wrap {
      width: 40px; height: 40px;
      border-radius: 10px;
      background: #F3F4F6;
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0;
      color: #6B7280;
      transition: background .18s, color .18s;
    }
    /* Check badge */
    .pay-check {
      display: none;
      position: absolute;
      top: 10px; right: 10px;
      width: 20px; height: 20px;
      background: #FF4D24;
      border-radius: 50%;
      align-items: center; justify-content: center;
    }
    .pay-check svg { width:12px; height:12px; stroke:#fff; stroke-width:3; }

    /* ── Voucher pill ── */
    .voucher-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: .75rem;
      font-weight: 600;
      cursor: pointer;
      transition: filter .15s, transform .1s;
      border: none;
    }
    .voucher-pill:hover { filter: brightness(.93); transform: translateY(-1px); }
    .voucher-pill:active { transform: translateY(0); }

    /* ── Voucher input row ── */
    .voucher-row {
      display: flex;
      gap: 8px;
    }
    .voucher-row .input-field { flex: 1; }
  </style>
</head>
<body class="bg-[#F8F9FA]">

<!-- ==================== NAVBAR ==================== -->
<nav class="navbar">
  <div class="container-app flex items-center gap-3 h-[68px]">
    <a href="cart.php" class="btn btn-ghost btn-icon" title="Go back to Cart">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
    </a>
    <h1 class="font-heading font-bold text-lg">Checkout</h1>
    <div class="ml-auto text-sm text-gray-500">Step 1 of 2</div>
  </div>
</nav>

<div class="container-app py-8 grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

  <!-- ==================== LEFT: Forms ==================== -->
  <div class="lg:col-span-2 space-y-5">

    <!-- ── Delivery Address ── -->
    <div class="card p-5">
      <h2 class="font-heading font-bold text-base mb-4 flex items-center gap-2">
        <i data-lucide="map-pin" class="w-5 h-5 text-primary"></i> Delivery Address
      </h2>
      <div class="space-y-3">
        <?php if (empty($addrs)): ?>
        <!-- Fallback: nếu chưa có địa chỉ đã lưu -->
        <label class="flex items-center gap-3 p-4 border-2 border-primary rounded-xl cursor-pointer bg-primary/5">
          <input type="radio" name="address" value="<?php echo htmlspecialchars($user['default_address'] ?? ''); ?>" checked class="accent-[#FF4D24]" />
          <div class="flex-1">
            <div class="font-semibold text-sm">Default Address</div>
            <div class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars($user['default_address'] ?? 'No address saved'); ?></div>
          </div>
        </label>
        <?php else: ?>
        <?php foreach ($addrs as $idx => $addr): ?>
        <label class="flex items-center gap-3 p-4 border-2 <?php echo $idx === 0 ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-primary'; ?> rounded-xl cursor-pointer transition">
          <input type="radio" name="address" value="<?php echo htmlspecialchars($addr['full_address']); ?>" <?php echo $idx === 0 ? 'checked' : ''; ?> class="accent-[#FF4D24]" />
          <div class="flex-1">
            <div class="font-semibold text-sm"><?php echo htmlspecialchars($addr['label']); ?></div>
            <div class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars($addr['full_address']); ?></div>
          </div>
          <?php if ($addr['is_default']): ?><span class="badge badge-primary text-xs">Default</span><?php endif; ?>
        </label>
        <?php endforeach; ?>
        <?php endif; ?>

        <button type="button" class="btn btn-ghost w-full border border-dashed border-gray-300 text-gray-500 btn-sm" onclick="toggleAddAddressForm()">
          <i data-lucide="plus" class="w-4 h-4"></i> Add New Address
        </button>

        <div id="add-address-form" class="p-4 border border-gray-200 rounded-xl bg-white hidden transition-all">
          <div class="mb-3">
            <label class="text-xs font-semibold text-gray-600 block mb-1">Label (e.g. Home, Office)</label>
            <input type="text" id="new-addr-label" class="input-field text-sm w-full" placeholder="Home" />
          </div>
          <div class="mb-3">
            <label class="text-xs font-semibold text-gray-600 block mb-1">Full Delivery Address</label>
            <input type="text" id="new-addr-full" class="input-field text-sm w-full" placeholder="123 Street Name..." />
          </div>
          <div class="flex gap-2">
            <button type="button" class="btn btn-primary btn-sm flex-1" onclick="submitNewAddress(this)">Save Address</button>
            <button type="button" class="btn btn-ghost btn-sm flex-1" onclick="toggleAddAddressForm()">Cancel</button>
          </div>
        </div>
      </div>
      <div class="mt-4">
        <label class="text-sm font-semibold text-gray-700">Delivery Note (Optional)</label>
        <input type="text" id="delivery-notes" placeholder="e.g. Ring bell twice, 3rd floor" class="input-field mt-2 text-sm" />
      </div>
    </div>

    <!-- ── Payment Method ── -->
    <!--
      FIX: Original code had <span class="text-2xl">span> — naked "span>" text
      caused by stripped emoji bytes (💵💳👛🏦). Replaced with Lucide icons
      inside a styled .pay-icon-wrap div. Selection state handled by JS toggle.
    -->
    <div class="card p-5">
      <h2 class="font-heading font-bold text-base mb-4 flex items-center gap-2">
        <i data-lucide="credit-card" class="w-5 h-5 text-primary"></i> Payment Method
      </h2>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="payment-grid">

        <!-- Cash on Delivery -->
        <div class="pay-card selected" data-method="cod" onclick="selectPayment(this)">
          <input type="radio" name="payment" value="cod" checked />
          <div class="pay-icon-wrap">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
          </div>
          <div class="flex-1 min-w-0">
            <div class="font-semibold text-sm">Cash on Delivery</div>
            <div class="text-xs text-gray-500 mt-0.5">Pay when delivered</div>
          </div>
          <!-- Check badge -->
          <span class="pay-check">
            <svg viewBox="0 0 12 12" fill="none"><polyline points="2,6 5,9 10,3"/></svg>
          </span>
        </div>

        <!-- Saved Payment Methods -->
        <?php foreach ($payments as $pay): ?>
        <div class="pay-card" data-method="saved-<?php echo $pay['id']; ?>" onclick="selectPayment(this)">
          <input type="radio" name="payment" value="<?php echo $pay['id']; ?>" />
          <div class="pay-icon-wrap">
            <?php if ($pay['type'] === 'Credit Card') {
               echo '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>';
            } else {
               echo '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>';
            } ?>
          </div>
          <div class="flex-1 min-w-0">
            <div class="font-semibold text-sm"><?php echo htmlspecialchars($pay['provider'] . ' ' . $pay['type']); ?></div>
            <div class="text-xs text-gray-500 mt-0.5 uppercase"><?php echo htmlspecialchars($pay['account_mask']); ?></div>
          </div>
          <span class="pay-check"><svg viewBox="0 0 12 12" fill="none"><polyline points="2,6 5,9 10,3"/></svg></span>
        </div>
        <?php endforeach; ?>

        <!-- Add New Method -->
        <div class="pay-card sm:col-span-2" data-method="new" onclick="selectPayment(this)">
          <input type="radio" name="payment" value="new" />
          <div class="pay-icon-wrap bg-gray-100">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
          </div>
          <div class="flex-1 min-w-0">
            <div class="font-semibold text-sm">Add New Card/Wallet</div>
            <div class="text-xs text-gray-500 mt-0.5">Save a new payment method for next time</div>
          </div>
          <span class="pay-check"><svg viewBox="0 0 12 12" fill="none"><polyline points="2,6 5,9 10,3"/></svg></span>
        </div>

        <!-- New Payment Form (Hidden by default) -->
        <div id="new-payment-form" class="col-span-1 sm:col-span-2 hidden overflow-hidden transition-all p-4 border border-gray-200 rounded-xl bg-gray-50">
          <div class="grid grid-cols-2 gap-3 mb-3">
             <div>
                <label class="text-xs text-gray-600 font-semibold mb-1 block">Type</label>
                <select id="pm-type" class="input-field w-full text-sm" onchange="toggleCheckoutPaymentType(this.value)">
                   <option value="Credit Card">Credit Card</option>
                   <option value="E-Wallet">E-Wallet</option>
                </select>
             </div>
             <div>
                <label class="text-xs text-gray-600 font-semibold mb-1 block">Provider</label>
                <select id="pm-provider" class="input-field w-full text-sm">
                   <option value="Visa">Visa</option>
                   <option value="Mastercard">Mastercard</option>
                </select>
             </div>
          </div>
          <div class="mb-3">
            <label id="pm-account-label" class="text-xs text-gray-600 font-semibold mb-1 block">Card Number</label>
            <input type="text" id="pm-account" placeholder="0000 0000 0000 0000" maxlength="19" oninput="maskNewPaymentInput(event)" class="input-field w-full text-sm font-mono" />
          </div>
          <div class="grid grid-cols-2 gap-3 mb-3" id="pm-expiry-wrap">
            <div>
              <label class="text-xs text-gray-600 font-semibold mb-1 block">Expiry Date</label>
              <input type="text" id="pm-expiry" placeholder="MM/YY" maxlength="5" oninput="maskExpiry(event)" class="input-field w-full text-sm" />
            </div>
            <div>
              <label class="text-xs text-gray-600 font-semibold mb-1 block">CVV</label>
              <input type="text" id="pm-cvv" placeholder="123" maxlength="4" class="input-field w-full text-sm" />
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- ── Voucher & Promo ── -->
    <!--
      FIX: "RUSH20 â€" 20% Off" (mojibake) → "RUSH20 &mdash; 20% Off"
      Root cause: em dash U+2014 (E2 80 94 in UTF-8) was re-encoded as Windows-1252.
      Solution: HTML entity &mdash; is pure ASCII and immune to any re-encoding.
    -->
    <div class="card p-5">
      <h2 class="font-heading font-bold text-base mb-4 flex items-center gap-2">
        <i data-lucide="tag" class="w-5 h-5 text-primary"></i> Voucher &amp; Promo
      </h2>

      <div class="voucher-row">
        <input id="voucher-input" type="text"
               placeholder="Enter voucher code (e.g. RUSH20)"
               class="input-field text-sm" />
        <button onclick="applyVoucher()" class="btn btn-primary flex-shrink-0">
          <i data-lucide="check" class="w-4 h-4"></i> Apply
        </button>
      </div>

      <div id="voucher-msg" class="text-sm mt-2 hidden"></div>

      <!-- Voucher quick-select pills -->
      <div class="mt-3 flex flex-wrap gap-2">
        <button onclick="fillVoucher('RUSH20')"
                class="voucher-pill"
                style="background:rgba(255,77,36,.1);color:#FF4D24;">
          <i data-lucide="percent" class="w-3 h-3"></i>
          RUSH20 &mdash; 20% Off
        </button>
        <button onclick="fillVoucher('FREEDELIVERY')"
                class="voucher-pill"
                style="background:rgba(22,163,74,.1);color:#16a34a;">
          <i data-lucide="truck" class="w-3 h-3"></i>
          FREEDELIVERY &mdash; Free Shipping
        </button>
        <button onclick="fillVoucher('WELCOME5')"
                class="voucher-pill"
                style="background:rgba(245,158,11,.12);color:#d97706;">
          <i data-lucide="gift" class="w-3 h-3"></i>
          WELCOME5 &mdash; $5 Off
        </button>
      </div>
    </div>

  </div><!-- end left col -->

  <!-- ==================== RIGHT: Order Summary ==================== -->
  <div class="lg:col-span-1">
    <div class="cart-panel p-5">
      <h2 class="font-heading font-bold text-base mb-4">Order Summary</h2>

      <div class="flex items-center gap-3 mb-4 p-3 bg-gray-50 rounded-xl">
        <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="" class="w-9 h-9 rounded-lg" />
        <div class="text-sm font-semibold"><?php echo htmlspecialchars($restaurant_name); ?></div>
      </div>

      <div class="space-y-2.5 text-sm">
        <?php foreach($cart as $item): ?>
        <div class="flex justify-between text-gray-600">
          <span><?php echo $item['qty']; ?>&times; <?php echo htmlspecialchars($item['name']); ?></span><span>$<?php echo number_format($item['price'] * $item['qty'], 2); ?></span>
        </div>
        <?php endforeach; ?>
        <?php if (empty($cart)): ?>
        <div class="text-gray-400">Cart is empty</div>
        <?php endif; ?>
      </div>

      <div class="mt-4 pt-4 border-t space-y-2 text-sm">
        <div class="flex justify-between text-gray-600"><span>Subtotal</span><span>$<?php echo number_format($subtotal, 2); ?></span></div>
        <div class="flex justify-between text-gray-600">
          <span>Delivery fee</span><span class="<?php echo $delivery_fee == 0 ? 'text-green-600' : ''; ?>"><?php echo $delivery_fee == 0 ? 'Free' : '$'.number_format($delivery_fee, 2); ?></span>
        </div>
        <div id="discount-row" class="flex justify-between text-green-600 hidden">
          <span>Voucher discount</span><span id="discount-val">-$0.00</span>
        </div>
        <div class="flex justify-between font-bold text-base pt-2 border-t">
          <span>Total</span><span id="checkout-total" class="text-primary" data-base="<?php echo $total; ?>">$<?php echo number_format($total, 2); ?></span>
        </div>
      </div>

      <button id="place-order-btn"
         class="btn btn-primary w-full mt-5 btn-lg"
         onclick="handlePlaceOrder(this)">
        <i data-lucide="lock" class="w-4 h-4"></i>
        Place Order
      </button>

      <div class="flex items-center justify-center gap-1.5 mt-3 text-xs text-gray-400">
        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Secure &amp; encrypted checkout
      </div>
    </div>
  </div>

</div><!-- end grid -->

<script>
  lucide.createIcons();

  /* ── Add New Address Logic ── */
  function toggleAddAddressForm() {
    const form = document.getElementById('add-address-form');
    form.classList.toggle('hidden');
  }

  function submitNewAddress(btn) {
    const label = document.getElementById('new-addr-label').value.trim();
    const address = document.getElementById('new-addr-full').value.trim();

    if (!label || !address) {
      alert("Please fill in both label and address.");
      return;
    }

    const originalText = btn.innerHTML;
    btn.innerHTML = 'Saving...';
    btn.disabled = true;

    let fd = new FormData();
    fd.append('action', 'add_address');
    fd.append('label', label);
    fd.append('address', address);

    fetch('../api/address-action.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        btn.innerHTML = originalText;
        btn.disabled = false;
        
        if (res.success) {
          // Append new radio dynamically
          const container = document.querySelector('.space-y-3');
          const newRadioHTML = `
            <label class="flex items-center gap-3 p-4 border-2 border-primary bg-primary/5 rounded-xl cursor-pointer transition">
              <input type="radio" name="address" value="${address.replace(/"/g, '&quot;')}" checked class="accent-[#FF4D24]" />
              <div class="flex-1">
                <div class="font-semibold text-sm">${label}</div>
                <div class="text-xs text-gray-500 mt-0.5">${address}</div>
              </div>
            </label>
          `;
          
          // Xóa CSS active cũ
          const activeLabels = container.querySelectorAll('.border-primary');
          activeLabels.forEach(l => {
              l.classList.remove('border-primary', 'bg-primary/5');
              l.classList.add('border-gray-200', 'hover:border-primary');
          });

          // Uncheck cũ
          const oldChecked = container.querySelector('input[name="address"]:checked');
          if(oldChecked) oldChecked.checked = false;

          // Insert trước nút Add New Address
          const btnAdd = container.querySelector('button');
          btnAdd.insertAdjacentHTML('beforebegin', newRadioHTML);

          // Reset & hide
          document.getElementById('new-addr-label').value = '';
          document.getElementById('new-addr-full').value = '';
          toggleAddAddressForm();
        } else {
          alert(res.message || "Error adding address.");
        }
      }).catch(err => {
        btn.innerHTML = originalText;
        btn.disabled = false;
        alert("Network error."); 
      });
  }

  /* ── Payment card selection ── */
  function selectPayment(clicked) {
    document.querySelectorAll('.pay-card').forEach(c => {
      c.classList.remove('selected');
      const radio = c.querySelector('input[type="radio"]');
      if (radio) radio.checked = false;
    });
    clicked.classList.add('selected');
    const inputRadio = clicked.querySelector('input[type="radio"]');
    if (inputRadio) inputRadio.checked = true;

    // Toggle Credit Card form slide down
    const ccForm = document.getElementById('new-payment-form');
    if (clicked.getAttribute('data-method') === 'new') {
      ccForm.classList.remove('hidden');
    } else {
      ccForm.classList.add('hidden');
    }
  }

  /* ── Voucher logic (server-side validation via AJAX) ── */
  let appliedDiscount = 0;

  function fillVoucher(code) {
    document.getElementById('voucher-input').value = code;
    applyVoucher();
  }

  function applyVoucher() {
    const code = document.getElementById('voucher-input').value.trim().toUpperCase();
    const msg  = document.getElementById('voucher-msg');
    const row  = document.getElementById('discount-row');
    const dv   = document.getElementById('discount-val');
    const tot  = document.getElementById('checkout-total');
    const base = parseFloat(tot.getAttribute('data-base'));
    msg.classList.remove('hidden');

    if (!code) {
      msg.innerHTML = 'Please enter a voucher code.';
      msg.className = 'text-sm mt-2 text-red-500 font-semibold';
      return;
    }

    // Gọi API server-side để validate voucher
    let fd = new FormData();
    fd.append('code', code);
    fd.append('subtotal', Math.round(base * 100)); // gửi dạng cents

    fetch('../api/voucher-validate.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          const disc = res.discount / 100; // chuyển từ cents sang dollars
          appliedDiscount = disc;
          msg.className = 'text-sm mt-2 text-green-600 font-semibold flex items-center gap-1';
          msg.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> ${res.message} You saved <strong class="ml-1">${res.discount_display}</strong>`;
          dv.textContent  = `-${res.discount_display}`;
          tot.textContent = `$${(base - disc).toFixed(2)}`;
          row.classList.remove('hidden');
        } else {
          appliedDiscount = 0;
          msg.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg> ${res.message}`;
          msg.className = 'text-sm mt-2 text-red-500 font-semibold flex items-center gap-1';
          row.classList.add('hidden');
          tot.textContent = `$${base.toFixed(2)}`;
        }
      })
      .catch(err => {
        msg.innerHTML = 'Network error. Please try again.';
        msg.className = 'text-sm mt-2 text-red-500 font-semibold';
      });
  }

  /* ── Place Order ── */
  function handlePlaceOrder(btn) {
    if (<?php echo count($cart); ?> === 0) {
        alert("Your cart is empty.");
        return;
    }
    btn.innerHTML = '<svg class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> Processing&hellip;';
    btn.style.pointerEvents = 'none';
    
    // Lấy địa chỉ từ radio button được chọn
    const selectedRadio = document.querySelector('input[name="address"]:checked');

      if (!selectedRadio) {
        alert("Please select or add a delivery address.");
        btn.innerHTML = '<i data-lucide="lock" class="w-4 h-4"></i> Place Order';
        btn.style.pointerEvents = 'auto';
        return;
      }

      const selectedAddress = selectedRadio.value;
      const paymentVal = document.querySelector('input[name="payment"]:checked')?.value;

      if (!paymentVal) {
        alert("Please select a payment method.");
        btn.innerHTML = '<i data-lucide="lock" class="w-4 h-4"></i> Place Order';
        btn.style.pointerEvents = 'auto';
        return;
      }

      let fd = new FormData();
      fd.append('action', 'place_order');
      fd.append('address', selectedAddress);
      fd.append('notes', document.getElementById('delivery-notes').value);
      fd.append('payment_method_id', paymentVal);

      if (paymentVal === 'new') {
        const type = document.getElementById('pm-type').value;
        const provider = document.getElementById('pm-provider').value;
        const account = document.getElementById('pm-account').value.trim();
        
        if (!account) {
          alert('Please enter a valid card or phone number.');
          btn.innerHTML = '<i data-lucide="lock" class="w-4 h-4"></i> Place Order';
          btn.style.pointerEvents = 'auto';
          return;
        }

        if (type === 'Credit Card') {
          const exp = document.getElementById('pm-expiry').value.trim();
          const cvv = document.getElementById('pm-cvv').value.trim();
          if (exp.length < 5 || cvv.length < 3) {
            alert('Please complete the expiry date and CVV fields.');
            btn.innerHTML = '<i data-lucide="lock" class="w-4 h-4"></i> Place Order';
            btn.style.pointerEvents = 'auto';
            return;
          }
          fd.append('pm_expiry', exp);
        }

        fd.append('pm_type', type);
        fd.append('pm_provider', provider);
        fd.append('pm_account', account);
      }

      fetch('../api/cart-action.php', { method: 'POST', body: fd })
        .then(r => r.json()).then(res => {
          if (res.success) {
            window.location.href = 'history-reviews.php';
          } else {
            alert(res.message);
            btn.innerHTML = '<i data-lucide="lock" class="w-4 h-4"></i> Place Order';
            btn.style.pointerEvents = 'auto';
          }
        });
  }

  /* ── Address Radio Change UI Update ── */
  document.addEventListener('change', function(e) {
    if (e.target && e.target.name === 'address') {
      document.querySelectorAll('input[name="address"]').forEach(rad => {
        const wrap = rad.closest('label');
        if (rad.checked) {
          wrap.classList.add('border-primary', 'bg-primary/5');
          wrap.classList.remove('border-gray-200', 'hover:border-primary');
        } else {
          wrap.classList.remove('border-primary', 'bg-primary/5');
          wrap.classList.add('border-gray-200', 'hover:border-primary');
        }
      });
    }
  });

  /* ── Credit Card Masking ── */
  function maskNewPaymentInput(e) {
      const type = document.getElementById('pm-type').value;
      if (type === 'Credit Card') {
          let val = e.target.value.replace(/\D/g, ''); 
          e.target.value = val.replace(/(.{4})/g, '$1 ').trim();
      } else {
          e.target.value = e.target.value.replace(/\D/g, '');
      }
  }

  function maskExpiry(e) {
    let val = e.target.value.replace(/\D/g, ''); 
    if(val.length > 2) { 
      e.target.value = val.substring(0, 2) + '/' + val.substring(2, 4); 
    } else { 
      e.target.value = val; 
    }
  }

  /* ── Toggle Credit Card / E-Wallet provider list ── */
  function toggleCheckoutPaymentType(type) {
    const providerSelect = document.getElementById('pm-provider');
    const expiryWrap = document.getElementById('pm-expiry-wrap');
    const accountLabel = document.getElementById('pm-account-label');
    const accountInput = document.getElementById('pm-account');

    if (type === 'E-Wallet') {
      providerSelect.innerHTML = '<option value="Momo">Momo</option><option value="ZaloPay">ZaloPay</option><option value="VNPay">VNPay</option><option value="ShopeePay">ShopeePay</option>';
      expiryWrap.classList.add('hidden');
      accountLabel.textContent = 'Phone Number';
      accountInput.placeholder = '0901 234 567';
      accountInput.maxLength = 12;
    } else {
      providerSelect.innerHTML = '<option value="Visa">Visa</option><option value="Mastercard">Mastercard</option>';
      expiryWrap.classList.remove('hidden');
      accountLabel.textContent = 'Card Number';
      accountInput.placeholder = '0000 0000 0000 0000';
      accountInput.maxLength = 19;
    }
  }
</script>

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
  <!-- FIX: removed duplicate class attribute (was: class="..." id="..." class="... active") -->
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
