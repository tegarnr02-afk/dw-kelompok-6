# Kriteria Dashboard: Kinerja Sales vs Target

| | |
|---|---|
| Kelompok | 6 |
| Proses bisnis | Kinerja Sales vs Target |
| Sumber data | AdventureWorks (SQL only) melalui data warehouse star schema MySQL (Star Schema V2) |
| Penyusun | Michael Krisna (NPM 23082010044) Dashboard Developer|
| Dokumen acuan | `docs/pertanyaan-bisnis.md` (versi terbaru) |

## 1. Tujuan Dashboard

Dashboard menyajikan pencapaian kuota penjualan Adventure Works secara ringkas sehingga manajemen dapat:

1. Mengetahui siapa dan wilayah mana yang mencapai kuota dan yang tertinggal.
2. Mengenali salesperson yang konsisten di bawah kuota.
3. Memantau tren pencapaian dari satu kuartal ke kuartal berikutnya.
4. Menelusuri angka dari ringkasan ke detail (drill-down) pada dimensi salesperson, wilayah, dan waktu.

## 2. Pengguna dan Kebutuhan

| Pengguna | Kebutuhan utama |
|---|---|
| Manajer penjualan | Melihat pencapaian per salesperson dan per wilayah, serta menentukan siapa yang perlu pendampingan |
| Manajemen / direktur | Melihat gambaran total pencapaian dan tren antarkuartal secara cepat |
| Salesperson | Melihat pencapaian pribadi terhadap kuota |

## 3. Pertanyaan Bisnis dan Visual yang Menjawab

Pertanyaan P1 sampai P5 mengikuti `docs/pertanyaan-bisnis.md`.

| No | Pertanyaan bisnis | Visual | Ukuran utama |
|---|---|---|---|
| P1 | Berapa persen pencapaian kuota tiap salesperson pada setiap kuartal? | C-2 Bar horizontal pencapaian per salesperson dan C-6 Tabel detail (satu baris per salesperson per kuartal) | % Pencapaian, Status pencapaian |
| P2 | Salesperson mana yang konsisten tidak mencapai kuota? | C-3 Bar persentase kuartal tercapai per salesperson | Persentase kuartal tercapai |
| P3 | Wilayah mana yang total realisasinya paling jauh di bawah total kuota pada tiap kuartal? | C-4 Bar selisih per wilayah (per kuartal dengan filter Tahun dan Kuartal) | Selisih, % Pencapaian |
| P4 | Bagaimana tren % Pencapaian seluruh tim dari satu kuartal ke kuartal berikutnya? | C-5 Line chart tren pencapaian, didukung C-1 | % Pencapaian, perubahan dibanding kuartal sebelumnya |
| P5 | Berapa jumlah pesanan dan rata-rata nilai per pesanan pada kuartal tercapai dibandingkan kuartal tidak tercapai? | C-7 Dua panel bar menurut status pencapaian | Jumlah pesanan, rata-rata nilai per pesanan |

Catatan:

- Satuan waktu pada dashboard adalah **kuartal kalender** (tahun dan kuartal dari `dim_tanggal`), sesuai keputusan pada dokumen pertanyaan bisnis.
- C-1 adalah visual pendukung: gambaran Realisasi vs Kuota per kuartal untuk P4 dan ringkasan umum.
- Tanpa filter Kuartal, C-2, C-3, dan C-4 menampilkan agregat seluruh kuartal yang terfilter. Rincian per kuartal tersedia lewat filter Tahun dan Kuartal, serta lewat C-6.

## 4. Definisi Ukuran dan KPI

Definisi sama dengan `docs/pertanyaan-bisnis.md`.

| Ukuran | Definisi | Sifat | Sumber |
|---|---|---|---|
| Kuota | Nilai kuota salesperson pada satu kuartal | Aditif | `fact_sales_quota.quota_amount` |
| Realisasi | Jumlah `LineTotal` penjualan salesperson pada kuartal yang sama (tidak termasuk penjualan tanpa salesperson) | Aditif | `fact_sales.sales_amount` |
| Jumlah pesanan | Banyaknya `SalesOrderID` berbeda pada kuartal tersebut | Dihitung dengan distinct count | `fact_sales.sales_order_id` |
| Selisih | Realisasi dikurangi Kuota (negatif berarti di bawah kuota) | Aditif | Turunan |
| % Pencapaian | Realisasi dibagi Kuota, dikali 100% | Non-aditif | Turunan |
| Status pencapaian | Tercapai jika % Pencapaian >= 100%, selain itu Tidak tercapai. Dihitung pada tingkat salesperson per kuartal (lihat catatan di bawah) | Atribut turunan | Turunan |
| Persentase kuartal tercapai | Jumlah kuartal berstatus Tercapai dibagi total kuartal yang memiliki kuota | Non-aditif | Turunan |
| Rata-rata nilai per pesanan | Realisasi dibagi Jumlah pesanan | Non-aditif | Turunan |

