# Source-to-Target Mapping & Strategi ETL (Star Schema V2)
**Kelompok:** Kelompok 6 (Kelas DWO A)  
**Proses Bisnis:** Kinerja Sales vs Target  
**Target Database:** `dw_kelompok_6` (MariaDB / MySQL)  

---

## Target: dim_tanggal (SCD: tipe 0 / Static)
Sumber utama: file standar `dim_tanggal.sql` versi 1.0 dari dosen

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| tanggal_key | INT | generator / file standar | YYYYMMDD | default `-1` untuk unknown |
| tanggal | DATE | generator / file standar | langsung | NULL diperbolehkan (`1900-01-01` pada unknown member) |
| tahun | SMALLINT | generator / file standar | ekstrak tahun | NOT NULL (0 pada unknown member) |
| semester | TINYINT | generator / file standar | 1 jika bulan $\le 6$, else 2 | NOT NULL |
| kuartal | TINYINT | generator / file standar | ekstrak kuartal (1–4) | NOT NULL |
| bulan | TINYINT | generator / file standar | ekstrak bulan (1–12) | NOT NULL |
| nama_bulan | VARCHAR(20) | generator / file standar | nama bulan | NOT NULL |
| minggu_dalam_tahun | TINYINT | generator / file standar | ISO 8601 week number | NOT NULL |
| tanggal_dalam_bulan | TINYINT | generator / file standar | tanggal dalam bulan (1–31) | NOT NULL |
| hari_dalam_minggu | TINYINT | generator / file standar | 1 (Senin) s.d. 7 (Minggu) | NOT NULL |
| nama_hari | VARCHAR(20) | generator / file standar | nama hari | NOT NULL |
| is_akhir_pekan | TINYINT(1) | generator / file standar | 1 jika Sabtu/Minggu, else 0 | NOT NULL |

---

## Target: dim_salesperson (SCD: tipe 2)
Sumber utama: `sales_salesperson`, `person_person`, `humanresources_employee`, `sales_salesterritoryhistory`

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| salesperson_key | INT | - | surrogate key dari DW (auto increment) | `-1` untuk unknown (salesperson tidak teridentifikasi, termasuk pesanan online) |
| business_entity_id | INT | `sales_salesperson.BusinessEntityID` | langsung | `-1` pada unknown member (bukan ID sumber) |
| salesperson_name | VARCHAR(150) | `person_person.FirstName`, `MiddleName`, `LastName` | penggabungan nama lengkap | 'Tidak Diketahui' pada unknown member atau jika NULL |
| job_title | VARCHAR(100) | `humanresources_employee.JobTitle` | langsung | 'Tidak Diketahui' jika NULL; 'N/A' pada unknown member |
| assigned_territory_id | INT | `sales_salesterritoryhistory.TerritoryID` | langsung dari riwayat penugasan | NULL jika belum/tidak ditugaskan |
| effective_start_date | DATE | `sales_salesterritoryhistory.StartDate` | tanggal efektif mulai versi | `2010-01-01` jika NULL; NULL pada unknown member |
| effective_end_date | DATE | `sales_salesterritoryhistory.EndDate` | tanggal efektif selesai versi | `9999-12-31` jika masih aktif; NULL pada unknown member |
| is_current | TINYINT(1) | `sales_salesterritoryhistory.EndDate` | 1 jika `EndDate IS NULL`, selain itu 0 | NOT NULL (default 1) |

---

## Target: dim_territory (SCD: tipe 1)
Sumber utama: `sales_salesterritory`

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| territory_key | INT | - | surrogate key dari DW (auto increment) | `-1` untuk unknown |
| territory_id | INT | `sales_salesterritory.TerritoryID` | langsung | `-1` jika unknown |
| territory_name | VARCHAR(100) | `sales_salesterritory.Name` | langsung | 'Tidak Diketahui' jika NULL; 'Unknown Territory' pada unknown member |
| territory_group | VARCHAR(50) | `sales_salesterritory.Group` | langsung | 'Tidak Diketahui' jika NULL; 'Unknown' pada unknown member |
| country_region_code | VARCHAR(10) | `sales_salesterritory.CountryRegionCode` | langsung | 'N/A' jika NULL |

