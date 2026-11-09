# Paket Serah Terima Data Modeler ke ETL Developer
## Kelompok 6 — Kinerja Sales vs Target
**Target database:** `dw_kelompok_6` (MariaDB 10.4.32)  
**Source database:** `adventureworks`  
**Status:** Draft teknis Star Schema V2 untuk implementasi ETL berdasarkan persetujuan dosen atas dua tabel fakta.

---

## 1. Isi paket dan keputusan desain

Paket ini menjadi acuan ETL Developer untuk membangun data warehouse V2. Tabel standar `dim_tanggal` dari dosen sudah berhasil dibuat di `dw_kelompok_6` dan diverifikasi berjumlah **2.192 baris**, mencakup 2010-01-01 sampai 2015-12-31 serta anggota unknown `tanggal_key = -1`.

### 1.1 Daftar tabel target

| Tabel | Jenis | Grain / isi |
|---|---|---|
| `dim_tanggal` | Dimensi | Satu baris per tanggal kalender; struktur standar dosen, tidak diubah |
| `dim_salesperson` | Dimensi | Satu baris per versi salesperson; Type 2 untuk perubahan penugasan territory |
| `dim_territory` | Dimensi | Satu baris per territory |
| `dim_produk` | Dimensi | Satu baris per produk, hierarki kategori dan subkategori diratakan |
| `fact_sales` | Fakta | Satu baris per detail produk dalam satu sales order |
| `fact_sales_quota` | Fakta | Satu baris per catatan quota salesperson pada `QuotaDate` |

Total: **4 dimensi + 2 fakta = 6 tabel**.

### 1.2 Mengapa dua fact table dipisah

Grain penjualan berada pada tingkat detail order-produk, sedangkan quota berada pada tingkat salesperson-tanggal quota. Keduanya tidak boleh dipaksakan ke satu fact table karena akan menimbulkan perbedaan grain dan berisiko menggandakan nilai quota ketika satu order memiliki beberapa detail produk.

`fact_sales` menyimpan actual sales per detail produk. `fact_sales_quota` menyimpan quota pada tanggal yang tercatat di sumber. Achievement dihitung setelah actual dan quota diagregasikan pada grain analisis yang sama (misalnya salesperson-tahun-kuartal), bukan dengan menjumlahkan persentase per baris.

**Batasan target produk:** sumber yang terprofiling hanya menemukan `sales_salespersonquotahistory` sebagai tabel quota. Tidak ditemukan sumber quota per produk. Karena itu, analisis actual sales dapat dipecah menurut produk/kategori/subkategori, tetapi quota tidak boleh dibagi-bagi ke produk secara asumsi.

---

## 2. Definisi grain, key, dan measure

### 2.1 `fact_sales`

**Grain:** satu record untuk satu `SalesOrderDetailID` pada satu `SalesOrderID`.

| Kolom target | Peran | Definisi |
|---|---|---|
| `sales_order_id` | Degenerate/source identifier | ID order dari header |
| `sales_order_detail_id` | Degenerate/source identifier | ID detail order dari detail |
| `tanggal_key` | FK | Tanggal dari `DATE(OrderDate)` |
| `salesperson_key` | FK | Versi salesperson yang berlaku pada tanggal order; `-1` untuk transaksi online (`SalesPersonID IS NULL`) |
| `territory_key` | FK | Territory dari `SalesOrderHeader.TerritoryID`; `-1` jika NULL/tidak ditemukan |
| `product_key` | FK | Produk dari `SalesOrderDetail.ProductID` |
| `order_qty` | Measure | Kuantitas detail order |
| `unit_price` | Measure non-additive | Harga satuan |
| `unit_price_discount` | Measure/rate | Rasio diskon sumber |
| `discount_amount` | Measure | `OrderQty * UnitPrice * UnitPriceDiscount` |
| `sales_amount` | Measure | `LineTotal` dari sumber; nilai penjualan setelah diskon |

Catatan:
- Gunakan `LineTotal` sebagai `sales_amount`; jangan menghitung ulang dengan pembulatan berbeda.
- `unit_price` dan `unit_price_discount` bukan measure yang dijumlahkan untuk total penjualan.
- Untuk jumlah transaksi gunakan `COUNT(DISTINCT sales_order_id)`, bukan `COUNT(*)` dari fact detail.