Aturan perhitungan di dashboard:

- % Pencapaian selalu dihitung dari total Realisasi dibagi total Kuota pada tingkat agregasi yang sedang ditampilkan. Persentase antarbaris tidak dirata-ratakan.
- Jumlah pesanan dihitung dengan distinct count `SalesOrderID`, bukan dengan menjumlahkan baris detail pesanan.
- Perbandingan Realisasi dan Kuota dilakukan pada tingkat salesperson dan kuartal. Kedua tabel fakta diagregasi lebih dahulu pada tingkat tersebut, baru digabungkan lewat dimensi bersama (Waktu, Salesperson, Wilayah), agar kuota tidak terhitung ganda.
- Pesanan tanpa `SalesPersonID` diarahkan ke salesperson `-1` ("Tidak Diketahui"). Salesperson `-1` berarti salesperson tidak teridentifikasi, bukan penanda pesanan online (jenis pesanan dibedakan lewat `online_order_flag`). Pesanan ini tetap tercatat sebagai penjualan, tetapi tidak dihitung sebagai realisasi salesperson karena tidak memiliki kuota, dan tidak ditampilkan pada visual per salesperson.
- Kuartal yang tidak memiliki kuota menampilkan % Pencapaian "n/a" (NULL), bukan 0%.
- Perubahan % Pencapaian dibanding kuartal sebelumnya bernilai "n/a" untuk kuartal pertama dan untuk kuartal yang kuartal sebelumnya atau kuartal itu sendiri tidak memiliki kuota.
- Status pencapaian ditentukan per salesperson per kuartal. Pada C-7 (P5), setiap pasangan salesperson-kuartal dikelompokkan menurut statusnya, lalu Jumlah pesanan (distinct count) dan Realisasi dijumlahkan per kelompok. Pada KPI card dan C-2, status salesperson dihitung dari total Realisasi dibagi total Kuota pada filter terpilih.
- Salesperson dinyatakan konsisten di bawah kuota jika persentase kuartal tercapai kurang dari 50% (ambang draf sesuai dokumen pertanyaan bisnis, perlu disepakati tim dan sponsor).

### KPI card di bagian atas dashboard

| KPI | Isi |
|---|---|
| Total Kuota | Jumlah Kuota pada filter terpilih |
| Total Realisasi | Jumlah Realisasi salesperson pada filter terpilih |
| % Pencapaian | Total Realisasi dibagi Total Kuota (n/a bila tidak ada kuota) |
| Selisih | Total Realisasi dikurangi Total Kuota |
| Salesperson Tercapai | Jumlah salesperson berstatus Tercapai dibanding jumlah salesperson yang memiliki kuota |

## 5. Tata Letak

```
+--------------------------------------------------------------------+
| HEADER: Dashboard Kinerja Sales vs Target                          |
| Filter: Tahun | Kuartal | Wilayah | Salesperson | Status           |
+--------------------------------------------------------------------+
| Total Kuota | Total Realisasi | % Pencapaian | Selisih | Tercapai  |
+-----------------------------------+--------------------------------+
| C-1 Realisasi vs Kuota per        | C-5 Tren % Pencapaian          |
|     kuartal (bar berkelompok)     |     antarkuartal (line)        |
+-----------------------------------+--------------------------------+
| C-2 % Pencapaian per salesperson  | C-4 Selisih per wilayah        |
|     (bar horizontal)              |     (bar horizontal)           |
+-----------------------------------+--------------------------------+
| C-3 Persentase kuartal tercapai   | C-7 Pesanan dan rata-rata nilai|
|     per salesperson               |     menurut status pencapaian  |
+-----------------------------------+--------------------------------+
| C-6 Tabel detail: Salesperson | Wilayah | Tahun-Kuartal | Kuota |  |
|     Realisasi | Selisih | % Pencapaian | Status                    |
+--------------------------------------------------------------------+
```

## 6. Spesifikasi Chart

