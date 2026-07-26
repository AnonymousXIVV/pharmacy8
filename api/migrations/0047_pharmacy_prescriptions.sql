-- ===========================================================================
-- GrandRX — Prescription categories, expanded products, image URLs,
--            and crypto payment tracking (migration 0047)
-- ===========================================================================

PRAGMA foreign_keys = ON;

-- Add image_url and payment columns to existing tables
ALTER TABLE rx_products ADD COLUMN image_url TEXT;
ALTER TABLE rx_orders   ADD COLUMN payment_method  TEXT;
ALTER TABLE rx_orders   ADD COLUMN payment_asset   TEXT;
ALTER TABLE rx_orders   ADD COLUMN payment_network TEXT;
ALTER TABLE rx_orders   ADD COLUMN payment_address TEXT;
ALTER TABLE rx_orders   ADD COLUMN paid_at         TEXT;

-- ---------------------------------------------------------------------------
-- New prescription & specialist categories
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_categories (name, slug, icon, sort_order) VALUES
  ('Pain Management',       'pain',          '🩹', 7),
  ('Anxiety & Mental Health','anxiety',      '🧠', 8),
  ('Sleep & Insomnia',      'sleep',         '😴', 9),
  ('Weight Management',     'weight',        '⚖️', 10),
  ('Muscle Relaxants',      'muscle',        '💪', 11),
  ('Cardiovascular',        'cardiovascular','❤️', 12),
  ('Diabetes Care',         'diabetes',      '💉', 13),
  ('Respiratory',           'respiratory',   '🫁', 14);

-- ---------------------------------------------------------------------------
-- Update existing products with real images
-- ---------------------------------------------------------------------------
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=600&q=80&auto=format&fit=crop' WHERE slug = 'paracetamol-500mg';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1550572017-edd951aa8ca6?w=600&q=80&auto=format&fit=crop' WHERE slug = 'ibuprofen-200mg';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1587854692152-cbe660dbde88?w=600&q=80&auto=format&fit=crop' WHERE slug = 'cetirizine-10mg';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=600&q=80&auto=format&fit=crop' WHERE slug = 'omeprazole-20mg';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1563213126-a4273aed2016?w=600&q=80&auto=format&fit=crop' WHERE slug = 'loperamide-2mg';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1618939304347-e91b1f33d2ab?w=600&q=80&auto=format&fit=crop' WHERE slug = 'vitamin-c-1000mg';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1559757175-0eb30cd8c063?w=600&q=80&auto=format&fit=crop' WHERE slug = 'vitamin-d3-4000iu';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1607619056574-7b8d3ee536b2?w=600&q=80&auto=format&fit=crop' WHERE slug = 'omega-3-fish-oil';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1559757148-5c350d0d3c56?w=600&q=80&auto=format&fit=crop' WHERE slug = 'multivitamin-daily';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=600&q=80&auto=format&fit=crop' WHERE slug = 'zinc-50mg';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1550572017-edd951aa8ca6?w=600&q=80&auto=format&fit=crop' WHERE slug = 'folic-acid-400mcg';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1607619056574-7b8d3ee536b2?w=600&q=80&auto=format&fit=crop' WHERE slug = 'probiotics-10bn';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1584744982491-665216d95f8b?w=600&q=80&auto=format&fit=crop' WHERE slug = 'hand-sanitiser-500ml';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1584982751601-97dea52f738a?w=600&q=80&auto=format&fit=crop' WHERE slug = 'digital-ear-thermometer';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1530497610245-94d3c16cda28?w=600&q=80&auto=format&fit=crop' WHERE slug = 'blood-pressure-monitor';
UPDATE rx_products SET image_url = 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=600&q=80&auto=format&fit=crop' WHERE slug = 'infant-paracetamol';

