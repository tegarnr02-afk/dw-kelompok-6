# Laporan Progres Proyek — Pekan 15

N# Laporan Progres Pekan 15
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Status         : Hijau

---

## 1. Target dan Capaian Pekan 15

| No | Target Pekerjaan | PIC | Status | Bukti (Link File / Dokumentasi) |
| :--- | :--- | :--- | :--- | :--- |
| 1 | Backend di dashboard/api/ | [Michael Krisna R.] | Selesai | [api.php](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/dashboard/api/api.php) |
| 2 | Laman Dashboard | [Michael Krisna R.] | Selesai | [index.html](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/dashboard/index.html) |
| 3 | Laman Analysis | [Michael Krisna R.] | Selesai | [analysis.html](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/dashboard/analysis.html) |
| 4 | Laman OLAP View | [Michael Krisna R.] | Selesai | [query.mdx](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/olap/query.mdx), [schema.xml](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/olap/schema.xml) |
| 5 | Navigasi tiga laman | [Michael Krisna R.] | Selesai | [visual](https://github.com/tegarnr02-afk/dw-kelompok-6/tree/main/dashboard/visual) |
| 6 | Bukti angka cocok | [Michael Krisna R.] | Selesai | [bukti-angka](https://github.com/tegarnr02-afk/dw-kelompok-6/tree/main/dashboard/bukti-angka) |


---

## 2. Kendala Pengerjaan (Teknis)

Menyamakan perhitungan kuota dan penjualan. Data penjualan dan kuota berada di tabel fakta yang berbeda dan tingkat rinciannya juga berbeda. Kalau langsung digabung, nilai kuota bisa terhitung berulang. Karena itu, keduanya perlu dijumlahkan terlebih dahulu pada periode dan salesperson yang sama. 

---

## 3. Kendala Tim dan Koordinasi

Tidak ada kendala. Seluruh anggota tim berkoordinasi dengan baik sesuai peran masing-masing.

---

## 4. Keputusan yang Perlu Persetujuan Sponsor

1. Rumus Metrik Utama di Cube (olap/schema.xml): Memakai perhitungan `% Pencapaian` (`Realisasi Salesperson / Kuota`) dan `Perubahan vs Kuartal Sebelumnya` sebagai patokan angka kinerja di OLAP dan dashboard nanti.
2. Acuan Pertanyaan Bisnis & Filter Dashboard: Mengunci 5 query (P1–P5) dan filter waktu (Tahun/Kuartal) sebagai dasar pembuatan API dan tampilan dashboard pekan depan supaya angkanya sama persis dengan hasil SQL dan MDX.

---

## 5. Rencana pekan depan
| Target | Penanggung jawab |
|--------|------------------|
- Pengumpulan proyek  | Project manager |

---

## 6. Kontribusi Anggota

| Nama | Peran | Yang Dikerjakan Pekan Ini | Bukti Commit |
| :--- | :--- | :--- | :--- |
| Rika Nurul Ain | Project Manager | Koordinasi finalisasi Pekan 15, penyusunan dan perapian Laporan Akhir DWO (BAB 1–BAB 4, daftar pustaka, dan lampiran), serta verifikasi kelengkapan bukti per poin | [Laporan_Progres_Pekan_15.md](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/Laporan/Laporan_Progres_Pekan_14.md) |
| Putri Andini R. | Data Modeler | Tidak ada pengerjaan di pekan ini | - |
| Eka Wahyudinarti | ETL Dev | Tidak ada pengerjaan di pekan ini | - |
| M. Tegar Nur R. | OLAP Dev | Pengelolaan repositori utama tegarnr02-afk/dw-kelompok-6 | Repositori dw-kelompok-6 |
| Michael Krisna | Dashboard Dev | Menyelesaikan backend API read-only (api.php), antarmuka laman Dashboard (index.html), laman Analysis (analysis.html), laman OLAP View (query.mdx & schema.xml), navigasi tiga laman, serta dokumentasi bukti kesesuaian angka | [api.php](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/dashboard/api/api.php), [index.html](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/dashboard/index.html), [analysis.html](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/dashboard/analysis.html), [query.mdx](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/olap/query.mdx), schema.xml(https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/dashboard/olap/schema.xml), [visual](https://github.com/tegarnr02-afk/dw-kelompok-6/tree/main/dashboard/visual) |