<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$pageTitle  = 'Home';
$user       = rx_current_user();
$categories = rx_query('SELECT * FROM rx_categories ORDER BY sort_order');
$featured   = rx_query('SELECT p.*, c.name AS cat_name FROM rx_products p JOIN rx_categories c ON c.id = p.category_id WHERE p.active = 1 ORDER BY p.id LIMIT 8');
$rxCats     = rx_query("SELECT * FROM rx_categories WHERE slug IN ('pain','anxiety','sleep','weight','muscle','cardiovascular','diabetes','respiratory') ORDER BY sort_order");

require __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section style="background:linear-gradient(160deg,#0D1220 0%,#0A0C10 60%,#0A1018 100%);border-bottom:1px solid #1E2538;" class="w-full">
  <div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-20 md:py-28">
    <div class="max-w-2xl">
      <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold mb-6" style="background:rgba(77,130,240,0.12);border:1px solid rgba(77,130,240,0.25);color:#4D82F0;">
        <span class="w-1.5 h-1.5 rounded-full bg-rx-brand inline-block" style="background:#4D82F0;"></span>
        GPhC Registered Online Pharmacy
      </div>
      <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-tight tracking-tight mb-5" style="color:#DDE4F0;">
        Your health,<br><span style="background:linear-gradient(90deg,#4D82F0,#2DD4BF);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">delivered.</span>
      </h1>
      <p class="text-lg leading-relaxed mb-8" style="color:#6B7A99;">
        Trusted medicines, vitamins and prescription treatments — ordered online, dispensed safely, delivered fast.
      </p>
      <form action="/products" method="get" class="flex max-w-lg">
        <div class="flex w-full rounded-xl overflow-hidden" style="border:1px solid #2A3448;">
          <input type="text" name="q" placeholder="Search medicines, vitamins, conditions…"
            class="flex-1 px-4 py-3.5 text-sm outline-none" style="background:#111420;color:#DDE4F0;"/>
          <button type="submit" class="rx-btn rx-btn-primary rounded-none px-6 shrink-0">Search</button>
        </div>
      </form>
      <div class="mt-6 flex flex-wrap gap-2">
        <?php foreach (array_slice($categories, 0, 6) as $c): ?>
          <a href="/products?cat=<?= urlencode($c['slug']) ?>"
            class="text-xs px-3 py-1.5 rounded-full font-medium transition-all"
            style="background:#1E2538;color:#6B7A99;border:1px solid #2A3448;"
            onmouseover="this.style.background='rgba(77,130,240,0.15)';this.style.color='#4D82F0';this.style.borderColor='rgba(77,130,240,0.3)'"
            onmouseout="this.style.background='#1E2538';this.style.color='#6B7A99';this.style.borderColor='#2A3448'">
            <?= $c['icon'] ?> <?= htmlspecialchars($c['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- Trust bar -->
<div class="w-full" style="background:#0D0F15;border-bottom:1px solid #1E2538;">
  <div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-5">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <?php foreach ([
        ['🛡️','GPhC Registered','Fully regulated pharmacy'],
        ['🚚','Free Delivery','On orders over £30'],
        ['⚡','Same-Day Dispatch','Order before 2pm'],
        ['🔒','Discreet Packaging','Plain sealed boxes'],
      ] as [$icon, $title, $sub]): ?>
        <div class="flex items-center gap-3">
          <span class="text-2xl"><?= $icon ?></span>
          <div>
            <p class="text-sm font-semibold" style="color:#DDE4F0;"><?= $title ?></p>
            <p class="text-xs" style="color:#3D4A65;"><?= $sub ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Featured Products -->
