<?php
declare(strict_types=1);

/**
 * DELETE /api/admin/pharmacy/discounts/{id}
 *
 * Permanently deletes a discount code. Super Admin only.
 *
 * 200: { deleted: true }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy discounts', 403);
}

$id  = (int)($_GET['id'] ?? 0);
$pdo = Db::pdo();

$row = $pdo->prepare('SELECT id FROM rx_discounts WHERE id = :id LIMIT 1');
$row->execute([':id' => $id]);
if (!$row->fetch()) ciq_error('not_found', 'discount not found', 404);

$pdo->prepare('DELETE FROM rx_discounts WHERE id = :id')->execute([':id' => $id]);

ciq_json(['deleted' => true]);
