<?php
declare(strict_types=1);

/**
 * GET /api/admin/pharmacy/discounts
 *
 * Returns all discount codes.
 *
 * 200: { discounts: [...] }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

AuthGuard::requireAdmin();

$rows = Db::pdo()->query(
    "SELECT id, code, description, type, value, min_order_pence,
            max_uses, uses, active, expires_at, created_at
       FROM rx_discounts
      ORDER BY created_at DESC, id DESC"
)->fetchAll();

$discounts = array_map(static function (array $r): array {
    return [
        'id'                => (int)$r['id'],
        'code'              => $r['code'],
        'description'       => $r['description'],
        'type'              => $r['type'],
        'value'             => (int)$r['value'],
        'min_order_pence'   => (int)$r['min_order_pence'],
        'max_uses'          => $r['max_uses'] !== null ? (int)$r['max_uses'] : null,
        'uses'              => (int)$r['uses'],
        'active'            => (bool)$r['active'],
        'expires_at'        => $r['expires_at'],
        'created_at'        => $r['created_at'],
    ];
}, $rows);

ciq_json(['discounts' => $discounts]);
