<?php
declare(strict_types=1);

/**
 * PATCH /api/admin/pharmacy/products/{id}
 *
 * Updates a pharmacy product. Super Admin only.
 * Any subset of fields may be sent.
 *
 * 200: { product: { ... } }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy products', 403);
}

$id  = (int)($_GET['id'] ?? 0);
$pdo = Db::pdo();

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name FROM rx_products p
     JOIN rx_categories c ON c.id = p.category_id
     WHERE p.id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$prod = $stmt->fetch();
if (!$prod) {
    ciq_error('not_found', 'product not found', 404);
}

$body = ciq_json_body();

$categoryId  = isset($body['category_id'])  ? (int)$body['category_id']              : (int)$prod['category_id'];
$name        = isset($body['name'])         ? trim((string)$body['name'])             : $prod['name'];
$slug        = isset($body['slug'])         ? trim((string)$body['slug'])             : $prod['slug'];
$description = isset($body['description'])  ? trim((string)$body['description'])      : $prod['description'];
$pricePence  = isset($body['price_pence'])  ? (int)$body['price_pence']               : (int)$prod['price_pence'];
$stock       = isset($body['stock'])        ? (int)$body['stock']                     : (int)$prod['stock'];
$requiresRx  = isset($body['requires_rx'])  ? ((bool)$body['requires_rx'] ? 1 : 0)   : (int)$prod['requires_rx'];
$imageEmoji  = isset($body['image_emoji'])  ? trim((string)$body['image_emoji'])      : $prod['image_emoji'];
$active      = isset($body['active'])       ? ((bool)$body['active'] ? 1 : 0)         : (int)$prod['active'];

if ($name === '') ciq_error('bad_request', 'name cannot be empty', 400);
if ($pricePence < 0) ciq_error('bad_request', 'price_pence must be >= 0', 400);

// Verify category if changed.
if ($categoryId !== (int)$prod['category_id']) {
    $catRow = $pdo->prepare('SELECT id FROM rx_categories WHERE id = :id LIMIT 1');
    $catRow->execute([':id' => $categoryId]);
    if (!$catRow->fetch()) ciq_error('not_found', 'category not found', 404);
}

// Check slug uniqueness (excluding self).
$dup = $pdo->prepare('SELECT id FROM rx_products WHERE slug = :slug AND id != :id LIMIT 1');
$dup->execute([':slug' => $slug, ':id' => $id]);
if ($dup->fetch()) {
    ciq_error('conflict', 'another product already uses this slug', 409);
}

$pdo->prepare(
    'UPDATE rx_products SET
       category_id = :cat, name = :name, slug = :slug, description = :desc,
       price_pence = :price, stock = :stock, requires_rx = :rx,
       image_emoji = :emoji, active = :active
     WHERE id = :id'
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
    ':id'     => $id,
]);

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
    'created_at'    => $prod['created_at'],
    'category_id'   => $categoryId,
    'category_name' => $catName ?: '',
]]);