<section class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-14">
  <div class="flex items-center justify-between mb-8">
    <div>
      <h2 class="text-2xl font-bold" style="color:#DDE4F0;">Popular Products</h2>
      <p class="text-sm mt-1" style="color:#6B7A99;">Best-selling medicines and health essentials</p>
    </div>
    <a href="/products" class="text-sm font-medium transition-colors" style="color:#4D82F0;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#4D82F0'">View all →</a>
  </div>
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-4 gap-4">
    <?php foreach ($featured as $p): ?>
      <div class="rx-card rx-card-hover flex flex-col overflow-hidden">
        <a href="/products/<?= $p['id'] ?>/<?= urlencode($p['slug']) ?>" class="block">
          <div class="h-40 flex items-center justify-center overflow-hidden" style="background:#181D2E;">
            <?= rx_img_tag($p, 'w-full h-full object-cover') ?>
          </div>
        </a>
        <div class="p-4 flex flex-col flex-1">
          <p class="text-xs font-medium mb-1.5" style="color:#4D82F0;"><?= htmlspecialchars($p['cat_name']) ?></p>
          <a href="/products/<?= $p['id'] ?>/<?= urlencode($p['slug']) ?>"
            class="text-sm font-semibold leading-snug mb-3 flex-1 transition-colors"
            style="color:#DDE4F0;" onmouseover="this.style.color='#4D82F0'" onmouseout="this.style.color='#DDE4F0'">
            <?= htmlspecialchars($p['name']) ?>
          </a>
          <?php if ($p['requires_rx']): ?><span class="rx-badge-rx mb-2 self-start">Prescription</span><?php endif; ?>
          <div class="flex items-center justify-between mt-auto pt-3" style="border-top:1px solid #1E2538;">
            <span class="font-bold" style="color:#DDE4F0;"><?= rx_price($p['price_pence']) ?></span>
            <form method="post" action="/cart/add">
              <input type="hidden" name="product_id" value="<?= $p['id'] ?>"/>
              <input type="hidden" name="qty" value="1"/>
              <input type="hidden" name="redirect" value="/"/>
              <button type="submit" class="rx-btn rx-btn-primary text-xs py-1.5 px-3 rounded-lg">+ Add</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Prescription Categories -->
<section class="w-full" style="background:#0D0F15;border-top:1px solid #1E2538;border-bottom:1px solid #1E2538;">
  <div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-14">
    <div class="flex items-center gap-3 mb-2">
      <span class="rx-badge-rx">Prescription Only</span>
    </div>
    <h2 class="text-2xl font-bold mb-2" style="color:#DDE4F0;">Specialist Treatments</h2>
    <p class="text-sm mb-8 max-w-lg" style="color:#6B7A99;">Prescription medicines across key therapeutic areas, dispensed safely with a valid prescription.</p>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <?php foreach ($rxCats as $c): ?>
        <a href="/products?cat=<?= urlencode($c['slug']) ?>"
          class="rx-card rx-card-hover p-5 flex flex-col gap-3 transition-all"
          style="text-decoration:none;">
          <span class="text-3xl"><?= $c['icon'] ?></span>
          <span class="font-semibold text-sm" style="color:#DDE4F0;"><?= htmlspecialchars($c['name']) ?></span>
          <span class="text-xs" style="color:#4D82F0;">Browse →</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- How it works -->
<section class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-14">
  <h2 class="text-2xl font-bold mb-10 text-center" style="color:#DDE4F0;">How GrandRX Works</h2>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <?php foreach ([
      ['1','Browse & Select','Search our range of OTC medicines, vitamins and prescription products.','#4D82F0'],
      ['2','Checkout Securely','Create an account, add your delivery address, and pay with crypto.','#4D82F0'],
      ['3','Fast Delivery','Same-day dispatch on orders placed before 2pm. Track anytime.','#34D399'],
    ] as [$n,$t,$d,$c]): ?>
      <div class="rx-card p-6">
        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm font-bold mb-4" style="background:rgba(77,130,240,0.12);color:<?= $c ?>;"><?= $n ?></div>
        <h3 class="font-semibold mb-2" style="color:#DDE4F0;"><?= $t ?></h3>
        <p class="text-sm leading-relaxed" style="color:#6B7A99;"><?= $d ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
