<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

http_response_code(404);
$user = rx_current_user();
$pageTitle = 'Page Not Found';
require __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col items-center justify-center px-4 py-32 text-center">
  <p class="text-7xl mb-4">🔍</p>
  <h1 class="text-4xl font-extrabold mb-2" style="color:#DDE4F0;">404</h1>
  <p class="text-lg mb-6" style="color:#6B7A99;">Sorry, that page couldn't be found.</p>
  <div class="flex gap-3">
    <a href="/" class="rx-btn rx-btn-primary">Go Home</a>
    <a href="/products" class="rx-btn rx-btn-ghost">Browse Products</a>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
