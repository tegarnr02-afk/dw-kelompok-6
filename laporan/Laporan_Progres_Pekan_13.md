# Laporan Progres Proyek — Pekan 13

N# Laporan Progres Pekan 13
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Status         : Hijau

---

## 1. Target dan Capaian Pekan 12

| No | Target Pekerjaan | PIC | Status | Bukti (Link File / Dokumentasi) |
| :--- | :--- | :--- | :--- | :--- |
| 1 | etl/t01_ekstrak.ktr | [Eka Wahyudinarti] | Selesai | [t01_ekstrak.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t01_ekstrak.ktr) |
| 2 | Transformasi tiap dimensi | [Eka Wahyudinarti] | Selesai | [t02_dim_territory.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t02_dim_territory.ktr), [t03_dim_produk.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t03_dim_produk.ktr), [t04_dim_salesperson.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t04_dim_salesperson.ktr) |
| 3 | Minimal satu dimensi SCD tipe 2 | [Eka Wahyudinarti] | Selesai | [scd2_salesperson.png](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Screenshoot/scd2_salesperson.png) |
| 4 | Transformasi fakta | [Eka Wahyudinarti] | Selesai | [t1_fact_sales.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t1_fact_sales.ktr), [t2_fact_sales_quota.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t2_fact_sales_quota.ktr) |
| 5 | etl/job_utama.kjb | [Eka Wahyudinarti] | Selesai | [job_utama.kjb](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/job_utama.kjb) |
| 6 | Rekonsiliasi | [Eka Wahyudinarti] | Selesai | [rekonsiliasi_jumlah_baris_dw.jpeg](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Screenshoot/rekonsiliasi_jumlah_baris_dw.jpeg), [rekonsiliasi_sumber_vs_dw.jpeg] (https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Screenshoot/rekonsiliasi_sumber_vs_dw.jpeg) |
| 7 | Laporan pekan 13 | [Rika Nurul Ain] | Selesai | [Laporan_Progres_Pekan_13.md](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/Laporan/Laporan_Progres_Pekan_13.md) |

---

## 2. Kendala Pengerjaan (Teknis)

- **Penamaan Tabel Sumber:** Kueri rekonsiliasi sempat galat karena merujuk pada `salesorderdetail`, lalu diperbaiki menjadi `sales_salesorderdetail` sesuai struktur MySQL `adventureworks` hingga cocok 100% (121.317 baris).
- **Durasi Eksekusi Data Besar:** Pemrosesan 121.317 baris pada `fact_sales` memakan waktu sekitar 5 menit 4 detik di terminal, sehingga pengujian logika dilakukan per file `.ktr` terlebih dahulu sebelum menjalankan orkestrasi penuh.

---

## 3. Kendala Tim dan Koordinasi

Tidak ada kendala. Seluruh anggota tim berkoordinasi dengan baik sesuai peran masing-masing.

---

## 4. Keputusan yang butuh persetujuan sponsor

Permintaan Perubahan Ruang Lingkup, apakah ada perubahan grain, penambahan/pengurangan atribut dimensi atau fakta, atau penyesuaian filter rentang data sebelum masuk ke tahap OLAP dan dashboard.

---

## 5. Rencana pekan depan
| Target | Penanggung jawab |
|--------|------------------|
| Menyusun `olap/schema.xml` sesuai desain cube pekan 10 dan memastikan tidak ada elemen merah di Schema Workbench | M. Tegar Nur R. & Putri Andini R. |
| Mengatur Dimensi Waktu lewat `DimensionUsage` di tingkat Schema serta membuat minimal satu `calculated member` | M. Tegar Nur R. |
| Membuat minimal 5 query MDX di `olap/query.mdx` | M. Tegar Nur R. & Eka Wahyudinarti |

---

## 6. Kontribusi Anggota

| Nama | Peran | Yang Dikerjakan Pekan Ini | Bukti Commit |
| :--- | :--- | :--- | :--- |
| Rika Nurul Ain | Project Manager | Mengkoordinasikan alur kerja dan progres tim, mengecek kelengkapan bukti, serta menyusun Laporan Progres Pekan 13 | [Commit Laporan](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/Laporan/Laporan_Progres_Pekan_13.md) |
| Putri Andini R. | Data Modeler | Tidak ada commit di pekan ini | - |
| Eka Wahyudinarti | ETL Dev | Ekstraksi (`t01`), transformasi dimensi (`t02`–`t04`), SCD Type 2 `salesperson`, transformasi fakta (`t1`–`t2`), `job_utama.kjb`, dan rekonsiliasi |[t01_ekstrak.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t01_ekstrak.ktr),[t02_dim_territory.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t02_dim_territory.ktr), [t03_dim_produk.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t03_dim_produk.ktr), [t04_dim_salesperson.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t04_dim_salesperson.ktr), [t1_fact_sales.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t1_fact_sales.ktr), [t2_fact_sales_quota.ktr](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/t2_fact_sales_quota.ktr), [job_utama.kjb](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/job_utama.kjb), [rekonsiliasi_jumlah_baris_dw.jpeg](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Screenshoot/rekonsiliasi_jumlah_baris_dw.jpeg), [rekonsiliasi_sumber_vs_dw.jpeg] (https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Screenshoot/rekonsiliasi_sumber_vs_dw.jpeg) |
| M. Tegar Nur R. | OLAP Dev | penyesuaian pertanyaan bisnis dan desain cube diarahkan ke analisis per kuartal (Tidak ada commit di pekan ini) | - |
| Michael Krisna | Dashboard Dev | Tidak ada commit di pekan ini | - |
