<?php
declare(strict_types=1);

/**
 * GET /api/admin/pharmacy/categories
 *
 * Returns all pharmacy product categories ordered by sort_order.
 * Includes product count per category.
 *
 * 200: { categories: [...] }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

AuthGuard::requireAdmin();

$rows = Db::pdo()->query(
    "SELECT c.id, c.name, c.slug, c.icon, c.sort_order,
            COUNT(p.id) AS product_count
       FROM rx_categories c
       LEFT JOIN rx_products p ON p.category_id = c.id
      GROUP BY c.id
      ORDER BY c.sort_order ASC, c.id ASC"
)->fetchAll();

$categories = array_map(static function (array $r): array {
    return [
        'id'            => (int)$r['id'],
        'name'          => $r['name'],
        'slug'          => $r['slug'],
        'icon'          => $r['icon'],
        'sort_order'    => (int)$r['sort_order'],
        'product_count' => (int)$r['product_count'],
    ];
}, $rows);

ciq_json(['categories' => $categories]);
