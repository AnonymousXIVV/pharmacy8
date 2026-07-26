<?php
declare(strict_types=1);

/**
 * DELETE /api/admin/pharmacy/categories/{id}
 *
 * Deletes a pharmacy category. Fails if any products are assigned to it.
 * Super Admin only.
 *
 * 200: { deleted: true }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy categories', 403);
}

$id  = (int)($_GET['id'] ?? 0);
$pdo = Db::pdo();

$row = $pdo->prepare('SELECT id FROM rx_categories WHERE id = :id LIMIT 1');
$row->execute([':id' => $id]);
if (!$row->fetch()) {
    ciq_error('not_found', 'category not found', 404);
}

$productCount = (int)$pdo->query("SELECT COUNT(*) FROM rx_products WHERE category_id = $id")->fetchColumn();
if ($productCount > 0) {
    ciq_error('conflict', "cannot delete: $productCount product(s) are still assigned to this category", 409);
}

$pdo->prepare('DELETE FROM rx_categories WHERE id = :id')->execute([':id' => $id]);

ciq_json(['deleted' => true]);
