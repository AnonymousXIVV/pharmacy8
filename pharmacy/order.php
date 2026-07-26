<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$user    = rx_require_auth('/login');
$parts   = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$orderId = (int)end($parts);

$order = rx_one('SELECT * FROM rx_orders WHERE id = ? AND user_id = ?', [$orderId, $user['id']]);
if (!$order) { header('Location: /account'); exit; }

$items = rx_query('SELECT * FROM rx_order_items WHERE order_id = ?', [$orderId]);

$statusColors = [
    'pending'    => ['rgba(245,158,11,0.12)', '#F59E0B', 'rgba(245,158,11,0.25)'],
    'confirmed'  => ['rgba(77,130,240,0.12)', '#4D82F0', 'rgba(77,130,240,0.25)'],
    'processing' => ['rgba(99,102,241,0.12)', '#818CF8', 'rgba(99,102,241,0.25)'],
    'dispatched' => ['rgba(168,85,247,0.12)', '#C084FC', 'rgba(168,85,247,0.25)'],
    'delivered'  => ['rgba(52,211,153,0.12)', '#34D399', 'rgba(52,211,153,0.25)'],
    'cancelled'  => ['rgba(248,113,113,0.12)','#F87171', 'rgba(248,113,113,0.25)'],
];
[$sbg, $scol, $sborder] = $statusColors[$order['status']] ?? ['rgba(255,255,255,0.05)', '#6B7A99', '#1E2538'];

$steps   = ['pending','confirmed','processing','dispatched','delivered'];
$curStep = array_search($order['status'], $steps);

$itemsTotal   = array_sum(array_map(fn($i) => $i['price_pence'] * $i['qty'], $items));
$shippingCost = $order['total_pence'] - $itemsTotal;

