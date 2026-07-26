<?php
declare(strict_types=1);

/**
 * POST /api/admin/pharmacy/categories
 *
 * Creates a new pharmacy product category. Super Admin only.
 *
 * Body: { name, slug?, icon?, sort_order? }
 * 201: { category: { id, name, slug, icon, sort_order, product_count } }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy categories', 403);
}

$body = ciq_json_body();

$name       = trim((string)($body['name']       ?? ''));
$slug       = trim((string)($body['slug']       ?? ''));
$icon       = trim((string)($body['icon']       ?? '💊'));
$sortOrder  = isset($body['sort_order']) ? (int)$body['sort_order'] : 0;

if ($name === '') {
    ciq_error('bad_request', 'name is required', 400);
}

// Auto-generate slug from name if not provided.
if ($slug === '') {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');
}

$pdo = Db::pdo();

// Check uniqueness.
$exists = $pdo->prepare('SELECT id FROM rx_categories WHERE name = :name OR slug = :slug LIMIT 1');
$exists->execute([':name' => $name, ':slug' => $slug]);
if ($exists->fetch()) {
    ciq_error('conflict', 'a category with this name or slug already exists', 409);
}

$pdo->prepare(
    'INSERT INTO rx_categories (name, slug, icon, sort_order) VALUES (:name, :slug, :icon, :sort)'
)->execute([':name' => $name, ':slug' => $slug, ':icon' => $icon, ':sort' => $sortOrder]);

$id = (int)$pdo->lastInsertId();

ciq_json(['category' => [
    'id'            => $id,
    'name'          => $name,
    'slug'          => $slug,
    'icon'          => $icon,
    'sort_order'    => $sortOrder,
    'product_count' => 0,
]], 201);
