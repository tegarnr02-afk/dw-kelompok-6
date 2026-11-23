# Kamus Data — Data Warehouse Kinerja Sales vs Target

> **Status:** Revisi desain Data Modeler Pekan 12 (menunggu penyelarasan DDL dan ETL)  
> **Kelompok:** 6  
> **Database:** `dw_kelompok_6`  
> **DBMS:** MariaDB  
> **Tanggal pembaruan:** 23 November 2026  
> **Acuan:** hasil pemeriksaan struktur dan kualitas data yang disampaikan Data Modeler, `dim_tanggal.sql` versi 1.0, serta rancangan `ddl.sql` Star Schema v2.

> **Catatan status:** Dokumen ini menjelaskan struktur target yang disepakati. Dokumen ini belum menjadi bukti bahwa migrasi ke database aktif telah berhasil. Setelah migrasi, cocokkan kembali seluruh kolom, tipe data, indeks, dan foreign key menggunakan `SHOW CREATE TABLE`, `SHOW INDEX`, dan pemeriksaan relasi.

## 1. Tujuan

Kamus data ini menjadi acuan bagi Data Modeler dan ETL untuk membangun, memetakan, memuat, dan memvalidasi Data Warehouse pada proses bisnis **Kinerja Sales vs Target**. Dokumen menjelaskan enam tabel inti Star Schema v2: empat tabel dimensi dan dua tabel fakta.

## 2. Ringkasan tabel

| No. | Nama tabel | Jenis | Strategi perubahan | Fungsi |
|---:|---|---|---|---|
| 1 | `dim_tanggal` | Dimension | Dimensi kalender | Menyediakan atribut kalender untuk analisis waktu. |
| 2 | `dim_salesperson` | Dimension | SCD Type 2 | Menyimpan identitas serta histori perubahan salesperson. |
| 3 | `dim_territory` | Dimension | SCD Type 1 | Menyimpan informasi wilayah penjualan terkini. |
| 4 | `dim_produk` | Dimension | SCD Type 1 | Menyimpan produk beserta hierarki kategori dan subkategori. |
| 5 | `fact_sales` | Fact | Transaksi | Menyimpan ukuran penjualan pada tingkat detail pesanan. |
| 6 | `fact_sales_quota` | Fact | Snapshot/target kuota | Menyimpan nilai kuota pada tingkat salesperson dan tanggal kuota. |

## 3. Konvensi key dan nilai khusus

- **Surrogate key** adalah key internal Data Warehouse yang digunakan untuk menghubungkan tabel fakta dengan dimensi.
- **Natural key** adalah identitas dari sistem sumber, misalnya `product_id`, `territory_id`, atau `business_entity_id`.
- Nilai `-1` disediakan sebagai key anggota khusus (*Unknown Member*) pada dimensi yang memerlukannya. Nilai ini bukan ID bisnis asli dari AdventureWorks.
- `dim_salesperson.business_entity_id` **tidak** diberi UNIQUE karena SCD Type 2 memungkinkan satu salesperson mempunyai beberapa baris versi historis.
- `dim_produk.product_id` dan `dim_territory.territory_id` diberi UNIQUE sesuai rancangan Type 1: satu baris terkini per natural key.

## 4. Kamus data tabel dimensi

### 4.1 `dim_tanggal`

**Deskripsi:** Menyediakan atribut kalender untuk mengelompokkan penjualan dan kuota berdasarkan tanggal, hari, minggu, bulan, kuartal, semester, dan tahun.

**Grain:** Satu baris untuk satu tanggal kalender. Satu baris khusus menggunakan `tanggal_key = -1` untuk tanggal yang tidak diketahui.

