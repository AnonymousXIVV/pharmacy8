<?php
declare(strict_types=1);

/**
 * GrandRX — session-based shopping cart helpers.
 */

function rx_cart_get(): array {
    return $_SESSION['rx_cart'] ?? [];
}

function rx_cart_add(int $productId, int $qty = 1): void {
    if (!isset($_SESSION['rx_cart'])) $_SESSION['rx_cart'] = [];
    if (isset($_SESSION['rx_cart'][$productId])) {
        $_SESSION['rx_cart'][$productId] += $qty;
    } else {
        $_SESSION['rx_cart'][$productId] = $qty;
    }
    // Cap quantity at 20
    $_SESSION['rx_cart'][$productId] = min($_SESSION['rx_cart'][$productId], 20);
}

function rx_cart_update(int $productId, int $qty): void {
    if ($qty <= 0) {
        unset($_SESSION['rx_cart'][$productId]);
    } else {
        $_SESSION['rx_cart'][$productId] = min($qty, 20);
    }
}

function rx_cart_remove(int $productId): void {
    unset($_SESSION['rx_cart'][$productId]);
}

function rx_cart_clear(): void {
    $_SESSION['rx_cart'] = [];
}

function rx_cart_count(): int {
    return array_sum($_SESSION['rx_cart'] ?? []);
}

function rx_cart_total(array $cartItems): int {
    $total = 0;
    foreach ($cartItems as $item) {
        $total += $item['price_pence'] * $item['qty'];
    }
    return $total;
}

/**
 * Returns cart items enriched with product info.
 * @return array[]
 */
function rx_cart_items(): array {
    $cart = rx_cart_get();
    if (empty($cart)) return [];

    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $products = rx_query(
        "SELECT id, name, slug, price_pence, image_emoji, stock FROM rx_products
          WHERE id IN ($placeholders) AND active = 1",
        $ids
    );

    $items = [];
    foreach ($products as $p) {
        $items[] = [
            'product_id'  => $p['id'],
            'name'        => $p['name'],
            'slug'        => $p['slug'],
            'price_pence' => $p['price_pence'],
            'image_emoji' => $p['image_emoji'],
            'stock'       => $p['stock'],
            'qty'         => $cart[$p['id']],
        ];
    }
    return $items;
}
