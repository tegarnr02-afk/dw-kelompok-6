# Data Warehouse & OLAP (Kelompok 6) Kinerja Sales vs Target 

Repository ini memuat hasil proyek akhir mata kuliah **Data Warehouse & OLAP (DWO)** dengan proses bisnis **Kinerja Sales vs Target** berbasis database sumber `adventureworks`. Rilis pengumpulan ditandai dengan tag **`v1.0`**.

## Anggota Kelompok 6

| Nama Lengkap | NPM | Peran |
| :--- | :--- | :--- |
| Rika Nurul Ain | 23082010049 | Project Manager |
| Putri Andini Rachmatika | 23082010056 | Data Modeler |
| Eka Wahyudinarti | 23082010069 | ETL Developer |
| M. Tegar Nur Rachma | 23082010059 | OLAP & Dashboard Developer |
| Michael Krisna R. | 23082010044 | Dashboard Developer |

## Kelengkapan Pengumpulan

- **Laporan PDF:** [Laporan Akhir DWO Kel 6_Kinerja Sales Vs Target.pdf](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/laporan/Laporan%20Akhir%20DWO%20Kel%206_Kinerja%20Sales%20Vs%20Target.pdf)
- **Screenshot Dashboard:** [Screnshot Dashboard](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/laporan/Screnshot%20Dashboard.pdf)
- **Video Demo:** [video demo](https://drive.google.com/file/d/1ekbp4INxO9YaEIlLLYn-4KlRTe_rJBqI/view?usp=sharing)

---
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
3. **Jangan gunakan `dashboard\olap` sebagai aplikasi Tomcat lengkap.** Folder repository hanya berisi sebagian halaman/aset; `WEB-INF` dan library Mondrian/JPivot tidak disertakan. Paket deployment tersedia sebagai asset pada [pre-release `v1.0-rc1`](https://github.com/tegarnr02-afk/dw-kelompok-6/releases/tag/v1.0-rc1). Repository ini privat, jadi penguji perlu memiliki akses ke repository untuk mengunduhnya.
4. Ekstrak paket sehingga hasilnya berada di `%CATALINA_HOME%\webapps\olap-penjualan` (bukan folder bertingkat). Di salinan lokal, ganti semua placeholder `CHANGE_ME` pada konfigurasi P1–P5 dan `WEB-INF\datasources.xml` dengan password akun baca-saja `dw_baca`. Gunakan database `dw_kelompok_6`; jangan commit password atau folder deployment.
5. Pastikan schema dan query deployment mengikuti `dashboard\olap\schema.xml` dan `dashboard\olap\query.mdx`, kemudian jalankan Tomcat.
6. Uji `http://localhost:8080/olap-penjualan/` dan tautan P1–P5 pada halaman Analysis. Alamat OLAP Dashboard diatur di `dashboard\dashboard\assets\config.js`.

**Hasil uji lokal:** clone bersih dan asset OLAP terbaru diuji dengan XAMPP Apache/PHP 8.2.12, MariaDB 10.4.32, Java 8, dan Tomcat 9.0.124. Dashboard, API, dan query OLAP P1–P5 berhasil dibuka; API mengembalikan total kuota `95714000`. Uji ini dilakukan oleh pembuat proyek dengan bantuan Copilot, bukan anggota lain.

