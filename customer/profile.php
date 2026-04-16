<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);

// Thống kê — dùng đúng tên cột total_amount, status
$stats_q = mysqli_query($conn, "SELECT COUNT(id) as orders, SUM(total_amount) as spent FROM orders WHERE user_id = $user_id AND status = 'Delivered'");
$stats = mysqli_fetch_assoc($stats_q);
$review_q = mysqli_query($conn, "SELECT COUNT(id) as rcount FROM reviews WHERE user_id = $user_id");
$revs = mysqli_fetch_assoc($review_q);

$orders = $stats['orders'] ?? 0;
$spent = ($stats['spent'] ?? 0) / 100;
$reviews = $revs['rcount'] ?? 0;
// Avatar: nếu là file local (uploads/xxx), thêm ../ vì đang ở customer/
$raw_avatar = $user['avatar_url'] ?? '';
if (!empty($raw_avatar) && strpos($raw_avatar, 'http') !== 0) {
    // Đường dẫn local → thêm ../ để lùi ra root
    $avatar = htmlspecialchars('../' . ltrim($raw_avatar, './'));
} elseif (!empty($raw_avatar)) {
    $avatar = htmlspecialchars($raw_avatar);
} else {
    $avatar = 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . $user_id;
}

// Lấy danh sách địa chỉ đã lưu từ bảng saved_addresses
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
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Profile & Addresses | FoodRush</title>
  <meta name="description" content="Manage your FoodRush profile, saved addresses and account preferences." />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config={theme:{extend:{colors:{primary:{DEFAULT:'#FF4D24'},secondary:'#1A1A1A'},fontFamily:{sans:['Inter','sans-serif'],heading:['Poppins','sans-serif']}}}}</script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="bg-[#F8F9FA]">
<nav class="navbar">
  <div class="container-app flex items-center gap-3 h-[68px]">
    <a href="../index.php" class="btn btn-ghost btn-icon"><i data-lucide="arrow-left" class="w-5 h-5"></i></a>
    <h1 class="font-heading font-bold text-lg">My Profile</h1>
  </div>
</nav>

