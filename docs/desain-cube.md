# Desain Cube: Kinerja Sales vs Target

| | |
|---|---|
| Kelompok | 6 |
| Proses bisnis | Kinerja Sales vs Target |
| Dasar desain | Star Schema V2 |
| Penyusun | Muhammad Tegar Nur Rachma (NPM 23082010059), OLAP Developer |

Dokumen ini hanya desain. Implementasi schema Mondrian dikerjakan di pekan 13.

## Tabel desain cube

| Elemen | Desain | Asal di DW |
|---|---|---|
| Nama cube | Kinerja Sales vs Target (cube gabungan dari cube Penjualan dan cube Kuota Penjualan) | `fact_sales` dan `fact_sales_quota` |
| Dimensi Waktu | Tahun > Kuartal > Bulan > Tanggal | `dim_tanggal` lewat `tanggal_key` |
| Dimensi Salesperson | Jabatan > Salesperson | `dim_salesperson` lewat `salesperson_key` |
| Dimensi Wilayah | Group > Negara > Territory | `dim_territory` lewat `territory_key` |
| Dimensi Produk | Kategori > Subkategori > Produk (hanya untuk cube Penjualan) | `dim_produk` lewat `product_key` |
| Dimensi Jenis Pesanan | Online / Non-online (hanya untuk cube Penjualan) | `fact_sales.online_order_flag` |
| Measure | Nilai Penjualan (sum), Realisasi Salesperson (sum, tanpa salesperson `-1`), Jumlah Pesanan (distinct count), Jumlah Unit (sum), Kuota (sum) | Kolom fakta `sales_amount`, `sales_order_id`, `order_qty`, `quota_amount` |
| Calculated member | % Pencapaian = Realisasi Salesperson / Kuota | Dihitung di cube |
| Calculated member | Selisih = Realisasi Salesperson - Kuota | Dihitung di cube |
| Calculated member | Rata-rata Nilai per Pesanan = Nilai Penjualan / Jumlah Pesanan | Dihitung di cube |

## Mengapa cube gabungan

Star Schema V2 memiliki dua tabel fakta dengan grain berbeda: penjualan per detail pesanan (`fact_sales`) dan kuota per salesperson per tanggal kuota (`fact_sales_quota`). Keduanya tidak digabung dalam satu cube. Dibuat dua cube dasar, lalu satu cube gabungan (virtual cube) yang memakai dimensi bersama (Waktu, Salesperson, Wilayah), sehingga realisasi dan kuota bisa dibandingkan tanpa menggandakan nilai.

## Catatan dimensi dan measure

- **Salesperson (SCD tipe 2).** Satu orang bisa memiliki beberapa baris versi. Level Salesperson didefinisikan pada `business_entity_id` dengan nama dari `salesperson_name`, sehingga semua versi satu orang tampil sebagai satu anggota.
- **Anggota unknown.** Salesperson `-1` ("Tidak Diketahui") dan territory `-1` ("Unknown Territory") tetap tampil sebagai anggota dimensi.
- **Produk.** Tidak ada sumber kuota per produk, jadi kuota tidak dipecah per produk.
- **Measure yang tidak dijumlahkan.** `unit_price` dan `unit_price_discount` bersifat non-aditif, jadi tidak dijadikan measure.

## Rumus calculated member (MDX)

| Calculated member | Rumus |
|---|---|
| % Pencapaian | `IIF([Measures].[Kuota] = 0, NULL, [Measures].[Realisasi Salesperson] / [Measures].[Kuota])` |
| Selisih | `[Measures].[Realisasi Salesperson] - [Measures].[Kuota]` |
| Rata-rata Nilai per Pesanan | `IIF([Measures].[Jumlah Pesanan] = 0, NULL, [Measures].[Nilai Penjualan] / [Measures].[Jumlah Pesanan])` |

% Pencapaian bersifat non-aditif. Nilainya dihitung dari total di setiap tingkat agregasi, bukan dari rata-rata persentase.

## Keterlacakan pertanyaan bisnis

| # | Dijawab dengan | Dimensi |
|---|---|---|
| P1 | % Pencapaian | Salesperson, Waktu (Kuartal atau Tahun) |
| P2 | % Pencapaian per kuartal, disaring yang di bawah 100% (MDX `Filter`) | Salesperson, Waktu |
| P3 | Selisih, % Pencapaian | Wilayah, Waktu |
| P4 | % Pencapaian total | Waktu |
| P5 | Jumlah Pesanan dan Rata-rata Nilai per Pesanan pada kombinasi salesperson-kuartal yang tercapai vs tidak (MDX `Filter` pada % Pencapaian >= 100%) | Salesperson, Waktu |

Status "Tercapai" dan "Tidak tercapai" tidak disimpan sebagai kolom. Statusnya ditentukan saat query dari nilai % Pencapaian.

## Batasan dan asumsi yang perlu disetujui

1. **Penjualan online tidak memiliki kuota.** Pesanan tanpa `SalesPersonID` (27.659 dari 31.465 pesanan, menurut profiling data) diarahkan ke salesperson `-1`. Salesperson `-1` berarti salesperson tidak teridentifikasi, bukan penanda pesanan online. Jenis pesanan dibedakan lewat `online_order_flag` (dimensi Jenis Pesanan). Seluruh penjualan tetap masuk Nilai Penjualan, tetapi Realisasi Salesperson mengecualikan salesperson `-1` agar % Pencapaian tidak membesar. Jika ada pesanan non-online yang juga memakai salesperson `-1` (gagal dipetakan), realisasinya ikut tidak terhitung. Jumlah baris seperti ini perlu diperiksa.
2. **Agregasi kuota per kuartal kalender.** Tanggal kuota berjumlah 12 (31 Mei 2011 sampai 1 Maret 2014), dan masing-masing jatuh di kuartal kalender yang berbeda. Kuota dikelompokkan memakai tahun dan kuartal dari `dim_tanggal`, tanpa menggeser tanggal kuota. Perlu dikonfirmasi ke sponsor bahwa pengelompokan ini sesuai makna kuota.
3. **% Pencapaian hanya bermakna pada tingkat Kuartal atau Tahun.** Kuota hanya ada pada tanggal kuota, jadi pada tingkat Bulan atau Tanggal nilainya menyesatkan. Pembatasan level akan ditambahkan pada formula saat implementasi di pekan 13.
4. **Kuartal tanpa kuota.** Penjualan pada kuartal 2 tahun 2014 (setelah kuota terakhir) tidak memiliki kuota, sehingga % Pencapaian bernilai NULL.
5. **Territory kuota belum lengkap.** Dari 163 baris kuota, 31 baris tidak memiliki pasangan riwayat territory dan memakai territory `-1`. Perbandingan per wilayah (P3) akan menampilkan kuota tersebut pada anggota "Unknown Territory".
6. **Kuota dijumlahkan antarkuartal.** Total kuota tahunan dihitung dari penjumlahan kuota tiap kuartal. Perlu dikonfirmasi bahwa kuota tiap kuartal adalah target yang berdiri sendiri.
7. **Tanpa kuota per produk.** Analisis penjualan bisa dipecah per produk, kategori, dan subkategori, tetapi % Pencapaian tidak ditampilkan per produk.
