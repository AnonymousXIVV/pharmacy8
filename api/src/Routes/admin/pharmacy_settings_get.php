<?php
declare(strict_types=1);

/**
 * GET /api/admin/pharmacy/settings
 *
 * Returns the pharmacy store settings.
 *
 * 200: { settings: { storeName, storeEmail, ... } }
 */

use CIQ\Db;
use CIQ\Middleware\AuthGuard;

AuthGuard::requireAdmin();

$row = Db::pdo()
    ->query("SELECT value FROM rx_settings WHERE key = 'main' LIMIT 1")
    ->fetch();

$settings = $row ? (json_decode($row['value'], true) ?: []) : [];

ciq_json(['settings' => $settings]);
