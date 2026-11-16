-- FINAL DDL STAR SCHEMA V2 - KELOMPOK 6

USE dw_kelompok_6;

-- 1. DIMENSI SALESPERSON (SCD Type 2)
CREATE TABLE IF NOT EXISTS dim_salesperson (
  salesperson_key INT NOT NULL AUTO_INCREMENT,
  business_entity_id INT NULL,
  salesperson_name VARCHAR(150) NOT NULL,
  job_title VARCHAR(100) NULL,
  assigned_territory_id INT NULL,
  effective_start_date DATE NULL,
  effective_end_date DATE NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (salesperson_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE dim_salesperson
  ADD COLUMN IF NOT EXISTS assigned_territory_id INT NULL,
  ADD COLUMN IF NOT EXISTS effective_start_date DATE NULL,
  ADD COLUMN IF NOT EXISTS effective_end_date DATE NULL,
  ADD COLUMN IF NOT EXISTS is_current TINYINT(1) NOT NULL DEFAULT 1;

-- 2. DIMENSI TERRITORY (SCD Type 1)
CREATE TABLE IF NOT EXISTS dim_territory (
  territory_key INT NOT NULL AUTO_INCREMENT,
  territory_id INT NULL,
  territory_name VARCHAR(100) NOT NULL,
  territory_group VARCHAR(50) NULL,
  country_region_code VARCHAR(10) NULL,
  PRIMARY KEY (territory_key),
  UNIQUE KEY uq_dim_territory_id (territory_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. DIMENSI PRODUK (SCD Type 1 - Denormalized Hierarchy)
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

-- 4. INSERT UNKNOWN MEMBER (-1) PADA DIMENSI (IDEMPOTENT)
INSERT IGNORE INTO dim_salesperson (
  salesperson_key, business_entity_id, salesperson_name, job_title,
  assigned_territory_id, effective_start_date, effective_end_date, is_current
) VALUES (
  -1, NULL, 'Online Direct Sales', 'N/A',
  NULL, '2010-01-01', '9999-12-31', 1
);

INSERT IGNORE INTO dim_territory (
  territory_key, territory_id, territory_name, territory_group, country_region_code
) VALUES (
  -1, NULL, 'Tidak Diketahui', 'Tidak Diketahui', 'N/A'
);

INSERT IGNORE INTO dim_produk (
  product_key, product_id, product_name, product_number,
  subcategory_id, subcategory_name, category_id, category_name
) VALUES (
  -1, NULL, 'Produk Tidak Diketahui', 'N/A',
  -1, 'Tidak Dikategorikan', -1, 'Tidak Dikategorikan'
);

-- 5. TABEL FAKTA PENJUALAN (fact_sales)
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
  CONSTRAINT chk_fact_sales_qty
    CHECK (order_qty > 0),
  CONSTRAINT fk_fact_sales_tanggal
    FOREIGN KEY (tanggal_key) REFERENCES dim_tanggal(tanggal_key),
  CONSTRAINT fk_fact_sales_salesperson
    FOREIGN KEY (salesperson_key) REFERENCES dim_salesperson(salesperson_key),
  CONSTRAINT fk_fact_sales_territory
    FOREIGN KEY (territory_key) REFERENCES dim_territory(territory_key),
  CONSTRAINT fk_fact_sales_produk
    FOREIGN KEY (product_key) REFERENCES dim_produk(product_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE fact_sales
  ADD CONSTRAINT IF NOT EXISTS chk_fact_sales_qty CHECK (order_qty > 0);

-- 6. TABEL FAKTA TARGET KUOTA (fact_sales_quota)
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