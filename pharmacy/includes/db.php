<?php
declare(strict_types=1);

define('RX_ROOT',    dirname(__DIR__, 2));
define('RX_DB_PATH', RX_ROOT . '/api/storage/app.db');

function rx_db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $pdo = new PDO('sqlite:' . RX_DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA busy_timeout = 10000;');

    rx_maybe_migrate($pdo);
    return $pdo;
}

function rx_maybe_migrate(PDO $pdo): void {
    $version = 0;
    try {
        $row = $pdo->query('SELECT COALESCE(MAX(version),0) AS v FROM schema_migrations')->fetch();
        $version = (int)($row['v'] ?? 0);
    } catch (\Throwable) {}

    // Apply pharmacy migrations 46+ in order
    $files = glob(RX_ROOT . '/api/migrations/*.sql') ?: [];
    sort($files);
    foreach ($files as $path) {
        if (preg_match('/(\d+)_/', basename($path), $m)) {
            $v = (int)$m[1];
            if ($v >= 46 && $v > $version) {
                $sql = file_get_contents($path);
                if ($sql) {
                    try { $pdo->exec($sql); } catch (\Throwable) { /* partial apply ok */ }
                }
            }
        }
    }
}

function rx_query(string $sql, array $params = []): array {
    $stmt = rx_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function rx_one(string $sql, array $params = []): ?array {
    $stmt = rx_db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function rx_exec(string $sql, array $params = []): int {
    $stmt = rx_db()->prepare($sql);
    $stmt->execute($params);
    return (int)rx_db()->lastInsertId();
}

function rx_price(int $pence): string {
    return '£' . number_format($pence / 100, 2);
}

function rx_img_tag(array $p, string $classes = 'rx-product-img'): string {
    if (!empty($p['image_url'])) {
        return '<img src="' . htmlspecialchars($p['image_url']) . '" alt="' . htmlspecialchars($p['name'] ?? '') . '" class="' . $classes . '" loading="lazy" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'flex\'">'
             . '<span style="display:none;font-size:2.5rem;align-items:center;justify-content:center;width:100%;height:100%;">' . ($p['image_emoji'] ?? '💊') . '</span>';
    }
    return '<span style="font-size:3rem;">' . ($p['image_emoji'] ?? '💊') . '</span>';
}

/**
 * Fetches active global crypto addresses from the admin-managed address book.
 * Returns grouped by asset: [['asset'=>'BTC','name'=>'Bitcoin','network'=>'...','address'=>'...'], ...]
 */
function rx_crypto_options(): array {
    $rows = rx_query(
        "SELECT asset, asset_name, network, addresses_json
           FROM crypto_addresses
          WHERE scope = 'global' AND status = 'Active'
          ORDER BY asset, created_at ASC"
    );
    $seen    = [];
    $options = [];
    foreach ($rows as $r) {
        $addrs = json_decode((string)$r['addresses_json'], true);
        if (!is_array($addrs) || empty($addrs)) continue;
        $key = $r['asset'] . '|' . ($r['network'] ?? '');
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $options[]  = [
            'asset'   => $r['asset'],
            'name'    => $r['asset_name'] ?: $r['asset'],
            'network' => $r['network'],
            'address' => $addrs[0],
        ];
    }
    return $options;
}
