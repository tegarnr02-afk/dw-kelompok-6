# Laporan Progres Pekan 10
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Status         : Kuning

## 1. Target dan capaian
| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :--- | :--- |
| Impor dan verifikasi database MySQL adventureworks | Selesai | Eksekusi impor via CMD sukses (31.465 order & 163 quota) |
| Eksekusi Data Profiling SQL pada 4 tabel sumber MySQL | Selesai | File sql/profiling_pekan10.sql |
| Pembuatan Piagam Proyek & Perumusan 5 Pertanyaan Bisnis | Selesai | File docs/piagam-proyek.md |
| Perancangan & Pembuatan DDL Star Schema MySQL (dw_kelompok_x) | Selesai | File sql/ddl_dw.sql (1.461 baris dim_date terisi) |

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