---

## Target: dim_produk (SCD: tipe 1)
Sumber utama: `production_product`, `production_productsubcategory`, `production_productcategory`

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| product_key | INT | - | surrogate key dari DW (auto increment) | `-1` untuk unknown |
| product_id | INT | `production_product.ProductID` | langsung | `-1` jika unknown |
| product_name | VARCHAR(100) | `production_product.Name` | langsung | NOT NULL ('Unknown Product' pada unknown member) |
| product_number | VARCHAR(25) | `production_product.ProductNumber` | langsung | NOT NULL; 'N/A' pada unknown member |
| subcategory_id | INT | `production_productsubcategory.ProductSubcategoryID` | langsung via LEFT JOIN | `-1` jika NULL |
| subcategory_name | VARCHAR(100) | `production_productsubcategory.Name` | langsung via LEFT JOIN | 'Tidak Dikategorikan' jika NULL |
| category_id | INT | `production_productcategory.ProductCategoryID` | langsung via LEFT JOIN | `-1` jika NULL |
| category_name | VARCHAR(100) | `production_productcategory.Name` | langsung via LEFT JOIN | 'Tidak Dikategorikan' jika NULL |
| color | VARCHAR(15) | `production_product.Color` | langsung | 'N/A' jika NULL |
| size | VARCHAR(5) | `production_product.Size` | langsung | 'N/A' jika NULL |
| product_line | CHAR(2) | `production_product.ProductLine` | langsung | 'N/A' jika NULL |
| product_class | CHAR(2) | `production_product.Class` | langsung | 'N/A' jika NULL |
| style | CHAR(2) | `production_product.Style` | langsung | 'N/A' jika NULL |
| list_price | DECIMAL(19,4) | `production_product.ListPrice` | langsung | default 0.00; NULL pada unknown member |
| sell_start_date | DATE | `production_product.SellStartDate` | konversi ke DATE | NOT NULL; NULL pada unknown member |
| sell_end_date | DATE | `production_product.SellEndDate` | konversi ke DATE | NULL jika masih dijual |
| discontinued_date | DATE | `production_product.DiscontinuedDate` | konversi ke DATE | NULL jika aktif |

---

## Target: fact_sales (grain: satu record untuk satu SalesOrderDetailID pada satu SalesOrderID)
Sumber utama: `sales_salesorderdetail`, `sales_salesorderheader`

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| sales_order_id | INT | `sales_salesorderdetail.SalesOrderID` | degenerate/source identifier | NOT NULL |
| sales_order_detail_id | INT | `sales_salesorderdetail.SalesOrderDetailID` | degenerate identifier (PK operasional) | NOT NULL |
| tanggal_key | INT | `sales_salesorderheader.OrderDate` | tanggal ke YYYYMMDD via lookup `dim_tanggal` | `-1` jika lookup gagal |
| salesperson_key | INT | `sales_salesorderheader.SalesPersonID`, `OrderDate` | lookup SCD2 `dim_salesperson` per tanggal transaksi | `-1` jika salesperson NULL (termasuk pesanan online) atau lookup gagal |
| territory_key | INT | `sales_salesorderheader.TerritoryID` | lookup `dim_territory` | `-1` jika NULL |
| product_key | INT | `sales_salesorderdetail.ProductID` | lookup `dim_produk` | `-1` jika lookup gagal |
| online_order_flag | TINYINT(1) | `sales_salesorderheader.OnlineOrderFlag` | langsung (1 online, 0 non-online) | NOT NULL |
| order_qty | SMALLINT | `sales_salesorderdetail.OrderQty` | langsung | default 0 |
| unit_price | DECIMAL(19,4) | `sales_salesorderdetail.UnitPrice` | langsung (non-additive) | default 0.00 |
| unit_price_discount | DECIMAL(19,4) | `sales_salesorderdetail.UnitPriceDiscount` | langsung | default 0.0000 |
| discount_amount | DECIMAL(19,4) | kalkulasi ETL | `OrderQty * UnitPrice * UnitPriceDiscount` | default 0.00 |
| sales_amount | DECIMAL(38,6) | `sales_salesorderdetail.LineTotal` | langsung dari sumber | default 0.00 |

