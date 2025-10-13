-- UUID Extension
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- Fuzzy Search Extension
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- ==========================================================
-- ENUM Types
-- ==========================================================
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'user_role') THEN
    CREATE TYPE user_role AS ENUM ('BUYER', 'SELLER');
  END IF;

  IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'order_status') THEN
    CREATE TYPE order_status AS ENUM (
      'waiting_approval',
      'approved',
      'rejected',
      'on_delivery',
      'received'
    );
  END IF;
END$$;

-- ==========================================================
-- TABLE: users
-- ==========================================================
CREATE TABLE IF NOT EXISTS users (
  user_id       BIGSERIAL PRIMARY KEY,
  email         VARCHAR(255) NOT NULL UNIQUE,
  password      TEXT NOT NULL,
  role          user_role NOT NULL,
  name          VARCHAR(200) NOT NULL,
  address       TEXT NOT NULL,
  balance       BIGINT NOT NULL DEFAULT 0 CHECK (balance >= 0),
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ==========================================================
-- TABLE: stores
-- ==========================================================
CREATE TABLE IF NOT EXISTS stores (
  store_id           BIGSERIAL PRIMARY KEY,
  user_id            BIGINT NOT NULL UNIQUE,
  store_name         VARCHAR(100) NOT NULL UNIQUE,
  store_description  TEXT NOT NULL,
  store_logo_path    TEXT,
  balance            BIGINT NOT NULL DEFAULT 0 CHECK (balance >= 0),
  created_at         TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at         TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_store_user
    FOREIGN KEY (user_id)
    REFERENCES users(user_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
);

-- ==========================================================
-- TABLE: products
-- ==========================================================
CREATE TABLE IF NOT EXISTS products (
  product_id       BIGSERIAL PRIMARY KEY,
  store_id         BIGINT NOT NULL,
  product_name     VARCHAR(200) NOT NULL,
  description      TEXT NOT NULL,
  price            BIGINT NOT NULL CHECK (price >= 1000),
  stock            BIGINT NOT NULL CHECK (stock >= 0),
  main_image_path  TEXT,
  created_at       TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at       TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  deleted_at       TIMESTAMPTZ,
  CONSTRAINT fk_product_store
    FOREIGN KEY (store_id)
    REFERENCES stores(store_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
);

-- ==========================================================
-- TABLE: categories
-- ==========================================================
CREATE TABLE IF NOT EXISTS categories (
  category_id  BIGSERIAL PRIMARY KEY,
  name         VARCHAR(100) NOT NULL UNIQUE
);

-- ==========================================================
-- TABLE: category_items
-- ==========================================================
CREATE TABLE IF NOT EXISTS category_items (
  category_id BIGINT NOT NULL,
  product_id  BIGINT NOT NULL,
  PRIMARY KEY (category_id, product_id),
  CONSTRAINT fk_ci_category
    FOREIGN KEY (category_id)
    REFERENCES categories(category_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_ci_product
    FOREIGN KEY (product_id)
    REFERENCES products(product_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
);

-- ==========================================================
-- TABLE: cart_items
-- ==========================================================
CREATE TABLE IF NOT EXISTS cart_items (
  cart_item_id BIGSERIAL PRIMARY KEY,
  buyer_id     BIGINT NOT NULL,
  product_id   BIGINT NOT NULL,
  quantity     BIGINT NOT NULL CHECK (quantity >= 1),
  created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at   TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_cart_buyer
    FOREIGN KEY (buyer_id)
    REFERENCES users(user_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_cart_product
    FOREIGN KEY (product_id)
    REFERENCES products(product_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT uq_cart_buyer_product UNIQUE (buyer_id, product_id)
);

-- ==========================================================
-- TABLE: orders
-- ==========================================================
CREATE TABLE IF NOT EXISTS orders (
  order_id          BIGSERIAL PRIMARY KEY,
  buyer_id          BIGINT NOT NULL,
  store_id          BIGINT NOT NULL,
  total_price       BIGINT NOT NULL CHECK (total_price >= 0),
  shipping_address  TEXT NOT NULL,
  status            order_status NOT NULL DEFAULT 'waiting_approval',
  reject_reason     TEXT,
  confirmed_at      TIMESTAMPTZ,
  delivery_time     TIMESTAMPTZ,
  received_at       TIMESTAMPTZ,
  created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_order_buyer
    FOREIGN KEY (buyer_id)
    REFERENCES users(user_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_order_store
    FOREIGN KEY (store_id)
    REFERENCES stores(store_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
);

-- ==========================================================
-- TABLE: order_items
-- ==========================================================
CREATE TABLE IF NOT EXISTS order_items (
  order_item_id   BIGSERIAL PRIMARY KEY,
  order_id        BIGINT NOT NULL,
  product_id      BIGINT NOT NULL,
  quantity        BIGINT NOT NULL CHECK (quantity >= 1),
  price_at_order  BIGINT NOT NULL CHECK (price_at_order >= 0),
  subtotal        BIGINT GENERATED ALWAYS AS (quantity * price_at_order) STORED,
  CONSTRAINT fk_oi_order
    FOREIGN KEY (order_id)
    REFERENCES orders(order_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_oi_product
    FOREIGN KEY (product_id)
    REFERENCES products(product_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
);

-- ==========================================================
-- TRIGGER: updated_at auto-update
-- ==========================================================
CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
  NEW.updated_at := NOW();
  RETURN NEW;
END$$;

CREATE TRIGGER trg_users_updated
  BEFORE UPDATE ON users
  FOR EACH ROW
  EXECUTE FUNCTION set_updated_at();

CREATE TRIGGER trg_stores_updated
  BEFORE UPDATE ON stores
  FOR EACH ROW
  EXECUTE FUNCTION set_updated_at();

CREATE TRIGGER trg_products_updated
  BEFORE UPDATE ON products
  FOR EACH ROW
  EXECUTE FUNCTION set_updated_at();

CREATE TRIGGER trg_cart_updated
  BEFORE UPDATE ON cart_items
  FOR EACH ROW
  EXECUTE FUNCTION set_updated_at();

-- ==========================================================
-- TRIGGER: validasi role (SELLER / BUYER)
-- ==========================================================
CREATE OR REPLACE FUNCTION ensure_seller_for_store()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE r user_role;
BEGIN
  SELECT role INTO r FROM users WHERE user_id = NEW.user_id;
  IF r IS NULL OR r <> 'SELLER' THEN
    RAISE EXCEPTION 'user_id % harus berperan SELLER untuk membuat store', NEW.user_id
      USING ERRCODE = '23514';
  END IF;
  RETURN NEW;
END$$;

CREATE TRIGGER trg_store_user_is_seller
  BEFORE INSERT OR UPDATE OF user_id ON stores
  FOR EACH ROW
  EXECUTE FUNCTION ensure_seller_for_store();

CREATE OR REPLACE FUNCTION ensure_buyer_for_cart_and_order()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE r user_role;
BEGIN
  IF TG_TABLE_NAME = 'cart_items' THEN
    SELECT role INTO r FROM users WHERE user_id = NEW.buyer_id;
    IF r IS NULL OR r <> 'BUYER' THEN
      RAISE EXCEPTION 'buyer_id % harus berperan BUYER untuk cart_items', NEW.buyer_id
        USING ERRCODE = '23514';
    END IF;
  ELSIF TG_TABLE_NAME = 'orders' THEN
    SELECT role INTO r FROM users WHERE user_id = NEW.buyer_id;
    IF r IS NULL OR r <> 'BUYER' THEN
      RAISE EXCEPTION 'buyer_id % harus berperan BUYER untuk orders', NEW.buyer_id
        USING ERRCODE = '23514';
    END IF;
  END IF;
  RETURN NEW;
END$$;

CREATE TRIGGER trg_cart_buyer_is_buyer
  BEFORE INSERT OR UPDATE OF buyer_id ON cart_items
  FOR EACH ROW
  EXECUTE FUNCTION ensure_buyer_for_cart_and_order();

CREATE TRIGGER trg_order_buyer_is_buyer
  BEFORE INSERT OR UPDATE OF buyer_id ON orders
  FOR EACH ROW
  EXECUTE FUNCTION ensure_buyer_for_cart_and_order();

-- ==========================================================
-- INDEXES (untuk performa query)
-- ==========================================================
CREATE INDEX IF NOT EXISTS idx_products_name
  ON products (product_name);

CREATE INDEX IF NOT EXISTS idx_products_store_id
  ON products (store_id);

CREATE INDEX IF NOT EXISTS idx_products_not_deleted
  ON products (deleted_at)
  WHERE deleted_at IS NULL;

CREATE INDEX IF NOT EXISTS idx_category_items_prod
  ON category_items (product_id);

CREATE INDEX IF NOT EXISTS idx_cart_items_buyer
  ON cart_items (buyer_id);

CREATE INDEX IF NOT EXISTS idx_orders_buyer
  ON orders (buyer_id);

CREATE INDEX IF NOT EXISTS idx_orders_store
  ON orders (store_id);

CREATE INDEX IF NOT EXISTS idx_orders_status
  ON orders (status);