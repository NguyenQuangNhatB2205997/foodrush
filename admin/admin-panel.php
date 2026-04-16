<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

// ── Thống kê tổng quan ──
$users_cnt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users"))['cnt'] ?? 0;
$orders_cnt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM orders"))['cnt'] ?? 0;
$revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE status = 'Delivered'"))['total'] ?? 0;
$restaurants_cnt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM restaurants WHERE is_open = 1"))['cnt'] ?? 0;

// ── Vouchers từ DB ──
$vouchers = [];
$v_query = mysqli_query($conn, "SELECT * FROM vouchers ORDER BY id DESC");
while ($v = mysqli_fetch_assoc($v_query)) {
    $vouchers[] = $v;
}

// ── Top restaurants ──
$top_restaurants = [];
$top_q = mysqli_query($conn, "
    SELECT r.name, r.rating, COUNT(o.id) as order_count, SUM(o.total_amount) as total_revenue
    FROM restaurants r
    LEFT JOIN orders o ON r.id = o.restaurant_id AND o.status = 'Delivered'
    GROUP BY r.id
    ORDER BY order_count DESC
    LIMIT 5
");
while ($r = mysqli_fetch_assoc($top_q)) {
    $top_restaurants[] = $r;
}

$revenue_display = '$' . number_format($revenue / 100, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Panel | FoodRush</title>
  <meta name="description" content="FoodRush super admin &mdash; analytics dashboard and voucher management." />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>tailwind.config={theme:{extend:{colors:{primary:{DEFAULT:'#FF4D24'},secondary:'#1A1A1A'},fontFamily:{sans:['Inter','sans-serif'],heading:['Poppins','sans-serif']}}}}</script>
  <link rel="stylesheet" href="../assets/css/custom.css" />
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .panel-view { display: none; }
    .panel-view.active { display: block; }
  </style>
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
      <a class="sidebar-link active" id="nav-analytics" onclick="switchPanel('analytics',this)"><i data-lucide="bar-chart-2" class="w-4 h-4"></i> Analytics</a>
      <a class="sidebar-link" id="nav-vouchers" onclick="switchPanel('vouchers',this)"><i data-lucide="tag" class="w-4 h-4"></i> Vouchers</a>
      <a href="restaurants.php" class="sidebar-link"><i data-lucide="store" class="w-4 h-4"></i> Restaurants</a>
      <a href="menu-items.php" class="sidebar-link"><i data-lucide="utensils" class="w-4 h-4"></i> Menu Items</a>
      <a href="orders.php" class="sidebar-link"><i data-lucide="package" class="w-4 h-4"></i> Orders</a>
      <a href="users.php" class="sidebar-link"><i data-lucide="users" class="w-4 h-4"></i> Users</a>
      <a href="../index.php" class="sidebar-link"><i data-lucide="home" class="w-4 h-4"></i> Home Page</a>
    </nav>
    <div class="px-3 mt-auto pt-4 border-t border-white/10">
      <div class="sidebar-link cursor-pointer"><i data-lucide="settings" class="w-4 h-4"></i> Settings</div>
      <a href="../logout.php" class="sidebar-link"><i data-lucide="log-out" class="w-4 h-4"></i> Sign Out</a>
    </div>
  </aside>

  <!-- ═══ MAIN ═══ -->
  <div class="flex-1 overflow-auto">
    <!-- Top Header -->
    <header class="bg-white border-b border-gray-100 px-6 py-4 flex items-center justify-between sticky top-0 z-30">
      <div>
        <h1 class="font-heading font-bold text-xl" id="panel-title">Platform Analytics</h1>
        <p class="text-sm text-gray-500">Last updated: <?php echo date('M d, Y &middot; h:i A'); ?></p>
      </div>
      <div class="flex items-center gap-3">
        <!-- Mobile tab switcher -->
        <div class="flex md:hidden gap-1 bg-gray-100 p-1 rounded-xl">
          <button onclick="switchPanel('analytics',null)" class="text-xs font-bold px-3 py-1.5 rounded-lg bg-white shadow text-gray-800">Analytics</button>
          <button onclick="switchPanel('vouchers',null)" class="text-xs font-bold px-3 py-1.5 rounded-lg text-gray-500">Vouchers</button>
        </div>
        <select class="input-field text-sm py-2 w-36 hidden md:block">
          <option>Last 7 days</option><option>Last 30 days</option><option>Last 90 days</option>
        </select>
        <button class="btn btn-primary btn-sm"><i data-lucide="download" class="w-4 h-4"></i> Export</button>
      </div>
    </header>

    <!-- ═══════ ANALYTICS PANEL ═══════ -->
    <div class="panel-view active" id="panel-analytics">
      <div class="p-6 space-y-6">
        <!-- KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="stat-card"><div class="icon-wrap" style="background:#FFF3ED"><i data-lucide="users" class="w-6 h-6 text-primary"></i></div><div class="value"><?php echo number_format($users_cnt); ?></div><div class="label">Total Users</div><div class="trend trend-up"><i data-lucide="trending-up" class="w-4 h-4"></i>+18% this month</div></div>
          <div class="stat-card"><div class="icon-wrap bg-blue-50"><i data-lucide="shopping-bag" class="w-6 h-6 text-blue-600"></i></div><div class="value"><?php echo number_format($orders_cnt); ?></div><div class="label">Total Orders</div><div class="trend trend-up"><i data-lucide="trending-up" class="w-4 h-4"></i>+24% this month</div></div>
          <div class="stat-card"><div class="icon-wrap bg-green-50"><i data-lucide="dollar-sign" class="w-6 h-6 text-green-600"></i></div><div class="value"><?php echo $revenue_display; ?></div><div class="label">Total Revenue</div><div class="trend trend-up"><i data-lucide="trending-up" class="w-4 h-4"></i>+31% this month</div></div>
          <div class="stat-card"><div class="icon-wrap bg-purple-50"><i data-lucide="store" class="w-6 h-6 text-purple-600"></i></div><div class="value"><?php echo number_format($restaurants_cnt); ?></div><div class="label">Active Restaurants</div><div class="trend trend-up"><i data-lucide="trending-up" class="w-4 h-4"></i>Online now</div></div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <div class="card p-5 lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
              <h2 class="font-heading font-bold text-base">Revenue Overview</h2>
              <div class="tabs-bar w-auto">
                <button class="tab-btn active px-3 py-1.5 text-xs" id="rev-7d" onclick="switchRevChart('7d')">7D</button>
                <button class="tab-btn px-3 py-1.5 text-xs" id="rev-30d" onclick="switchRevChart('30d')">30D</button>
                <button class="tab-btn px-3 py-1.5 text-xs" id="rev-12m" onclick="switchRevChart('12m')">12M</button>
              </div>
            </div>
            <canvas id="revenueLineChart" height="100"></canvas>
          </div>
          <div class="card p-5">
            <h2 class="font-heading font-bold text-base mb-4">Order Breakdown</h2>
            <canvas id="orderDonut" height="180"></canvas>
            <div class="mt-4 space-y-2 text-sm">
              <div class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-green-400 inline-block"></span>Completed</span><span class="font-bold">78%</span></div>
              <div class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-primary inline-block"></span>Shipping</span><span class="font-bold">14%</span></div>
              <div class="flex items-center justify-between"><span class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-red-400 inline-block"></span>Cancelled</span><span class="font-bold">8%</span></div>
            </div>
          </div>
        </div>

        <!-- Top Restaurants -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div class="card p-5">
            <h2 class="font-heading font-bold text-base mb-4">User Growth</h2>
            <canvas id="usersChart" height="130"></canvas>
          </div>
          <div class="card overflow-hidden">
            <div class="p-5 border-b"><h2 class="font-heading font-bold text-base">Top Restaurants</h2></div>
            <table class="data-table">
              <thead><tr><th>#</th><th>Restaurant</th><th>Orders</th><th>Revenue</th><th>Rating</th></tr></thead>
              <tbody>
                <?php foreach ($top_restaurants as $idx => $tr): ?>
                <tr>
                  <td class="font-bold text-primary"><?php echo $idx + 1; ?></td>
                  <td class="font-medium"><?php echo htmlspecialchars($tr['name']); ?></td>
                  <td><?php echo number_format($tr['order_count']); ?></td>
                  <td class="font-semibold">$<?php echo number_format(($tr['total_revenue'] ?? 0) / 100, 0); ?></td>
                  <td class="text-amber-400">&#x2605; <?php echo number_format($tr['rating'], 1); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($top_restaurants)): ?>
                <tr><td colspan="5" class="text-center text-gray-400 py-6">No restaurant data yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══════ VOUCHERS PANEL ═══════ -->
    <div class="panel-view" id="panel-vouchers">
      <div class="p-6 space-y-6">
        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
          <div class="stat-card"><div class="icon-wrap" style="background:#FFF3ED"><i data-lucide="tag" class="w-6 h-6 text-primary"></i></div><div class="value" id="kpi-active"><?php echo count(array_filter($vouchers, fn($v) => $v['is_active'])); ?></div><div class="label">Active Vouchers</div></div>
          <div class="stat-card"><div class="icon-wrap bg-green-50"><i data-lucide="check-circle" class="w-6 h-6 text-green-600"></i></div><div class="value" id="kpi-redeemed"><?php echo number_format(array_sum(array_column($vouchers, 'used_count'))); ?></div><div class="label">Times Redeemed</div></div>
          <div class="stat-card"><div class="icon-wrap bg-red-50"><i data-lucide="dollar-sign" class="w-6 h-6 text-red-500"></i></div><div class="value">-</div><div class="label">Discounts Given</div></div>
          <div class="stat-card"><div class="icon-wrap bg-blue-50"><i data-lucide="percent" class="w-6 h-6 text-blue-600"></i></div><div class="value"><?php echo count($vouchers); ?></div><div class="label">Total Vouchers</div></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Create Form -->
          <div class="card p-5">
            <h2 class="font-heading font-bold text-base mb-4 flex items-center gap-2"><i data-lucide="plus-circle" class="w-5 h-5 text-primary"></i> Quick Create</h2>
            <div class="space-y-3">
              <div><label class="text-xs font-semibold text-gray-500 uppercase">Voucher Code *</label>
                <div class="flex gap-2 mt-1"><input id="v-code" type="text" placeholder="e.g. SUMMER30" class="input-field text-sm uppercase" />
                  <button onclick="generateCode()" class="btn btn-ghost border border-gray-200 btn-sm px-3" title="Auto-generate"><i data-lucide="refresh-cw" class="w-4 h-4"></i></button></div></div>
              <div><label class="text-xs font-semibold text-gray-500 uppercase">Discount Type</label>
                <select id="v-type" class="input-field mt-1 text-sm" onchange="updateDiscLabel()">
                  <option value="percent">Percentage (%)</option><option value="fixed">Fixed Amount ($)</option>
                </select></div>
              <div><label id="v-disc-label" class="text-xs font-semibold text-gray-500 uppercase">Discount Value (%)</label>
                <input id="v-disc" type="number" min="1" placeholder="20" class="input-field mt-1 text-sm" /></div>
              <div><label class="text-xs font-semibold text-gray-500 uppercase">Min Order Spend ($)</label>
                <input id="v-min" type="number" min="0" placeholder="0" class="input-field mt-1 text-sm" /></div>
              <div><label class="text-xs font-semibold text-gray-500 uppercase">Max Uses (blank = &infin;)</label>
                <input id="v-max" type="number" min="1" placeholder="Unlimited" class="input-field mt-1 text-sm" /></div>
              <div><label class="text-xs font-semibold text-gray-500 uppercase">Expiry Date *</label>
                <input id="v-expiry" type="date" class="input-field mt-1 text-sm" /></div>
              <button onclick="createVoucher()" class="btn btn-primary w-full mt-2"><i data-lucide="plus" class="w-4 h-4"></i> Create Voucher</button>
            </div>
          </div>

          <!-- Voucher Table -->
          <div class="lg:col-span-2 card overflow-hidden">
            <div class="flex items-center justify-between p-5 border-b">
              <h2 class="font-heading font-bold text-base">Active Promotions</h2>
              <div class="flex gap-2">
                <div class="relative"><i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-3.5 h-3.5"></i>
                  <input type="text" placeholder="Search codes&hellip;" class="input-field py-2 pl-8 text-sm w-36" oninput="searchVouchers(this.value)" /></div>
              </div>
            </div>
            <div class="overflow-x-auto">
              <table class="data-table" id="voucher-table">
                <thead><tr><th>Code</th><th>Type</th><th>Discount</th><th>Min</th><th>Uses</th><th>Expires</th><th>Status</th><th></th></tr></thead>
                <tbody id="voucher-body"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /main -->
</div>

<script>
lucide.createIcons();

/* ── Panel switching ── */
function switchPanel(id, btn) {
  document.querySelectorAll('.panel-view').forEach(p => p.classList.remove('active'));
  document.getElementById('panel-' + id).classList.add('active');
  document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
  const titles = { analytics:'Platform Analytics', vouchers:'Voucher Management' };
  document.getElementById('panel-title').textContent = titles[id] || id;
  if (btn) btn.classList.add('active');
  else { const nav = document.getElementById('nav-'+id); if (nav) nav.classList.add('active'); }

  if (id === 'analytics') initCharts();
  lucide.createIcons();
}

/* ── Charts ── */
let chartsInitialized = false;
function initCharts() {
  if (chartsInitialized) return;
  chartsInitialized = true;

  const months7 = ['Apr 4','Apr 5','Apr 6','Apr 7','Apr 8','Apr 9','Apr 10'];
  const data7d = [4200,6800,5100,7900,8400,9200,8700];
  const lineCtx = document.getElementById('revenueLineChart').getContext('2d');
  const revGrad = lineCtx.createLinearGradient(0,0,0,200);
  revGrad.addColorStop(0,'rgba(255,77,36,.25)');
  revGrad.addColorStop(1,'rgba(255,77,36,.0)');

  const revChart = new Chart(lineCtx, {
    type:'line',
    data:{ labels:months7, datasets:[{ label:'Revenue ($)', data:data7d, borderColor:'#FF4D24', borderWidth:2.5, backgroundColor:revGrad, fill:true, tension:.42, pointBackgroundColor:'#FF4D24', pointRadius:4, pointHoverRadius:7 }] },
    options:{ responsive:true, plugins:{legend:{display:false}}, scales:{
      y:{beginAtZero:true, grid:{color:'#F1F3F5'}, ticks:{callback:v=>'$'+v.toLocaleString(),font:{size:11}}},
      x:{grid:{display:false}, ticks:{font:{size:11}}}
    }}
  });

  const revData = {
    '7d':{ labels:months7, data:data7d },
    '30d':{ labels:['W1','W2','W3','W4'], data:[28000,34000,41000,38000] },
    '12m':{ labels:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'], data:[120000,145000,132000,198000,210000,195000,220000,245000,230000,260000,280000,310000] }
  };

  window.switchRevChart = function(period) {
    ['7d','30d','12m'].forEach(p => document.getElementById('rev-'+p).classList.remove('active'));
    document.getElementById('rev-'+period).classList.add('active');
    revChart.data.labels = revData[period].labels;
    revChart.data.datasets[0].data = revData[period].data;
    revChart.update();
  };

  new Chart(document.getElementById('orderDonut'), {
    type:'doughnut',
    data:{ labels:['Completed','Shipping','Cancelled'], datasets:[{ data:[78,14,8], backgroundColor:['#22C55E','#FF4D24','#EF4444'], borderWidth:0, hoverOffset:6 }] },
    options:{ responsive:true, cutout:'72%', plugins:{legend:{display:false}} }
  });

  new Chart(document.getElementById('usersChart'), {
    type:'line',
    data:{ labels:['Jan','Feb','Mar','Apr','May','Jun','Jul'], datasets:[{ label:'New Users', data:[4200,5800,7100,8900,10200,12400,14800], borderColor:'#3B82F6', borderWidth:2.5, backgroundColor:'rgba(59,130,246,.1)', fill:true, tension:.42, pointRadius:4, pointBackgroundColor:'#3B82F6' }] },
    options:{ responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,grid:{color:'#F1F3F5'},ticks:{font:{size:11}}},x:{grid:{display:false},ticks:{font:{size:11}}}} }
  });
}

initCharts();

/* ── Vouchers (từ DB) ── */
let vouchers = <?php echo json_encode(array_map(function($v) {
    return [
        'id' => $v['id'],
        'code' => $v['code'],
        'type' => $v['discount_type'],
        'disc' => $v['discount_type'] === 'percent' ? intval($v['discount_amount']) : intval($v['discount_amount']) / 100,
        'min' => intval($v['min_spend']) / 100,
        'max' => $v['max_uses'],
        'used' => intval($v['used_count']),
        'expiry' => $v['expiry_date'],
        'active' => (bool)$v['is_active']
    ];
}, $vouchers)); ?>;

function renderVouchers(list) {
  const body = document.getElementById('voucher-body');
  const today = new Date();
  body.innerHTML = list.map(v => {
    const expired = new Date(v.expiry) < today;
    const status = (!v.active || expired) ? 'expired' : 'active';
    return `
    <tr class="voucher-row" data-code="${v.code.toLowerCase()}" data-status="${status}">
      <td><div class="flex items-center gap-2">
        <span class="font-bold font-mono text-sm bg-gray-100 px-2.5 py-1 rounded-lg">${v.code}</span>
        <button onclick="copyCode('${v.code}')" class="btn btn-ghost btn-icon btn-sm" title="Copy"><i data-lucide="copy" class="w-3.5 h-3.5"></i></button>
      </div></td>
      <td>${v.type==='percent'?'<span class="badge badge-primary text-xs">%</span>':'<span class="badge badge-success text-xs">$</span>'}</td>
      <td class="font-bold">${v.type==='percent'?v.disc+'%':'$'+v.disc.toFixed(2)}</td>
      <td>${v.min>0?'$'+v.min:'<span class="text-gray-400">&mdash;</span>'}</td>
      <td><div class="text-sm">${v.used}/${v.max||'&infin;'}</div>${v.max?`<div class="h-1.5 bg-gray-100 rounded-full mt-1 w-16"><div class="h-full bg-primary rounded-full" style="width:${Math.min(100,v.used/v.max*100)}%"></div></div>`:''}</td>
      <td class="text-sm ${new Date(v.expiry)<today?'text-red-500':'text-gray-600'}">${v.expiry}</td>
      <td>${status==='active'?'<span class="pill pill-completed">Active</span>':'<span class="pill pill-cancelled">Expired</span>'}</td>
      <td><div class="flex gap-1">
        <button onclick="toggleVoucher(${v.id})" class="btn btn-ghost btn-sm border border-gray-200 text-xs">${v.active?'Disable':'Enable'}</button>
        <button onclick="deleteVoucher(${v.id})" class="btn btn-sm btn-icon" style="background:#FEE2E2;color:#DC2626;"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
      </div></td>
    </tr>`;
  }).join('');
  lucide.createIcons();
}
renderVouchers(vouchers);

function generateCode() { const c='ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'; document.getElementById('v-code').value=[...Array(8)].map(()=>c[Math.random()*c.length|0]).join(''); }
function updateDiscLabel() { document.getElementById('v-disc-label').textContent = document.getElementById('v-type').value==='percent'?'Discount Value (%)':'Discount Value ($)'; }

function createVoucher() {
  const code=document.getElementById('v-code').value.trim().toUpperCase();
  const disc=parseFloat(document.getElementById('v-disc').value);
  const expiry=document.getElementById('v-expiry').value;
  if(!code||!disc||!expiry){alert('Fill Code, Discount, and Expiry.');return;}
  
  let fd = new FormData();
  fd.append('action', 'create_voucher');
  fd.append('code', code);
  fd.append('type', document.getElementById('v-type').value);
  fd.append('discount', disc);
  fd.append('min_spend', parseFloat(document.getElementById('v-min').value)||0);
  fd.append('max_uses', document.getElementById('v-max').value || '');
  fd.append('expiry', expiry);
  
  fetch('../api/admin-action.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(res=>{
      if(res.success) { location.reload(); }
      else { alert(res.message); }
    });
}

function toggleVoucher(id){
  let fd = new FormData();
  fd.append('action', 'toggle_voucher');
  fd.append('id', id);
  fetch('../api/admin-action.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(res=>{
      if(res.success) { location.reload(); }
      else { alert(res.message); }
    });
}

function deleteVoucher(id){
  if(!confirm('Delete this voucher?'))return;
  let fd = new FormData();
  fd.append('action', 'delete_voucher');
  fd.append('id', id);
  fetch('../api/admin-action.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(res=>{
      if(res.success) { location.reload(); }
      else { alert(res.message); }
    });
}

function copyCode(code){navigator.clipboard.writeText(code).then(()=>alert('Copied: '+code));}
function searchVouchers(q){document.querySelectorAll('.voucher-row').forEach(r=>{r.style.display=r.dataset.code.includes(q.toLowerCase())?'':'none';});}
</script>
</body>
</html>
