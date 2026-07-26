<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$user   = rx_require_auth('/login');
$orders = rx_query('SELECT * FROM rx_orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 30', [$user['id']]);

$statusColors = [
    'pending'    => ['rgba(245,158,11,0.12)', '#F59E0B', 'rgba(245,158,11,0.25)'],
    'confirmed'  => ['rgba(77,130,240,0.12)', '#4D82F0', 'rgba(77,130,240,0.25)'],
    'processing' => ['rgba(99,102,241,0.12)', '#818CF8', 'rgba(99,102,241,0.25)'],
    'dispatched' => ['rgba(168,85,247,0.12)', '#C084FC', 'rgba(168,85,247,0.25)'],
    'delivered'  => ['rgba(52,211,153,0.12)', '#34D399', 'rgba(52,211,153,0.25)'],
    'cancelled'  => ['rgba(248,113,113,0.12)','#F87171', 'rgba(248,113,113,0.25)'],
];

$delivered  = array_filter($orders, fn($o) => $o['status'] === 'delivered');
$totalSpent = array_sum(array_column($orders, 'total_pence'));
$pageTitle  = 'My Account';
require __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-8">
  <!-- Header -->
  <div class="flex items-center gap-4 mb-8">
    <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-xl font-bold shrink-0" style="background:rgba(77,130,240,0.12);color:#4D82F0;">
      <?= strtoupper(substr($user['name'], 0, 1)) ?>
    </div>
    <div class="flex-1">
      <h1 class="text-2xl font-bold" style="color:#DDE4F0;"><?= htmlspecialchars($user['name']) ?></h1>
      <p class="text-sm" style="color:#3D4A65;"><?= htmlspecialchars($user['email']) ?></p>
    </div>
    <a href="/logout" class="rx-btn rx-btn-ghost text-sm py-2 px-4" style="color:#F87171;border-color:rgba(248,113,113,0.2);"
      onmouseover="this.style.background='rgba(248,113,113,0.08)'" onmouseout="this.style.background='rgba(255,255,255,0.06)'">Logout</a>
  </div>

  <!-- Stats -->
  <div class="grid grid-cols-3 gap-4 mb-8">
    <?php foreach ([
      [count($orders), 'Total Orders', '#4D82F0'],
      [count($delivered), 'Delivered', '#34D399'],
      [rx_price($totalSpent), 'Total Spent', '#DDE4F0'],
    ] as [$val, $label, $color]): ?>
      <div class="rx-card p-5 text-center">
        <p class="text-3xl font-extrabold mb-1" style="color:<?= $color ?>;"><?= $val ?></p>
        <p class="text-xs" style="color:#3D4A65;"><?= $label ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Orders -->
  <h2 class="text-xl font-bold mb-4" style="color:#DDE4F0;">Order History</h2>

  <?php if (empty($orders)): ?>
    <div class="rx-card py-20 text-center">
      <p class="text-5xl mb-3">📦</p>
      <p class="font-semibold mb-1" style="color:#DDE4F0;">No orders yet</p>
      <p class="text-sm mb-5" style="color:#3D4A65;">Start shopping to place your first order.</p>
      <a href="/products" class="rx-btn rx-btn-primary inline-flex">Browse Products</a>
    </div>
  <?php else: ?>
    <div class="space-y-3">
      <?php foreach ($orders as $o):
        [$sbg, $scol, $sborder] = $statusColors[$o['status']] ?? ['rgba(255,255,255,0.05)', '#6B7A99', '#1E2538'];
        $itemCount = (int)(rx_one('SELECT COUNT(*) AS n FROM rx_order_items WHERE order_id = ?', [$o['id']])['n'] ?? 0);
      ?>
        <a href="/account/orders/<?= $o['id'] ?>"
          class="rx-card rx-card-hover flex items-center gap-4 p-5 block transition-all">
          <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 font-bold text-sm" style="background:rgba(77,130,240,0.1);color:#4D82F0;">
            #<?= $o['id'] ?>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-1 flex-wrap">
              <span class="text-sm font-semibold" style="color:#DDE4F0;">Order #<?= $o['id'] ?></span>
              <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold" style="background:<?= $sbg ?>;color:<?= $scol ?>;border:1px solid <?= $sborder ?>;">
                <?= ucfirst($o['status']) ?>
              </span>
              <?php if ($o['paid_at'] && !$o['payment_asset']): ?>
              <?php elseif ($o['payment_asset']): ?>
                <span class="text-xs px-2 py-0.5 rounded-full" style="background:rgba(52,211,153,0.1);color:#34D399;border:1px solid rgba(52,211,153,0.2);">
                  <?= htmlspecialchars($o['payment_asset']) ?> sent
                </span>
              <?php endif; ?>
            </div>
            <p class="text-xs" style="color:#3D4A65;">
              <?= date('j M Y', strtotime($o['created_at'])) ?> ·
              <?= $itemCount ?> item<?= $itemCount!==1?'s':'' ?> ·
              <?= htmlspecialchars($o['city']) ?>
            </p>
          </div>
          <div class="text-right shrink-0">
            <p class="font-bold" style="color:#DDE4F0;"><?= rx_price($o['total_pence']) ?></p>
            <p class="text-xs mt-1" style="color:#4D82F0;">View →</p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
