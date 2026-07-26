<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$user     = rx_current_user();
$items    = rx_cart_items();
$total    = rx_cart_total($items);
$shipping = $total >= 3000 ? 0 : 299;
$grand    = $total + $shipping;
$pageTitle = 'My Cart';
require __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-8">
  <h1 class="text-2xl font-bold mb-6" style="color:#DDE4F0;">
    Shopping Cart <?php if (!empty($items)): ?><span class="text-base font-normal" style="color:#3D4A65;">(<?= count($items) ?> item<?= count($items)!==1?'s':'' ?>)</span><?php endif; ?>
  </h1>

  <?php if (empty($items)): ?>
    <div class="rx-card py-28 text-center">
      <p class="text-6xl mb-4">🛒</p>
      <h2 class="text-xl font-semibold mb-2" style="color:#DDE4F0;">Your cart is empty</h2>
      <p class="text-sm mb-6" style="color:#6B7A99;">Add some medicines or health products to get started.</p>
      <a href="/products" class="rx-btn rx-btn-primary inline-flex">Browse Products</a>
    </div>
  <?php else: ?>
    <div class="flex flex-col lg:flex-row gap-6">

      <!-- Items -->
      <div class="flex-1">
        <div class="rx-card overflow-hidden divide-y" style="divide-color:#1E2538;">
          <?php foreach ($items as $item): ?>
            <div class="p-5 flex items-center gap-4">
              <a href="/products/<?= $item['product_id'] ?>/<?= urlencode($item['slug']) ?>"
                class="w-16 h-16 rounded-xl flex items-center justify-center shrink-0 overflow-hidden" style="background:#181D2E;">
                <?= rx_img_tag($item, 'w-full h-full object-cover') ?>
              </a>
              <div class="flex-1 min-w-0">
                <a href="/products/<?= $item['product_id'] ?>/<?= urlencode($item['slug']) ?>"
                  class="font-semibold text-sm leading-snug line-clamp-2 transition-colors"
                  style="color:#DDE4F0;" onmouseover="this.style.color='#4D82F0'" onmouseout="this.style.color='#DDE4F0'">
                  <?= htmlspecialchars($item['name']) ?>
                </a>
                <p class="text-sm font-bold mt-1" style="color:#4D82F0;"><?= rx_price($item['price_pence']) ?></p>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <form method="post" action="/cart/update" class="flex items-center rounded-lg overflow-hidden" style="border:1px solid #1E2538;">
                  <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>"/>
                  <button name="qty" value="<?= $item['qty']-1 ?>" class="px-2.5 py-2 font-bold transition-colors" style="color:#6B7A99;" onmouseover="this.style.background='#1E2538'" onmouseout="this.style.background='transparent'">−</button>
                  <span class="px-3 text-sm font-semibold" style="color:#DDE4F0;"><?= $item['qty'] ?></span>
                  <button name="qty" value="<?= $item['qty']+1 ?>" class="px-2.5 py-2 font-bold transition-colors" style="color:#6B7A99;" onmouseover="this.style.background='#1E2538'" onmouseout="this.style.background='transparent'">+</button>
                </form>
                <form method="post" action="/cart/remove">
                  <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>"/>
                  <button type="submit" class="p-2 rounded-lg transition-colors" style="color:#3D4A65;" onmouseover="this.style.color='#F87171'" onmouseout="this.style.color='#3D4A65'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                  </button>
                </form>
              </div>
              <div class="text-right shrink-0 w-20">
                <span class="font-bold" style="color:#DDE4F0;"><?= rx_price($item['price_pence'] * $item['qty']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="mt-3 flex justify-between">
          <a href="/products" class="text-sm" style="color:#4D82F0;">← Continue Shopping</a>
          <form method="post" action="/cart/clear">
            <button class="text-sm transition-colors" style="color:#3D4A65;" onmouseover="this.style.color='#F87171'" onmouseout="this.style.color='#3D4A65'">Clear cart</button>
          </form>
        </div>
      </div>

      <!-- Summary -->
      <div class="lg:w-80 shrink-0">
        <div class="rx-card p-6 sticky top-28">
          <h2 class="font-bold mb-4" style="color:#DDE4F0;">Order Summary</h2>
          <div class="space-y-3 text-sm">
            <div class="flex justify-between" style="color:#6B7A99;"><span>Subtotal</span><span><?= rx_price($total) ?></span></div>
            <div class="flex justify-between" style="color:#6B7A99;">
              <span>Delivery</span>
              <span><?= $shipping === 0 ? '<span style="color:#34D399;font-weight:600;">Free</span>' : rx_price($shipping) ?></span>
            </div>
            <?php if ($total < 3000): ?>
              <p class="text-xs rounded-lg px-3 py-2" style="background:rgba(77,130,240,0.08);color:#4D82F0;">Add <?= rx_price(3000 - $total) ?> more for free delivery</p>
            <?php endif; ?>
            <div class="flex justify-between font-bold text-base pt-3" style="color:#DDE4F0;border-top:1px solid #1E2538;">
              <span>Total</span><span><?= rx_price($grand) ?></span>
            </div>
          </div>
          <a href="/checkout" class="rx-btn rx-btn-primary w-full mt-5 justify-center">Proceed to Checkout</a>
          <p class="text-xs text-center mt-3" style="color:#3D4A65;">🔒 Secure checkout</p>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
