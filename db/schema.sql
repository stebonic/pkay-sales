-- ============================================================
-- PKAY Sales — PostgreSQL Schema + Seed Data
-- Run: psql pkay_sales < db/schema.sql
-- Then: php db/seed.php
-- ============================================================

-- Settings table
CREATE TABLE IF NOT EXISTS settings (
  id SERIAL PRIMARY KEY,
  store_name TEXT NOT NULL DEFAULT 'PKAY Sales',
  whatsapp TEXT NOT NULL DEFAULT '+233551234567',
  announcement TEXT NOT NULL DEFAULT 'Free delivery in Kumasi on orders over GH₵500.00 • Cash on Delivery available • Electrical Wholesale from GH₵2.14/pc',
  pickup_fee NUMERIC(12,2) NOT NULL DEFAULT 0,
  standard_fee NUMERIC(12,2) NOT NULL DEFAULT 25,
  express_fee NUMERIC(12,2) NOT NULL DEFAULT 45,
  nationwide_fee NUMERIC(12,2) NOT NULL DEFAULT 60,
  promo_code TEXT NOT NULL DEFAULT 'PKAY10',
  promo_percent NUMERIC(5,2) NOT NULL DEFAULT 10,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
  id SERIAL PRIMARY KEY,
  sku TEXT UNIQUE NOT NULL,
  name TEXT NOT NULL,
  model TEXT,
  brand TEXT,
  category TEXT NOT NULL,
  subcategory TEXT,
  condition TEXT NOT NULL DEFAULT 'Brand New',
  rating NUMERIC(3,1) NOT NULL DEFAULT 4.8,
  reviews INTEGER NOT NULL DEFAULT 0,
  sold INTEGER NOT NULL DEFAULT 0,
  stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
  price NUMERIC(12,2) NOT NULL CHECK (price >= 0),
  old_price NUMERIC(12,2),
  retail_price NUMERIC(12,2) NOT NULL,
  wholesale_price NUMERIC(12,4),
  carton_price NUMERIC(12,2),
  pcs_box INTEGER NOT NULL DEFAULT 1,
  box_ctn INTEGER NOT NULL DEFAULT 1,
  pcs_per_carton INTEGER GENERATED ALWAYS AS (pcs_box * box_ctn) STORED,
  moq INTEGER NOT NULL DEFAULT 1 CHECK (moq >= 1),
  wattage TEXT,
  image_key TEXT,
  emoji TEXT,
  description TEXT,
  specs JSONB DEFAULT '[]'::jsonb,
  is_electrical BOOLEAN NOT NULL DEFAULT false,
  wholesale BOOLEAN NOT NULL DEFAULT false,
  active BOOLEAN NOT NULL DEFAULT true,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_products_category ON products(category);
CREATE INDEX IF NOT EXISTS idx_products_sku ON products(sku);
CREATE INDEX IF NOT EXISTS idx_products_brand ON products(brand);
CREATE INDEX IF NOT EXISTS idx_products_subcategory ON products(subcategory);
CREATE INDEX IF NOT EXISTS idx_products_active ON products(active);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
  id BIGSERIAL PRIMARY KEY,
  order_number TEXT UNIQUE NOT NULL,
  customer_name TEXT NOT NULL,
  phone TEXT NOT NULL,
  whatsapp TEXT,
  region TEXT,
  town TEXT NOT NULL,
  address TEXT NOT NULL,
  payment_method TEXT NOT NULL,
  subtotal NUMERIC(12,2) NOT NULL DEFAULT 0,
  delivery_fee NUMERIC(12,2) NOT NULL DEFAULT 0,
  discount NUMERIC(12,2) NOT NULL DEFAULT 0,
  total NUMERIC(12,2) NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'Pending' CHECK (status IN ('Pending','Confirmed','Shipped','Delivered','Cancelled')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status);
CREATE INDEX IF NOT EXISTS idx_orders_created ON orders(created_at);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
  id BIGSERIAL PRIMARY KEY,
  order_id BIGINT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
  product_name TEXT NOT NULL,
  mode TEXT NOT NULL CHECK (mode IN ('retail','bulk','carton')),
  qty INTEGER NOT NULL CHECK (qty >= 1),
  total_pcs INTEGER,
  unit_price NUMERIC(12,2) NOT NULL,
  line_total NUMERIC(12,2) NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_order_items_order ON order_items(order_id);

-- Quotes table
CREATE TABLE IF NOT EXISTS quotes (
  id BIGSERIAL PRIMARY KEY,
  product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
  product_name TEXT NOT NULL,
  qty INTEGER NOT NULL CHECK (qty >= 1),
  customer_name TEXT NOT NULL,
  phone TEXT NOT NULL,
  town TEXT,
  note TEXT,
  status TEXT NOT NULL DEFAULT 'New' CHECK (status IN ('New','Approved','Rejected')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_quotes_status ON quotes(status);

-- Messages table
CREATE TABLE IF NOT EXISTS messages (
  id BIGSERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  phone TEXT,
  topic TEXT,
  message TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Admins table
CREATE TABLE IF NOT EXISTS admins (
  id SERIAL PRIMARY KEY,
  email TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Seed settings (only if empty)
INSERT INTO settings (id, store_name, whatsapp, announcement, pickup_fee, standard_fee, express_fee, nationwide_fee, promo_code, promo_percent)
SELECT 1, 'PKAY Sales', '+233551234567',
  'Free delivery in Kumasi on orders over GH₵500.00 • Cash on Delivery available • Electrical Wholesale from GH₵2.14/pc',
  0, 25, 45, 60, 'PKAY10', 10
WHERE NOT EXISTS (SELECT 1 FROM settings WHERE id=1);

-- Product seeds are applied by db/seed.php
-- Admin placeholder (seed.php will overwrite with correct hash)
INSERT INTO admins (email, password_hash)
VALUES ('admin@pkaysales.com', '$2y$12$placeholder_replaced_by_seed_php')
ON CONFLICT (email) DO NOTHING;
