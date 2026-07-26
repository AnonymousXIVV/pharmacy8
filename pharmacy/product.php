<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$user = rx_current_user();
$parts = explode('/', trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
$productId = (int)($parts[1] ?? 0);

$product = rx_one('SELECT p.*, c.name AS cat_name, c.slug AS cat_slug FROM rx_products p JOIN rx_categories c ON c.id = p.category_id WHERE p.id = ? AND p.active = 1', [$productId]);

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Not Found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="flex flex-col items-center justify-center py-32 text-center"><p class="text-5xl mb-4">🔍</p><h1 class="text-xl font-bold mb-2" style="color:#DDE4F0;">Product not found</h1><a href="/products" style="color:#4D82F0;">Back to products</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$related = rx_query('SELECT * FROM rx_products WHERE category_id = ? AND id != ? AND active = 1 LIMIT 4', [$product['category_id'], $product['id']]);
$pageTitle = $product['name'];
require __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-8">
  <!-- Breadcrumb -->
  <nav class="flex items-center gap-2 text-xs mb-6" style="color:#3D4A65;">
    <a href="/" style="color:inherit;" onmouseover="this.style.color='#4D82F0'" onmouseout="this.style.color='#3D4A65'">Home</a>
    <span>›</span>
    <a href="/products" style="color:inherit;" onmouseover="this.style.color='#4D82F0'" onmouseout="this.style.color='#3D4A65'">Products</a>
    <span>›</span>
    <a href="/products?cat=<?= urlencode($product['cat_slug']) ?>" style="color:inherit;" onmouseover="this.style.color='#4D82F0'" onmouseout="this.style.color='#3D4A65'"><?= htmlspecialchars($product['cat_name']) ?></a>
    <span>›</span>
    <span style="color:#DDE4F0;"><?= htmlspecialchars($product['name']) ?></span>
  </nav>

  <div class="rx-card overflow-hidden">
    <div class="grid grid-cols-1 md:grid-cols-2">
      <!-- Image -->
      <div class="flex items-center justify-center min-h-72" style="background:#181D2E;">
        <?php if (!empty($product['image_url'])): ?>
          <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>"
            class="w-full h-full object-cover max-h-96" loading="lazy"
            onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"/>
          <span class="text-8xl hidden items-center justify-center w-full h-72"><?= $product['image_emoji'] ?></span>
        <?php else: ?>
          <span class="text-9xl"><?= $product['image_emoji'] ?></span>
        <?php endif; ?>
      </div>

      <!-- Info -->
      <div class="p-8 lg:p-10">
        <div class="flex items-center gap-2 mb-3">
          <span class="text-xs font-semibold" style="color:#4D82F0;"><?= htmlspecialchars($product['cat_name']) ?></span>
          <?php if ($product['requires_rx']): ?>
            <span class="rx-badge-rx">Prescription Required</span>
          <?php endif; ?>
        </div>
        <h1 class="text-2xl font-bold leading-snug mb-4" style="color:#DDE4F0;"><?= htmlspecialchars($product['name']) ?></h1>

        <?php if ($product['requires_rx']): ?>
          <div class="flex items-start gap-3 rounded-xl p-4 mb-5" style="background:rgba(245,158,11,0.07);border:1px solid rgba(245,158,11,0.2);">
            <span class="text-xl mt-0.5">📋</span>
            <p class="text-sm" style="color:#F59E0B;">This medicine requires a valid prescription. Our pharmacists will verify your prescription before dispensing.</p>
          </div>
        <?php endif; ?>

        <p class="text-sm leading-relaxed mb-6" style="color:#6B7A99;"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

        <div class="flex items-center gap-4 mb-6">
          <span class="text-3xl font-extrabold" style="color:#DDE4F0;"><?= rx_price($product['price_pence']) ?></span>
          <span class="flex items-center gap-1.5 text-sm font-medium" style="color:#34D399;">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            In stock
          </span>
        </div>

        <!-- Add to cart -->
        <form method="post" action="/cart/add" class="flex gap-3 mb-6">
          <input type="hidden" name="product_id" value="<?= $product['id'] ?>"/>
          <input type="hidden" name="redirect" value="/cart"/>
          <div class="flex items-center rounded-xl overflow-hidden" style="border:1px solid #1E2538;">
            <button type="button" onclick="changeQty(-1)" class="px-3 py-3 font-bold transition-colors" style="color:#6B7A99;" onmouseover="this.style.background='#1E2538'" onmouseout="this.style.background='transparent'">−</button>
            <input type="number" name="qty" id="qty" value="1" min="1" max="20"
              class="w-14 text-center text-sm font-semibold py-3 outline-none" style="background:transparent;color:#DDE4F0;border:none;"/>
            <button type="button" onclick="changeQty(1)" class="px-3 py-3 font-bold transition-colors" style="color:#6B7A99;" onmouseover="this.style.background='#1E2538'" onmouseout="this.style.background='transparent'">+</button>
          </div>
          <button type="submit" class="rx-btn rx-btn-primary flex-1">Add to Cart</button>
        </form>

        <div class="grid grid-cols-2 gap-3 text-xs" style="color:#3D4A65;border-top:1px solid #1E2538;padding-top:20px;">
          <span class="flex items-center gap-2"><span style="color:#34D399;">🚚</span> Free delivery over £30</span>
          <span class="flex items-center gap-2"><span style="color:#4D82F0;">⚡</span> Same-day dispatch</span>
          <span class="flex items-center gap-2"><span style="color:#4D82F0;">🔒</span> Discreet packaging</span>
          <span class="flex items-center gap-2"><span style="color:#34D399;">↩</span> Easy returns</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Related -->
  <?php if (!empty($related)): ?>
    <div class="mt-12">
      <h2 class="text-xl font-bold mb-5" style="color:#DDE4F0;">More in <?= htmlspecialchars($product['cat_name']) ?></h2>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <?php foreach ($related as $r): ?>
          <a href="/products/<?= $r['id'] ?>/<?= urlencode($r['slug']) ?>" class="rx-card rx-card-hover overflow-hidden block">
            <div class="h-28 flex items-center justify-center overflow-hidden" style="background:#181D2E;">
              <?= rx_img_tag($r, 'w-full h-full object-cover') ?>
            </div>
            <div class="p-3">
              <p class="text-sm font-semibold leading-snug mb-1" style="color:#DDE4F0;"><?= htmlspecialchars($r['name']) ?></p>
              <p class="font-bold text-sm" style="color:#4D82F0;"><?= rx_price($r['price_pence']) ?></p>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
function changeQty(d) { const i=document.getElementById('qty'); i.value=Math.min(20,Math.max(1,parseInt(i.value)+d)); }
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