-- ---------------------------------------------------------------------------
-- Pain Management (Prescription)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, image_url, requires_rx, stock) VALUES
  ((SELECT id FROM rx_categories WHERE slug='pain'),
   'Tramadol 50mg Capsules (30)', 'tramadol-50mg',
   'Strong opioid analgesic for moderate to severe pain. Must be used exactly as prescribed.',
   1299, '🩹',
   'https://images.unsplash.com/photo-1628595351029-c2bf17511435?w=600&q=80&auto=format&fit=crop', 1, 200),

  ((SELECT id FROM rx_categories WHERE slug='pain'),
   'Codeine Phosphate 30mg (28 tablets)', 'codeine-30mg',
   'Opioid painkiller for moderate pain. Often prescribed alongside paracetamol.',
   999, '🩹',
   'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=600&q=80&auto=format&fit=crop', 1, 150),

  ((SELECT id FROM rx_categories WHERE slug='pain'),
   'Diclofenac Sodium 50mg (28 tablets)', 'diclofenac-50mg',
   'NSAID for arthritis, back pain, dental pain and post-operative pain.',
   899, '🩹',
   'https://images.unsplash.com/photo-1550572017-edd951aa8ca6?w=600&q=80&auto=format&fit=crop', 1, 300),

  ((SELECT id FROM rx_categories WHERE slug='pain'),
   'Naproxen 500mg (28 tablets)', 'naproxen-500mg',
   'Anti-inflammatory for joint pain, period pain, gout and musculoskeletal pain.',
   799, '🩹',
   'https://images.unsplash.com/photo-1587854692152-cbe660dbde88?w=600&q=80&auto=format&fit=crop', 1, 300),

  ((SELECT id FROM rx_categories WHERE slug='pain'),
   'Pregabalin 75mg Capsules (56)', 'pregabalin-75mg',
   'For neuropathic pain, fibromyalgia and as adjunct therapy for partial seizures.',
   1599, '🩹',
   'https://images.unsplash.com/photo-1563213126-a4273aed2016?w=600&q=80&auto=format&fit=crop', 1, 200),

  ((SELECT id FROM rx_categories WHERE slug='pain'),
   'Morphine Sulfate SR 10mg (60 tablets)', 'morphine-sr-10mg',
   'Sustained-release opioid for chronic severe pain. Strict prescription only.',
   2499, '🩹',
   'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=600&q=80&auto=format&fit=crop', 1, 100);

-- ---------------------------------------------------------------------------
-- Anxiety & Mental Health (Prescription)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, image_url, requires_rx, stock) VALUES
  ((SELECT id FROM rx_categories WHERE slug='anxiety'),
   'Diazepam 5mg (28 tablets)', 'diazepam-5mg',
   'Benzodiazepine for anxiety disorders, muscle spasms and alcohol withdrawal.',
   1199, '🧠',
   'https://images.unsplash.com/photo-1527613426441-4da17471b66d?w=600&q=80&auto=format&fit=crop', 1, 150),

  ((SELECT id FROM rx_categories WHERE slug='anxiety'),
   'Sertraline 50mg (28 tablets)', 'sertraline-50mg',
   'SSRI antidepressant for depression, OCD, panic disorder and social anxiety.',
   899, '🧠',
   'https://images.unsplash.com/photo-1618939304347-e91b1f33d2ab?w=600&q=80&auto=format&fit=crop', 1, 300),

  ((SELECT id FROM rx_categories WHERE slug='anxiety'),
   'Fluoxetine 20mg (28 capsules)', 'fluoxetine-20mg',
   'First-line SSRI for depression, bulimia nervosa, OCD and panic disorder.',
   799, '🧠',
   'https://images.unsplash.com/photo-1559757148-5c350d0d3c56?w=600&q=80&auto=format&fit=crop', 1, 300),

  ((SELECT id FROM rx_categories WHERE slug='anxiety'),
   'Propranolol 40mg (28 tablets)', 'propranolol-40mg',
   'Beta-blocker for situational anxiety, performance anxiety and migraines.',
   699, '🧠',
   'https://images.unsplash.com/photo-1550572017-edd951aa8ca6?w=600&q=80&auto=format&fit=crop', 1, 250),

  ((SELECT id FROM rx_categories WHERE slug='anxiety'),
   'Lorazepam 1mg (28 tablets)', 'lorazepam-1mg',
   'Fast-acting benzodiazepine for severe anxiety and panic attacks.',
   1399, '🧠',
   'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=600&q=80&auto=format&fit=crop', 1, 100),

  ((SELECT id FROM rx_categories WHERE slug='anxiety'),
   'Venlafaxine 75mg XL (28 capsules)', 'venlafaxine-75mg',
   'SNRI for major depression, generalised anxiety disorder and social anxiety.',
   1199, '🧠',
   'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=600&q=80&auto=format&fit=crop', 1, 200);

