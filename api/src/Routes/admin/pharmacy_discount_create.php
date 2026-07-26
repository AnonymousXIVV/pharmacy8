<?php
declare(strict_types=1);

/**
 * POST /api/admin/pharmacy/discounts
 *
 * Creates a new discount code. Super Admin only.
 *
 * Body: { code, description?, type, value, min_order_pence?,
 *         max_uses?, expires_at?, active? }
 * 201: { discount: { ... } }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may manage pharmacy discounts', 403);
}

$body = ciq_json_body();

$code           = strtoupper(trim((string)($body['code']            ?? '')));
$description    = trim((string)($body['description']                ?? ''));
$type           = (string)($body['type']                            ?? 'percentage');
$value          = isset($body['value'])          ? (int)$body['value']          : 0;
$minOrderPence  = isset($body['min_order_pence']) ? (int)$body['min_order_pence'] : 0;
$maxUses        = isset($body['max_uses'])        ? (int)$body['max_uses']       : null;
$expiresAt      = isset($body['expires_at'])      ? trim((string)$body['expires_at']) : null;
$active         = isset($body['active'])          ? ((bool)$body['active'] ? 1 : 0) : 1;

if ($code === '') ciq_error('bad_request', 'code is required', 400);
if (!in_array($type, ['percentage', 'fixed'], true)) {
    ciq_error('bad_request', "type must be 'percentage' or 'fixed'", 400);
}
if ($type === 'percentage' && ($value < 1 || $value > 100)) {
    ciq_error('bad_request', 'percentage value must be 1–100', 400);
}
if ($type === 'fixed' && $value < 1) {
    ciq_error('bad_request', 'fixed value must be >= 1 pence', 400);
}
if ($maxUses !== null && $maxUses < 1) {
    $maxUses = null;  // treat 0 as unlimited
}
if ($expiresAt === '') $expiresAt = null;

$pdo = Db::pdo();

$dup = $pdo->prepare('SELECT id FROM rx_discounts WHERE code = :code LIMIT 1');
$dup->execute([':code' => $code]);
if ($dup->fetch()) {
    ciq_error('conflict', 'a discount code with this name already exists', 409);
}

$now = gmdate('Y-m-d\TH:i:s\Z');
$pdo->prepare(
    'INSERT INTO rx_discounts
       (code, description, type, value, min_order_pence, max_uses, uses, active, expires_at, created_at)
     VALUES (:code, :desc, :type, :val, :min, :max, 0, :active, :exp, :ts)'
)->execute([
    ':code'   => $code,
    ':desc'   => $description,
    ':type'   => $type,
    ':val'    => $value,
    ':min'    => $minOrderPence,
    ':max'    => $maxUses,
    ':active' => $active,
    ':exp'    => $expiresAt,
    ':ts'     => $now,
]);

$id = (int)$pdo->lastInsertId();

ciq_json(['discount' => [
    'id'              => $id,
    'code'            => $code,
    'description'     => $description,
    'type'            => $type,
    'value'           => $value,
    'min_order_pence' => $minOrderPence,
    'max_uses'        => $maxUses,
    'uses'            => 0,
    'active'          => (bool)$active,
    'expires_at'      => $expiresAt,
    'created_at'      => $now,
]], 201);
