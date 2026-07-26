<?php
declare(strict_types=1);

/**
 * POST /api/admin/pharmacy/products
 *
 * Creates a new pharmacy product. Super Admin only.
 *
 * Body: { category_id, name, slug?, description?, price_pence, stock?,
 *         requires_rx?, image_emoji?, active? }
 * 201: { product: { ... } }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy products', 403);
}

$body = ciq_json_body();

$categoryId  = isset($body['category_id'])  ? (int)$body['category_id']             : 0;
$name        = trim((string)($body['name']        ?? ''));
$slug        = trim((string)($body['slug']        ?? ''));
$description = trim((string)($body['description'] ?? ''));
$pricePence  = isset($body['price_pence'])  ? (int)$body['price_pence']              : 0;
$stock       = isset($body['stock'])        ? (int)$body['stock']                    : 999;
$requiresRx  = !empty($body['requires_rx']) ? 1 : 0;
$imageEmoji  = trim((string)($body['image_emoji'] ?? '💊'));
$active      = isset($body['active'])       ? ((bool)$body['active'] ? 1 : 0)        : 1;

if ($name === '')       ciq_error('bad_request', 'name is required', 400);
if ($categoryId <= 0)  ciq_error('bad_request', 'category_id is required', 400);
if ($pricePence < 0)   ciq_error('bad_request', 'price_pence must be >= 0', 400);

// Auto-slug.
if ($slug === '') {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');
}

$pdo = Db::pdo();

// Verify category exists.
$catRow = $pdo->prepare('SELECT id FROM rx_categories WHERE id = :id LIMIT 1');
$catRow->execute([':id' => $categoryId]);
if (!$catRow->fetch()) {
    ciq_error('not_found', 'category not found', 404);
}

// Check slug uniqueness — append random suffix if needed.
$slugBase = $slug;
$suffix   = 1;
while (true) {
    $dup = $pdo->prepare('SELECT id FROM rx_products WHERE slug = :slug LIMIT 1');
    $dup->execute([':slug' => $slug]);
    if (!$dup->fetch()) break;
    $slug = $slugBase . '-' . (++$suffix);
}

$now = gmdate('Y-m-d\TH:i:s\Z');
$pdo->prepare(
    'INSERT INTO rx_products
       (category_id, name, slug, description, price_pence, stock, requires_rx, image_emoji, active, created_at)
     VALUES (:cat, :name, :slug, :desc, :price, :stock, :rx, :emoji, :active, :ts)'
)->execute([
    ':cat'    => $categoryId,
    ':name'   => $name,
    ':slug'   => $slug,
    ':desc'   => $description,
    ':price'  => $pricePence,
    ':stock'  => $stock,
    ':rx'     => $requiresRx,
    ':emoji'  => $imageEmoji ?: '💊',
    ':active' => $active,
    ':ts'     => $now,
]);

$id = (int)$pdo->lastInsertId();

$catName = $pdo->query("SELECT name FROM rx_categories WHERE id = $categoryId")->fetchColumn();

ciq_json(['product' => [
    'id'            => $id,
    'name'          => $name,
    'slug'          => $slug,
    'description'   => $description,
    'price_pence'   => $pricePence,
    'stock'         => $stock,
    'requires_rx'   => (bool)$requiresRx,
    'image_emoji'   => $imageEmoji ?: '💊',
    'active'        => (bool)$active,
    'created_at'    => $now,
    'category_id'   => $categoryId,
    'category_name' => $catName ?: '',
]], 201);
