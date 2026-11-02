# Piagam Proyek Data Warehouse
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Sponsor        : Mohamad Irwan Afandi, S.T., M.Sc.

## 1. Latar belakang
Manajemen Adventure Works mengalami kesulitan dalam memantau dan mengevaluasi efektivitas kinerja salesperson secara real-time. Saat ini, data pencapaian transaksi penjualan (actual sales) terpisah dengan data alokasi target penjualan (sales quota) yang ditetapkan secara kuartalan. Pemisahan data ini mengakibatkan pihak manajemen sulit mengidentifikasi salesperson atau wilayah penjualan yang berkinerja di bawah target (underperforming), menganalisis tren pencapaian target antar-kuartal, serta mengambil keputusan strategis terkait penyesuaian strategi penjualan.

## 2. Tujuan dan pertanyaan bisnis
Membangun Data Warehouse dan Dashboard analitis interaktif berbasis MySQL untuk mengevaluasi kinerja sales terhadap target penjualan. Sistem ini dirancang untuk menjawab 5 pertanyaan bisnis berikut:
1. Pencapaian Kuota : Berapa persentase pencapaian realisasi penjualan terhadap target untuk setiap sales per kuartal?
2. Peringkat Kinerja : Siapa sales dengan tingkat pencapaian target tertinggi dan siapa yang terendah pada setiap periode?
3. Analisis Wilayah : Wilayah penjualan mana yang menyumbang tingkat pemenuhan target kuota tertinggi dan terendah?
4. Evaluasi Tren : Bagaimana tren rasio pemenuhan target kuota dari kuartal ke kuartal sepanjang periode 2011 hingga 2014?
5. Proporsi Penjualan : Berapa perbandingan volume dan nominal transaksi penjualan yang ditangani langsung oleh sales dibanding transaksi online tanpa sales?

## 3. Ruang lingkup
- Proses bisnis pencapaian target penjualan (*Sales vs Quota Target*).
- Rentang data transaksi dan target tahun 2011–2014.
- Tabel sumber utama database MySQL `adventureworks`: `sales_salespersonquotahistory`, `sales_salesorderheader`, `sales_salesperson`, dan `sales_salesterritory`.

Di luar lingkup :
- Analisis rinci manufaktur produk dan biaya produksi (`production`).
- Penggajian dan kompensasi detail karyawan (`humanresources`).
- Pembelian ke vendor (`purchasing`) dan manajemen persediaan gudang.
- Rincian promo diskon produk secara spesifik (`specialoffer`).

## 4. Tim dan peran
| Nama | NPM | Peran utama |
| :--- | :--- | :--- |
| [Rika Nurul Ain] | [23082010049] | Project Manager |
| [Putri Andini Rachmatika] | [23082010056] | Data Modeler |
| [Eka Wahyudinarti] | [23082010069] | ETL Developer |
| [M. Tegar Nur Rachma] | [23082010059] | OLAP & Dashboard Developer |
| [Michael Krisna R.] | [23082010044] | Dashboard Developer |

## 5. Lingkungan teknis
- Sumber Data: MySQL Server (`adventureworks`)
- Target Data Warehouse: MySQL Server (`dw_kelompok_6`)
- ETL Tool: Pentaho Data Integration (PDI) / Kettle CE
- OLAP Server: Mondrian OLAP Engine
- Dashboard: Web Dashboard (Chart.js / Recharts)

## 6. Risiko awal
| Risiko | Dampak | Rencana penanganan |
| :--- | :--- | :--- |
| Perbedaan granularity waktu (transaksi penjualan harian vs kuota target kuartalan). | Tinggi | Merancang dimensi waktu (`dim_date`) yang mencakup atribut agregasi kuartal, bulan, dan tahun untuk menyelaraskan fakta. |
| Transaksi online tidak memiliki `salespersonid` (bernilai NULL). | Sedang | Menambahkan Dummy Row / Unassigned Member (`salesperson_key = -1`) pada dimensi Salesperson untuk menampung transaksi online. |
| Gagal restore database sumber akibat batas timeout phpMyAdmin (300 detik). | Sedang | Mengimpor berkas dump SQL berukuran besar langsung melalui Command Prompt (CMD) MySQL CLI (`mysql -u root -p adventureworks < path_file.sql`). |

## 7. Kriteria sukses
1. Total nominal realisasi penjualan (`Actual Sales`) dan nilai kuota (`Quota Amount`) pada Data Warehouse sama 100% (reconciled) dengan query agregasi pada database sumber `adventureworks`.
2. Dashboard dapat menampilkan visualisasi perbandingan persentase pemenuhan kuota per salesperson, per wilayah, dan per kuartal secara akurat.