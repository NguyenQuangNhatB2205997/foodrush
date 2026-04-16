<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') { header("Location: ../auth.php"); exit; }
$users = [];
$q = mysqli_query($conn, "SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) as order_count FROM users u ORDER BY u.id DESC");
while ($row = mysqli_fetch_assoc($q)) { $users[] = $row; }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Users | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{colors:{primary:{DEFAULT:'#FF4D24'},secondary:'#1A1A1A'},fontFamily:{sans:['Inter','sans-serif'],heading:['Poppins','sans-serif']}}}}</script>
<link rel="stylesheet" href="../assets/css/custom.css"/><script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head><body class="bg-[#F8F9FA]"><div class="flex min-h-screen">
<aside class="sidebar hidden md:flex flex-col py-6 flex-shrink-0"><div class="px-5 mb-8"><div class="flex items-center gap-2"><div class="w-9 h-9 bg-primary rounded-xl flex items-center justify-center"><i data-lucide="zap" class="text-white w-5 h-5"></i></div><span class="font-heading font-black text-xl text-white">FoodRush</span></div><div class="text-xs text-gray-500 mt-1 ml-11">Super Admin</div></div>
<nav class="flex-1 px-3 space-y-1">
<a href="admin-panel.php" class="sidebar-link"><i data-lucide="bar-chart-2" class="w-4 h-4"></i> Analytics</a>
<a href="restaurants.php" class="sidebar-link"><i data-lucide="store" class="w-4 h-4"></i> Restaurants</a>
<a href="menu-items.php" class="sidebar-link"><i data-lucide="utensils" class="w-4 h-4"></i> Menu Items</a>
<a href="orders.php" class="sidebar-link"><i data-lucide="package" class="w-4 h-4"></i> Orders</a>
<a href="users.php" class="sidebar-link active"><i data-lucide="users" class="w-4 h-4"></i> Users</a>
<a href="../index.php" class="sidebar-link"><i data-lucide="home" class="w-4 h-4"></i> Home Page</a>
</nav><div class="px-3 mt-auto pt-4 border-t border-white/10"><a href="../logout.php" class="sidebar-link"><i data-lucide="log-out" class="w-4 h-4"></i> Sign Out</a></div></aside>
<div class="flex-1 overflow-auto">
<header class="bg-white border-b border-gray-100 px-6 py-4 sticky top-0 z-30"><h1 class="font-heading font-bold text-xl">Users Management</h1><p class="text-sm text-gray-500"><?php echo count($users); ?> users</p></header>
<div class="p-6">
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
<div class="stat-card"><div class="icon-wrap" style="background:#FFF3ED"><i data-lucide="users" class="w-6 h-6 text-primary"></i></div><div class="value"><?php echo count($users); ?></div><div class="label">Total</div></div>
<div class="stat-card"><div class="icon-wrap bg-blue-50"><i data-lucide="user" class="w-6 h-6 text-blue-600"></i></div><div class="value"><?php echo count(array_filter($users, fn($u)=>$u['role']==='Customer')); ?></div><div class="label">Customers</div></div>
<div class="stat-card"><div class="icon-wrap bg-green-50"><i data-lucide="store" class="w-6 h-6 text-green-600"></i></div><div class="value"><?php echo count(array_filter($users, fn($u)=>$u['role']==='Merchant')); ?></div><div class="label">Merchants</div></div>
<div class="stat-card"><div class="icon-wrap bg-purple-50"><i data-lucide="shield" class="w-6 h-6 text-purple-600"></i></div><div class="value"><?php echo count(array_filter($users, fn($u)=>$u['role']==='Admin')); ?></div><div class="label">Admins</div></div>
</div>
<div class="card overflow-hidden"><div class="overflow-x-auto">
<table class="data-table"><thead><tr><th>#</th><th>User</th><th>Email</th><th>Role</th><th>Orders</th><th>Joined</th></tr></thead><tbody>
<?php foreach ($users as $u): ?>
<tr>
<td class="font-bold text-primary"><?php echo $u['id']; ?></td>
<td><div class="flex items-center gap-3">
<img src="<?php echo htmlspecialchars($u['avatar_url'] ?: 'https://api.dicebear.com/7.x/notionists/svg?seed='.urlencode($u['full_name'])); ?>" class="w-9 h-9 rounded-full"/>
<div class="font-semibold"><?php echo htmlspecialchars($u['full_name']); ?></div>
</div></td>
<td class="text-sm text-gray-500"><?php echo htmlspecialchars($u['email']); ?></td>
<td><span class="badge <?php echo $u['role']==='Admin'?'badge-primary':($u['role']==='Merchant'?'badge-success':'badge-neutral'); ?> text-xs"><?php echo $u['role']; ?></span></td>
<td class="font-semibold"><?php echo $u['order_count']; ?></td>
<td class="text-sm text-gray-500"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div></div></div></div>
<script>lucide.createIcons();</script></body></html>