<div class="container-app py-6 max-w-2xl space-y-5">
  <!-- Avatar & Name -->
  <div class="card p-6 text-center">
    <div class="relative inline-block">
      <img id="avatar-img" src="<?php echo $avatar; ?>" alt="Avatar"
           class="w-24 h-24 rounded-full mx-auto ring-4 ring-primary/20 object-cover" />
      <button onclick="document.getElementById('avatar-input').click()"
              class="absolute bottom-0 right-0 w-8 h-8 bg-primary text-white rounded-full flex items-center justify-center shadow-lg hover:bg-primary-dark transition">
        <i data-lucide="camera" class="w-4 h-4"></i>
      </button>
      <input type="file" id="avatar-input" class="hidden" accept="image/*" onchange="uploadAvatar(this)" />
    </div>
    <h2 class="font-heading font-bold text-xl mt-3"><?php echo htmlspecialchars($user['full_name']); ?></h2>
    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($user['role']); ?> &middot; Joined <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
    <div class="flex items-center justify-center gap-6 mt-4 text-sm">
      <div class="text-center"><div class="font-bold text-lg text-primary"><?php echo $orders; ?></div><div class="text-gray-500">Orders</div></div>
      <div class="w-px h-8 bg-gray-200"></div>
      <div class="text-center"><div class="font-bold text-lg text-primary"><?php echo $reviews; ?></div><div class="text-gray-500">Reviews</div></div>
      <div class="w-px h-8 bg-gray-200"></div>
      <div class="text-center"><div class="font-bold text-lg text-primary">$<?php echo number_format($spent, 2); ?></div><div class="text-gray-500">Spent</div></div>
    </div>
  </div>

  <!-- Personal Info -->
  <div class="card p-5">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-heading font-bold text-base flex items-center gap-2">
        <i data-lucide="user" class="w-5 h-5 text-primary"></i> Personal Info
      </h2>
      <button id="edit-btn" onclick="toggleEdit()" class="btn btn-outline btn-sm">
        <i data-lucide="edit-2" class="w-3.5 h-3.5"></i> Edit
      </button>
    </div>
    <div class="space-y-3">
      <div>
        <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Full Name</label>
        <input id="f-name" type="text" value="<?php echo htmlspecialchars($user['full_name']); ?>" class="input-field mt-1 text-sm" disabled />
      </div>
      <div>
        <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Email</label>
        <input id="f-email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="input-field mt-1 text-sm" disabled />
      </div>
      <div>
        <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Phone Number</label>
        <input id="f-phone" type="tel" value="<?php echo htmlspecialchars($user['phone_number']); ?>" class="input-field mt-1 text-sm" disabled />
      </div>
      <div>
        <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Default Address</label>
        <input id="f-addr" type="text" value="<?php echo htmlspecialchars($user['default_address'] ?? ''); ?>" class="input-field mt-1 text-sm" disabled />
      </div>
      <div id="save-row" class="hidden pt-2">
        <button onclick="saveProfile()" class="btn btn-primary w-full">
          <i data-lucide="check" class="w-4 h-4"></i> Save Changes
        </button>
      </div>
    </div>
  </div>

  <!-- Saved Addresses -->
  <div class="card p-5">
    <h2 class="font-heading font-bold text-base flex items-center gap-2 mb-4">
      <i data-lucide="map-pin" class="w-5 h-5 text-primary"></i> Saved Addresses
    </h2>
    <div id="addr-list" class="space-y-3">
      <?php if (empty($addrs)): ?>
        <div class="text-sm text-gray-400 text-center py-4">No saved addresses yet.</div>
      <?php else: ?>
      <?php foreach ($addrs as $addr): ?>
      <div class="flex items-center gap-3 p-4 border border-gray-200 rounded-xl">
        <div class="w-10 h-10 <?php echo $addr['is_default'] ? 'bg-primary/10' : 'bg-blue-50'; ?> rounded-xl flex items-center justify-center flex-shrink-0 text-xl">
          <?php echo $addr['is_default'] ? '&#x1F3E0;' : '&#x1F4CD;'; ?>
        </div>
        <div class="flex-1 min-w-0">
          <div class="font-semibold text-sm flex items-center gap-2">
            <?php echo htmlspecialchars($addr['label']); ?>
            <?php if ($addr['is_default']): ?><span class="badge badge-primary text-xs">Default</span><?php endif; ?>
          </div>
          <div class="text-xs text-gray-500 mt-0.5 truncate"><?php echo htmlspecialchars($addr['full_address']); ?></div>
        </div>
        <button onclick="deleteAddress(<?php echo $addr['id']; ?>)" class="btn btn-ghost btn-icon text-gray-400">
          <i data-lucide="trash-2" class="w-4 h-4"></i>
        </button>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <button onclick="addAddress()" class="btn btn-ghost w-full border border-dashed border-gray-300 text-gray-500 btn-sm mt-3">
      <i data-lucide="plus" class="w-4 h-4"></i> Add New Address
    </button>
  </div>

  <!-- My Payment Methods -->
  <div class="card p-5">
    <h2 class="font-heading font-bold text-base flex items-center gap-2 mb-4">
      <i data-lucide="credit-card" class="w-5 h-5 text-primary"></i> My Payment Methods
    </h2>
    <div id="payment-list" class="space-y-3">
      <?php if (empty($payments)): ?>
        <div class="text-sm text-gray-400 text-center py-4">No payment methods saved.</div>
      <?php else: ?>
      <?php foreach ($payments as $pay): ?>
      <div class="flex items-center gap-3 p-4 border border-gray-200 rounded-xl">
        <div class="w-10 h-10 bg-gray-50 rounded-xl flex items-center justify-center flex-shrink-0 text-xl border border-gray-200">
          <?php if ($pay['type'] === 'Credit Card') {
             echo '<i data-lucide="credit-card" class="w-5 h-5 text-blue-600"></i>';
          } else {
             echo '<i data-lucide="smartphone" class="w-5 h-5 text-purple-600"></i>';
          } ?>
        </div>
        <div class="flex-1 min-w-0">
          <div class="font-semibold text-sm flex items-center gap-2">
            <?php echo htmlspecialchars($pay['provider'] . ' ' . $pay['type']); ?>
            <?php if ($pay['is_default']): ?><span class="badge badge-primary text-xs">Default</span><?php endif; ?>
          </div>
          <div class="text-xs text-gray-500 mt-0.5 truncate uppercase"><?php echo htmlspecialchars($pay['account_mask']); ?></div>
        </div>
        <button onclick="deletePaymentMethod(<?php echo $pay['id']; ?>)" class="btn btn-ghost btn-icon text-gray-400 hover:text-red-500 hover:bg-red-50">
          <i data-lucide="trash-2" class="w-4 h-4"></i>
        </button>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <button onclick="document.getElementById('payment-modal').classList.add('open')" class="btn btn-ghost w-full border border-dashed border-gray-300 text-gray-500 btn-sm mt-3">
      <i data-lucide="plus" class="w-4 h-4"></i> Add New Card/Wallet
    </button>
  </div>

  <!-- Preferences -->
  <div class="card p-5">
    <h2 class="font-heading font-bold text-base flex items-center gap-2 mb-4">
      <i data-lucide="settings" class="w-5 h-5 text-primary"></i> Preferences
    </h2>
    <div class="space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <div class="font-semibold text-sm">Order Notifications</div>
          <div class="text-xs text-gray-500">Push alerts for status updates</div>
        </div>
        <label class="toggle"><input type="checkbox" checked /><span class="toggle-slider"></span></label>
      </div>
      <div class="flex items-center justify-between">
        <div>
          <div class="font-semibold text-sm">Promo Emails</div>
          <div class="text-xs text-gray-500">Weekly deals and offers</div>
        </div>
        <label class="toggle"><input type="checkbox" /><span class="toggle-slider"></span></label>
      </div>
      <div class="flex items-center justify-between">
        <div>
          <div class="font-semibold text-sm">Dark Mode</div>
          <div class="text-xs text-gray-500">Use dark theme</div>
        </div>
        <label class="toggle"><input type="checkbox" onchange="toggleDarkMode(this)" /><span class="toggle-slider"></span></label>
      </div>
    </div>
  </div>

  <!-- Danger Zone -->
  <div class="card p-5 border border-red-100">
    <h2 class="font-heading font-bold text-base text-red-600 mb-4 flex items-center gap-2">
      <i data-lucide="alert-triangle" class="w-5 h-5"></i> Account Actions
    </h2>
    <div class="flex flex-wrap gap-3">
      <button onclick="window.location.href='../logout.php';" class="btn btn-ghost border border-gray-200 btn-sm">
        <i data-lucide="log-out" class="w-4 h-4"></i> Sign Out
      </button>
    </div>
  </div>