| ID | Judul | Jenis | Sumbu X / kategori | Sumbu Y / nilai | Dimensi | Ukuran |
|---|---|---|---|---|---|---|
| C-1 | Realisasi vs Kuota per Kuartal | Bar berkelompok (2 seri) | Tahun-Kuartal | Nilai uang | Waktu | Kuota, Realisasi |
| C-2 | % Pencapaian per Salesperson | Bar horizontal terurut | Nama salesperson | % Pencapaian | Salesperson, Waktu | % Pencapaian, Status |
| C-3 | Persentase Kuartal Tercapai | Bar horizontal dengan garis ambang 50% | Nama salesperson | Persentase kuartal tercapai | Salesperson, Waktu | Persentase kuartal tercapai |
| C-4 | Selisih Kuota per Wilayah | Bar horizontal, urut dari terendah (paling jauh di bawah kuota di atas) | Wilayah | Selisih | Wilayah, Waktu | Selisih, % Pencapaian |
| C-5 | Tren % Pencapaian | Line chart (kuartal tanpa kuota ditampilkan sebagai celah) | Tahun-Kuartal | % Pencapaian total | Waktu | % Pencapaian, perubahan dibanding kuartal sebelumnya |
| C-6 | Tabel Detail Pencapaian | Tabel dengan pengurutan kolom | Baris per salesperson per kuartal | Kuota, Realisasi, Selisih, % Pencapaian, Status | Salesperson, Wilayah, Waktu | Semua ukuran utama |
| C-7 | Pesanan menurut Status Pencapaian | Dua panel bar berdampingan dengan sumbu terpisah: (a) Jumlah pesanan, (b) Rata-rata nilai per pesanan | Status pencapaian (Tercapai / Tidak tercapai) | (a) Jumlah pesanan, (b) Nilai uang per pesanan | Salesperson, Waktu, Status pencapaian | Jumlah pesanan, rata-rata nilai per pesanan |

Catatan visual:

- C-1 menampilkan Realisasi kuartal yang tidak memiliki kuota (kuartal 2 tahun 2014) tanpa batang Kuota.
- C-4 memuat wilayah "Unknown Territory" (`-1`) dengan catatan kaki: 31 dari 163 baris kuota tidak memiliki pasangan riwayat wilayah, sehingga perbandingan per wilayah pada kuota tersebut tidak lengkap. Kuota pada baris ini tercatat di Unknown Territory, sedangkan penjualannya tercatat di wilayah pesanan, sehingga Selisih dan % Pencapaian pada wilayah tersebut dan wilayah lain perlu dibaca dengan hati-hati.
- C-5 membaca tren bersama jumlah salesperson yang memiliki kuota per kuartal (ditampilkan pada tooltip).
- C-7 memakai dua panel karena Jumlah pesanan (hitungan) dan rata-rata nilai per pesanan (uang) memiliki skala yang berbeda dan tidak layak berbagi satu sumbu.

## 7. Filter dan Interaksi

**Filter global** (memengaruhi semua visual):

- Tahun (2011 sampai 2014)
- Kuartal
- Wilayah (Group, Negara, Territory)
- Salesperson
- Status pencapaian (Tercapai / Tidak tercapai)

**Hierarki drill-down:**

- Wilayah: Group, Negara, Territory
- Waktu: Tahun, Kuartal
- Salesperson: seluruh tim, lalu salesperson individu (ditelusuri melalui tabel detail)

**Interaksi lain:**

- Tooltip pada setiap chart menampilkan Kuota, Realisasi, Selisih, dan % Pencapaian.
- Klik batang pada C-2 atau C-4 memfilter visual lain sesuai salesperson atau wilayah yang dipilih.
- Tabel detail dapat diurutkan per kolom.

## 8. Rancangan Visual

- Warna data: biru untuk Realisasi, abu-abu untuk Kuota.
- Warna status: hijau untuk Tercapai (>= 100%), kuning untuk 80% sampai kurang dari 100%, merah untuk di bawah 80%. Status resmi tetap dua nilai (Tercapai atau Tidak tercapai), warna kuning hanya penanda visual. Nilai n/a ditampilkan abu-abu.
- Setiap chart memiliki judul yang menjelaskan isinya dan satuan pada sumbu.
- Nilai uang ditampilkan dalam format ribuan dengan satuan mata uang yang konsisten.
- Tata letak responsif untuk layar desktop dan tablet.

## 9. Teknologi dan Sumber Data

| Komponen | Pilihan |
|---|---|
| Aplikasi web | Laravel (Blade) dijalankan lokal dengan Laragon |
| Chart library | Chart.js |
| Basis data | Data warehouse star schema pada MySQL |
| Tabel fakta | `fact_sales` (satu baris per detail pesanan: satu `SalesOrderDetailID` pada satu `SalesOrderID`) dan `fact_sales_quota` (satu baris per kuota per salesperson per tanggal kuota) |
| Dimensi bersama | Waktu (`dim_tanggal`), Salesperson, Wilayah |
| Pengambilan data | Query SQL ke tabel fakta dan dimensi, dengan agregasi per tabel fakta sebelum digabungkan |

Angka pada dashboard harus sama dengan hasil query verifikasi di folder `sql/` dan hasil cube OLAP.

## 10. Kriteria Penerimaan