### 2.2 `fact_sales_quota`

**Grain:** satu record untuk satu `BusinessEntityID` pada satu `QuotaDate` sesuai sumber quota history.

| Kolom target | Peran | Definisi |
|---|---|---|
| `quota_key` | PK surrogate | Kunci teknis fact |
| `business_entity_id` | Source identifier | ID salesperson dari sumber |
| `quota_date` | Source date-time | Nilai asli `QuotaDate` dipertahankan agar grain sumber tidak hilang |
| `tanggal_key` | FK | Tanggal dari `DATE(QuotaDate)` |
| `salesperson_key` | FK | Versi salesperson yang berlaku pada `QuotaDate` |
| `territory_key` | FK | Territory dari riwayat penugasan yang berlaku pada `QuotaDate`; `-1` jika tidak ditemukan |
| `quota_amount` | Measure | `SalesQuota` dari sumber |

**Penting:** tanggal quota tidak selalu tepat pada awal kuartal. Gunakan tanggal aktual `QuotaDate`, lalu gunakan atribut tahun dan kuartal dari `dim_tanggal` untuk agregasi sesuai kebutuhan BQ. Jangan menggeser tanggal quota ke tanggal lain.

### 2.3 Rumus achievement

Pada konteks filter yang sama (misalnya salesperson, territory, tahun, kuartal):

`Achievement (%) = SUM(actual_sales_amount) / SUM(quota_amount) * 100`

Jika quota bernilai 0 atau NULL, tangani sebagai NULL/“tidak dapat dihitung”, bukan membagi dengan nol. Validasi definisi perbandingan kuartal dengan sponsor bila interpretasi bisnis quota periodenya belum eksplisit.

---

## 3. Source-to-Target Mapping

Nama sumber mengikuti hasil pemeriksaan struktur dan profiling AdventureWorks. Kolom target di bawah merupakan seluruh kolom bisnis/teknis yang direkomendasikan untuk V2.

### 3.1 `dim_tanggal`

**Sumber:** file standar `dim_tanggal_mysql.sql` dari dosen.  
**Transformasi:** tidak ada transformasi bisnis. File hanya disesuaikan pada nama variabel batas rekursi agar kompatibel dengan MariaDB (`max_recursive_iterations`); struktur dan data tanggal tetap mengikuti file dosen.

| Target | Sumber / aturan |
|---|---|
| `tanggal_key` | File standar dosen; YYYYMMDD, anggota unknown `-1` |
| `tanggal` | File standar dosen |
| `tahun` | File standar dosen |
| `semester` | File standar dosen |
| `kuartal` | File standar dosen |
| `bulan` | File standar dosen |
| `nama_bulan` | File standar dosen |
| `minggu_dalam_tahun` | File standar dosen (ISO 8601) |
| `tanggal_dalam_bulan` | File standar dosen |
| `hari_dalam_minggu` | File standar dosen (Senin=1 s.d. Minggu=7) |
| `nama_hari` | File standar dosen |
| `is_akhir_pekan` | File standar dosen |

### 3.2 `dim_salesperson`

**Sumber utama:** `sales_salesperson`; nama dari `person_person` melalui relasi BusinessEntityID; jabatan dari `humanresources_employee`; riwayat territory dari `sales_salesterritoryhistory`.

| Target | Sumber / aturan |
|---|---|
| `salesperson_key` | Dibuat ETL sebagai surrogate key; satu key per versi salesperson; unknown `-1` |
| `business_entity_id` | `sales_salesperson.BusinessEntityID` |
| `salesperson_name` | Gabungan `person_person.FirstName`, `MiddleName` (jika ada), `LastName` |
| `job_title` | `humanresources_employee.JobTitle` |
| `assigned_territory_id` | `sales_salesterritoryhistory.TerritoryID` untuk versi yang bersangkutan; NULL jika tidak tersedia |
| `effective_start_date` | `DATE(sales_salesterritoryhistory.StartDate)`; untuk salesperson tanpa riwayat gunakan tanggal awal cakupan data yang disepakati |
| `effective_end_date` | `DATE(EndDate)`; jika EndDate NULL gunakan `9999-12-31` |
| `is_current` | 1 jika `EndDate IS NULL`, selain itu 0 |

