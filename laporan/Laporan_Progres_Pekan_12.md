# Laporan Progres Pekan 12
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Status         : Hijau

## 1. Target dan capaian
| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :--- | :--- |
| Pasang dim_tanggal standar | Selesai | [dim_tanggal](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/sql/dim_tanggal.sql) |
| Tulis sql/ddl.sql | Selesai | [ddl.sql](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/sql/ddl.sql)  |
| Uji constraint | Selesai | [uji constraint fk](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Screenshoot/02_Uji%20Constraint_fk.jpeg), [uji constraint pk](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Screenshoot/04_Uji%20Constraint_pk.jpeg), [uji constraint check](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Screenshoot/03_Uji%20Constraint_Check.jpeg) |
| Kamus data | Selesai | [kamus data](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/kamus-data-revisi.md)  |
| ERD dari database | Selesai | [erd reserse engineer](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/sql/ERD%20Reserse%20Engineering.png) |
| Daftar tabel staging | Selesai |[source to target mapping](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/source-to-target_mapping.md) |

## 2. Kendala pengerjaan
- Masalah teknis 1 : Ketidaksesuaian struktur database aktif dengan spesifikasi Star Schema v2 (penamaan kolom lama `product_style` dan `quota_fact_key` serta belum lengkapnya atribut tanggal produk).
- Penanganan : Menyiapkan skrip migrasi dan DDL idempoten (`ddl.sql` v2) untuk menyeragamkan struktur database `dw_kelompok_6` sebelum *load* data dilakukan.

- Masalah teknis 2 : Penyelarasan konsistensi desain dan proses ETL antara sumber `adventureworks`, lapisan *staging*, dan tabel target (penanganan *reserved keyword* `` `Group` ``, tipe waktu `OrderDate`, serta *lookup* data kuota tanpa pasangan *territory*).
- Penanganan : Menetapkan standar 11 tabel *staging* (*truncate and reload*), menyeragamkan tipe waktu dan *time zone*, serta mengarahkan data tanpa pasangan ke anggota *Unknown* (`-1`).

## 3. Kendala tim
Tidak ada kendala. Seluruh anggota tim berkoordinasi dengan baik dalam menyelaraskan spesifikasi *data modeler* dan kebutuhan lapisan *staging* ETL.

## 4. Keputusan yang butuh persetujuan sponsor
- Penerapan Lapisan Staging (`stg_`) dengan Strategi *Truncate and Reload*: Menggunakan 11 tabel staging tanpa constraint PK/FK di `dw_kelompok_6` untuk menampung salinan mentah kolom terpilih dari `adventureworks` secara *read-only*, sehingga proses ekstraksi terpisah dari logika transformasi dimensi dan fakta.
- Penyeragaman Skema Target Star Schema v2: Menyetujui perubahan nama kolom `style` pada `dim_produk` dan `quota_key` pada `fact_sales_quota` beserta baris *Unknown Member* (`-1`) pada seluruh dimensi terkait sebagai acuan final migrasi database[cite: 3, 4].

## 5. Rencana pekan depan
| Target | Penanggung jawab |
| :--- | :--- |
| Migrasi struktur DW v2, pembuatan 11 tabel *staging*, dan pengisian `dim_tanggal` | Data Modeler & ETL Dev |
| Pembuatan transformasi ekstrak ke staging (`etl/t01_ekstrak.ktr`) dengan jumlah baris yang sama | ETL Dev |
| Pembuatan transformasi tiap dimensi (1 file `.ktr` per dimensi) dan penerapan SCD Type 2 pada `dim_salesperson` | ETL Dev |
| Pembuatan transformasi fakta (`fact_sales` & `fact_sales_quota`) dengan *Database lookup* dan default `-1` | ETL Dev |
| Penyusunan orkestrasi job utama (`etl/job_utama.kjb`) yang dapat dijalankan via Kitchen dari terminal | ETL Dev |

## 6. Kontribusi anggota
| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :--- |
| Rika Nurul Ain | Project Manager | Mengoordinasikan sinkronisasi spesifikasi Star Schema v2 dengan rancangan *staging*, memvalidasi kesiapan migrasi DDL, dan menyusun Laporan Progres Pekan 12 | commit: menyusun laporan progres pekan 12 |
| Putri Andini R. | Data Modeler | Menyelesaikan kamus data Star Schema v2, diagram ERD target (PNG/SVG/Draw.io), skrip dim_tanggal.sql v1.0, serta skrip final ddl.sql v2 | commit: finalize star schema v2  |
| Eka Wahyudinarti | ETL Dev | Menyelaraskan pemetaan source-to-target dari lapisan staging ke dimensi/fakta serta menyiapkan aturan lookup dan logika SCD Type 2 dim_salesperson | commit: update staging-to-dw mapping and scd2 rules |
| M. Tegar Nur R. | OLAP Dev & ETL Staging | Merancang spesifikasi 11 tabel staging, daftar kolom/tipe data, serta aturan truncate and reload dari database adventureworks | commit: add staging table specs and load rules |
| Michael Krisna | Dashboard Dev & ETL Staging | Menyusun pemetaan kolom sumber ke 11 tabel staging, identifikasi penanganan reserved keyword & tipe data, serta validasi kebutuhan metrik dashboard | commit: add staging column mapping and validation |