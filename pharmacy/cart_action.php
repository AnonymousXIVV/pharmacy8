<?php
declare(strict_types=1);
/**
 * Handles all cart POST actions:
 *  POST /cart/add     — add item
 *  POST /cart/update  — change quantity (qty=0 removes)
 *  POST /cart/remove  — remove item
 *  POST /cart/clear   — empty cart
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/flash.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /cart');
    exit;
}

$action     = basename($path);               // add | update | remove | clear
$productId  = (int)($_POST['product_id'] ?? 0);
$qty        = (int)($_POST['qty']        ?? 1);
$redirect   = $_POST['redirect'] ?? '/cart';

// Basic redirect safety
if (!preg_match('#^/#', $redirect)) {
    $redirect = '/cart';
}

switch ($action) {
    case 'add':
        if ($productId > 0 && $qty > 0) {
            rx_cart_add($productId, $qty);
            rx_flash_set('success', 'Item added to your cart.');
        }
        break;

    case 'update':
        if ($productId > 0) {
            rx_cart_update($productId, $qty);
        }
        $redirect = '/cart';
        break;

    case 'remove':
        if ($productId > 0) {
            rx_cart_remove($productId);
        }
        $redirect = '/cart';
        break;

    case 'clear':
        rx_cart_clear();
        $redirect = '/cart';
        break;
}

header('Location: ' . $redirect);
exit;
