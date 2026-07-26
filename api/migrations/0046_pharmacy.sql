-- ===========================================================================
-- GrandRX Pharmacy — schema (migration 0046)
-- ===========================================================================

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS rx_categories (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  name       TEXT    NOT NULL UNIQUE,
  slug       TEXT    NOT NULL UNIQUE,
  icon       TEXT    NOT NULL DEFAULT '💊',
  sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS rx_products (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  category_id  INTEGER NOT NULL REFERENCES rx_categories(id) ON DELETE CASCADE,
  name         TEXT    NOT NULL,
  slug         TEXT    NOT NULL UNIQUE,
  description  TEXT    NOT NULL DEFAULT '',
  price_pence  INTEGER NOT NULL DEFAULT 0,
  stock        INTEGER NOT NULL DEFAULT 999,
  requires_rx  INTEGER NOT NULL DEFAULT 0,
  image_emoji  TEXT    NOT NULL DEFAULT '💊',
  active       INTEGER NOT NULL DEFAULT 1,
  created_at   TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_rx_products_category ON rx_products(category_id);
CREATE INDEX IF NOT EXISTS idx_rx_products_active   ON rx_products(active);

CREATE TABLE IF NOT EXISTS rx_users (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  name          TEXT    NOT NULL,
  email         TEXT    NOT NULL UNIQUE,
  phone         TEXT,
  address_line1 TEXT,
  address_line2 TEXT,
  city          TEXT,
  postcode      TEXT,
  country       TEXT    NOT NULL DEFAULT 'GB',
  password_hash TEXT    NOT NULL,
  status        TEXT    NOT NULL DEFAULT 'active' CHECK (status IN ('active','suspended')),
  created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS rx_sessions (
  token      TEXT    PRIMARY KEY,
  user_id    INTEGER NOT NULL REFERENCES rx_users(id) ON DELETE CASCADE,
  expires_at TEXT    NOT NULL,
  created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_rx_sessions_user ON rx_sessions(user_id);

CREATE TABLE IF NOT EXISTS rx_orders (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id        INTEGER NOT NULL REFERENCES rx_users(id) ON DELETE CASCADE,
  status         TEXT    NOT NULL DEFAULT 'pending'
                 CHECK (status IN ('pending','confirmed','processing','dispatched','delivered','cancelled')),
  total_pence    INTEGER NOT NULL DEFAULT 0,
  address_line1  TEXT    NOT NULL,
  address_line2  TEXT,
  city           TEXT    NOT NULL,
  postcode       TEXT    NOT NULL,
  country        TEXT    NOT NULL DEFAULT 'GB',
  notes          TEXT,
  created_at     TEXT    NOT NULL DEFAULT (datetime('now')),
  updated_at     TEXT    NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_rx_orders_user ON rx_orders(user_id);

CREATE TABLE IF NOT EXISTS rx_order_items (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id    INTEGER NOT NULL REFERENCES rx_orders(id) ON DELETE CASCADE,
  product_id  INTEGER NOT NULL REFERENCES rx_products(id) ON DELETE RESTRICT,
  name        TEXT    NOT NULL,
  price_pence INTEGER NOT NULL,
  qty         INTEGER NOT NULL DEFAULT 1
);
CREATE INDEX IF NOT EXISTS idx_rx_order_items_order ON rx_order_items(order_id);

-- ---------------------------------------------------------------------------
-- Seed categories
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_categories (name, slug, icon, sort_order) VALUES
  ('Over-the-Counter', 'otc',        '💊', 1),
  ('Vitamins & Supplements', 'vitamins', '🌿', 2),
  ('Prescription Medicines', 'prescription', '📋', 3),
  ('Personal Care',    'personal-care', '🧴', 4),
  ('Medical Devices',  'medical-devices', '🩺', 5),
  ('Baby & Child',     'baby-child',  '👶', 6);

-- ---------------------------------------------------------------------------
-- Seed products
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, requires_rx) VALUES
  (1, 'Paracetamol 500mg (32 tablets)', 'paracetamol-500mg',
   'Effective relief for mild to moderate pain and fever. Suitable for adults and children over 12.', 499, '💊', 0),

  (1, 'Ibuprofen 200mg (24 tablets)', 'ibuprofen-200mg',
   'Anti-inflammatory pain relief for headaches, muscle aches, dental pain and fever.', 399, '💊', 0),

  (1, 'Cetirizine Antihistamine 10mg (30 tablets)', 'cetirizine-10mg',
   'Non-drowsy 24-hour allergy relief for hay fever, pet allergies and skin reactions.', 699, '💊', 0),

  (1, 'Omeprazole 20mg (28 capsules)', 'omeprazole-20mg',
   'Reduces stomach acid. Relieves heartburn, acid reflux and indigestion.', 799, '💊', 0),

  (1, 'Loperamide 2mg (12 capsules)', 'loperamide-2mg',
   'Fast-acting relief from acute diarrhoea. Suitable for adults and children over 12.', 549, '💊', 0),

  (2, 'Vitamin C 1000mg (60 tablets)', 'vitamin-c-1000mg',
   'High-strength Vitamin C to support immune function and reduce tiredness.', 1299, '🍋', 0),

  (2, 'Vitamin D3 4000IU (90 softgels)', 'vitamin-d3-4000iu',
   'Contributes to normal bone and muscle function. Essential especially in winter months.', 999, '☀️', 0),

  (2, 'Omega-3 Fish Oil 1000mg (90 capsules)', 'omega-3-fish-oil',
   'High-quality fish oil rich in EPA and DHA for heart and brain health.', 1499, '🐟', 0),

  (2, 'Multivitamin & Mineral Daily (30 tablets)', 'multivitamin-daily',
   'Complete daily supplement with 26 essential vitamins and minerals for overall wellbeing.', 1199, '🌿', 0),

  (2, 'Zinc 50mg (90 tablets)', 'zinc-50mg',
   'Supports normal immune function, DNA synthesis and cognitive function.', 899, '🌿', 0),

  (2, 'Folic Acid 400mcg (90 tablets)', 'folic-acid-400mcg',
   'Supports healthy cell division. Recommended before and during early pregnancy.', 399, '🌿', 0),

  (2, 'Probiotics 10 Billion CFU (30 capsules)', 'probiotics-10bn',
   'Supports gut health and the natural balance of good bacteria.', 1699, '🦠', 0),

  (4, 'Alcohol Hand Sanitiser 500ml', 'hand-sanitiser-500ml',
   '70% alcohol antibacterial gel that kills 99.9% of germs. Moisturising formula.', 299, '🧴', 0),

  (5, 'Digital Ear Thermometer', 'digital-ear-thermometer',
   'Accurate temperature readings in 1 second. Memory recalls last 10 readings.', 1999, '🌡️', 0),

  (5, 'Blood Pressure Monitor (Upper Arm)', 'blood-pressure-monitor',
   'Clinical-grade accuracy. Detects irregular heartbeat. Large backlit display.', 3499, '🩺', 0),

  (6, 'Infant Paracetamol Suspension (100ml)', 'infant-paracetamol',
   'Sugar-free paracetamol for babies and children aged 2–11 months. Strawberry flavour.', 599, '👶', 0);

-- Record migration
INSERT OR IGNORE INTO schema_migrations (version, applied_at)
VALUES (46, datetime('now'));
