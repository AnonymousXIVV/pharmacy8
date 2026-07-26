<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$user = rx_current_user();
$q    = trim($_GET['q']   ?? '');
$cat  = trim($_GET['cat'] ?? '');
$sort = $_GET['sort'] ?? 'popular';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$params = []; $where = ['p.active = 1'];
if ($q !== '') {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%";
}
$category = null;
if ($cat !== '') {
    $category = rx_one('SELECT * FROM rx_categories WHERE slug = ?', [$cat]);
    if ($category) { $where[] = 'p.category_id = ?'; $params[] = $category['id']; }
}
$whereSQL = 'WHERE ' . implode(' AND ', $where);
$orderSQL = match($sort) {
    'price_asc'  => 'p.price_pence ASC', 'price_desc' => 'p.price_pence DESC',
    'name'       => 'p.name ASC', default => 'p.id ASC',
};
$total   = (int)(rx_one("SELECT COUNT(*) AS n FROM rx_products p $whereSQL", $params)['n'] ?? 0);
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($page, $pages);
$offset  = ($page - 1) * $perPage;
$products = rx_query("SELECT p.*, c.name AS cat_name FROM rx_products p JOIN rx_categories c ON c.id = p.category_id $whereSQL ORDER BY $orderSQL LIMIT ? OFFSET ?",
    array_merge($params, [$perPage, $offset]));
$categories = rx_query('SELECT * FROM rx_categories ORDER BY sort_order');
$pageTitle  = $category ? htmlspecialchars($category['name']) : ($q ? "Search: $q" : 'All Products');

require __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 py-8">
  <div class="flex flex-col lg:flex-row gap-8">

    <!-- Sidebar -->
    <aside class="lg:w-56 shrink-0">
      <div class="rx-card p-4 sticky top-28">
        <p class="text-xs font-semibold uppercase tracking-widest mb-3" style="color:#3D4A65;">Categories</p>
        <ul class="space-y-0.5">
          <li>
            <a href="/products" class="flex items-center gap-2 text-sm px-3 py-2 rounded-lg transition-all"
              style="<?= $cat==='' ? 'background:rgba(77,130,240,0.15);color:#4D82F0;font-weight:600;' : 'color:#6B7A99;' ?>">All Products</a>
          </li>
          <?php foreach ($categories as $c): $active = $cat === $c['slug']; ?>
            <li>
              <a href="/products?cat=<?= urlencode($c['slug']) ?><?= $q ? '&q='.urlencode($q) : '' ?>"
                class="flex items-center gap-2 text-sm px-3 py-2 rounded-lg transition-all"
                style="<?= $active ? 'background:rgba(77,130,240,0.15);color:#4D82F0;font-weight:600;' : 'color:#6B7A99;' ?>"
                onmouseover="<?= !$active ? "this.style.background='#1E2538';this.style.color='#DDE4F0'" : '' ?>"
                onmouseout="<?= !$active ? "this.style.background='transparent';this.style.color='#6B7A99'" : '' ?>">
                <span><?= $c['icon'] ?></span>
                <span><?= htmlspecialchars($c['name']) ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </aside>

    <!-- Main -->
    <div class="flex-1 min-w-0">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <h1 class="text-xl font-bold" style="color:#DDE4F0;"><?= $pageTitle ?></h1>
          <p class="text-sm mt-0.5" style="color:#3D4A65;"><?= $total ?> product<?= $total !== 1 ? 's' : '' ?></p>
        </div>
        <select onchange="window.location=this.value"
          class="rx-input" style="width:auto;min-width:160px;">
          <?php foreach (['popular'=>'Popular','name'=>'Name A–Z','price_asc'=>'Price: Low–High','price_desc'=>'Price: High–Low'] as $v=>$l): ?>
            <option value="?<?= http_build_query(array_merge($_GET,['sort'=>$v,'page'=>1])) ?>" <?= $sort===$v?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if (empty($products)): ?>
        <div class="rx-card py-24 text-center">
          <p class="text-4xl mb-4">🔍</p>
          <p class="font-semibold mb-1" style="color:#DDE4F0;">No products found</p>
          <a href="/products" class="text-sm" style="color:#4D82F0;">Clear filters →</a>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-4">
          <?php foreach ($products as $p): ?>
            <div class="rx-card rx-card-hover flex flex-col overflow-hidden">
              <a href="/products/<?= $p['id'] ?>/<?= urlencode($p['slug']) ?>">
                <div class="h-36 flex items-center justify-center overflow-hidden" style="background:#181D2E;">
                  <?= rx_img_tag($p, 'w-full h-full object-cover') ?>
                </div>
              </a>
              <div class="p-4 flex flex-col flex-1">
                <p class="text-xs font-medium mb-1" style="color:#4D82F0;"><?= htmlspecialchars($p['cat_name']) ?></p>
                <a href="/products/<?= $p['id'] ?>/<?= urlencode($p['slug']) ?>"
                  class="text-sm font-semibold leading-snug mb-2 flex-1 transition-colors"
                  style="color:#DDE4F0;" onmouseover="this.style.color='#4D82F0'" onmouseout="this.style.color='#DDE4F0'">
                  <?= htmlspecialchars($p['name']) ?>
                </a>
                <?php if ($p['requires_rx']): ?><span class="rx-badge-rx mb-2 self-start">Prescription</span><?php endif; ?>
                <div class="flex items-center justify-between pt-3" style="border-top:1px solid #1E2538;">
                  <span class="font-bold" style="color:#DDE4F0;"><?= rx_price($p['price_pence']) ?></span>
                  <form method="post" action="/cart/add">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>"/>
                    <input type="hidden" name="qty" value="1"/>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>"/>
                    <button class="rx-btn rx-btn-primary text-xs py-1.5 px-3 rounded-lg">+ Add</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
          <div class="flex justify-center gap-2 mt-10">
            <?php for ($i=1; $i<=$pages; $i++): ?>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"
                class="w-9 h-9 flex items-center justify-center rounded-lg text-sm font-medium transition-all"
                style="<?= $i===$page ? 'background:#4D82F0;color:#fff;' : 'background:#111420;border:1px solid #1E2538;color:#6B7A99;' ?>"
                onmouseover="<?= $i!==$page ? "this.style.borderColor='#4D82F0';this.style.color='#4D82F0'" : '' ?>"
                onmouseout="<?= $i!==$page ? "this.style.borderColor='#1E2538';this.style.color='#6B7A99'" : '' ?>">
                <?= $i ?>
              </a>
            <?php endfor; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
