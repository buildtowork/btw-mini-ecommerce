-- BTW Mini Ecommerce - starter catalog (idempotent: INSERT IGNORE on unique slugs/SKUs).
-- These are demo products. Edit or deactivate them from the admin panel.

INSERT IGNORE INTO categories (name, slug, created_at) VALUES ('Aksesori', 'aksesori', NOW());
INSERT IGNORE INTO categories (name, slug, created_at) VALUES ('Elektronik', 'elektronik', NOW());
INSERT IGNORE INTO categories (name, slug, created_at) VALUES ('Rumah Tangga', 'rumah-tangga', NOW());

INSERT IGNORE INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
SELECT c.id, 'Tote Bag Kanvas Build To Work', 'tote-bag-kanvas', 'BTW-ACC-001', 'Tote bag kanvas tebal dengan jahitan kuat. Cocok untuk belanja harian, kuliah, dan bekerja.', 89000, 300, 25, NULL, 1, NOW(), NOW() FROM categories c WHERE c.slug = 'aksesori';

INSERT IGNORE INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
SELECT c.id, 'Mug Keramik Kopi Dulu', 'mug-keramik-kopi-dulu', 'BTW-RMT-001', 'Mug keramik 350 ml dengan sablon tahan panas. Aman untuk microwave dan dishwasher.', 65000, 400, 40, NULL, 1, NOW(), NOW() FROM categories c WHERE c.slug = 'rumah-tangga';

INSERT IGNORE INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
SELECT c.id, 'Notebook A5 Dot Grid', 'notebook-a5-dot-grid', 'BTW-ACC-002', 'Notebook A5 120 halaman kertas 100 gsm dengan halaman dot grid dan hard cover.', 45000, 250, 50, NULL, 1, NOW(), NOW() FROM categories c WHERE c.slug = 'aksesori';

INSERT IGNORE INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
SELECT c.id, 'Lampu Meja LED Minimalis', 'lampu-meja-led-minimalis', 'BTW-RMT-002', 'Lampu meja LED dengan 3 tingkat kecerahan dan port USB. Hemat daya dan nyaman untuk mata.', 149000, 800, 15, NULL, 1, NOW(), NOW() FROM categories c WHERE c.slug = 'rumah-tangga';

INSERT IGNORE INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
SELECT c.id, 'Power Bank 10.000 mAh', 'power-bank-10000mah', 'BTW-ELK-001', 'Power bank 10.000 mAh dengan fast charging 20W dan dua port output USB-A serta USB-C.', 185000, 220, 20, NULL, 1, NOW(), NOW() FROM categories c WHERE c.slug = 'elektronik';

INSERT IGNORE INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
SELECT c.id, 'Keyboard Mekanik 65 Persen', 'keyboard-mekanik-65', 'BTW-ELK-002', 'Keyboard mekanik compact 65 persen dengan hot-swap switch dan koneksi USB-C.', 549000, 750, 10, NULL, 1, NOW(), NOW() FROM categories c WHERE c.slug = 'elektronik';

INSERT IGNORE INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
SELECT c.id, 'Botol Minum Termos 500 ml', 'botol-minum-termos-500ml', 'BTW-RMT-003', 'Termos stainless steel 500 ml, tahan panas 12 jam dan tahan dingin 24 jam.', 120000, 350, 30, NULL, 1, NOW(), NOW() FROM categories c WHERE c.slug = 'rumah-tangga';

INSERT IGNORE INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
SELECT c.id, 'Kabel USB-C Fast Charge', 'kabel-usb-c-fast-charge', 'BTW-ELK-003', 'Kabel USB-C 100W dengan anyaman nilon dan panjang 1,5 meter.', 39000, 80, 60, NULL, 1, NOW(), NOW() FROM categories c WHERE c.slug = 'elektronik';