Dashboard dianggap memenuhi kriteria jika:

1. Setiap pertanyaan bisnis P1 sampai P5 dijawab oleh minimal satu visual.
2. Angka Kuota, Realisasi, dan % Pencapaian sama dengan hasil query langsung ke data warehouse pada sampel pengujian.
3. % Pencapaian pada semua tingkat agregasi dihitung dari total Realisasi dibagi total Kuota, bukan rata-rata persentase.
4. Kuota tidak terhitung ganda saat digabung dengan penjualan (total Kuota dashboard tanpa filter sama dengan total `fact_sales_quota`).
5. Jumlah pesanan pada dashboard sama dengan distinct count `SalesOrderID` pada query verifikasi.
6. Penjualan tanpa salesperson (salesperson `-1`) tidak muncul sebagai realisasi salesperson.
7. Kuartal tanpa kuota menampilkan n/a, bukan 0%.
8. Seluruh filter global bekerja dan memengaruhi semua visual.
9. Drill-down pada hierarki wilayah dan waktu berfungsi.
10. Status pencapaian dan warna sesuai aturan pada bagian 4 dan 8.
11. Catatan kaki Unknown Territory pada C-4 tampil.
12. Dashboard dapat dibuka dan didemokan tanpa error.

## 11. Ketergantungan pada Anggota Lain

| Dari | Yang dibutuhkan dashboard |
|---|---|
| Data Modeler (Anggota 2) | Star schema final dan kamus data (`fact_sales`, `fact_sales_quota`, dimensi salesperson, wilayah, dan `dim_tanggal`) |
| ETL Developer (Anggota 3) | Data AdventureWorks sudah termuat di data warehouse |
| OLAP Developer (Anggota 4) | Definisi ukuran dan KPI serta hasil query yang dipakai sebagai pembanding |
| Tim dan sponsor | Persetujuan butir pada bagian 13 |

## 12. Asumsi dan Catatan

Dashboard mengikuti asumsi pada `docs/pertanyaan-bisnis.md`:

1. **Pengelompokan kuota.** Kuota dikelompokkan memakai tahun dan kuartal kalender dari `dim_tanggal`, tanpa menggeser tanggal kuota. Terdapat 12 tanggal kuota (31 Mei 2011 sampai 1 Maret 2014), masing-masing jatuh di kuartal kalender yang berbeda. Pengelompokan ini masih perlu dikonfirmasi ke sponsor.
2. **Dasar realisasi.** Realisasi memakai `LineTotal` dari detail pesanan (tanpa pajak dan biaya kirim), dan perlu dikonfirmasi ke sponsor.
3. **Lingkup pesanan.** Menurut profiling data, dari 31.465 pesanan, 27.659 tidak memiliki `SalesPersonID` dan diarahkan ke salesperson `-1` ("Tidak Diketahui"). Salesperson `-1` bukan penanda pesanan online. Pesanan ini tetap tercatat sebagai penjualan, tetapi tidak dihitung sebagai realisasi salesperson karena tidak memiliki kuota.
4. **Wilayah.** Wilayah penjualan berasal dari `TerritoryID` pesanan, sedangkan wilayah kuota berasal dari riwayat wilayah salesperson pada tanggal kuota. Sebanyak 31 dari 163 baris kuota tidak memiliki pasangan riwayat wilayah dan memakai wilayah `-1` ("Unknown Territory"), sehingga jawaban P3 pada kuota tersebut tidak lengkap.
5. **Kuartal tanpa kuota.** Penjualan pada kuartal 2 tahun 2014 (setelah kuota terakhir) tidak memiliki kuota, sehingga % Pencapaian bernilai kosong (NULL) dan ditampilkan sebagai n/a.
6. **Jumlah salesperson berubah.** Jumlah salesperson yang memiliki kuota bertambah dari waktu ke waktu, sehingga tren pada C-5 dibaca bersama jumlah salesperson per kuartal, yang ditampilkan pada tooltip.

## 13. Butir yang Perlu Dikonfirmasi

| No | Butir | Pihak |
|---|---|---|
| 1 | Ambang "konsisten di bawah kuota" (draf: persentase kuartal tercapai < 50%) | Tim dan sponsor |
| 2 | Pengelompokan kuota ke kuartal kalender sesuai makna kuota | Sponsor |
| 3 | Dasar realisasi memakai `LineTotal` | Sponsor |
| 4 | Tingkat penentuan Status pencapaian untuk P5 (usulan: per salesperson per kuartal) | OLAP Developer dan tim |
| 5 | Perlakuan Realisasi dari salesperson pada kuartal yang tidak memiliki kuota miliknya (dihitung atau tidak pada total agregat) agar % Pencapaian tidak terlalu tinggi | OLAP Developer |