-- ---------------------------------------------------------------------------
-- Sleep & Insomnia (Prescription)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, image_url, requires_rx, stock) VALUES
  ((SELECT id FROM rx_categories WHERE slug='sleep'),
   'Zopiclone 7.5mg (28 tablets)', 'zopiclone-75mg',
   'Short-term treatment of insomnia. Helps you fall asleep and stay asleep.',
   1499, '😴',
   'https://images.unsplash.com/photo-1541480601022-2308c0f02487?w=600&q=80&auto=format&fit=crop', 1, 150),

  ((SELECT id FROM rx_categories WHERE slug='sleep'),
   'Zolpidem 10mg (28 tablets)', 'zolpidem-10mg',
   'Short-term insomnia treatment. Fast-acting sleep aid for difficulty falling asleep.',
   1699, '😴',
   'https://images.unsplash.com/photo-1563213126-a4273aed2016?w=600&q=80&auto=format&fit=crop', 1, 150),

  ((SELECT id FROM rx_categories WHERE slug='sleep'),
   'Melatonin 5mg Prolonged Release (30 tablets)', 'melatonin-5mg',
   'Natural sleep hormone for circadian rhythm disorders, jet lag and shift work.',
   999, '😴',
   'https://images.unsplash.com/photo-1559757175-0eb30cd8c063?w=600&q=80&auto=format&fit=crop', 0, 400),

  ((SELECT id FROM rx_categories WHERE slug='sleep'),
   'Promethazine 25mg (28 tablets)', 'promethazine-25mg',
   'Antihistamine for short-term insomnia and allergic conditions.',
   799, '😴',
   'https://images.unsplash.com/photo-1587854692152-cbe660dbde88?w=600&q=80&auto=format&fit=crop', 0, 300),

  ((SELECT id FROM rx_categories WHERE slug='sleep'),
   'Nitrazepam 5mg (28 tablets)', 'nitrazepam-5mg',
   'Benzodiazepine hypnotic for severe short-term insomnia in patients who fail other treatments.',
   1299, '😴',
   'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=600&q=80&auto=format&fit=crop', 1, 100);

-- ---------------------------------------------------------------------------
-- Weight Management (Prescription)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, image_url, requires_rx, stock) VALUES
  ((SELECT id FROM rx_categories WHERE slug='weight'),
   'Orlistat 120mg (84 capsules)', 'orlistat-120mg',
   'Lipase inhibitor that blocks ~30% of dietary fat absorption. For BMI ≥30.',
   2499, '⚖️',
   'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=600&q=80&auto=format&fit=crop', 1, 200),

  ((SELECT id FROM rx_categories WHERE slug='weight'),
   'Phentermine 37.5mg (30 tablets)', 'phentermine-375mg',
   'Sympathomimetic amine anorectic for short-term adjunct in obesity management.',
   3499, '⚖️',
   'https://images.unsplash.com/photo-1618939304347-e91b1f33d2ab?w=600&q=80&auto=format&fit=crop', 1, 100),

  ((SELECT id FROM rx_categories WHERE slug='weight'),
   'Liraglutide (Saxenda) 6mg/ml Pen', 'saxenda-6mg',
   'GLP-1 receptor agonist injection for chronic weight management in adults with BMI ≥30.',
   19999, '⚖️',
   'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&q=80&auto=format&fit=crop', 1, 50),

  ((SELECT id FROM rx_categories WHERE slug='weight'),
   'Semaglutide (Wegovy) 0.25mg Weekly Pen', 'wegovy-025mg',
   'Once-weekly GLP-1 injection — clinically proven to reduce body weight by up to 15%.',
   24999, '⚖️',
   'https://images.unsplash.com/photo-1584982751601-97dea52f738a?w=600&q=80&auto=format&fit=crop', 1, 40),

  ((SELECT id FROM rx_categories WHERE slug='weight'),
   'Topiramate 50mg (60 tablets)', 'topiramate-50mg',
   'Used off-label for weight loss, often combined with other weight management therapies.',
   1499, '⚖️',
   'https://images.unsplash.com/photo-1550572017-edd951aa8ca6?w=600&q=80&auto=format&fit=crop', 1, 150);