| Nama kolom | Tipe data target | Null | Key/aturan | Deskripsi |
|---|---|---|---|---|
| `tanggal_key` | `INT(11)` | NOT NULL | PK | Kunci tanggal. Tanggal normal memakai format angka `YYYYMMDD`; `-1` untuk Unknown Member. |
| `tanggal` | `DATE` | NOT NULL | — | Nilai tanggal kalender. Baris khusus pada file standar menggunakan tanggal pengganti `1900-01-01`. |
| `tahun` | `SMALLINT(6)` | NOT NULL | — | Tahun kalender. |
| `semester` | `TINYINT(4)` | NOT NULL | — | Semester kalender (1 atau 2); 0 untuk baris khusus. |
| `kuartal` | `TINYINT(4)` | NOT NULL | — | Kuartal kalender (1–4); 0 untuk baris khusus. |
| `bulan` | `TINYINT(4)` | NOT NULL | — | Nomor bulan (1–12); 0 untuk baris khusus. |
| `nama_bulan` | `VARCHAR(20)` | NOT NULL | — | Nama bulan dalam bahasa Indonesia. |
| `minggu_dalam_tahun` | `TINYINT(4)` | NOT NULL | — | Nomor minggu dalam tahun sesuai aturan pembentukan dimensi tanggal. |
| `tanggal_dalam_bulan` | `TINYINT(4)` | NOT NULL | — | Nomor hari dalam bulan (1–31). |
| `hari_dalam_minggu` | `TINYINT(4)` | NOT NULL | — | Nomor hari dalam minggu sesuai konvensi pada file dimensi tanggal. |
| `nama_hari` | `VARCHAR(15)` | NOT NULL | — | Nama hari dalam bahasa Indonesia. |
| `is_akhir_pekan` | `TINYINT(1)` | NOT NULL | Default `0` | Penanda akhir pekan: 1 untuk akhir pekan dan 0 untuk bukan akhir pekan. |

**Indeks/relasi:** `PRIMARY KEY (tanggal_key)`. Pada database aktif saat pemeriksaan juga ditemukan unique index pada `tanggal`; pastikan indeks ini turut dicantumkan dalam DDL instalasi final apabila kelompok memutuskan mempertahankannya. Tabel ini direferensikan oleh kedua tabel fakta.

**Sumber standar:** file `dim_tanggal.sql` versi 1.0. Rentang data yang diperiksa adalah 1 Januari 2010–31 Desember 2015, ditambah satu baris khusus; total 2.192 baris.

### 4.2 `dim_salesperson`

**Deskripsi:** Menyimpan identitas salesperson, jabatan, wilayah penugasan, serta periode berlakunya setiap versi atribut. Tabel menerapkan **Slowly Changing Dimension (SCD) Type 2**, sehingga perubahan atribut yang perlu dilacak menghasilkan versi baris baru dan histori tetap tersedia.

**Grain:** Satu baris mewakili satu versi data seorang salesperson pada periode berlaku tertentu. Satu `business_entity_id` dapat mempunyai beberapa `salesperson_key`.

| Nama kolom | Tipe data target | Null | Key/aturan | Deskripsi |
|---|---|---|---|---|
| `salesperson_key` | `INT` | NOT NULL | PK, AUTO_INCREMENT | Surrogate key unik untuk setiap versi salesperson. |
| `business_entity_id` | `INT` | NULL | Natural key; indeks non-unik | ID salesperson dari sumber. NULL pada anggota khusus `salesperson_key = -1`. Tidak UNIQUE karena histori Type 2. |
| `salesperson_name` | `VARCHAR(150)` | NOT NULL | — | Nama salesperson pada versi tersebut. |
| `job_title` | `VARCHAR(100)` | NULL | — | Jabatan salesperson pada versi tersebut. |
| `assigned_territory_id` | `INT` | NULL | — | ID wilayah penugasan salesperson dari sumber. |
| `effective_start_date` | `DATE` | NULL | — | Tanggal awal berlakunya versi atribut. |
| `effective_end_date` | `DATE` | NULL | — | Tanggal akhir berlakunya versi atribut; NULL dapat digunakan untuk versi yang masih berlaku sesuai aturan ETL. |
| `is_current` | `TINYINT(1)` | NOT NULL | Default `1` | Penanda versi terkini: 1 untuk versi saat ini dan 0 untuk versi historis. |