**Aturan SCD Type 2:** perubahan penugasan territory menghasilkan baris versi baru untuk BusinessEntityID yang sama. Jangan menimpa versi lama. Gunakan rentang tanggal efektif untuk mencari `salesperson_key` pada tanggal transaksi atau tanggal quota. Jika satu salesperson tidak memiliki riwayat territory, tetap masukkan satu baris dimensi dengan `assigned_territory_id = NULL`; jangan mengarang riwayat.

### 3.3 `dim_territory`

**Sumber:** `sales_salesterritory`.

| Target | Sumber / aturan |
|---|---|
| `territory_key` | Surrogate key ETL; unknown `-1` |
| `territory_id` | `sales_salesterritory.TerritoryID` |
| `territory_name` | `sales_salesterritory.Name` |
| `territory_group` | `sales_salesterritory.Group` |
| `country_region_code` | `sales_salesterritory.CountryRegionCode` |

Atribut SalesYTD, SalesLastYear, CostYTD, CostLastYear tidak dimasukkan karena bukan atribut deskriptif yang diperlukan untuk BQ dan nilainya bersifat ringkasan operasional pada sumber.

### 3.4 `dim_produk`

**Sumber:** `production_product` LEFT JOIN `production_productsubcategory` LEFT JOIN `production_productcategory`.

| Target | Sumber / aturan |
|---|---|
| `product_key` | Surrogate key ETL; unknown `-1` |
| `product_id` | `production_product.ProductID` |
| `product_name` | `production_product.Name` |
| `product_number` | `production_product.ProductNumber` |
| `subcategory_id` | `production_productsubcategory.ProductSubcategoryID`; `-1` jika NULL/tidak ditemukan |
| `subcategory_name` | `production_productsubcategory.Name`; “Tidak Dikategorikan” jika NULL |
| `category_id` | `production_productcategory.ProductCategoryID`; `-1` jika NULL/tidak ditemukan |
| `category_name` | `production_productcategory.Name`; “Tidak Dikategorikan” jika NULL |
| `color` | `production_product.Color` |
| `size` | `production_product.Size` |
| `product_line` | `production_product.ProductLine` |
| `class` | `production_product.Class` |
| `style` | `production_product.Style` |
| `list_price` | `production_product.ListPrice` |
| `sell_start_date` | `DATE(production_product.SellStartDate)` |
| `sell_end_date` | `DATE(production_product.SellEndDate)`; NULL dipertahankan |
| `discontinued_date` | `DATE(production_product.DiscontinuedDate)`; NULL dipertahankan |

Gunakan LEFT JOIN agar seluruh 504 produk tetap masuk, termasuk produk tanpa subkategori. Hasil profiling menunjukkan 209 produk memiliki `ProductSubcategoryID` NULL. Hierarki OLAP: **Kategori → Subkategori → Produk**.

### 3.5 `fact_sales`

**Sumber:** `sales_salesorderdetail` JOIN `sales_salesorderheader`.

| Target | Sumber / transformasi |
|---|---|
| `sales_order_id` | `sales_salesorderdetail.SalesOrderID` |
| `sales_order_detail_id` | `sales_salesorderdetail.SalesOrderDetailID` |
| `tanggal_key` | Lookup `dim_tanggal.tanggal_key` berdasarkan `DATE(sales_salesorderheader.OrderDate)` |
| `salesperson_key` | Lookup versi `dim_salesperson` berdasarkan `SalesPersonID` dan `OrderDate`; jika `SalesPersonID IS NULL`, gunakan `-1` |
| `territory_key` | Lookup `dim_territory` berdasarkan `sales_salesorderheader.TerritoryID`; jika NULL/tidak ditemukan, gunakan `-1` |
| `product_key` | Lookup `dim_produk` berdasarkan `sales_salesorderdetail.ProductID` |
| `order_qty` | `sales_salesorderdetail.OrderQty` |
| `unit_price` | `sales_salesorderdetail.UnitPrice` |
| `unit_price_discount` | `sales_salesorderdetail.UnitPriceDiscount` |
| `discount_amount` | `OrderQty * UnitPrice * UnitPriceDiscount` |
| `sales_amount` | `sales_salesorderdetail.LineTotal` |