---

## Target: fact_sales_quota (grain: satu record untuk satu BusinessEntityID pada satu QuotaDate)
Sumber utama: `sales_salespersonquotahistory`, `sales_salesterritoryhistory`

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| quota_key | BIGINT | - | surrogate key dari DW (auto increment) | - |
| business_entity_id | INT | `sales_salespersonquotahistory.BusinessEntityID` | source identifier | NOT NULL |
| quota_date | DATETIME(6) | `sales_salespersonquotahistory.QuotaDate` | langsung | NOT NULL |
| tanggal_key | INT | `sales_salespersonquotahistory.QuotaDate` | tanggal ke YYYYMMDD via lookup `dim_tanggal` | `-1` jika lookup gagal |
| salesperson_key | INT | `sales_salespersonquotahistory.BusinessEntityID`, `QuotaDate` | lookup SCD2 `dim_salesperson` pada tanggal quota | `-1` jika lookup gagal |
| territory_key | INT | `sales_salesterritoryhistory.TerritoryID` | lookup `dim_territory` efektif pada `QuotaDate` | `-1` jika tidak ada riwayat |
| quota_amount | DECIMAL(19,4) | `sales_salespersonquotahistory.SalesQuota` | langsung | default 0.00 |

---

## Urutan load
1. Ekstraksi sumber data ke tabel staging (`stg_salesorderheader`, `stg_salesorderdetail`, `stg_salesperson`, `stg_person`, `stg_employee`, `stg_territory`, `stg_territoryhistory`, `stg_quotahistory`, `stg_product`, `stg_subcategory`, `stg_category`).
2. Load dan validasi `dim_tanggal` (memastikan rentang 2010–2015 dan `tanggal_key = -1` sudah tersedia).
3. Load `dim_territory` beserta record unknown member (`territory_key = -1`).
4. Load `dim_produk` via LEFT JOIN ke subkategori dan kategori, termasuk unknown member (`product_key = -1`).
5. Load `dim_salesperson` dengan aturan SCD Type 2 (membuat versi efektif berdasarkan riwayat wilayah penugasan, serta unknown member `-1` dengan nama `Tidak Diketahui`).
6. Load `fact_sales` dengan lookup ke seluruh tabel dimensi (`dim_tanggal`, `dim_salesperson`, `dim_territory`, `dim_produk`).
7. Load `fact_sales_quota` dengan lookup ke `dim_tanggal`, `dim_salesperson`, dan `dim_territory` berdasarkan tanggal kuota aktif.
8. Jalankan pengujian rekonsiliasi data (verifikasi total baris, kecocokan nominal sales & quota, ketiadaan key yatim/gagal lookup, dan pencegahan duplikasi grain).

---

## Daftar Tabel Staging

Tabel staging menampung salinan data mentah dari database sumber `adventureworks` ke database DW `dw_kelompok_6` sebelum diolah ke tabel dimensi dan fakta. Aturan yang dipakai:

- Penamaan memakai awalan `stg_`.
- Hanya kolom yang dipakai di pemetaan source-to-target yang disalin, tanpa transformasi.
- Tidak memiliki primary key, foreign key, atau unit key unknown (`-1`). Semua itu ada di tabel dimensi dan fakta.
- Isi staging dikosongkan lalu dimuat ulang pada setiap proses load (truncate and reload).
- Database sumber hanya dibaca, tidak pernah diubah.

### Ringkasan

| # | Tabel staging | Tabel sumber | Dipakai untuk memuat |
|---|---|---|---|
| 1 | `stg_salesorderheader` | `sales_salesorderheader` | `fact_sales` |
| 2 | `stg_salesorderdetail` | `sales_salesorderdetail` | `fact_sales` |
| 3 | `stg_salesperson` | `sales_salesperson` | `dim_salesperson` |
| 4 | `stg_person` | `person_person` | `dim_salesperson` |
| 5 | `stg_employee` | `humanresources_employee` | `dim_salesperson` |
| 6 | `stg_territory` | `sales_salesterritory` | `dim_territory` |
| 7 | `stg_territoryhistory` | `sales_salesterritoryhistory` | `dim_salesperson`, `fact_sales_quota` |
| 8 | `stg_quotahistory` | `sales_salespersonquotahistory` | `fact_sales_quota` |
| 9 | `stg_product` | `production_product` | `dim_produk` |
| 10 | `stg_subcategory` | `production_productsubcategory` | `dim_produk` |
| 11 | `stg_category` | `production_productcategory` | `dim_produk` |