**Indeks/relasi:** `PRIMARY KEY (salesperson_key)` dan indeks non-unik `(business_entity_id, is_current)` untuk membantu pencarian versi berdasarkan natural key dan status aktif. Direferensikan oleh `fact_sales` dan `fact_sales_quota`.

**Aturan SCD Type 2:** satu salesperson aktif paling banyak memiliki satu versi dengan `is_current = 1`. Salesperson yang sudah tidak aktif dapat memiliki nol versi aktif. Baris Unknown Member (`salesperson_key = -1`) merupakan pengecualian dari aturan kelengkapan tanggal periode. Nama anggota khusus pada desain revisi adalah `Tidak Diketahui`; `salesperson_key = -1` hanya berarti salesperson tidak teridentifikasi dan bukan penanda transaksi online.

### 4.3 `dim_territory`

**Deskripsi:** Menyimpan informasi wilayah penjualan, kelompok wilayah, dan kode negara/kawasan. Tabel menerapkan **SCD Type 1**; perubahan atribut memperbarui nilai terkini tanpa menyimpan versi historis terpisah.

**Grain:** Satu baris untuk satu wilayah penjualan.

| Nama kolom | Tipe data target | Null | Key/aturan | Deskripsi |
|---|---|---|---|---|
| `territory_key` | `INT` | NOT NULL | PK, AUTO_INCREMENT | Surrogate key wilayah di Data Warehouse. |
| `territory_id` | `INT` | NULL | Natural key, UNIQUE | ID wilayah dari sistem sumber; NULL pada anggota khusus dengan `territory_key = -1`. |
| `territory_name` | `VARCHAR(100)` | NOT NULL | — | Nama wilayah penjualan. |
| `territory_group` | `VARCHAR(50)` | NULL | — | Kelompok/kawasan wilayah. |
| `country_region_code` | `VARCHAR(10)` | NULL | — | Kode negara atau kawasan yang terkait dengan wilayah. |

**Indeks/relasi:** `PRIMARY KEY (territory_key)` dan `UNIQUE (territory_id)`. Direferensikan oleh `fact_sales` dan `fact_sales_quota`.

### 4.4 `dim_produk`

**Deskripsi:** Menyimpan informasi produk beserta hierarki subkategori dan kategori. Nama kategori dan subkategori didenormalisasi ke dalam dimensi agar analisis dapat dilakukan tanpa menghubungkan tabel hierarki terpisah. Tabel menerapkan **SCD Type 1**.

**Grain:** Satu baris untuk satu produk.

| Nama kolom | Tipe data target | Null | Key/aturan | Deskripsi |
|---|---|---|---|---|
| `product_key` | `INT` | NOT NULL | PK, AUTO_INCREMENT | Surrogate key produk di Data Warehouse. |
| `product_id` | `INT` | NULL | Natural key, UNIQUE | ID produk dari sumber; NULL pada anggota khusus dengan `product_key = -1`. |
| `product_name` | `VARCHAR(100)` | NOT NULL | — | Nama produk. |
| `product_number` | `VARCHAR(25)` | NULL | — | Nomor/kode produk. |
| `subcategory_id` | `INT` | NULL | — | ID subkategori dari sumber. |
| `subcategory_name` | `VARCHAR(100)` | NOT NULL | — | Nama subkategori; anggota khusus memakai label `Tidak Dikategorikan`. |
| `category_id` | `INT` | NULL | — | ID kategori dari sumber. |
| `category_name` | `VARCHAR(100)` | NOT NULL | — | Nama kategori; anggota khusus memakai label `Tidak Dikategorikan`. |
| `color` | `VARCHAR(15)` | NULL | — | Warna produk. |
| `size` | `VARCHAR(5)` | NULL | — | Ukuran produk. |
| `product_line` | `CHAR(2)` | NULL | — | Kode lini produk. |
| `product_class` | `CHAR(2)` | NULL | — | Kode kelas produk. |
| `style` | `CHAR(2)` | NULL | — | Kode gaya produk; nama target diseragamkan menjadi `style`. |
| `list_price` | `DECIMAL(19,4)` | NULL | — | Harga daftar produk. Dapat NULL jika sumber tidak menyediakan nilai, termasuk Unknown Product. |
| `sell_start_date` | `DATE` | NULL | — | Tanggal produk mulai ditawarkan untuk dijual. |
| `sell_end_date` | `DATE` | NULL | — | Tanggal produk berhenti ditawarkan untuk dijual, jika tersedia. |
| `discontinued_date` | `DATE` | NULL | — | Tanggal produk dihentikan, jika tersedia. |

