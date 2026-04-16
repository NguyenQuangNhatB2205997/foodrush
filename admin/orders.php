<?php
require_once '../includes/db-connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') { header("Location: ../auth.php"); exit; }
$orders = [];
$q = mysqli_query($conn, "SELECT o.*, u.full_name as customer_name, r.name as restaurant_name FROM orders o LEFT JOIN users u ON o.user_id = u.id LEFT JOIN restaurants r ON o.restaurant_id = r.id ORDER BY o.id DESC LIMIT 100");
while ($row = mysqli_fetch_assoc($q)) { $orders[] = $row; }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Orders | Admin</title>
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
<a href="orders.php" class="sidebar-link active"><i data-lucide="package" class="w-4 h-4"></i> Orders</a>
<a href="users.php" class="sidebar-link"><i data-lucide="users" class="w-4 h-4"></i> Users</a>
<a href="../index.php" class="sidebar-link"><i data-lucide="home" class="w-4 h-4"></i> Home Page</a>
</nav><div class="px-3 mt-auto pt-4 border-t border-white/10"><a href="../logout.php" class="sidebar-link"><i data-lucide="log-out" class="w-4 h-4"></i> Sign Out</a></div></aside>
<div class="flex-1 overflow-auto">
<header class="bg-white border-b border-gray-100 px-6 py-4 sticky top-0 z-30"><h1 class="font-heading font-bold text-xl">Orders Management</h1><p class="text-sm text-gray-500"><?php echo count($orders); ?> orders</p></header>
<div class="p-6"><div class="card overflow-hidden"><div class="overflow-x-auto">
<table class="data-table"><thead><tr><th>#</th><th>Customer</th><th>Restaurant</th><th>Total</th><th>Status</th><th>Date</th></tr></thead><tbody>
<?php foreach ($orders as $o): ?>
<tr>
<td class="font-bold text-primary"><?php echo $o['id']; ?></td>
<td class="font-medium"><?php echo htmlspecialchars($o['customer_name'] ?? 'Guest'); ?></td>
<td class="text-sm"><?php echo htmlspecialchars($o['restaurant_name'] ?? 'N/A'); ?></td>
<td class="font-bold">$<?php echo number_format($o['total_amount'] / 100, 2); ?></td>
<td><span class="pill <?php echo $o['status']==='Delivered'?'pill-completed':($o['status']==='Cancelled'?'pill-cancelled':'pill-preparing'); ?>"><?php echo $o['status']; ?></span></td>
<td class="text-sm text-gray-500"><?php echo date('M d, Y', strtotime($o['order_date'])); ?></td>
</tr>
<?php endforeach; ?>
<?php if (empty($orders)): ?><tr><td colspan="6" class="text-center text-gray-400 py-10">No orders yet.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div></div>
<script>lucide.createIcons();</script></body></html>
