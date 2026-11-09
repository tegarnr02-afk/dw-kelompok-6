-- DRAFT DDL STAR SCHEMA V2 - KELOMPOK 6
-- Target: dw_kelompok_6 / MariaDB 10.4
-- PENTING:
-- 1) Review dahulu bersama ETL Developer.
-- 2) Jangan jalankan DROP TABLE.
-- 3) Database saat ini masih memiliki beberapa tabel V1. DDL ini adalah acuan struktur V2,
--    bukan skrip migrasi otomatis dari V1.
-- 4) dim_tanggal standar dosen sudah dibuat dan TIDAK didefinisikan ulang di sini.

USE dw_kelompok_6;

-- Existing dim_salesperson V1: tambahkan kolom SCD2 bila tabel ini dipertahankan.
-- Jalankan hanya jika kolom-kolom tersebut belum ada.
ALTER TABLE dim_salesperson
  ADD COLUMN IF NOT EXISTS assigned_territory_id INT NULL,
  ADD COLUMN IF NOT EXISTS effective_start_date DATE NULL,
  ADD COLUMN IF NOT EXISTS effective_end_date DATE NULL,
  ADD COLUMN IF NOT EXISTS is_current TINYINT(1) NOT NULL DEFAULT 1;

-- dim_territory V1 memiliki kolom yang sesuai rancangan:
-- territory_key, territory_id, territory_name, territory_group, country_region_code.
-- Pastikan unknown member -1 tersedia melalui ETL.

CREATE TABLE IF NOT EXISTS dim_produk (
  product_key INT NOT NULL AUTO_INCREMENT,
  product_id INT NULL,
  product_name VARCHAR(100) NOT NULL,
  product_number VARCHAR(25) NULL,
  subcategory_id INT NULL,
  subcategory_name VARCHAR(100) NOT NULL,
  category_id INT NULL,
  category_name VARCHAR(100) NOT NULL,
  color VARCHAR(15) NULL,
  size VARCHAR(5) NULL,
  product_line CHAR(2) NULL,
  product_class CHAR(2) NULL,
  style CHAR(2) NULL,
  list_price DECIMAL(19,4) NULL,
  sell_start_date DATE NULL,
  sell_end_date DATE NULL,
  discontinued_date DATE NULL,
  PRIMARY KEY (product_key),
  UNIQUE KEY uq_dim_produk_product_id (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fact_sales (
  sales_order_id INT NOT NULL,
  sales_order_detail_id INT NOT NULL,
  tanggal_key INT NOT NULL,
  salesperson_key INT NOT NULL,
  territory_key INT NOT NULL,
  product_key INT NOT NULL,
  order_qty SMALLINT NOT NULL,
  unit_price DECIMAL(19,4) NOT NULL,
  unit_price_discount DECIMAL(19,4) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(19,4) NOT NULL DEFAULT 0,
  sales_amount DECIMAL(38,6) NOT NULL,
  PRIMARY KEY (sales_order_id, sales_order_detail_id),
  KEY ix_fact_sales_tanggal (tanggal_key),
  KEY ix_fact_sales_salesperson (salesperson_key),
  KEY ix_fact_sales_territory (territory_key),
  KEY ix_fact_sales_product (product_key),
  CONSTRAINT fk_fact_sales_tanggal
    FOREIGN KEY (tanggal_key) REFERENCES dim_tanggal(tanggal_key),
  CONSTRAINT fk_fact_sales_salesperson
    FOREIGN KEY (salesperson_key) REFERENCES dim_salesperson(salesperson_key),
  CONSTRAINT fk_fact_sales_territory
    FOREIGN KEY (territory_key) REFERENCES dim_territory(territory_key),
  CONSTRAINT fk_fact_sales_produk
    FOREIGN KEY (product_key) REFERENCES dim_produk(product_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fact_sales_quota (
  quota_key BIGINT NOT NULL AUTO_INCREMENT,
  business_entity_id INT NOT NULL,
  quota_date DATETIME(6) NOT NULL,
  tanggal_key INT NOT NULL,
  salesperson_key INT NOT NULL,
  territory_key INT NOT NULL,
  quota_amount DECIMAL(19,4) NOT NULL,
  PRIMARY KEY (quota_key),
  UNIQUE KEY uq_fact_sales_quota_source (business_entity_id, quota_date),
  KEY ix_fact_quota_salesperson (salesperson_key),
  KEY ix_fact_quota_territory (territory_key),
  CONSTRAINT fk_fact_quota_tanggal
    FOREIGN KEY (tanggal_key) REFERENCES dim_tanggal(tanggal_key),
  CONSTRAINT fk_fact_quota_salesperson
    FOREIGN KEY (salesperson_key) REFERENCES dim_salesperson(salesperson_key),
  CONSTRAINT fk_fact_quota_territory
    FOREIGN KEY (territory_key) REFERENCES dim_territory(territory_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Catatan ETL:
-- dim_tanggal sudah berisi unknown key -1.
-- dim_salesperson harus memiliki salesperson_key -1 (Online Direct Sales / N/A).
-- dim_territory dan dim_produk harus memiliki unknown key -1 sebelum fact di-load.
-- Untuk fact_sales_quota, tanggal_key berasal dari DATE(QuotaDate).
-- Unique quota source menggunakan (business_entity_id, quota_date), sesuai primary key sumber.
