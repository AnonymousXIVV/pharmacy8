-- ===========================================================================
-- GrandRX Pharmacy — discounts & store settings (migration 0048)
-- ===========================================================================

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------------
-- Discount codes
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rx_discounts (
  id                  INTEGER PRIMARY KEY AUTOINCREMENT,
  code                TEXT    NOT NULL UNIQUE COLLATE NOCASE,
  description         TEXT    NOT NULL DEFAULT '',
  type                TEXT    NOT NULL DEFAULT 'percentage'
                      CHECK (type IN ('percentage','fixed')),
  value               INTEGER NOT NULL DEFAULT 0,
  -- percentage: 0-100 (stored as integer, e.g. 20 = 20%)
  -- fixed: pence (e.g. 500 = £5.00)
  min_order_pence     INTEGER NOT NULL DEFAULT 0,
  max_uses            INTEGER,          -- NULL = unlimited
  uses                INTEGER NOT NULL DEFAULT 0,
  active              INTEGER NOT NULL DEFAULT 1,
  expires_at          TEXT,             -- ISO-8601 date or NULL
  created_at          TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_rx_discounts_code   ON rx_discounts(code);
CREATE INDEX IF NOT EXISTS idx_rx_discounts_active ON rx_discounts(active);

-- ---------------------------------------------------------------------------
-- Store settings (single-row JSON blob, key = 'main')
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rx_settings (
  key        TEXT PRIMARY KEY,
  value      TEXT NOT NULL DEFAULT '{}',
  updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO rx_settings (key, value) VALUES ('main', json_object(
  'storeName',                  'GrandRX Pharmacy',
  'storeEmail',                 'support@grandrx.co.uk',
  'storePhone',                 '+44 20 1234 5678',
  'storeAddress',               '1 Pharmacy Lane, London, EC1A 1BB',
  'currencyCode',               'GBP',
  'currencySymbol',             '£',
  'deliveryFeePence',           299,
  'freeDeliveryThresholdPence', 2000,
  'sameDispatchCutoffHour',     14,
  'rxReviewEmail',              'prescriptions@grandrx.co.uk'
));

-- Record migration
INSERT OR IGNORE INTO schema_migrations (version, applied_at)
VALUES (48, datetime('now'));