$pageTitle = 'Order #' . $orderId;
require __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-[900px] mx-auto px-4 sm:px-6 lg:px-8 py-8">
  <a href="/account" class="inline-flex items-center gap-2 text-sm mb-6 transition-colors" style="color:#4D82F0;"
    onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#4D82F0'">
    ← Back to my orders
  </a>

  <!-- Header card -->
  <div class="rx-card p-6 mb-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
      <div>
        <h1 class="text-xl font-bold" style="color:#DDE4F0;">Order #<?= $orderId ?></h1>
        <p class="text-sm mt-0.5" style="color:#3D4A65;">Placed <?= date('j F Y, g:ia', strtotime($order['created_at'])) ?></p>
      </div>
      <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold"
        style="background:<?= $sbg ?>;color:<?= $scol ?>;border:1px solid <?= $sborder ?>;">
        <?= ucfirst($order['status']) ?>
      </span>
    </div>

    <!-- Progress -->
    <?php if ($order['status'] !== 'cancelled'): ?>
      <div class="flex items-center">
        <?php foreach ($steps as $i => $step):
          $done   = $curStep !== false && $i <= $curStep;
          $active = $curStep !== false && $i === $curStep;
        ?>
          <div class="flex items-center <?= $i < count($steps)-1 ? 'flex-1' : '' ?>">
            <div class="flex flex-col items-center">
              <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all"
                style="<?= $done ? 'background:#4D82F0;color:#fff;' : 'background:#1E2538;color:#3D4A65;' ?>">
                <?= ($done && !$active) ? '✓' : ($i+1) ?>
              </div>
              <p class="text-xs mt-1 hidden sm:block" style="color:<?= $done ? '#4D82F0' : '#3D4A65' ?>;"><?= ucfirst($step) ?></p>
            </div>
            <?php if ($i < count($steps)-1): ?>
              <div class="flex-1 h-0.5 mx-2" style="background:<?= ($curStep!==false && $i < $curStep) ? '#4D82F0' : '#1E2538' ?>;"></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Payment info -->
  <?php if ($order['payment_asset']): ?>
    <div class="rx-card p-5 mb-5">
      <h3 class="font-semibold mb-3" style="color:#DDE4F0;">Payment Submitted</h3>
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
        <div>
          <p class="text-xs mb-1" style="color:#3D4A65;">Cryptocurrency</p>
          <p class="font-semibold" style="color:#DDE4F0;"><?= htmlspecialchars($order['payment_asset']) ?></p>
        </div>
        <?php if ($order['payment_network']): ?>
          <div>
            <p class="text-xs mb-1" style="color:#3D4A65;">Network</p>
            <p class="font-semibold" style="color:#DDE4F0;"><?= htmlspecialchars($order['payment_network']) ?></p>
          </div>
        <?php endif; ?>
        <div class="<?= !$order['payment_network'] ? 'col-span-2' : '' ?> sm:col-span-1">
          <p class="text-xs mb-1" style="color:#3D4A65;">Payment sent</p>
          <p class="font-semibold" style="color:#34D399;"><?= date('j M Y', strtotime($order['paid_at'])) ?></p>
        </div>
        <?php if ($order['payment_address']): ?>
          <div class="col-span-2 sm:col-span-3">
            <p class="text-xs mb-1" style="color:#3D4A65;">Address</p>
            <code class="text-xs break-all font-mono" style="color:#6B7A99;"><?= htmlspecialchars($order['payment_address']) ?></code>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php elseif ($order['status'] === 'pending'): ?>
    <div class="rx-card p-5 mb-5 flex items-center gap-4">
      <div>
        <p class="font-semibold mb-1" style="color:#F59E0B;">Payment Pending</p>
        <p class="text-sm" style="color:#6B7A99;">Your order is awaiting payment. Complete payment to confirm your order.</p>
      </div>
      <a href="/payment/<?= $orderId ?>" class="rx-btn rx-btn-primary shrink-0">Pay Now</a>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-5">
    <!-- Delivery -->
    <div class="rx-card p-5">
      <p class="text-xs font-semibold uppercase tracking-widest mb-3" style="color:#3D4A65;">Delivery Address</p>
      <p class="font-semibold" style="color:#DDE4F0;"><?= htmlspecialchars($user['name']) ?></p>
      <p class="text-sm mt-1" style="color:#6B7A99;"><?= htmlspecialchars($order['address_line1']) ?></p>
      <?php if ($order['address_line2']): ?><p class="text-sm" style="color:#6B7A99;"><?= htmlspecialchars($order['address_line2']) ?></p><?php endif; ?>
      <p class="text-sm" style="color:#6B7A99;"><?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['postcode']) ?></p>
    </div>
    <!-- Summary -->
    <div class="rx-card p-5">
      <p class="text-xs font-semibold uppercase tracking-widest mb-3" style="color:#3D4A65;">Payment Summary</p>
      <div class="space-y-2 text-sm">
        <div class="flex justify-between" style="color:#6B7A99;"><span>Items</span><span><?= rx_price($itemsTotal) ?></span></div>
        <div class="flex justify-between" style="color:#6B7A99;"><span>Delivery</span><span><?= $shippingCost<=0?'<span style="color:#34D399;">Free</span>':rx_price($shippingCost) ?></span></div>
        <div class="flex justify-between font-bold pt-2" style="color:#DDE4F0;border-top:1px solid #1E2538;"><span>Total</span><span><?= rx_price($order['total_pence']) ?></span></div>
      </div>
    </div>
  </div>

  <!-- Items -->
  <div class="rx-card overflow-hidden">
    <div class="px-5 py-4" style="border-bottom:1px solid #1E2538;">
      <h3 class="font-semibold" style="color:#DDE4F0;">Items Ordered (<?= count($items) ?>)</h3>
    </div>
    <div>
      <?php foreach ($items as $item): ?>
        <div class="px-5 py-4 flex items-center gap-4" style="border-bottom:1px solid #1E2538;">
          <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl shrink-0" style="background:#181D2E;">💊</div>
          <div class="flex-1 min-w-0">
            <p class="font-medium text-sm" style="color:#DDE4F0;"><?= htmlspecialchars($item['name']) ?></p>
            <p class="text-xs mt-0.5" style="color:#3D4A65;">Qty: <?= $item['qty'] ?> × <?= rx_price($item['price_pence']) ?></p>
          </div>
          <span class="font-bold text-sm shrink-0" style="color:#DDE4F0;"><?= rx_price($item['price_pence'] * $item['qty']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($order['notes']): ?>
    <div class="mt-4 rounded-xl p-4 text-sm" style="background:rgba(245,158,11,0.07);border:1px solid rgba(245,158,11,0.2);color:#F59E0B;">
      <span class="font-semibold">Delivery note:</span> <?= htmlspecialchars($order['notes']) ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
