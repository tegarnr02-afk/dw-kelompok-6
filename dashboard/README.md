# Data Warehouse Kelompok 6 — Kinerja Sales vs Target

Panduan setup resmi dari clone baru ada di [README utama](../README.md).

Proyek ini menyajikan analisis kuota dan realisasi penjualan AdventureWorks menggunakan star schema V2. Isi utama: Dashboard, Analysis, Eksplorasi, API PHP, model Mondrian, dan query SQL/MDX.

## Struktur proyek

- `dashboard/dashboard/` — Dashboard, Analysis, Eksplorasi, aset, dan API PHP.
- `dashboard/dashboard/api/config.example.php` — templat koneksi lokal. Salin menjadi `config.php` dan isi kredensial sendiri; jangan bagikan atau commit file tersebut.
- `sql/` — dump data warehouse, DDL, dan query pemeriksaan.
- `docs/` — pertanyaan bisnis, kriteria, rancangan cube, kamus data, dan pemetaan sumber.
- `dashboard/olap/schema.xml` — schema Mondrian.
- `dashboard/olap/query.mdx` — lima query MDX P1–P5. Query P2 mengukur proporsi kuartal berkuota yang tercapai per salesperson, dengan baris seluruh periode dan per tahun; ambang 50% adalah patokan analisis, bukan target resmi.
- `dashboard/bukti-angka/` — gambar bukti yang ada di repository; bukan pengganti uji independen dari clone baru.
- `etl/` — transformasi Pentaho.

## Menjalankan Dashboard, Analysis, dan Eksplorasi (Windows/XAMPP)

Dashboard menyediakan filter global Tahun, Kuartal, Grup wilayah → Negara/kawasan → Territory, Salesperson, dan Status. Pilihan Negara/kawasan mengikuti grup, sedangkan pilihan Territory mengikuti Negara/kawasan; filter ini berlaku ke seluruh visual Dashboard.

### 1. Siapkan database

1. Pasang dan jalankan Apache serta MySQL/MariaDB dari XAMPP.
2. Di phpMyAdmin, buat database `dw_kelompok_6` dengan collation `utf8mb4_unicode_ci`.
3. Pilih database tersebut, buka **Import**, lalu impor `sql/dw_kelompok_6 (1).sql` (dump Star Schema V2 beserta datanya). Tunggu sampai phpMyAdmin menyatakan impor berhasil.
4. Buat atau perbaiki akun baca-saja untuk aplikasi. Ganti placeholder password dengan password lokal yang kuat dan jangan menyimpannya di dokumen atau chat:

   ```sql
   CREATE USER 'dw_baca'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_LOKAL';
   GRANT SELECT ON dw_kelompok_6.* TO 'dw_baca'@'localhost';
   ```

   Jika akun `dw_baca` sudah ada, tidak perlu membuatnya lagi; cukup jalankan perintah `GRANT SELECT`. Berikan hanya hak baca yang dibutuhkan aplikasi.

### 2. Atur koneksi API

1. Salin `dashboard/dashboard/api/config.example.php` menjadi `dashboard/dashboard/api/config.php`.
2. Isi host, port, nama database, username, dan password sesuai MariaDB lokal. Default host/port/database ada di templat.
3. `dashboard/dashboard/api/config.php` dikecualikan dari Git oleh `.gitignore`. Jangan mengganti pengecualian ini.
4. Uji endpoint baca: `http://localhost/dw-kelompok-6/dashboard/dashboard/api/api.php?q=kpi`. Respons harus berupa JSON; total kuota yang diharapkan pada dump ini adalah `95714000`.

### 3. Buka laman

- Dashboard: `http://localhost/dw-kelompok-6/dashboard/dashboard/`
- Analysis: `http://localhost/dw-kelompok-6/dashboard/dashboard/analysis.html`
- Eksplorasi: `http://localhost/dw-kelompok-6/dashboard/dashboard/eksplorasi.html`

Navigasi antar laman tersedia di navbar. Chart.js dan plugin Sankey dimuat dari CDN; halaman yang memakai pustaka tersebut perlu koneksi internet.

## Menjalankan OLAP view (Tomcat 9, Mondrian, JPivot)

Dashboard mengarah ke OLAP view melalui `dashboard/dashboard/assets/config.js`. Tomcat harus menjalankan aplikasi `olap-penjualan` dan koneksi Mondrian harus membaca database Star Schema V2 yang sama.

Schema sumber ada di `dashboard/olap/schema.xml`, sedangkan definisi MDX P1–P5 ada di `dashboard/olap/query.mdx`. Folder `dashboard/olap/` di repository hanya berisi sebagian halaman/aset; folder itu bukan aplikasi Tomcat lengkap. Paket deployment lengkap tersedia pada [pre-release `v1.0-rc1`](https://github.com/tegarnr02-afk/dw-kelompok-6/releases/tag/v1.0-rc1). Repository privat; penguji harus memiliki akses ke repository untuk mengunduh paket.

**Keamanan deployment:** koneksi database untuk P1–P5 dan XMLA dikonfigurasi di berkas deployment, di luar Git. Ganti placeholder password `CHANGE_ME` dengan password akun baca-saja `dw_baca` sebelum menjalankan Tomcat. Pertahankan berkas deployment tersebut di luar Git, dan rotasi kredensial jika pernah dibagikan atau di-commit. Jangan menyalin seluruh folder Tomcat ke repository.

Setelah Tomcat aktif, periksa `http://localhost:8080/olap-penjualan/`, lalu pastikan tautan P1–P5 dari Analysis membuka query yang sesuai.

## Struktur repository dan konfigurasi lokal

Halaman web berada di `dashboard/dashboard/`; sumber OLAP berada di `dashboard/olap/`. Paket deployment Tomcat tidak disimpan di repository. Buat konfigurasi API lokal dari `dashboard/dashboard/api/config.example.php`; jangan commit `dashboard/dashboard/api/config.php`, ZIP deployment, atau kredensial.

## Verifikasi angka dan bukti

Query sumber P1–P5 ada di `dashboard/olap/query.mdx`. Bukti gambar yang saat ini ada di repository disimpan di `dashboard/bukti-angka/`; bukti tersebut bukan pengganti uji independen dari clone baru. Persentase pencapaian dihitung dari total realisasi dibagi total kuota pada grain yang sama, bukan dengan merata-ratakan persentase baris.

## Rilis

Gunakan checkout repository yang benar dan pastikan file lokal/rahasia tidak terlacak sebelum membuat tag. Ikuti langkah rilis pada README utama. Uji teknis lokal dari clone bersih telah dilakukan; uji terpisah oleh anggota lain untuk bahan video dosen belum dilakukan dan tidak boleh diklaim sudah selesai.

```text
git tag -a v1.0 -m "Rilis dashboard kinerja sales vs target"
```

## Status kesiapan

Paket deployment Tomcat/Mondrian/JPivot tidak berada di repository dan dibagikan terpisah. Dashboard, API, dan OLAP P1–P5 berhasil diuji lokal dari clone bersih. Uji terpisah oleh anggota yang bukan penulis README tetap belum selesai; lihat catatan persyaratan video pada README utama.