**Indeks/relasi:** `PRIMARY KEY (product_key)` dan `UNIQUE (product_id)`. Direferensikan oleh `fact_sales`.

## 5. Kamus data tabel fakta

### 5.1 `fact_sales`

**Deskripsi:** Menyimpan ukuran penjualan untuk setiap detail pesanan dan menghubungkannya dengan dimensi tanggal, salesperson, territory, dan produk.

**Grain:** Satu baris per detail pesanan, diidentifikasi oleh kombinasi `sales_order_id` dan `sales_order_detail_id`.

| Nama kolom | Tipe data target | Null | Key/aturan | Deskripsi |
|---|---|---|---|---|
| `sales_order_id` | `INT` | NOT NULL | Bagian PK komposit | ID pesanan penjualan dari sumber. |
| `sales_order_detail_id` | `INT` | NOT NULL | Bagian PK komposit | ID baris detail pesanan dari sumber. |
| `tanggal_key` | `INT` | NOT NULL | FK → `dim_tanggal.tanggal_key` | Bagian tanggal kalender dari waktu transaksi, dipetakan ke dimensi tanggal. |
| `order_datetime` | `DATETIME(6)` | NOT NULL | — | Tanggal dan waktu transaksi dari `sales_salesorderheader.OrderDate`; dipertahankan agar analisis waktu transaksi tidak terbatas pada tingkat tanggal. |
| `salesperson_key` | `INT` | NOT NULL | FK → `dim_salesperson.salesperson_key` | Versi salesperson yang terkait dengan transaksi; `-1` bila tidak dapat dipetakan sesuai aturan ETL. |
| `territory_key` | `INT` | NOT NULL | FK → `dim_territory.territory_key` | Wilayah yang terkait dengan transaksi. |
| `product_key` | `INT` | NOT NULL | FK → `dim_produk.product_key` | Produk pada detail pesanan. |
| `online_order_flag` | `TINYINT(1)` | NOT NULL | — | Penanda jenis pesanan: 1 untuk online dan 0 untuk non-online. Tidak menentukan identitas salesperson. |
| `order_qty` | `SMALLINT` | NOT NULL | CHECK `order_qty > 0` | Kuantitas produk pada detail pesanan. |
| `unit_price` | `DECIMAL(19,4)` | NOT NULL | — | Harga satuan pada detail pesanan. |
| `unit_price_discount` | `DECIMAL(19,4)` | NOT NULL | Default `0` | Nilai/porsi diskon satuan sebagaimana dipetakan dari sumber. |
| `discount_amount` | `DECIMAL(19,4)` | NOT NULL | Default `0` | Nilai diskon pada detail transaksi sesuai perhitungan ETL. |
| `sales_amount` | `DECIMAL(38,6)` | NOT NULL | — | Nilai penjualan pada detail pesanan sesuai aturan transformasi ETL. |

**Indeks/relasi:** `PRIMARY KEY (sales_order_id, sales_order_detail_id)`. Memiliki indeks pada `tanggal_key`, `salesperson_key`, `territory_key`, dan `product_key`. Empat FK mengarah ke tabel dimensi yang disebutkan. `order_datetime` adalah atribut waktu transaksi, sedangkan `tanggal_key` tetap menjadi foreign key ke dimensi kalender.

### 5.2 `fact_sales_quota`

