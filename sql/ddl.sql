-- 1. DIMENSI TANGGAL (dim_tanggal standar v1.0: -1 & 2010-01-01 s.d. 2015-12-31)
CREATE TABLE IF NOT EXISTS dim_tanggal (
  tanggal_key INT NOT NULL,
  tanggal DATE NOT NULL,
  tahun SMALLINT NOT NULL,
  semester TINYINT NOT NULL,
  kuartal TINYINT NOT NULL,
  bulan TINYINT NOT NULL,
  nama_bulan VARCHAR(20) NOT NULL,
  minggu_dalam_tahun TINYINT NOT NULL,
  tanggal_dalam_bulan TINYINT NOT NULL,
  hari_dalam_minggu TINYINT NOT NULL,
  nama_hari VARCHAR(15) NOT NULL,
  is_akhir_pekan TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (tanggal_key),
  UNIQUE KEY uq_dim_tanggal_date (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Baris Unknown Member (-1) untuk dim_tanggal
INSERT IGNORE INTO dim_tanggal (
  tanggal_key, tanggal, tahun, semester, kuartal, bulan, nama_bulan,
  minggu_dalam_tahun, tanggal_dalam_bulan, hari_dalam_minggu, nama_hari, is_akhir_pekan
) VALUES (
  -1, '1900-01-01', 0, 0, 0, 0, 'Tidak Diketahui',
  0, 0, 0, 'Tidak Diketahui', 0
);

-- Populasi Kalender 2010-01-01 s.d. 2015-12-31 (2.191 baris + 1 baris -1 = 2.192 baris)
INSERT IGNORE INTO dim_tanggal (
  tanggal_key, tanggal, tahun, semester, kuartal, bulan, nama_bulan,
  minggu_dalam_tahun, tanggal_dalam_bulan, hari_dalam_minggu, nama_hari, is_akhir_pekan
)
SELECT
  YEAR(d) * 10000 + MONTH(d) * 100 + DAY(d) AS tanggal_key,
  d AS tanggal,
  YEAR(d) AS tahun,
  IF(MONTH(d) <= 6, 1, 2) AS semester,
  QUARTER(d) AS kuartal,
  MONTH(d) AS bulan,
  ELT(MONTH(d),
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ) AS nama_bulan,
  WEEK(d, 3) AS minggu_dalam_tahun,
  DAY(d) AS tanggal_dalam_bulan,
  WEEKDAY(d) + 1 AS hari_dalam_minggu,
  ELT(WEEKDAY(d) + 1,
    'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'
  ) AS nama_hari,
  IF(WEEKDAY(d) IN (5, 6), 1, 0) AS is_akhir_pekan
FROM (
  SELECT DATE_ADD('2010-01-01', INTERVAL (d0.n + d1.n * 10 + d2.n * 100 + d3.n * 1000) DAY) AS d
  FROM
    (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
     UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) d0
  CROSS JOIN
    (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
     UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) d1
  CROSS JOIN
    (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
     UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) d2
  CROSS JOIN
    (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2) d3
) kalender
WHERE d <= '2015-12-31';

-- 2. DIMENSI SALESPERSON (SCD Type 2)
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

-- 3. DIMENSI TERRITORY (SCD Type 1)
CREATE TABLE IF NOT EXISTS dim_territory (
  territory_key INT NOT NULL AUTO_INCREMENT,
  territory_id INT NULL,
  territory_name VARCHAR(100) NOT NULL,
  territory_group VARCHAR(50) NULL,
  country_region_code VARCHAR(10) NULL,
  PRIMARY KEY (territory_key),
  UNIQUE KEY uq_dim_territory_id (territory_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. DIMENSI PRODUK (SCD Type 1 - Denormalized Hierarchy)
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

-- 5. INSERT UNKNOWN MEMBER (-1) PADA DIMENSI TIM (IDEMPOTENT)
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

-- 6. TABEL FAKTA PENJUALAN (fact_sales)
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

-- 7. TABEL FAKTA TARGET KUOTA (fact_sales_quota)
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
