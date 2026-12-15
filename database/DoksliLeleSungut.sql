-- Database schema and seed data for pecelLele Inventaris
-- Target DBMS: MySQL / MariaDB (XAMPP)

CREATE DATABASE IF NOT EXISTS DoksliLeleSungut
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE DoksliLeleSungut;

-- Drop tables in FK-safe order for idempotent re-import
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS admins;

-- ---------------------------------------------------------------------------
-- Table: admins
-- ---------------------------------------------------------------------------
CREATE TABLE admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Table: categories
-- ---------------------------------------------------------------------------
CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Table: suppliers
-- ---------------------------------------------------------------------------
CREATE TABLE suppliers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_suppliers_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Table: items
-- ---------------------------------------------------------------------------
CREATE TABLE items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED DEFAULT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  unit VARCHAR(30) NOT NULL,
  price DECIMAL(12,0) NOT NULL DEFAULT 0,
  description VARCHAR(300) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_items_name (name),
  KEY idx_items_category_id (category_id),
  KEY idx_items_supplier_id (supplier_id),
  KEY idx_items_stock (stock),
  CONSTRAINT fk_items_category
    FOREIGN KEY (category_id) REFERENCES categories (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_items_supplier
    FOREIGN KEY (supplier_id) REFERENCES suppliers (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Seed: admins (default login: admin / admin123)
-- ---------------------------------------------------------------------------
INSERT INTO admins (id, username, password_hash, name) VALUES
  (1, 'admin', '$2y$10$RgP4JNAKXjIgHrRbNbi1uuhvi4BgsEQbwcF1pVPPOqZvR924n.L6y', 'Admin');

-- ---------------------------------------------------------------------------
-- Seed: categories
-- ---------------------------------------------------------------------------
INSERT INTO categories (id, name, description) VALUES
  (1, 'Bahan Pokok', 'Bahan baku utama harian untuk menu pecel lele dan lalapan.'),
  (2, 'Bumbu & Sambal', 'Aneka bumbu dapur, tepung, dan bahan pelengkap sambal pecel.'),
  (3, 'Minuman', 'Stok minuman siap saji dan es batu untuk pelanggan.'),
  (4, 'Kemasan', 'Wadah makanan dan kantong kemasan untuk pesanan bawa pulang.'),
  (5, 'Perlengkapan', 'Kebutuhan operasional dapur dan pembakaran harian.');

-- ---------------------------------------------------------------------------
-- Seed: suppliers
-- ---------------------------------------------------------------------------
INSERT INTO suppliers (id, name, phone, address) VALUES
  (1, 'UD Lele Jaya', '0812-3456-7890', 'Jl. Raya Kaliurang Km 7, Sleman, DI Yogyakarta'),
  (2, 'CV Sumber Makmur', '0813-2244-5566', 'Jl. Magelang No. 48, Mlati, Sleman'),
  (3, 'Toko Bumbu Nusantara', '0857-4123-8899', 'Pasar Beringharjo Blok C-12, Yogyakarta'),
  (4, 'UD Sumber Kayu', '0819-7788-3322', 'Jl. Imogiri Timur Km 9, Bantul, DI Yogyakarta'),
  (5, 'PT Segar Nusantara', '0821-9090-4455', 'Jl. Ringroad Utara No. 21, Depok, Sleman'),
  (6, 'PT Kemasan Prima', '0856-3311-7744', 'Jl. Solo Km 6, Maguwoharjo, Sleman');

-- ---------------------------------------------------------------------------
-- Seed: items (3 items at or below low-stock threshold of 5)
-- ---------------------------------------------------------------------------
INSERT INTO items (id, name, category_id, supplier_id, stock, unit, price, description) VALUES
  (1,  'Ikan Lele Segar',      1, 1, 24,  'kg',     28000, 'Lele segar panen pagi dari kolam mitra.'),
  (2,  'Beras Pandan Wangi',   1, 2, 120, 'kg',     14500, 'Beras wangi untuk nasi hangat.'),
  (3,  'Minyak Goreng Curah',  1, 2, 80,  'liter',  17500, 'Minyak goreng untuk menggoreng lele.'),
  (4,  'Sambal Pecel Sachet',  2, 3, 240, 'pack',   3500,  'Sambal pecel siap saji per sachet.'),
  (5,  'Kacang Tanah Sangrai', 2, 3, 45,  'kg',     32000, 'Kacang tanah sangrai untuk sambal.'),
  (6,  'Gula Pasir',           1, 2, 60,  'kg',     16000, 'Gula pasir untuk teh dan bumbu.'),
  (7,  'Garam Halus',          2, 3, 30,  'kg',     6000,  'Garam halus beryodium.'),
  (8,  'Arang Batok Kelapa',   5, 4, 5,   'karung', 42000, 'Arang batok untuk bakaran lele.'),
  (9,  'Teh Melati',           3, 5, 96,  'botol',  5000,  'Teh melati kemasan botol.'),
  (10, 'Es Batu Kristal',      3, 5, 3,   'pack',   4000,  'Es batu kristal untuk minuman dingin.'),
  (11, 'Kotak Nasi Kertas',    4, 6, 500, 'pcs',    1200,  'Kotak nasi ramah lingkungan.'),
  (12, 'Kantong Plastik 24',   4, 6, 350, 'pcs',    800,   'Kantong plastik ukuran 24 cm.'),
  (13, 'Tepung Bumbu',         2, 3, 26,  'kg',     13500, 'Tepung bumbu untuk lele goreng.'),
  (14, 'Daun Kemangi',         1, 1, 0,   'ikat',   2500,  'Lalapan daun kemangi segar.');
