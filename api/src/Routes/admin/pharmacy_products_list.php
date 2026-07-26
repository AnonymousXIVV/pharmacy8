<?php
declare(strict_types=1);

/**
 * GET /api/admin/pharmacy/products
 *
 * Returns all pharmacy products with category info.
 * Optional query params: category_id, search, active (1|0)
 *
 * 200: { products: [...], total: int }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

AuthGuard::requireAdmin();

$pdo = Db::pdo();

$where  = [];
$params = [];

$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
$search     = trim((string)($_GET['search'] ?? ''));
$activeOnly = isset($_GET['active']) ? (string)$_GET['active'] : null;

if ($categoryId !== null && $categoryId > 0) {
    $where[]              = 'p.category_id = :cat_id';
    $params[':cat_id']    = $categoryId;
}
if ($search !== '') {
    $where[]              = "(p.name LIKE :search COLLATE NOCASE OR p.description LIKE :search COLLATE NOCASE)";
    $params[':search']    = '%' . $search . '%';
}
if ($activeOnly === '1') {
    $where[] = 'p.active = 1';
} elseif ($activeOnly === '0') {
    $where[] = 'p.active = 0';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT p.id, p.name, p.slug, p.description, p.price_pence, p.stock,
            p.requires_rx, p.image_emoji, p.active, p.created_at,
            p.category_id,
            c.name AS category_name, c.slug AS category_slug
       FROM rx_products p
       JOIN rx_categories c ON c.id = p.category_id
     $whereSql
      ORDER BY c.sort_order ASC, p.name ASC"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$products = array_map(static function (array $r): array {
    return [
        'id'            => (int)$r['id'],
        'name'          => $r['name'],
        'slug'          => $r['slug'],
        'description'   => $r['description'],
        'price_pence'   => (int)$r['price_pence'],
        'stock'         => (int)$r['stock'],
        'requires_rx'   => (bool)$r['requires_rx'],
        'image_emoji'   => $r['image_emoji'],
        'active'        => (bool)$r['active'],
        'created_at'    => $r['created_at'],
        'category_id'   => (int)$r['category_id'],
        'category_name' => $r['category_name'],
        'category_slug' => $r['category_slug'],
    ];
}, $rows);

ciq_json(['products' => $products, 'total' => count($products)]);