</div>

<!-- ==================== NEW PAYMENT METHOD MODAL ==================== -->
<div id="payment-modal" class="modal-overlay">
  <div class="modal-box p-6" style="max-width:400px">
    <div class="flex justify-between items-center mb-4">
      <h2 class="font-heading font-bold text-lg">Add Payment Method</h2>
      <button onclick="document.getElementById('payment-modal').classList.remove('open')" class="btn btn-ghost btn-icon w-8 h-8"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>
    
    <div class="space-y-4">
      <div>
        <label class="text-xs font-semibold text-gray-600 block mb-1">Type</label>
        <select id="pm-type" class="input-field text-sm w-full" onchange="togglePaymentType(this.value)">
          <option value="Credit Card">Credit Card</option>
          <option value="E-Wallet">E-Wallet</option>
        </select>
      </div>

      <div id="pm-provider-wrap">
        <label class="text-xs font-semibold text-gray-600 block mb-1">Provider</label>
        <select id="pm-provider" class="input-field text-sm w-full">
          <!-- Populated dynamically -->
        </select>
      </div>

      <div>
        <label id="pm-account-label" class="text-xs font-semibold text-gray-600 block mb-1">Card Number</label>
        <input type="text" id="pm-account" class="input-field text-sm w-full font-mono" placeholder="0000 0000 0000 0000" oninput="maskPaymentInput(this)" maxlength="19" />
      </div>

      <div id="pm-expiry-wrap">
        <label class="text-xs font-semibold text-gray-600 block mb-1">Expiry Date</label>
        <input type="text" id="pm-expiry" class="input-field text-sm w-full" placeholder="MM/YY" oninput="maskExpiryInput(this)" maxlength="5" />
      </div>

      <button onclick="savePaymentMethod()" class="btn btn-primary w-full mt-2">Save Method</button>
    </div>
  </div>
</div>