-- ---------------------------------------------------------------------------
-- Muscle Relaxants (Prescription)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, image_url, requires_rx, stock) VALUES
  ((SELECT id FROM rx_categories WHERE slug='muscle'),
   'Baclofen 10mg (84 tablets)', 'baclofen-10mg',
   'Muscle relaxant and antispastic agent for spasticity of spinal origin.',
   899, '💪',
   'https://images.unsplash.com/photo-1628595351029-c2bf17511435?w=600&q=80&auto=format&fit=crop', 1, 200),

  ((SELECT id FROM rx_categories WHERE slug='muscle'),
   'Methocarbamol 750mg (100 tablets)', 'methocarbamol-750mg',
   'Central muscle relaxant for acute painful musculoskeletal conditions.',
   1099, '💪',
   'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=600&q=80&auto=format&fit=crop', 1, 200),

  ((SELECT id FROM rx_categories WHERE slug='muscle'),
   'Tizanidine 4mg (120 tablets)', 'tizanidine-4mg',
   'Alpha-2 agonist muscle relaxant for spasticity associated with MS and spinal cord injury.',
   1299, '💪',
   'https://images.unsplash.com/photo-1587854692152-cbe660dbde88?w=600&q=80&auto=format&fit=crop', 1, 150),

  ((SELECT id FROM rx_categories WHERE slug='muscle'),
   'Cyclobenzaprine 10mg (30 tablets)', 'cyclobenzaprine-10mg',
   'Short-term relief of muscle spasms associated with acute musculoskeletal conditions.',
   1199, '💪',
   'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=600&q=80&auto=format&fit=crop', 1, 150),

  ((SELECT id FROM rx_categories WHERE slug='muscle'),
   'Carisoprodol 350mg (30 tablets)', 'carisoprodol-350mg',
   'Skeletal muscle relaxant for acute musculoskeletal pain and discomfort.',
   1499, '💪',
   'https://images.unsplash.com/photo-1563213126-a4273aed2016?w=600&q=80&auto=format&fit=crop', 1, 100);

-- ---------------------------------------------------------------------------
-- Cardiovascular (Prescription)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, image_url, requires_rx, stock) VALUES
  ((SELECT id FROM rx_categories WHERE slug='cardiovascular'),
   'Atorvastatin 20mg (28 tablets)', 'atorvastatin-20mg',
   'Statin for high cholesterol and prevention of cardiovascular disease.',
   799, '❤️',
   'https://images.unsplash.com/photo-1628348068343-c6a848d2b6dd?w=600&q=80&auto=format&fit=crop', 1, 400),

  ((SELECT id FROM rx_categories WHERE slug='cardiovascular'),
   'Amlodipine 5mg (28 tablets)', 'amlodipine-5mg',
   'Calcium channel blocker for hypertension and angina.',
   699, '❤️',
   'https://images.unsplash.com/photo-1530497610245-94d3c16cda28?w=600&q=80&auto=format&fit=crop', 1, 400),

  ((SELECT id FROM rx_categories WHERE slug='cardiovascular'),
   'Ramipril 5mg (28 capsules)', 'ramipril-5mg',
   'ACE inhibitor for hypertension, heart failure and post-MI protection.',
   599, '❤️',
   'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=600&q=80&auto=format&fit=crop', 1, 400),

  ((SELECT id FROM rx_categories WHERE slug='cardiovascular'),
   'Bisoprolol 5mg (28 tablets)', 'bisoprolol-5mg',
   'Beta-blocker for hypertension, angina and chronic heart failure.',
   699, '❤️',
   'https://images.unsplash.com/photo-1550572017-edd951aa8ca6?w=600&q=80&auto=format&fit=crop', 1, 350),

  ((SELECT id FROM rx_categories WHERE slug='cardiovascular'),
   'Warfarin 3mg (28 tablets)', 'warfarin-3mg',
   'Anticoagulant for DVT, PE and stroke prevention in atrial fibrillation.',
   599, '❤️',
   'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=600&q=80&auto=format&fit=crop', 1, 300);

