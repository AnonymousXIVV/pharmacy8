<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$user  = rx_require_auth('/login');
$items = rx_cart_items();
if (empty($items)) { header('Location: /cart'); exit; }

$total    = rx_cart_total($items);
$shipping = $total >= 3000 ? 0 : 299;
$grand    = $total + $shipping;
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $addr1    = trim($_POST['address_line1'] ?? '');
    $addr2    = trim($_POST['address_line2'] ?? '');
    $city     = trim($_POST['city'] ?? '');
    $postcode = strtoupper(trim($_POST['postcode'] ?? ''));
    $notes    = trim($_POST['notes'] ?? '');

    if (!$addr1)    $errors[] = 'Address line 1 is required.';
    if (!$city)     $errors[] = 'City is required.';
    if (!$postcode) $errors[] = 'Postcode is required.';

    if (empty($errors)) {
        $db = rx_db();
        $db->beginTransaction();
        try {
            $orderId = rx_exec(
                "INSERT INTO rx_orders (user_id, total_pence, address_line1, address_line2, city, postcode, country, notes, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'GB', ?, datetime('now'))",
                [$user['id'], $grand, $addr1, $addr2 ?: null, $city, $postcode, $notes ?: null]
            );
            foreach ($items as $item) {
                rx_exec('INSERT INTO rx_order_items (order_id, product_id, name, price_pence, qty) VALUES (?,?,?,?,?)',
                    [$orderId, $item['product_id'], $item['name'], $item['price_pence'], $item['qty']]);
            }
            $db->commit();
            rx_cart_clear();
            header('Location: /payment/' . $orderId);
            exit;
        } catch (\Throwable $e) {
            $db->rollBack();
            $errors[] = 'Could not place order. Please try again.';
        }
    }

    $addr1 = htmlspecialchars($addr1); $addr2 = htmlspecialchars($addr2);
    $city  = htmlspecialchars($city);  $postcode = htmlspecialchars($postcode);
    $notes = htmlspecialchars($notes);
} else {
    $addr1    = htmlspecialchars($user['address_line1'] ?? '');
    $addr2    = htmlspecialchars($user['address_line2'] ?? '');
    $city     = htmlspecialchars($user['city'] ?? '');
    $postcode = htmlspecialchars($user['postcode'] ?? '');
    $notes    = '';
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-8">
  <h1 class="text-2xl font-bold mb-6" style="color:#DDE4F0;">Checkout</h1>

  <?php if (!empty($errors)): ?>
    <div class="rounded-xl p-4 mb-6" style="background:rgba(248,113,113,0.08);border:1px solid rgba(248,113,113,0.25);color:#F87171;">
      <?php foreach ($errors as $e): ?><p class="text-sm">✕ <?= htmlspecialchars($e) ?></p><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="post" class="flex flex-col lg:flex-row gap-6">
    <div class="flex-1 space-y-5">
      <!-- Delivery -->
      <div class="rx-card p-6">
        <h2 class="font-bold mb-5 flex items-center gap-2" style="color:#DDE4F0;">
          <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold" style="background:#4D82F0;color:#fff;">1</span>
          Delivery Address
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Address Line 1 *</label>
            <input type="text" name="address_line1" value="<?= $addr1 ?>" required placeholder="House number and street name" class="rx-input"/>
          </div>
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Address Line 2</label>
            <input type="text" name="address_line2" value="<?= $addr2 ?>" placeholder="Flat, unit (optional)" class="rx-input"/>
          </div>
          <div>
            <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">City *</label>
            <input type="text" name="city" value="<?= $city ?>" required class="rx-input"/>
          </div>
          <div>
            <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Postcode *</label>
            <input type="text" name="postcode" value="<?= $postcode ?>" required class="rx-input"/>
          </div>
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color:#3D4A65;">Delivery Notes</label>
            <textarea name="notes" rows="2" placeholder="Leave by door, ring bell, etc." class="rx-input" style="resize:none;"><?= $notes ?></textarea>
          </div>
        </div>
      </div>

      <!-- Order review -->
      <div class="rx-card p-6">
        <h2 class="font-bold mb-4 flex items-center gap-2" style="color:#DDE4F0;">
          <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold" style="background:#4D82F0;color:#fff;">2</span>
          Review Your Order
        </h2>
        <div class="space-y-3">
          <?php foreach ($items as $item): ?>
            <div class="flex items-center gap-3 py-3" style="border-bottom:1px solid #1E2538;">
              <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 overflow-hidden" style="background:#181D2E;">
                <?= rx_img_tag($item, 'w-full h-full object-cover') ?>
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium truncate" style="color:#DDE4F0;"><?= htmlspecialchars($item['name']) ?></p>
                <p class="text-xs" style="color:#3D4A65;">Qty: <?= $item['qty'] ?> × <?= rx_price($item['price_pence']) ?></p>
              </div>
              <span class="font-semibold text-sm shrink-0" style="color:#DDE4F0;"><?= rx_price($item['price_pence'] * $item['qty']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Summary -->
    <div class="lg:w-80 shrink-0">
      <div class="rx-card p-6 sticky top-28">
        <h2 class="font-bold mb-4" style="color:#DDE4F0;">Order Total</h2>
        <div class="space-y-3 text-sm">
          <div class="flex justify-between" style="color:#6B7A99;"><span>Subtotal</span><span><?= rx_price($total) ?></span></div>
          <div class="flex justify-between" style="color:#6B7A99;">
            <span>Delivery</span>
            <span><?= $shipping===0 ? '<span style="color:#34D399;font-weight:600;">Free</span>' : rx_price($shipping) ?></span>
          </div>
          <div class="flex justify-between font-bold text-base pt-3" style="color:#DDE4F0;border-top:1px solid #1E2538;">
            <span>Total</span><span><?= rx_price($grand) ?></span>
          </div>
        </div>
        <button type="submit" class="rx-btn rx-btn-primary w-full mt-5 justify-center">
          Continue to Payment →
        </button>
        <p class="text-xs text-center mt-3" style="color:#3D4A65;">You'll choose a payment method next</p>
        <p class="text-xs text-center mt-1" style="color:#3D4A65;">Delivering to: <span style="color:#DDE4F0;"><?= htmlspecialchars($user['name']) ?></span></p>
      </div>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
