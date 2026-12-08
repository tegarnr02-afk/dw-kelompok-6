# Data Warehouse Kelompok 6 — Kinerja Sales vs Target

Proyek ini menyajikan analisis kuota dan realisasi penjualan AdventureWorks menggunakan star schema V2. Isi utama: Dashboard, Analysis, Eksplorasi, API PHP, model Mondrian, dan query SQL/MDX.

## Struktur proyek

- `dashboard/` — Dashboard, Analysis, Eksplorasi, aset, dan API PHP.
- `dashboard/api/config.example.php` — templat koneksi lokal. Salin menjadi `config.php` dan isi kredensial sendiri; jangan bagikan atau commit file tersebut.
- `sql/` — dump data warehouse, DDL, dan query pemeriksaan.
- `docs/` — pertanyaan bisnis, kriteria, rancangan cube, kamus data, dan pemetaan sumber.
- `olap/schema.xml` — schema Mondrian.
- `olap/query.mdx` — lima query MDX P1–P5. Query P2 mengukur proporsi kuartal berkuota yang tercapai per salesperson, dengan baris seluruh periode dan per tahun; ambang 50% adalah patokan analisis, bukan target resmi.
- `olap/bukti/` — arsip bukti OLAP P1–P5 dari tugas teman minggu sebelumnya; jangan dianggap sebagai bukti Dashboard tugas saat ini atau menimpanya.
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

1. Salin `dashboard/api/config.example.php` menjadi `dashboard/api/config.php`.
2. Isi host, port, nama database, username, dan password sesuai MariaDB lokal. Default host/port/database ada di templat.
3. `dashboard/api/config.php` dikecualikan dari Git oleh `.gitignore`. Jangan mengganti pengecualian ini.
4. Uji endpoint baca: `http://localhost/dw-kelompok-6-main/dashboard/api/api.php?q=kpi`. Respons harus berupa JSON; total kuota yang diharapkan pada dump ini adalah `95714000`.

### 3. Buka laman

- Dashboard: `http://localhost/dw-kelompok-6-main/dashboard/`
- Analysis: `http://localhost/dw-kelompok-6-main/dashboard/analysis.html`
- Eksplorasi: `http://localhost/dw-kelompok-6-main/dashboard/eksplorasi.html`

Navigasi antar laman tersedia di navbar. Chart.js dan plugin Sankey dimuat dari CDN; halaman yang memakai pustaka tersebut perlu koneksi internet.

## Menjalankan OLAP view (Tomcat 9, Mondrian, JPivot)

Dashboard mengarah ke OLAP view melalui `dashboard/assets/config.js`. Tomcat harus menjalankan aplikasi `olap-penjualan` dan koneksi Mondrian harus membaca database Star Schema V2 yang sama.

Schema sumber ada di `olap/schema.xml`, sedangkan definisi MDX P1–P5 ada di `olap/query.mdx`. Deployment lokal yang saat ini digunakan menyimpan catalog dan berkas query di `WEB-INF/queries/` pada aplikasi Tomcat. **Paket instalasi Tomcat/Mondrian/JPivot tidak ada di folder kerja ini.** Repo GitHub memiliki folder `dashboard/tomcat/`, tetapi isinya belum dapat diperiksa dari folder kerja ini; pastikan apakah folder itu berisi aplikasi/dependensi yang cukup untuk pemasangan bersih. Setelah paket tersedia, salin schema dan query versi proyek ke catalog deployment, lalu restart Tomcat. Jangan menyalin konfigurasi koneksi yang berisi password ke repository.

**Keamanan deployment:** beberapa JSP pada `WEB-INF/queries/` Tomcat lokal menyimpan parameter koneksi database secara langsung. Pertahankan berkas deployment tersebut di luar Git, dan rotasi kredensial jika pernah dibagikan atau di-commit. Jangan menyalin seluruh folder Tomcat ke repository.

Setelah Tomcat aktif, periksa `http://localhost:8080/olap-penjualan/`, lalu pastikan tautan P1–P5 dari Analysis membuka query yang sesuai.

## Catatan sinkronisasi folder repo

Pada struktur repo GitHub yang sekarang, halaman web berada di `dashboard/dashboard/`, sedangkan folder `dashboard/tomcat/` dipertahankan terpisah. Di folder kerja lokal ini, halaman web berada langsung di `dashboard/`. Saat menyelaraskan file, petakan isi `dashboard/` lokal ke `dashboard/dashboard/` di repo; jangan memindahkan atau menimpa `dashboard/tomcat/`. Folder `langkah2-dashboard/` adalah bahan latihan/demo, bukan bagian dari aplikasi utama. Jangan ikutkan arsip ZIP atau `api/config.php`; buat konfigurasi lokal dari `api/config.example.php`.

## Verifikasi angka dan bukti

Catatan sampel yang dicocokkan antara SQL dan OLAP live ada di `docs/audit-angka-p1-p5.md`; ini catatan audit, bukan bukti Dashboard tugas saat ini. Berkas `sql/verifikasi_p1_p5.sql` berisi query SELECT pembanding per tahun/kuartal. Persentase pencapaian harus dihitung dari total realisasi dibagi total kuota pada grain yang sama; jangan merata-ratakan persentase baris. Folder `olap/bukti/` menyimpan arsip tugas teman minggu sebelumnya; simpan bukti Dashboard tugas saat ini di folder terpisah.

## Rilis

Folder kerja yang digunakan saat pemeriksaan ini belum memiliki metadata `.git`, sehingga tag belum bisa dibuat dari folder ini. Jika repository GitHub sudah tersedia, pastikan folder kerja berasal dari checkout repository yang benar dan file lokal/rahasia dikecualikan sebelum membuat commit rilis lalu tag, misalnya:

```text
git tag -a v1.0 -m "Rilis dashboard kinerja sales vs target"
```

Jangan membuat tag sebelum seluruh verifikasi angka selesai dan bukti rilis ditinjau.

## Status kesiapan

- Endpoint API dan halaman Dashboard/Analysis/Eksplorasi telah diperiksa; akun `dw_baca` hanya memiliki hak `SELECT` pada database proyek.
- Filter wilayah Dashboard kini bertingkat Grup wilayah → Negara/kawasan → Territory dan diterapkan pada seluruh visual; filter tersebut juga dapat dikombinasikan dengan Tahun, Kuartal, Salesperson, dan Status.
- Sampel angka P1–P5 telah direkonsiliasi antara query SQL dan OLAP live; catatan audit serta batas cakupannya ada di `docs/audit-angka-p1-p5.md`.
- MDX live P1/P2/P4/P5 sudah diselaraskan dengan sumber lokal; P3 juga telah diperiksa. P2 menghitung salesperson dengan pencapaian kuartal berkuota di bawah 50%, bukan penjualan individual per kuartal.
- Arsip screenshot P1–P5 di `olap/bukti/` milik tugas teman minggu sebelumnya. Bukti Dashboard untuk tugas saat ini akan disimpan terpisah.
- Paket instalasi Tomcat/Mondrian/JPivot tidak ada di folder kerja ini; isi `dashboard/tomcat/` pada checkout GitHub perlu diperiksa sebelum menyimpulkan apakah setup OLAP sudah dapat direproduksi dari repo.
- Folder kerja ini tidak memiliki metadata `.git`; perubahan belum dikirim ke GitHub dan tag `v1.0` belum dibuat. Sebelum upload, selaraskan file ke checkout repo yang benar dan pastikan konfigurasi rahasia tidak terlacak.
