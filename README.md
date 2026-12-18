# Data Warehouse Kelompok 6 — Kinerja Sales vs Target

Dashboard analisis kuota dan realisasi penjualan AdventureWorks menggunakan Star Schema V2. Panduan ini adalah sumber utama untuk menyiapkan proyek dari checkout baru.

## Isi repository

- `dashboard/dashboard/` — halaman Dashboard, Analysis, Eksplorasi, dan API PHP.
- `dashboard/olap/` — schema Mondrian, query MDX, dan sebagian halaman OLAP.
- `sql/` — DDL, dump, dan query pemeriksaan. Dump utama: `dw_kelompok_6 (1).sql`.
- `docs/` — dokumen proyek dan rancangan data warehouse.
- `etl/` — berkas transformasi Pentaho.

## Prasyarat

- Windows dengan XAMPP (Apache dan MySQL/MariaDB).
- Java 8 atau lebih baru dan Apache Tomcat 9 untuk OLAP.
- Koneksi internet untuk pustaka JavaScript yang dimuat dari CDN.

## Menjalankan Dashboard dari awal

1. Clone repository ke folder web XAMPP, misalnya `C:\xampp\htdocs\dw-kelompok-6`.
2. Jalankan Apache dan MySQL/MariaDB dari XAMPP.
3. Buat database `dw_kelompok_6` dengan collation `utf8mb4_unicode_ci`. Di phpMyAdmin, pilih **Import** lalu impor `sql\dw_kelompok_6 (1).sql`.
4. Buat akun baca-saja untuk API. Ganti password contoh dengan password lokal yang kuat; jangan masukkan password ke Git atau dokumen bersama.

   ```sql
   CREATE USER 'dw_baca'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_LOKAL';
   GRANT SELECT ON dw_kelompok_6.* TO 'dw_baca'@'localhost';
   ```

   Jika akun sudah ada, cukup pastikan haknya hanya `SELECT`.

5. Salin `dashboard\dashboard\api\config.example.php` menjadi `dashboard\dashboard\api\config.php`, lalu isi host, port, database, username, dan password MariaDB lokal. `config.php` diabaikan Git; jangan hapus aturan tersebut atau commit file lokal ini.
6. Uji API dengan membuka `http://localhost/dw-kelompok-6/dashboard/dashboard/api/api.php?q=kpi`. Respons harus berupa JSON; total kuota pada dump utama adalah `95714000`.
7. Buka halaman berikut:
   - Dashboard: `http://localhost/dw-kelompok-6/dashboard/dashboard/`
   - Analysis: `http://localhost/dw-kelompok-6/dashboard/dashboard/analysis.html`
   - Eksplorasi: `http://localhost/dw-kelompok-6/dashboard/dashboard/eksplorasi.html`

Jika nama folder clone berbeda, ganti bagian `dw-kelompok-6` pada URL dengan nama folder tersebut.

## Menyiapkan OLAP di Tomcat

1. Pasang Java 8 atau lebih baru dan Apache Tomcat 9. Untuk versi yang dipakai proyek, gunakan Tomcat 9.0.124.
2. Siapkan aplikasi web lengkap bernama `olap-penjualan`, lalu letakkan hasil ekstraknya langsung di `%CATALINA_HOME%\webapps\olap-penjualan`. Aplikasi lengkap harus memiliki `WEB-INF\lib`, `WEB-INF\classes`, `WEB-INF\queries`, dan `WEB-INF\web.xml`.
3. **Jangan gunakan `dashboard\olap` sebagai aplikasi Tomcat lengkap.** Folder repository hanya berisi sebagian halaman/aset; `WEB-INF` dan library Mondrian/JPivot tidak disertakan. Paket deployment dibagikan terpisah dengan nama `olap-penjualan-tomcat-9.0.124-sanitized.zip` melalui penyimpanan kelompok yang disetujui. Tambahkan tautan penyimpanan yang dapat diakses anggota penguji di bagian ini sebelum uji independen.
4. Ekstrak paket sehingga hasilnya berada di `%CATALINA_HOME%\webapps\olap-penjualan` (bukan folder bertingkat). Pada salinan lokal, cari semua placeholder `CHANGE_ME` di dalam paket dan ganti dengan password database masing-masing. Gunakan database `dw_kelompok_6`, akun baca-saja `dw_baca`, dan jangan commit password atau folder deployment.
5. Pastikan schema dan query deployment mengikuti `dashboard\olap\schema.xml` dan `dashboard\olap\query.mdx`, kemudian jalankan Tomcat.
6. Uji `http://localhost:8080/olap-penjualan/` dan tautan P1–P5 pada halaman Analysis. Alamat OLAP Dashboard diatur di `dashboard\dashboard\assets\config.js`.

**Status penting:** izin berbagi melalui penyimpanan kelompok sudah diberikan, tetapi tautan paket belum dicantumkan. Paket tidak ada di repository. Jangan menandai rilis `v1.0` siap sebelum anggota lain dapat mengambil paket, menjalankan setup dari awal, dan berhasil menguji halaman OLAP.

## Uji independen dari awal

Satu anggota yang **bukan penulis README** harus menggunakan checkout baru dan mengikuti panduan ini tanpa mengandalkan langkah lisan dari penulis. Catat versi XAMPP/PHP, MariaDB, Java, dan Tomcat; hasil impor database; respons API; halaman yang berhasil dibuka; serta kendala dan langkah perbaikannya. Sertakan hasil pengujian dalam bahan video paparan pekan 15. Jika ada langkah yang hanya diketahui penulis, perbaiki README lalu ulangi uji.

## Tag rilis

Buat tag hanya setelah paket OLAP tersedia dengan aman, pengujian independen berhasil, dan perubahan rilis sudah di-commit. Pastikan `git status --short` bersih dan tidak ada kredensial lokal terlacak, lalu jalankan:

```powershell
git tag -a v1.0 -m "Rilis dashboard kinerja sales vs target"
git push origin v1.0
```