### 3.6 `fact_sales_quota`

**Sumber:** `sales_salespersonquotahistory`; territory as-of date dari `sales_salesterritoryhistory`.

| Target | Sumber / transformasi |
|---|---|
| `quota_key` | Dibuat ETL sebagai surrogate key fact |
| `business_entity_id` | `sales_salespersonquotahistory.BusinessEntityID` |
| `quota_date` | `sales_salespersonquotahistory.QuotaDate` (dipertahankan sebagai DATETIME) |
| `tanggal_key` | Lookup `dim_tanggal.tanggal_key` berdasarkan `DATE(QuotaDate)` |
| `salesperson_key` | Lookup versi `dim_salesperson` berdasarkan BusinessEntityID dan QuotaDate |
| `territory_key` | Lookup `dim_territory` dari baris `sales_salesterritoryhistory` yang berlaku pada QuotaDate; jika tidak ada, gunakan `-1` |
| `quota_amount` | `sales_salespersonquotahistory.SalesQuota` |

Join riwayat territory untuk quota menggunakan rentang tanggal:
- `QuotaDate >= StartDate`
- `QuotaDate <= EndDate`, atau `EndDate IS NULL`.

Hasil profiling sebelumnya: 163 baris quota; 132 dapat dipetakan ke territory berdasarkan riwayat; 31 belum dapat dipetakan. Semua 163 baris harus tetap dimuat. Untuk 31 yang tidak memiliki pasangan riwayat, gunakan territory unknown `-1`.

---

## 4. Strategi SCD

| Dimensi | Strategi | Alasan / aturan |
|---|---|---|
| `dim_tanggal` | Static / preloaded | Kalender standar dari dosen; jangan diubah |
| `dim_salesperson` | Type 2 | Riwayat penugasan territory dapat berubah; simpan versi lama dan baru berdasarkan StartDate/EndDate |
| `dim_territory` | Type 1 | Atribut territory saat ini; tidak ada riwayat perubahan atribut territory yang dibutuhkan dalam ruang lingkup |
| `dim_produk` | Type 1 | Perubahan atribut produk memperbarui atribut dimensi; belum ada kebutuhan historisasi atribut produk |

**Syarat implementasi SCD2:** ETL wajib menjaga satu versi current per BusinessEntityID yang memiliki versi aktif. Rentang tanggal versi tidak boleh tumpang tindih. Untuk fakta historis, lookup harus memakai tanggal fakta, bukan sekadar mengambil versi current.

---

## 5. Aturan surrogate key dan unknown member

1. Semua FK fakta harus berisi surrogate key dimensi, bukan natural key dari OLTP.
2. Gunakan key `-1` untuk unknown/not applicable pada dimensi salesperson, territory, dan product bila diperlukan.
3. `dim_tanggal` sudah memiliki `tanggal_key = -1` dari file dosen.
4. Transaksi online memiliki `SalesPersonID IS NULL` (profiling: 27.659 order online/null); arahkan ke salesperson `-1` bernama `Online Direct Sales`.
5. Semua lookup gagal harus dicatat ke log ETL. Jangan membuang baris fakta hanya karena dimensi tidak ditemukan.
6. Pastikan tipe data FK sama dengan tipe PK dimensi dan semua key lookup ditemukan sebelum load fakta.

---

## 6. Urutan load ETL

1. **Staging:** ekstrak sumber yang diperlukan ke staging (minimal header, detail, salesperson, employee/person, territory, territory history, quota history, product, subcategory, category).
2. **dim_tanggal:** sudah tersedia; validasi keberadaan key tanggal yang dibutuhkan.
3. **dim_territory:** load territory dan unknown member.
4. **dim_produk:** load product + subcategory + category dengan LEFT JOIN dan unknown member.
5. **dim_salesperson:** load seluruh salesperson beserta versi SCD2 berdasarkan territory history; pastikan semua 17 salesperson tetap terwakili.
6. **fact_sales:** join header-detail, lakukan lookup date, salesperson, territory, product, lalu load 121.317 detail (jumlah sumber saat profiling).
7. **fact_sales_quota:** lookup date, salesperson versi efektif, territory as-of QuotaDate, lalu load seluruh 163 baris.
8. **Validasi rekonsiliasi:** jumlah baris, total sales, total quota, missing key, unknown key, duplikasi grain, dan rentang tanggal.