**Deskripsi:** Menyimpan nilai target kuota yang ditetapkan kepada salesperson pada suatu waktu. Tabel dihubungkan dengan dimensi tanggal, salesperson, dan territory.

**Grain:** Satu baris per kombinasi `business_entity_id` dan `quota_date` dari sumber, sesuai unique key yang ditetapkan.

| Nama kolom | Tipe data target | Null | Key/aturan | Deskripsi |
|---|---|---|---|---|
| `quota_key` | `BIGINT` | NOT NULL | PK, AUTO_INCREMENT | Surrogate key untuk setiap baris kuota. |
| `business_entity_id` | `INT` | NOT NULL | Bagian UNIQUE sumber | ID salesperson dari sumber kuota. |
| `quota_date` | `DATETIME(6)` | NOT NULL | Bagian UNIQUE sumber | Tanggal/waktu kuota dari sumber dengan presisi mikrodetik. |
| `tanggal_key` | `INT` | NOT NULL | FK → `dim_tanggal.tanggal_key` | Key tanggal kalender yang dipetakan dari `quota_date`. |
| `salesperson_key` | `INT` | NOT NULL | FK → `dim_salesperson.salesperson_key` | Versi salesperson yang sesuai untuk baris kuota. |
| `territory_key` | `INT` | NOT NULL | FK → `dim_territory.territory_key` | Wilayah salesperson terkait. |
| `quota_amount` | `DECIMAL(19,4)` | NOT NULL | — | Nilai target kuota. |
| `target_evidence_url` | `VARCHAR(2048)` | NULL | — | Tautan bukti penetapan target untuk record target ini. Diisi sesuai sumber bukti yang disepakati; bukan kolom bawaan AdventureWorks. |
| `achievement_evidence_url` | `VARCHAR(2048)` | NULL | — | Tautan bukti capaian yang terkait dengan record target ini. Diisi sesuai sumber bukti yang disepakati; bukan kolom bawaan AdventureWorks. |

**Indeks/relasi:** `PRIMARY KEY (quota_key)`, `UNIQUE (business_entity_id, quota_date)`, serta indeks pada `tanggal_key`, `salesperson_key`, dan `territory_key`. Tiga FK mengarah ke dimensi tanggal, salesperson, dan territory. Kedua kolom URL melekat pada setiap record target (per-target), bukan satu tautan global untuk seluruh laporan.

## 6. Ringkasan relasi antartabel

| Tabel dimensi (sisi 1) | Tabel fakta (sisi banyak) | Kolom relasi |
|---|---|---|
| `dim_tanggal` | `fact_sales` | `tanggal_key` |
| `dim_salesperson` | `fact_sales` | `salesperson_key` |
| `dim_territory` | `fact_sales` | `territory_key` |
| `dim_produk` | `fact_sales` | `product_key` |
| `dim_tanggal` | `fact_sales_quota` | `tanggal_key` |
| `dim_salesperson` | `fact_sales_quota` | `salesperson_key` |
| `dim_territory` | `fact_sales_quota` | `territory_key` |

Tidak ada relasi langsung antara `fact_sales` dan `fact_sales_quota`. Analisis perbandingan penjualan dan kuota dilakukan melalui dimensi bersama dan agregasi pada grain yang sesuai.

## 7. Catatan integrasi dan validasi ETL

