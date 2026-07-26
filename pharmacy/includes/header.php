<?php
$cartCount   = rx_cart_count();
$flash       = rx_flash_html();
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$currentQ    = $_GET['q'] ?? '';
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($pageTitle ?? 'GrandRX') ?> — GrandRX Pharmacy</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Inter', 'sans-serif'] },
          colors: {
            rx: {
              bg:       '#0A0C10',
              surface:  '#111420',
              surface2: '#181D2E',
              border:   '#1E2538',
              text:     '#DDE4F0',
              muted:    '#6B7A99',
              dim:      '#3D4A65',
              brand:    '#4D82F0',
              branddark:'#3A6AD8',
              brandglow:'rgba(77,130,240,0.15)',
              teal:     '#2DD4BF',
              green:    '#34D399',
              greenbg:  '#0B2E22',
              amber:    '#F59E0B',
              amberbg:  '#2A1B08',
              red:      '#F87171',
              redbg:    '#2A0F0F',
            }
          },
          boxShadow: {
            'glass': '0 4px 32px rgba(0,0,0,0.5)',
            'card':  '0 2px 12px rgba(0,0,0,0.4)',
            'glow':  '0 0 24px rgba(77,130,240,0.2)',
          }
        }
      }
    }
  </script>
  <style>
    * { box-sizing: border-box; }
    body { font-family: 'Inter', sans-serif; background: #0A0C10; color: #DDE4F0; }
    .rx-card { background: #111420; border: 1px solid #1E2538; border-radius: 16px; }
    .rx-card-hover { transition: border-color 0.2s, box-shadow 0.2s; }
    .rx-card-hover:hover { border-color: rgba(77,130,240,0.4); box-shadow: 0 4px 24px rgba(77,130,240,0.1); }
    .rx-input { background: #0A0C10; border: 1px solid #1E2538; color: #DDE4F0; border-radius: 10px; padding: 10px 14px; font-size: 14px; transition: border-color 0.2s, box-shadow 0.2s; width: 100%; outline: none; }
    .rx-input:focus { border-color: #4D82F0; box-shadow: 0 0 0 3px rgba(77,130,240,0.15); }
    .rx-input::placeholder { color: #3D4A65; }
    .rx-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-weight: 600; font-size: 14px; border-radius: 10px; padding: 10px 20px; transition: all 0.2s; cursor: pointer; border: none; }
    .rx-btn-primary { background: #4D82F0; color: #fff; }
    .rx-btn-primary:hover { background: #3A6AD8; box-shadow: 0 4px 16px rgba(77,130,240,0.35); transform: translateY(-1px); }
    .rx-btn-ghost { background: rgba(255,255,255,0.06); color: #DDE4F0; border: 1px solid #1E2538; }
    .rx-btn-ghost:hover { background: rgba(255,255,255,0.1); }
    .rx-btn-green { background: #34D399; color: #0A0C10; }
    .rx-btn-green:hover { background: #2DBD88; box-shadow: 0 4px 16px rgba(52,211,153,0.3); transform: translateY(-1px); }
    .rx-badge-rx { background: rgba(245,158,11,0.15); color: #F59E0B; border: 1px solid rgba(245,158,11,0.25); font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 6px; }
    img.rx-product-img { object-fit: cover; width: 100%; height: 100%; }
    .nav-blur { backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); }
    .section-divider { border-top: 1px solid #1E2538; }
    ::-webkit-scrollbar { width: 6px; } ::-webkit-scrollbar-track { background: #0A0C10; }
    ::-webkit-scrollbar-thumb { background: #1E2538; border-radius: 3px; }
    ::-webkit-scrollbar-thumb:hover { background: #2D3854; }
  </style>
</head>
<body class="min-h-screen flex flex-col">

<!-- Top ribbon -->
<div class="bg-rx-brand text-white text-xs py-2 text-center font-medium tracking-wide">
  🚚 Free delivery on orders over £30 &nbsp;·&nbsp; ⚡ Same-day dispatch before 2pm &nbsp;·&nbsp; 🔒 Discreet packaging
</div>

<!-- Navigation -->
<nav class="nav-blur sticky top-0 z-50" style="background:rgba(10,12,16,0.92); border-bottom:1px solid #1E2538;">
  <div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10">
    <div class="flex items-center h-16 gap-4">

      <!-- Logo -->
      <a href="/" class="flex items-center gap-2.5 shrink-0">
        <div class="w-8 h-8 rounded-xl flex items-center justify-center" style="background:linear-gradient(135deg,#4D82F0,#2DD4BF);">
          <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-3-3v6m-7 2a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2H9.414a1 1 0 00-.707.293L5.293 8.707A1 1 0 005 9.414V19z"/>
          </svg>
        </div>
        <span class="text-[18px] font-bold tracking-tight" style="color:#DDE4F0;">Grand<span style="color:#4D82F0;">RX</span></span>
      </a>

      <!-- Search -->
      <form action="/products" method="get" class="hidden md:flex flex-1 max-w-lg">
        <div class="relative w-full">
          <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color:#3D4A65;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          <input type="text" name="q" value="<?= htmlspecialchars($currentQ) ?>"
            placeholder="Search medicines, vitamins, devices…"
            class="rx-input pl-10 pr-4"/>
        </div>
      </form>

      <div class="flex-1 hidden md:block"></div>

      <!-- Right nav -->
      <div class="flex items-center gap-2">
        <?php if ($user ?? null): ?>
          <a href="/account" class="hidden sm:flex items-center gap-2 rx-btn rx-btn-ghost text-sm py-2 px-3">
            <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold" style="background:#1E2538;color:#4D82F0;">
              <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <span class="hidden lg:inline text-sm" style="color:#DDE4F0;"><?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></span>
          </a>
          <a href="/logout" class="hidden sm:inline text-sm" style="color:#6B7A99;" onmouseover="this.style.color='#F87171'" onmouseout="this.style.color='#6B7A99'">Logout</a>
        <?php else: ?>
          <a href="/login" class="hidden sm:inline text-sm font-medium" style="color:#6B7A99;" onmouseover="this.style.color='#DDE4F0'" onmouseout="this.style.color='#6B7A99'">Login</a>
          <a href="/register" class="hidden sm:inline rx-btn rx-btn-primary text-sm py-2 px-4">Register</a>
        <?php endif; ?>

        <!-- Cart -->
        <a href="/cart" class="relative flex items-center justify-center w-10 h-10 rounded-xl rx-btn-ghost">
          <svg class="w-5 h-5" style="color:#DDE4F0;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
          </svg>
          <?php if ($cartCount > 0): ?>
            <span class="absolute -top-1 -right-1 text-white text-[10px] w-4 h-4 rounded-full flex items-center justify-center font-bold" style="background:#34D399;color:#0A0C10;">
              <?= $cartCount > 9 ? '9+' : $cartCount ?>
            </span>
          <?php endif; ?>
        </a>
      </div>
    </div>

    <!-- Category bar -->
    <div class="hidden md:flex items-center gap-1 pb-2 overflow-x-auto" style="border-top:1px solid #1E2538;padding-top:8px;">
      <?php
      static $navCats = null;
      if ($navCats === null) $navCats = rx_query('SELECT name, slug FROM rx_categories ORDER BY sort_order');
      foreach ($navCats as $c):
        $active = ($currentPath === '/products' && ($_GET['cat'] ?? '') === $c['slug']);
      ?>
        <a href="/products?cat=<?= urlencode($c['slug']) ?>"
          class="whitespace-nowrap text-xs px-3 py-1.5 rounded-full font-medium transition-all"
          style="<?= $active ? 'background:#4D82F0;color:#fff;' : 'color:#6B7A99;' ?>"
          onmouseover="<?= $active ? '' : "this.style.background='#1E2538';this.style.color='#DDE4F0'" ?>"
          onmouseout="<?= $active ? '' : "this.style.background='transparent';this.style.color='#6B7A99'" ?>">
          <?= htmlspecialchars($c['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</nav>

<!-- Flash -->
<?php if ($flash): ?>
<div class="w-full max-w-[1500px] mx-auto px-4 sm:px-6 lg:px-10 pt-4">
  <?= $flash ?>
</div>
<?php endif; ?>

<main class="flex-1">