Jangan load fact sebelum seluruh dimensi dan unknown member tersedia.

---

## 7. Kontrol kualitas / rekonsiliasi ETL

| Pemeriksaan | Nilai / aturan acuan |
|---|---|
| `sales_salesorderheader` | 31.465 baris pada profiling |
| `sales_salesorderdetail` | 121.317 baris pada profiling |
| `sales_salespersonquotahistory` | 163 baris pada profiling |
| `sales_salesperson` | 17 baris pada profiling |
| `sales_salesterritory` | 10 baris pada profiling |
| `production_product` | 504 baris pada profiling |
| `production_productsubcategory` | 37 baris pada profiling |
| `production_productcategory` | 4 baris pada profiling |
| `dim_tanggal` | 2.192 baris; 2010-01-01 s.d. 2015-12-31 + unknown |
| Fact sales | Jumlah detail harus cocok dengan cakupan filter yang digunakan; jika semua sumber dimuat, target awal 121.317 |
| Fact quota | Harus 163 baris, termasuk 31 territory unknown |
| Sales online | 27.659 header dengan `SalesPersonID` NULL diarahkan ke salesperson -1 |
| Produk tanpa subkategori | 209 produk tetap dimuat melalui LEFT JOIN |
| Duplicate grain sales | Tidak boleh ada duplikasi `(sales_order_id, sales_order_detail_id)` |
| Duplicate grain quota | Tidak boleh ada duplikasi `(business_entity_id, quota_date)` |

**Rentang data sumber:** OrderDate 2011-05-31 sampai 2014-06-30; QuotaDate 2011-05-31 sampai 2014-03-01.

---

## 8. Catatan yang wajib disepakati sebelum finalisasi mapping

1. **Atribut nama salesperson:** mapping nama menggunakan `person_person` dan jabatan dari `humanresources_employee`. Pastikan kedua tabel dan kolom tersebut tersedia di source DB saat ETL.
2. **SCD2:** gunakan `sales_salesterritoryhistory` sebagai sumber versi penugasan territory. Jika satu BusinessEntityID tidak memiliki riwayat, tetap masukkan salesperson dengan territory assignment NULL; jangan mengarang riwayat.
3. **Quota vs kuartal:** QuotaDate yang tidak selalu berada di awal kuartal dikelompokkan menggunakan tahun/kuartal kalender dari `dim_tanggal`. Konfirmasi ke sponsor bahwa agregasi ini sesuai makna quota bisnis.
4. **Sales amount:** gunakan `LineTotal` dari detail sebagai nilai penjualan. Jangan menjumlahkan `SubTotal` dari header bersama `LineTotal` karena akan menghitung penjualan dua kali.
5. **Target produk:** tidak ada sumber quota produk yang teridentifikasi; jangan membuat alokasi quota per produk.

---

## 9. Checklist serah terima Data Modeler → ETL

- [x] Grain `fact_sales` ditentukan.
- [x] Grain `fact_sales_quota` ditentukan.
- [x] Dua fact table disetujui dosen (konfirmasi dari pemilik proyek).
- [x] Struktur standar `dim_tanggal` dibuat dan diverifikasi.
- [x] Sumber utama dan aturan transformasi dipetakan.
- [x] Unknown member dan transaksi online ditentukan.
- [x] Strategi minimal satu SCD Type 2 ditentukan.
- [x] Urutan load dan rekonsiliasi ditentukan.
- [ ] DDL final dieksekusi setelah review bersama ETL Developer.
- [ ] Mapping diverifikasi terhadap struktur source aktif.
- [ ] Hasil ETL direkonsiliasi dengan OLTP.

**Catatan status:** dokumen ini adalah spesifikasi serah terima Data Modeler. DDL implementasi terpisah harus direview bersama sebelum dieksekusi pada database yang saat ini masih memiliki tabel V1.