`dim_tanggal` tidak memiliki tabel staging karena dibuat dari file standar dosen (bukan dari database sumber).

### Kolom dan tipe data

| Tabel staging | Kolom (tipe data) |
|---|---|
| `stg_salesorderheader` | `SalesOrderID` INT, `OrderDate` DATETIME, `OnlineOrderFlag` TINYINT(1), `SalesPersonID` INT NULL, `TerritoryID` INT NULL |
| `stg_salesorderdetail` | `SalesOrderID` INT, `SalesOrderDetailID` INT, `ProductID` INT, `OrderQty` SMALLINT, `UnitPrice` DECIMAL(19,4), `UnitPriceDiscount` DECIMAL(19,4), `LineTotal` DECIMAL(38,6) |
| `stg_salesperson` | `BusinessEntityID` INT, `TerritoryID` INT NULL |
| `stg_person` | `BusinessEntityID` INT, `FirstName` VARCHAR(100) NULL, `MiddleName` VARCHAR(100) NULL, `LastName` VARCHAR(100) NULL |
| `stg_employee` | `BusinessEntityID` INT, `JobTitle` VARCHAR(50) NULL |
| `stg_territory` | `TerritoryID` INT, `Name` VARCHAR(100) NULL, `Group` VARCHAR(50) NULL, `CountryRegionCode` VARCHAR(3) NULL |
| `stg_territoryhistory` | `BusinessEntityID` INT, `TerritoryID` INT, `StartDate` DATETIME(6), `EndDate` DATETIME(6) NULL |
| `stg_quotahistory` | `BusinessEntityID` INT, `QuotaDate` DATETIME(6), `SalesQuota` DECIMAL(19,4) |
| `stg_product` | `ProductID` INT, `Name` VARCHAR(100) NULL, `ProductNumber` VARCHAR(25) NULL, `Color` VARCHAR(15) NULL, `Size` VARCHAR(5) NULL, `ProductLine` CHAR(2) NULL, `Class` CHAR(2) NULL, `Style` CHAR(2) NULL, `ListPrice` DECIMAL(19,4), `ProductSubcategoryID` INT NULL, `SellStartDate` DATETIME(6), `SellEndDate` DATETIME(6) NULL, `DiscontinuedDate` DATETIME(6) NULL |
| `stg_subcategory` | `ProductSubcategoryID` INT, `ProductCategoryID` INT, `Name` VARCHAR(100) NULL |
| `stg_category` | `ProductCategoryID` INT, `Name` VARCHAR(100) NULL |

### Catatan

1. **Nama kolom `Group`.** `Group` adalah kata cadangan di MySQL/MariaDB. Pada `stg_territory`, tulis dengan tanda kutip balik (`` `Group` ``) atau ganti namanya (misalnya `territory_group`).
2. **Tipe `OrderDate`.** Di database sumber, `OrderDate` bertipe `timestamp`. Nilai mentah pada file dump tampak berbeda satu hari dengan yang tampil di database (kemungkinan karena zona waktu), sehingga `tanggal_key` dan kuartal bisa bergeser. Di staging dipakai `DATETIME` agar nilainya tidak ikut berubah mengikuti zona waktu sesi. Pastikan proses load memakai pengaturan zona waktu yang sama pada semua anggota.
3. **Kolom yang disalin.** Kolom sumber yang tidak dipakai di pemetaan (misalnya `rowguid`, `ModifiedDate`, `SubTotal`) tidak disalin. Jika kolom baru dibutuhkan, tambahkan baris di pemetaan dulu, lalu tambahkan ke staging.
