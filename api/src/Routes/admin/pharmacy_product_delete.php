<?php
declare(strict_types=1);

/**
 * DELETE /api/admin/pharmacy/products/{id}
 *
 * Soft-deletes a pharmacy product by setting active=0.
 * Hard delete only if force=1 query param is passed.
 * Super Admin only.
 *
 * 200: { deleted: true, hard: bool }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy products', 403);
}

$id    = (int)($_GET['id']    ?? 0);
$force = (string)($_GET['force'] ?? '') === '1';
$pdo   = Db::pdo();

$row = $pdo->prepare('SELECT id FROM rx_products WHERE id = :id LIMIT 1');
$row->execute([':id' => $id]);
if (!$row->fetch()) {
    ciq_error('not_found', 'product not found', 404);
}

if ($force) {
    // Hard delete — will fail if the product has order items (FK constraint).
    $pdo->prepare('DELETE FROM rx_products WHERE id = :id')->execute([':id' => $id]);
    ciq_json(['deleted' => true, 'hard' => true]);
} else {
    // Soft delete — mark inactive.
    $pdo->prepare('UPDATE rx_products SET active = 0 WHERE id = :id')->execute([':id' => $id]);
    ciq_json(['deleted' => true, 'hard' => false]);
}