<script>
  lucide.createIcons();
  let editing = false;
  function toggleEdit() {
    editing = !editing;
    ['f-name','f-email','f-phone','f-addr'].forEach(id => {
      const el = document.getElementById(id);
      if(el) {
        el.disabled = !editing;
        el.style.background = editing ? '#fff' : '';
      }
    });
    document.getElementById('save-row').classList.toggle('hidden', !editing);
    document.getElementById('edit-btn').innerHTML = editing
      ? '<i data-lucide="x" class="w-3.5 h-3.5"></i> Cancel'
      : '<i data-lucide="edit-2" class="w-3.5 h-3.5"></i> Edit';
    lucide.createIcons();
  }
  function saveProfile() {
    let fd = new FormData();
    fd.append('action', 'update_profile');
    fd.append('name', document.getElementById('f-name').value);
    fd.append('email', document.getElementById('f-email').value);
    fd.append('phone', document.getElementById('f-phone').value);
    fd.append('addr', document.getElementById('f-addr').value);
    
    fetch('../api/profile-action.php', { method: 'POST', body: fd })
      .then(r=>r.json()).then(res=>{
         if(res.success) { toggleEdit(); alert('Profile updated!'); location.reload(); }
         else alert(res.message);
      });
  }
  function uploadAvatar(input) {
    if(input.files && input.files[0]) {
      let fd = new FormData();
      fd.append('action', 'upload_avatar');
      fd.append('avatar', input.files[0]);
      
      fetch('../api/profile-action.php', { method: 'POST', body: fd })
        .then(r=>r.json()).then(res=>{
           if(res.success) { document.getElementById('avatar-img').src = res.url; location.reload(); }
           else alert(res.message);
        });
    }
  }
  function addAddress() {
    const label = prompt('Address label (e.g. Home, Office):');
    if (!label) return;
    const address = prompt('Full address:');
    if (!address) return;
    let fd = new FormData();
    fd.append('action', 'add_address');
    fd.append('label', label);
    fd.append('address', address);
    fetch('../api/address-action.php', { method:'POST', body:fd })
      .then(r=>r.json()).then(res=>{
        if(res.success) location.reload();
        else alert(res.message);
      });
  }
  function deleteAddress(id) {
    if (!confirm('Delete this address?')) return;
    let fd = new FormData();
    fd.append('action', 'delete_address');
    fd.append('id', id);
    fetch('../api/address-action.php', { method:'POST', body:fd })
      .then(r=>r.json()).then(res=>{
        if(res.success) location.reload();
        else alert(res.message);
      });
  }

  function deletePaymentMethod(id) {
    if (!confirm('Delete this payment method?')) return;
    let fd = new FormData();
    fd.append('action', 'delete_payment_method');
    fd.append('id', id);
    fetch('../api/profile-action.php', { method:'POST', body:fd })
      .then(r=>r.json()).then(res=>{
        if(res.success) location.reload();
        else alert(res.message);
      });
  }

  function toggleDarkMode(el) {
    document.body.style.filter = el.checked ? 'invert(1) hue-rotate(180deg)' : '';
  }

  // Payment UI logic
  function togglePaymentType(val) {
      const providerStr = document.getElementById('pm-provider');
      const accountLbl = document.getElementById('pm-account-label');
      const accountInp = document.getElementById('pm-account');
      const expiryWrap = document.getElementById('pm-expiry-wrap');
      const expiryInp = document.getElementById('pm-expiry');
      
      accountInp.value = '';
      expiryInp.value = '';

      if (val === 'Credit Card') {
          providerStr.innerHTML = '<option value="Visa">Visa</option><option value="Mastercard">Mastercard</option>';
          accountLbl.textContent = 'Card Number';
          accountInp.placeholder = '0000 0000 0000 0000';
          accountInp.maxLength = 19;
          expiryWrap.style.display = 'block';
      } else {
          providerStr.innerHTML = '<option value="Momo">Momo</option><option value="ZaloPay">ZaloPay</option>';
          accountLbl.textContent = 'Phone Number';
          accountInp.placeholder = '0901234321';
          accountInp.maxLength = 15;
          expiryWrap.style.display = 'none';
      }
  }

  // Init default dropdown
  togglePaymentType('Credit Card');

  function maskPaymentInput(input) {
      const type = document.getElementById('pm-type').value;
      if (type === 'Credit Card') {
          let v = input.value.replace(/\D/g, '');
          let formatted = v.match(/.{1,4}/g)?.join(' ') || '';
          input.value = formatted;
      } else {
          input.value = input.value.replace(/\D/g, '');
      }
  }

  function maskExpiryInput(input) {
      let v = input.value.replace(/\D/g, '');
      if (v.length > 2) {
          input.value = v.slice(0, 2) + '/' + v.slice(2, 4);
      } else {
          input.value = v;
      }
  }

  function savePaymentMethod() {
      const type = document.getElementById('pm-type').value;
      const provider = document.getElementById('pm-provider').value;
      const account = document.getElementById('pm-account').value;
      const expiry = document.getElementById('pm-expiry').value;

      if (!account) {
          alert('Please enter your account / card number.');
          return;
      }

      let fd = new FormData();
      fd.append('action', 'add_payment_method');
      fd.append('type', type);
      fd.append('provider', provider);
      fd.append('account', account);
      fd.append('expiry', expiry);

      fetch('../api/profile-action.php', { method: 'POST', body: fd })
        .then(r=>r.json()).then(res=>{
           if(res.success) {
               location.reload();
           } else {
               alert(res.message);
           }
        }).catch(e => alert('Network Error'));
  }
</script>
<!-- ══════ MOBILE BOTTOM NAV ══════ -->
<nav class="bottom-nav">
  <a href="../index.php" class="bottom-nav-item" id="bnav-home">
    <i data-lucide="home" class="nav-icon"></i>
    <span>Home</span>
  </a>
  <a href="history-reviews.php" class="bottom-nav-item" id="bnav-orders">
    <i data-lucide="package" class="nav-icon"></i>
    <span>Orders</span>
  </a>
  <a href="cart.php" class="bottom-nav-item" id="bnav-cart" style="color:var(--primary)">
    <div class="relative">
      <i data-lucide="shopping-bag" class="nav-icon" style="color:var(--primary)"></i>
    </div>
    <span style="color:var(--primary)">Cart</span>
  </a>
  <a href="profile.php" class="bottom-nav-item" id="bnav-profile" class="bottom-nav-item active">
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