-- ---------------------------------------------------------------------------
-- Diabetes Care (Prescription)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, image_url, requires_rx, stock) VALUES
  ((SELECT id FROM rx_categories WHERE slug='diabetes'),
   'Metformin 500mg (56 tablets)', 'metformin-500mg',
   'First-line oral hypoglycaemic for type 2 diabetes. Reduces hepatic glucose output.',
   499, '💉',
   'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&q=80&auto=format&fit=crop', 1, 500),

  ((SELECT id FROM rx_categories WHERE slug='diabetes'),
   'Gliclazide 80mg MR (30 tablets)', 'gliclazide-80mg',
   'Sulfonylurea for type 2 diabetes mellitus. Stimulates insulin secretion.',
   799, '💉',
   'https://images.unsplash.com/photo-1559757148-5c350d0d3c56?w=600&q=80&auto=format&fit=crop', 1, 300),

  ((SELECT id FROM rx_categories WHERE slug='diabetes'),
   'Sitagliptin 100mg (28 tablets)', 'sitagliptin-100mg',
   'DPP-4 inhibitor for type 2 diabetes. Can be combined with metformin or insulin.',
   2899, '💉',
   'https://images.unsplash.com/photo-1618939304347-e91b1f33d2ab?w=600&q=80&auto=format&fit=crop', 1, 200),

  ((SELECT id FROM rx_categories WHERE slug='diabetes'),
   'Empagliflozin 10mg (28 tablets)', 'empagliflozin-10mg',
   'SGLT-2 inhibitor for type 2 diabetes with proven cardiovascular and renal benefits.',
   3499, '💉',
   'https://images.unsplash.com/photo-1576091160550-2173dba999ef?w=600&q=80&auto=format&fit=crop', 1, 150),

  ((SELECT id FROM rx_categories WHERE slug='diabetes'),
   'Insulin Glargine 100u/ml (5 pens)', 'insulin-glargine',
   'Long-acting basal insulin for type 1 and type 2 diabetes.',
   4599, '💉',
   'https://images.unsplash.com/photo-1584982751601-97dea52f738a?w=600&q=80&auto=format&fit=crop', 1, 100);

-- ---------------------------------------------------------------------------
-- Respiratory (Prescription & OTC)
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO rx_products (category_id, name, slug, description, price_pence, image_emoji, image_url, requires_rx, stock) VALUES
  ((SELECT id FROM rx_categories WHERE slug='respiratory'),
   'Salbutamol 100mcg Inhaler', 'salbutamol-100mcg',
   'Short-acting bronchodilator (SABA) for acute relief of asthma and COPD.',
   899, '🫁',
   'https://images.unsplash.com/photo-1584820927498-cfe5211fd8bf?w=600&q=80&auto=format&fit=crop', 1, 500),

  ((SELECT id FROM rx_categories WHERE slug='respiratory'),
   'Beclometasone 200mcg Inhaler', 'beclometasone-200mcg',
   'Inhaled corticosteroid for regular maintenance treatment of asthma.',
   1299, '🫁',
   'https://images.unsplash.com/photo-1628595351029-c2bf17511435?w=600&q=80&auto=format&fit=crop', 1, 400),

  ((SELECT id FROM rx_categories WHERE slug='respiratory'),
   'Montelukast 10mg (28 tablets)', 'montelukast-10mg',
   'Leukotriene receptor antagonist for asthma and seasonal allergic rhinitis.',
   999, '🫁',
   'https://images.unsplash.com/photo-1587854692152-cbe660dbde88?w=600&q=80&auto=format&fit=crop', 1, 300),

  ((SELECT id FROM rx_categories WHERE slug='respiratory'),
   'Tiotropium 18mcg HandiHaler (30 caps)', 'tiotropium-18mcg',
   'Long-acting anticholinergic bronchodilator (LAMA) for maintenance treatment of COPD.',
   2499, '🫁',
   'https://images.unsplash.com/photo-1584744982491-665216d95f8b?w=600&q=80&auto=format&fit=crop', 1, 200),

  ((SELECT id FROM rx_categories WHERE slug='respiratory'),
   'Fluticasone/Salmeterol 250/25mcg Inhaler', 'fluticasone-salmeterol',
   'Combined ICS/LABA inhaler for maintenance treatment of moderate-to-severe asthma.',
   1999, '🫁',
   'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&q=80&auto=format&fit=crop', 1, 200);

-- Record migration
INSERT OR IGNORE INTO schema_migrations (version, applied_at)
VALUES (47, datetime('now'));