1. ETL harus memetakan natural key sumber ke surrogate key dimensi sebelum mengisi tabel fakta.
2. Untuk SCD Type 2, pencarian `salesperson_key` harus mempertimbangkan periode efektif agar transaksi/kuota memakai versi salesperson yang tepat.
3. `salesperson_key = -1` menandakan salesperson tidak teridentifikasi; jangan menafsirkannya sebagai penanda transaksi online. Jenis pesanan dibedakan melalui `online_order_flag`.
4. `dim_produk` menggunakan `style` sebagai nama kolom target. ETL perlu memetakan atribut sumber/kolom lama `product_style` ke nama target tersebut.
5. `fact_sales_quota` menggunakan `quota_key` sebagai primary key target. ETL perlu menyesuaikan nama kolom lama `quota_fact_key` jika masih digunakan.
6. `sell_start_date`, `sell_end_date`, dan `discontinued_date` diisi dari atribut sumber yang sesuai jika tersedia; jika tidak tersedia, NULL diperbolehkan.
7. Grain kedua fact table berbeda. Jangan melakukan join langsung pada baris detail penjualan dan baris kuota sebelum agregasi yang sesuai karena dapat menggandakan nilai.
8. `order_datetime` harus dimuat dari `OrderDate` dengan mempertahankan komponen waktu. `tanggal_key` dibentuk dari bagian tanggal pada `order_datetime` dengan aturan zona waktu yang konsisten.
9. `target_evidence_url` dan `achievement_evidence_url` merupakan atribut tambahan per record target. AdventureWorks tidak menyediakan kedua URL tersebut pada tabel sumber yang dipetakan; kelompok harus menentukan lokasi penyimpanan bukti dan mekanisme pengisian sebelum implementasi ETL.
10. Analisis perbandingan utama dilakukan pada tingkat `tahun` dan `kuartal` melalui `dim_tanggal`. Kuota tetap dikelompokkan berdasarkan tanggal kuota aktual; tanggal sumber tidak boleh digeser hanya untuk menyesuaikan batas kuartal.

## 8. Status implementasi dan catatan versi

- Jumlah data yang diperiksa sebelum migrasi: `dim_tanggal` 2.192; `dim_produk` 505; `dim_salesperson` 21; `dim_territory` 11; `fact_sales` 121.317; `fact_sales_quota` 163.
- Struktur database aktif yang diperiksa sebelumnya masih memiliki beberapa perbedaan dengan spesifikasi target, termasuk nama kolom `product_style` dan `quota_fact_key`, tipe beberapa kolom, serta atribut tanggal produk yang belum ada.
- Revisi desain ini belum tercermin seluruhnya pada `sql/ddl.sql` terbaru. Kolom yang perlu diselaraskan oleh ETL adalah `order_datetime`, `online_order_flag`, `target_evidence_url`, dan `achievement_evidence_url`. Jangan menganggap kolom tersebut sudah tersedia pada database aktif sebelum diverifikasi.
- Karena migrasi belum dibuktikan berhasil melalui hasil pemeriksaan pascamigrasi, dokumen ini **belum diberi status final/terverifikasi**.
- Setelah migrasi selesai, perbarui status dokumen dan verifikasi definisi keenam tabel, indeks, foreign key, serta jumlah baris.

## 9. Fokus analisis waktu dan bukti per-target

- `order_datetime` menyimpan timestamp transaksi pada grain detail pesanan. `tanggal_key` tetap digunakan untuk relasi ke `dim_tanggal`, termasuk atribut `tahun` dan `kuartal`.
- Untuk laporan target vs capaian, kuota dan realisasi diagregasikan pada kombinasi salesperson, tahun, dan kuartal. Persentase pencapaian dihitung setelah agregasi: total realisasi dibagi total target.
- Tautan `target_evidence_url` dan `achievement_evidence_url` dicatat pada setiap baris `fact_sales_quota`, sehingga pengguna dapat membuka bukti yang relevan untuk target tersebut. Jika satu target memiliki beberapa bukti, satu kolom URL tidak cukup; perlu diputuskan apakah menggunakan satu URL folder/halaman bukti atau tabel bukti terpisah.

## 10. File pendukung

- `sql/dim_tanggal.sql` — skrip dimensi tanggal standar versi 1.0.
- `sql/ddl.sql` — DDL Star Schema v2 untuk instalasi baru.
- `sql/migrasi_schema_v2_existing.sql` — skrip migrasi untuk database aktif yang sudah memiliki data; jalankan hanya setelah backup dan pemeriksaan skrip.
- `erd/erd_star_schema_v2.svg` — diagram ERD desain Star Schema v2.
- `erd/erd_star_schema_v2.drawio` — file diagram yang dapat diedit menggunakan diagrams.net/draw.io.
