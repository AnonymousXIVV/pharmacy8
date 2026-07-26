<?php
/**
 * PHP built-in server router for GrandRX Pharmacy + Admin panel.
 *
 * /api/*              → PHP API front controller
 * /admin  /admin/*    → admin.html  (React SPA — untouched)
 * /static/* etc.      → static files served directly
 * /payment/{id}       → crypto payment page
 * /cart/*             → cart action handler
 * /account/orders/{id}→ order detail
 * Everything else     → GrandRX pharmacy PHP pages
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

// 1. API requests
if (str_starts_with($uri, '/api/') || $uri === '/api') {
    require __DIR__ . '/api/public/index.php';
    return true;
}

// 2. Admin panel (React SPA)
if ($uri === '/admin' || str_starts_with($uri, '/admin/')) {
    readfile(__DIR__ . '/admin.html');
    return true;
}

// 3. Real static files
$file = __DIR__ . $uri;
if ($uri !== '/' && is_file($file)) {
    return false;
}

// 4. Pharmacy routing
$phDir = __DIR__ . '/pharmacy';

$page = match(true) {
    $uri === '/'
        => 'index.php',

    $uri === '/products'
        => 'products.php',

    (bool)preg_match('#^/products/\d+#', $uri)
        => 'product.php',

    $uri === '/cart'
        => 'cart.php',

    str_starts_with($uri, '/cart/')
        => 'cart_action.php',

    $uri === '/checkout'
        => 'checkout.php',

    (bool)preg_match('#^/payment/\d+$#', $uri)
        => 'payment.php',

    $uri === '/login'
        => 'login.php',

    $uri === '/register'
        => 'register.php',

    $uri === '/logout'
        => 'logout.php',

    $uri === '/account'
        => 'account.php',

    $uri === '/account/orders'
        => 'account.php',

    (bool)preg_match('#^/account/orders/\d+$#', $uri)
        => 'order.php',

    default
        => '404.php',
};

require $phDir . '/' . $page;
exit;
