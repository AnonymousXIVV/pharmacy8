<?php
declare(strict_types=1);

/**
 * PATCH /api/admin/pharmacy/discounts/{id}
 *
 * Updates a discount code. Super Admin only.
 *
 * 200: { discount: { ... } }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy discounts', 403);
}

$id  = (int)($_GET['id'] ?? 0);
$pdo = Db::pdo();

$stmt = $pdo->prepare('SELECT * FROM rx_discounts WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$disc = $stmt->fetch();
if (!$disc) ciq_error('not_found', 'discount not found', 404);

$body = ciq_json_body();

$code          = isset($body['code'])           ? strtoupper(trim((string)$body['code']))       : $disc['code'];
$description   = isset($body['description'])    ? trim((string)$body['description'])            : $disc['description'];
$type          = isset($body['type'])           ? (string)$body['type']                         : $disc['type'];
$value         = isset($body['value'])          ? (int)$body['value']                           : (int)$disc['value'];
$minOrderPence = isset($body['min_order_pence'])? (int)$body['min_order_pence']                 : (int)$disc['min_order_pence'];
$maxUses       = array_key_exists('max_uses', $body)
    ? ($body['max_uses'] !== null ? (int)$body['max_uses'] : null)
    : ($disc['max_uses'] !== null ? (int)$disc['max_uses'] : null);
$expiresAt     = array_key_exists('expires_at', $body)
    ? ($body['expires_at'] !== '' ? trim((string)$body['expires_at']) : null)
    : $disc['expires_at'];
$active        = isset($body['active'])         ? ((bool)$body['active'] ? 1 : 0)               : (int)$disc['active'];

if ($code === '') ciq_error('bad_request', 'code cannot be empty', 400);
if (!in_array($type, ['percentage', 'fixed'], true)) {
    ciq_error('bad_request', "type must be 'percentage' or 'fixed'", 400);
}
if ($type === 'percentage' && ($value < 1 || $value > 100)) {
    ciq_error('bad_request', 'percentage value must be 1–100', 400);
}
if ($type === 'fixed' && $value < 1) {
    ciq_error('bad_request', 'fixed value must be >= 1 pence', 400);
}

// Check uniqueness (excluding self).
$dup = $pdo->prepare('SELECT id FROM rx_discounts WHERE code = :code AND id != :id LIMIT 1');
$dup->execute([':code' => $code, ':id' => $id]);
if ($dup->fetch()) ciq_error('conflict', 'another discount already uses this code', 409);

$pdo->prepare(
    'UPDATE rx_discounts SET
       code = :code, description = :desc, type = :type, value = :val,
       min_order_pence = :min, max_uses = :max, active = :active, expires_at = :exp
     WHERE id = :id'
)->execute([
    ':code'   => $code,
    ':desc'   => $description,
    ':type'   => $type,
    ':val'    => $value,
    ':min'    => $minOrderPence,
    ':max'    => $maxUses,
    ':active' => $active,
    ':exp'    => $expiresAt,
    ':id'     => $id,
]);

ciq_json(['discount' => [
    'id'              => $id,
    'code'            => $code,
    'description'     => $description,
    'type'            => $type,
    'value'           => $value,
    'min_order_pence' => $minOrderPence,
    'max_uses'        => $maxUses,
    'uses'            => (int)$disc['uses'],
    'active'          => (bool)$active,
    'expires_at'      => $expiresAt,
    'created_at'      => $disc['created_at'],
]]);
