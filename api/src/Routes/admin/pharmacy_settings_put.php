<?php
declare(strict_types=1);

/**
 * PUT /api/admin/pharmacy/settings
 *
 * Saves pharmacy store settings. Super Admin only.
 *
 * Body (all optional, merged with existing):
 *   storeName, storeEmail, storePhone, storeAddress,
 *   currencyCode, currencySymbol,
 *   deliveryFeePence, freeDeliveryThresholdPence,
 *   sameDispatchCutoffHour, rxReviewEmail
 *
 * 200: { settings: { ... } }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

$actor = AuthGuard::requireAdmin();
if ($actor['role'] !== 'Super Admin') {
    ciq_error('forbidden', 'only Super Admin may update pharmacy settings', 403);
}

$body = ciq_json_body();
if (empty($body)) {
    ciq_error('bad_request', 'request body must be a non-empty JSON object', 400);
}

$allowed = [
    'storeName', 'storeEmail', 'storePhone', 'storeAddress',
    'currencyCode', 'currencySymbol',
    'deliveryFeePence', 'freeDeliveryThresholdPence',
    'sameDispatchCutoffHour', 'rxReviewEmail',
];

$clean = [];
foreach ($allowed as $k) {
    if (array_key_exists($k, $body)) {
        $clean[$k] = $body[$k];
    }
}

if (empty($clean)) {
    ciq_error('bad_request', 'no valid settings fields found', 400);
}

$pdo      = Db::pdo();
$existing = $pdo->query("SELECT value FROM rx_settings WHERE key = 'main' LIMIT 1")->fetch();
$current  = $existing ? (json_decode($existing['value'], true) ?: []) : [];
$merged   = array_merge($current, $clean);

$now  = gmdate('Y-m-d\TH:i:s\Z');
$json = json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$pdo->prepare(
    "INSERT INTO rx_settings (key, value, updated_at) VALUES ('main', :v, :ts)
     ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at"
)->execute([':v' => $json, ':ts' => $now]);

ciq_json(['settings' => $merged]);
