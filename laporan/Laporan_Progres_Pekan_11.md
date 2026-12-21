# Laporan Progres Pekan 11
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Status         : Hijau

## 1. Target dan capaian
| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :--- | :--- |
| Perbaiki star schema menjadi versi 2 | Selesai | [star schema v2](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/ERD_Star_Schema_V2.jpeg)  |
| Source-to-target mapping lengkap | Selesai | [source to target mapping](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/source-to-target_mapping.md) |
| Strategi SCD tiap dimensi | Selesai | [hand cover data modeler](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/02_handover_data_modeler_ke_etl_kelompok6.md) |
| Urutan load | Selesai | [hand cover data modeler](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/02_handover_data_modeler_ke_etl_kelompok6.md) |
| Desain cube | Selesai |  [desain cube](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/desain-cube.md) |
| Wireframe dashboard | Selesai |  [wireframe dashboard](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Dashboard%20Kinerja%20Sales%20vs%20Target.png) |
| Uji Pentaho | Selesai |  [Connect database](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/etl/connect%20database.jpeg) |


## 2. Kendala pengerjaan
- Masalah teknis 1 : Tidak semua data kuota dapat dipetakan ke territory. Dari 163 data kuota, hanya 132 yang berhasil dipetakan, sedangkan 31 data tidak memiliki pasangan territory berdasarkan riwayat yang tersedia.
- Penanganan : Mempertahankan seluruh data kuota dan menggunakan anggota Unknown Territory dengan key -1 untuk data yang tidak dapat dipetakan.

- Masalah teknis 2 : Terdapat perubahan wilayah penjualan salesperson. Beberapa salesperson memiliki riwayat perpindahan territory sehingga satu salesperson tidak selalu memiliki territory yang sama sepanjang waktu.
- Penanganan : Menerapkan SCD Type 2 pada dim_salesperson agar perubahan riwayat territory dapat disimpan sebagai versi data berdasarkan periode berlaku.

## 3. Kendala tim
Tidak ada kendala. Seluruh anggota tim berkoordinasi dengan baik sesuai peran masing-masing.

## 4. Keputusan yang butuh persetujuan sponsor
- Penerapan SCD Type 2 pada dim_salesperson: Menggunakan strategi SCD Tipe 2 untuk melacak riwayat mutasi wilayah (territory) tenaga penjual berdasarkan rentang tanggal berlaku (effective_start_date hingga effective_end_date), sehingga performa penjualan historis tetap akurat sesuai wilayah penugasan pada masa tersebut.
- Pemisahan 2 Tabel Fakta (fact_sales & fact_sales_quota): Memisahkan fakta penjualan (grain: detail item) dan fakta kuota (grain: per kuartal) agar tidak terjadi grain mismatch dan duplikasi target kuota.

## 5. Rencana pekan depan
| Target | Penanggung jawab |
| :--- | :--- |
| Tabel DW terbentuk | Data Modeler Developer |
| Dimensi tanggal terisi | ETL dan Data Modeler Developer |

## 6. Kontribusi anggota
| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :--- |
| [Rika Nurul Ain] | Project Manager | Mengoordinasikan deliverable pekan 11, memvalidasi kelengkapan dokumen serah terima teknis, dan menyusun Laporan Progres Pekan 11 | commit menyusun laporan |
| [Putri Andini R.] | Data Modeler | Merevisi Star Schema V2, menyusun spesifikasi handover mapping dimensi & fakta, serta meratakan struktur hierarki produk | commit add star schema v2 and handover specs |
| [Eka Wahyudinarti] | ETL Dev | koneksi database sumber di Pentaho PDI, merumuskan aturan SCD Type 2 | tangkapan layar pentaho connection and scd load strategy |
| [M. tegar Nur R.] | OLAP Dev | Merancang tabel definisi cube OLAP | commit  File desain-cube.md  |
| [Michael krisna] | Dashboard Dev | Merancang wireframe antarmuka visual dashboard analitik KPI Sales vs Target | Tangkapan layar dashboard kinerja vs sales |