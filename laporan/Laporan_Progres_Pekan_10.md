# Laporan Progres Pekan 10
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Status         : Hijau

## 1. Target dan capaian
| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :--- | :--- |
| Bentuk tim dan tetapkan peran | Selesai | [piagam proyek](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Piagam%20Proyek.md) |
| Siapkan database sumber | Selesai | [profiling](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/sql/Profiling%20Pekan%2010.sql) |
| Pilih proses bisnis | Selesai | [piagam proyek](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Piagam%20Proyek.md) |
| Tulis minimal 5 pertanyaan bisnis | Selesai | [piagam proyek](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Piagam%20Proyek.md) |
| Profil data sumber | Selesai| [profiling](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/sql/Profiling%20Pekan%2010.sql) |
| Rancang star schema versi 1 | Selesai | [star schema v1](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/erd_dw.png) |
| Daftar risiko awal | Selesai | [piagam proyek](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/docs/Piagam%20Proyek.md) |

## 2. Kendala pengerjaan
- Masalah Teknis 1 : Impor berkas dump SQL AdventureWorks lewat phpMyAdmin gagal akibat error Maximum execution time of 300 seconds exceeded.
- Penanganan : Mengimpor database langsung melalui Command Prompt (CMD) menggunakan CLI mysql -u root -p adventureworks < "path_file.sql".

## 3. Kendala tim
Tidak ada kendala. Seluruh anggota tim berkoordinasi dengan baik sesuai peran masing-masing.

## 4. Keputusan yang butuh persetujuan sponsor
- Pernyataan Grain: Satu baris pada tabel fakta fact_sales_vs_quota merepresentasikan akumulasi total realisasi penjualan dan target penjualan untuk satu sales di satu wilayah penjualan pada satu periode kuartal.
- Penanganan transaksi online (tanpa salesperson) yang dialokasikan ke entitas khusus (salesperson_key = -1) pada dim_salesperson.

## 5. Rencana pekan depan
| Target | Penanggung jawab |
| :--- | :--- |
| Konfigurasi driver JDBC MySQL & database connection di Pentaho (PDI / Spoon) | ETL Developer |
| Merancang skrip ETL Pentaho (.ktr) untuk transformasi dimensi dan fakta | ETL Developer |

## 6. Kontribusi anggota
| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :--- |
| [Rika Nurul Ain] | Project Manager | Menyusun Laporan Progres Pekan 10 dan piagam proyek | commit menyusun laporan |
| [Putri Andini R.] | Data Modeler | Merancang Star Schema MySQL dw_kelompok_6 | commit add star schema |
| [Eka Wahyudinarti] | ETL Dev | profiling SQL | commit add profiling pekan 10 |
| [M. tegar Nur R.] | OLAP Dev | Merumuskan 5 pertanyaan bisnis dan kriteria kualitatif | commit business questions & metrics |
| [Michael krisna] | Dashboard Dev | Menyusun Laporan Progres Pekan 10 dan piagam proyek | commit add menyusun laporan |
