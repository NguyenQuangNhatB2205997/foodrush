<?php
/**
 * merchant/merchant-reviews.php
 * Module to view and reply to customer reviews.
 */
require_once '../includes/db-connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Merchant') {
    header("Location: ../auth.php");
    exit;
}

$merchant_id = $_SESSION['user_id'];
$merchant_name = $_SESSION['user_name'];

// Get Restaurant
$res_query = mysqli_query($conn, "SELECT id, name, is_open FROM restaurants WHERE owner_id = $merchant_id LIMIT 1");
$restaurant = mysqli_fetch_assoc($res_query);

if (!$restaurant) {
    die("Error: No restaurant linked to your merchant account.");
}

$rest_id = $restaurant['id'];
$is_open = $restaurant['is_open'];

// Fetch Reviews
$reviews = [];
$stats = ['total' => 0, 'replied' => 0, 'avg_rating' => 0, 'sum_rating' => 0];

$rq = mysqli_query($conn, "
    SELECT r.*, u.full_name, u.avatar_url, o.total_amount 
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN orders o ON r.order_id = o.id
    WHERE r.restaurant_id = $rest_id
    ORDER BY r.created_at DESC
");

while ($row = mysqli_fetch_assoc($rq)) {
    $reviews[] = $row;
    $stats['total']++;
    $stats['sum_rating'] += $row['rating'];
    if (!empty($row['merchant_reply'])) {
        $stats['replied']++;
    }
}
if ($stats['total'] > 0) {
    $stats['avg_rating'] = number_format($stats['sum_rating'] / $stats['total'], 1);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Customer Reviews | Merchant | FoodRush</title>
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
    <a href="merchant-menu.php" class="relative py-3 font-medium text-sm text-gray-500 hover:text-gray-800 transition-colors">
      Menu Management
    </a>
    <a href="merchant-reviews.php" class="relative py-3 font-semibold text-sm text-primary">
      Customer Reviews
      <div class="absolute bottom-0 left-0 w-full h-0.5 bg-primary rounded-t-full"></div>
    </a>
  </div>
</nav>

<div class="container-app py-6 space-y-6">

  <!-- Header -->
  <div class="flex items-center justify-between">
    <div>
      <h1 class="font-heading font-bold text-xl">Customer Reviews</h1>
      <p class="text-sm text-gray-500">Respond to feedback to build trust with your customers.</p>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="grid grid-cols-3 gap-4">
    <div class="card p-4 flex items-center gap-3 border-l-4 border-l-blue-400">
      <div class="icon-wrap bg-blue-50"><i data-lucide="star" class="w-5 h-5 text-blue-500 fill-blue-500"></i></div>
      <div><div class="text-xs text-gray-500 font-semibold uppercase">Avg Rating</div><div class="font-heading font-black text-xl leading-tight"><?php echo $stats['avg_rating']; ?></div></div>
    </div>
    <div class="card p-4 flex items-center gap-3 border-l-4 border-l-gray-300">
      <div class="icon-wrap bg-gray-100"><i data-lucide="message-square" class="w-5 h-5 text-gray-500"></i></div>
      <div><div class="text-xs text-gray-500 font-semibold uppercase">Total Reviews</div><div class="font-heading font-black text-xl leading-tight"><?php echo $stats['total']; ?></div></div>
    </div>
    <div class="card p-4 flex items-center gap-3 border-l-4 border-l-green-400">
      <div class="icon-wrap bg-green-50"><i data-lucide="reply" class="w-5 h-5 text-green-500"></i></div>
      <div><div class="text-xs text-gray-500 font-semibold uppercase">Replied</div><div class="font-heading font-black text-xl leading-tight"><?php echo $stats['replied']; ?></div></div>
    </div>
  </div>

  <!-- Reviews List -->
  <div class="space-y-4">
    <?php if(empty($reviews)): ?>
      <div class="card p-10 text-center text-gray-400">No reviews yet.</div>
    <?php else: ?>
      <?php foreach($reviews as $r): 
         $avatar = $r['avatar_url'] ? '../'.ltrim($r['avatar_url'], './') : 'https://api.dicebear.com/7.x/avataaars/svg?seed='.$r['user_id'];
      ?>
      <div class="card p-5 border-l-2 <?php echo empty($r['merchant_reply']) ? 'border-l-amber-400' : 'border-l-green-400'; ?>">
        <div class="flex items-start justify-between gap-4">
          
          <div class="flex items-start gap-3 w-full">
            <img src="<?php echo htmlspecialchars($avatar); ?>" class="w-10 h-10 rounded-full object-cover bg-gray-100" />
            <div class="flex-1">
              <div class="flex items-center gap-2">
                <span class="font-bold text-sm text-gray-900"><?php echo htmlspecialchars($r['full_name']); ?></span>
                <span class="text-xs text-gray-400">&middot; <?php echo date('M d, Y', strtotime($r['created_at'])); ?></span>
                <?php if(empty($r['merchant_reply'])): ?>
                  <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 uppercase tracking-widest">Needs Reply</span>
                <?php endif; ?>
              </div>
              <div class="flex items-center gap-1 mt-1">
                <?php for($i=1; $i<=5; $i++): ?>
                  <i data-lucide="star" class="w-3.5 h-3.5 <?php echo $i <= $r['rating'] ? 'text-amber-400 fill-amber-400' : 'text-gray-200'; ?>"></i>
                <?php endfor; ?>
                <?php if($r['total_amount']): ?>
                <span class="text-xs text-gray-400 ml-2 border-l pl-2">Ordered $<?php echo number_format($r['total_amount']/100, 2); ?></span>
                <?php endif; ?>
              </div>
              
              <?php if(!empty($r['comment'])): ?>
              <p class="text-sm text-gray-600 mt-2"><?php echo nl2br(htmlspecialchars($r['comment'])); ?></p>
              <?php else: ?>
              <p class="text-sm text-gray-400 italic mt-2">No comment provided.</p>
              <?php endif; ?>

              <!-- Merchant Reply Section -->
              <div class="mt-4 pt-3 border-t border-gray-100">
                <?php if(empty($r['merchant_reply'])): ?>
                   <button onclick="openReplyModal(<?php echo $r['id']; ?>, '')" class="text-sm font-semibold text-primary hover:text-orange-700 flex items-center gap-1 transition">
                     <i data-lucide="reply" class="w-4 h-4"></i> Write a response
                   </button>
                <?php else: ?>
                   <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 relative group">
                     <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wide mb-1 flex items-center gap-1.5"><i data-lucide="building-2" class="w-3 h-3 text-primary"></i> Response from Owner</h4>
                     <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($r['merchant_reply'])); ?></p>
                     
                     <button onclick="openReplyModal(<?php echo $r['id']; ?>, `<?php echo htmlspecialchars(addslashes($r['merchant_reply'])); ?>`)" 
                             class="absolute top-3 right-3 text-gray-400 hover:text-primary transition opacity-0 group-hover:opacity-100">
                       <i data-lucide="edit-2" class="w-4 h-4"></i>
                     </button>
                   </div>
                <?php endif; ?>
              </div>

            </div>
          </div>

        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Reply Modal -->
<div id="reply-modal" class="modal-overlay">
  <div class="modal-box" style="max-width: 500px;">
    <div class="flex items-center justify-between p-5 border-b border-gray-100 bg-gray-50/50 rounded-t-2xl">
      <h3 class="font-heading font-bold text-lg">Respond to Review</h3>
      <button type="button" onclick="closeModal()" class="w-8 h-8 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:text-black transition">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    
    <div class="p-5">
      <form id="reply-form" onsubmit="submitReply(event)">
        <input type="hidden" id="reply-review-id" name="review_id" />
        
        <div>
          <label class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Your Response</label>
          <textarea id="reply-text" name="reply_text" rows="4" class="input-field mt-1.5 resize-none py-3 text-sm" placeholder="Thank the customer for their feedback..." required></textarea>
        </div>

        <div class="pt-5 mt-5 flex gap-3 justify-end border-t border-gray-100">
          <button type="button" class="btn btn-ghost border border-gray-200 text-gray-600 text-sm" onclick="closeModal()">Cancel</button>
          <button type="submit" class="btn btn-primary text-sm shadow-md flex gap-2">
            <i data-lucide="send" class="w-4 h-4"></i> Submit Reply
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
lucide.createIcons();

function openReplyModal(reviewId, currentText) {
  document.getElementById('reply-review-id').value = reviewId;
  document.getElementById('reply-text').value = currentText;
  document.getElementById('reply-modal').classList.add('open');
}

function closeModal() {
  document.getElementById('reply-modal').classList.remove('open');
}

function submitReply(e) {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  btn.disabled = true;
  btn.innerHTML = 'Submitting...';

  const fd = new FormData(e.target);
  fd.append('action', 'reply_review');

  fetch('../api/merchant-action.php', { method: 'POST', body: fd })
    .then(r => r.json()).then(res => {
      if(res.success) {
        location.reload();
      } else {
        alert("Error: " + (res.message || "Something went wrong"));
        btn.disabled = false;
        btn.innerHTML = 'Submit Reply';
      }
    }).catch(err => {
      console.error(err);
      alert("Network error.");
      btn.disabled = false;
      btn.innerHTML = 'Submit Reply';
    });
}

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
