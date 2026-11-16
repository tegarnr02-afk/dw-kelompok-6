# Laporan Progres Pekan 11
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Status         : Hijau

## 1. Target dan capaian
| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :--- | :--- |
| Star schema versi 2 sesuai catatan sponsor | Selesai | docs/02_handover_data_modeler_ke_etl_kelompok6.md,  |
| Star schema memakai dim_tanggal standar, dim_produk mengikuti struktur standar | Selesai | tangkapan layar |
| Mapping lengkap untuk semua kolom dimensi dan fakta | Selesai | File 02_handover_data_modeler_ke_etl_kelompok6 |
| Strategi SCD tertulis, minimal satu dimensi tipe 2 | Selesai | File 02_handover_data_modeler_ke_etl_kelompok6 |
| Urutan load tertulis | Selesai | File Source-to-target mapping
| Tabel desain cube dengan minimal satu calculated member | Selesai |  File desain-cube.md
| Wireframe dashboard, semua pertanyaan bisnis terwakili | Selesai | Tangkapan layar dashboard kinerja vs sales |
| Tangkapan layar Pentaho terhubung ke database sumber | Selesai | tangkapan layar connect database | 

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
