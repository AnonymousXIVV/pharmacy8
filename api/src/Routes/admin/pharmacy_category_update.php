<?php
declare(strict_types=1);

/**
 * PATCH /api/admin/pharmacy/categories/{id}
 *
 * Updates a pharmacy category. Super Admin only.
 *
 * Body (all optional): { name, slug, icon, sort_order }
 * 200: { category: { ... } }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy categories', 403);
}

$id  = (int)($_GET['id'] ?? 0);
$pdo = Db::pdo();

$row = $pdo->prepare('SELECT * FROM rx_categories WHERE id = :id LIMIT 1');
$row->execute([':id' => $id]);
$cat = $row->fetch();
if (!$cat) {
    ciq_error('not_found', 'category not found', 404);
}

$body      = ciq_json_body();
$name      = isset($body['name'])       ? trim((string)$body['name'])       : $cat['name'];
$slug      = isset($body['slug'])       ? trim((string)$body['slug'])       : $cat['slug'];
$icon      = isset($body['icon'])       ? trim((string)$body['icon'])       : $cat['icon'];
$sortOrder = isset($body['sort_order']) ? (int)$body['sort_order']          : (int)$cat['sort_order'];

if ($name === '') ciq_error('bad_request', 'name cannot be empty', 400);
if ($slug === '') ciq_error('bad_request', 'slug cannot be empty', 400);

// Check uniqueness (excluding self).
$dup = $pdo->prepare(
    'SELECT id FROM rx_categories WHERE (name = :name OR slug = :slug) AND id != :id LIMIT 1'
);
$dup->execute([':name' => $name, ':slug' => $slug, ':id' => $id]);
if ($dup->fetch()) {
    ciq_error('conflict', 'another category already uses this name or slug', 409);
}

$pdo->prepare(
    'UPDATE rx_categories SET name = :name, slug = :slug, icon = :icon, sort_order = :sort WHERE id = :id'
)->execute([':name' => $name, ':slug' => $slug, ':icon' => $icon, ':sort' => $sortOrder, ':id' => $id]);

$count = (int)$pdo->prepare('SELECT COUNT(*) FROM rx_products WHERE category_id = :id')
    ->execute([':id' => $id]) ? $pdo->query("SELECT COUNT(*) FROM rx_products WHERE category_id = $id")->fetchColumn() : 0;

ciq_json(['category' => [
    'id'            => $id,
    'name'          => $name,
    'slug'          => $slug,
    'icon'          => $icon,
    'sort_order'    => $sortOrder,
    'product_count' => (int)$count,
]]);
