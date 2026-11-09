# Kriteria Dashboard: Kinerja Sales vs Target

| | |
|---|---|
| Kelompok | 6 |
| Proses bisnis | Kinerja Sales vs Target |
| Sumber data | AdventureWorks (SQL only) melalui data warehouse star schema MySQL (Star Schema V2) |
| Penyusun | Dashboard Developer (Anggota 5) |
| Dokumen acuan | `docs/pertanyaan-bisnis.md` |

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
| P1 | Berapa persen pencapaian kuota tiap salesperson pada setiap periode kuota? | C-2 Bar horizontal pencapaian per salesperson dan C-6 Tabel detail | % Pencapaian, Status pencapaian |
| P2 | Salesperson mana yang konsisten tidak mencapai kuota? | C-3 Bar persentase periode tercapai per salesperson | Persentase periode tercapai |
| P3 | Wilayah mana yang total realisasinya paling jauh di bawah total kuota pada tiap periode? | C-4 Bar selisih per wilayah | Selisih, % Pencapaian |
| P4 | Bagaimana tren % Pencapaian seluruh tim dari satu periode kuota ke periode berikutnya? | C-5 Line chart tren pencapaian | % Pencapaian, perubahan dibanding periode sebelumnya |
| P5 | Berapa jumlah pesanan dan rata-rata nilai per pesanan pada periode tercapai dibandingkan periode tidak tercapai? | C-7 Bar berkelompok menurut status pencapaian | Jumlah pesanan, rata-rata nilai per pesanan |

Catatan istilah: "periode" pada dashboard berarti **kuartal kalender** (tahun dan kuartal dari `dim_tanggal`), sesuai keputusan pada dokumen pertanyaan bisnis.

## 4. Definisi Ukuran dan KPI

Definisi sama dengan `docs/pertanyaan-bisnis.md`.

| Ukuran | Definisi | Sifat | Sumber |
|---|---|---|---|
| Kuota | Nilai kuota salesperson pada satu periode | Aditif | `fact_sales_quota.quota_amount` |
| Realisasi | Jumlah `LineTotal` penjualan salesperson pada periode yang sama (tidak termasuk penjualan online tanpa salesperson) | Aditif | `fact_sales.sales_amount` |
| Jumlah pesanan | Banyaknya `SalesOrderID` berbeda pada periode tersebut | Dihitung dengan distinct count | `fact_sales.sales_order_id` |
| Selisih | Realisasi dikurangi Kuota (negatif berarti di bawah kuota) | Aditif | Turunan |
| % Pencapaian | Realisasi dibagi Kuota, dikali 100% | Non-aditif | Turunan |
| Status pencapaian | Tercapai jika % Pencapaian >= 100%, selain itu Tidak tercapai | Atribut turunan | Turunan |
| Persentase periode tercapai | Jumlah periode berstatus Tercapai dibagi total periode yang memiliki kuota | Non-aditif | Turunan |
| Rata-rata nilai per pesanan | Realisasi dibagi Jumlah pesanan | Non-aditif | Turunan |

Aturan perhitungan di dashboard:

- % Pencapaian selalu dihitung dari total Realisasi dibagi total Kuota pada tingkat agregasi yang sedang ditampilkan. Persentase antarbaris tidak dirata-ratakan.
- Jumlah pesanan dihitung dengan distinct count `SalesOrderID`, bukan dengan menjumlahkan baris detail pesanan.
- Perbandingan Realisasi dan Kuota dilakukan pada tingkat salesperson dan kuartal. Kedua tabel fakta diagregasi lebih dahulu pada tingkat tersebut, baru digabungkan lewat dimensi bersama (Waktu, Salesperson, Wilayah), agar kuota tidak terhitung ganda.
- Penjualan online tanpa salesperson (salesperson `-1`, "Online Direct Sales") tidak dihitung sebagai realisasi salesperson dan tidak ditampilkan pada visual per salesperson.
- Kuartal yang tidak memiliki kuota menampilkan % Pencapaian "n/a" (NULL), bukan 0%.
- Salesperson dinyatakan konsisten di bawah kuota jika persentase periode tercapai kurang dari 50% (ambang draf sesuai dokumen pertanyaan bisnis, perlu disepakati tim dan sponsor).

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
| C-3 Persentase periode tercapai   | C-7 Pesanan dan rata-rata nilai|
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
| C-3 | Persentase Periode Tercapai | Bar horizontal dengan garis ambang 50% | Nama salesperson | Persentase periode tercapai | Salesperson, Waktu | Persentase periode tercapai |
| C-4 | Selisih Kuota per Wilayah | Bar horizontal, urut dari terendah | Wilayah | Selisih | Wilayah, Waktu | Selisih, % Pencapaian |
| C-5 | Tren % Pencapaian | Line chart (kuartal tanpa kuota ditampilkan sebagai celah) | Tahun-Kuartal | % Pencapaian total | Waktu | % Pencapaian, perubahan dibanding kuartal sebelumnya |
| C-6 | Tabel Detail Pencapaian | Tabel dengan pengurutan kolom | Baris per salesperson per kuartal | Kuota, Realisasi, Selisih, % Pencapaian, Status | Salesperson, Wilayah, Waktu | Semua ukuran utama |
| C-7 | Pesanan menurut Status Pencapaian | Bar berkelompok | Status pencapaian | Jumlah pesanan dan rata-rata nilai per pesanan | Salesperson, Waktu, Status pencapaian | Jumlah pesanan, rata-rata nilai per pesanan |

Catatan visual:

- C-1 menampilkan Realisasi kuartal yang tidak memiliki kuota (kuartal 2 tahun 2014) tanpa batang Kuota.
- C-4 memuat wilayah "Tidak Diketahui" (`-1`) dengan catatan kaki: 31 dari 163 baris kuota tidak memiliki pasangan riwayat wilayah, sehingga perbandingan per wilayah pada kuota tersebut tidak lengkap.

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
| Tabel fakta | `fact_sales` (satu baris per detail pesanan) dan `fact_sales_quota` (satu baris per kuota per salesperson per tanggal kuota) |
| Dimensi bersama | Waktu (`dim_tanggal`), Salesperson, Wilayah |
| Pengambilan data | Query SQL ke tabel fakta dan dimensi, dengan agregasi per tabel fakta sebelum digabungkan |

Angka pada dashboard harus sama dengan hasil query verifikasi di folder `sql/` dan hasil cube OLAP.

## 10. Kriteria Penerimaan

Dashboard dianggap memenuhi kriteria jika:

1. Setiap pertanyaan bisnis P1 sampai P5 dijawab oleh minimal satu visual.
2. Angka Kuota, Realisasi, dan % Pencapaian sama dengan hasil query langsung ke data warehouse pada sampel pengujian.
3. % Pencapaian pada semua tingkat agregasi dihitung dari total Realisasi dibagi total Kuota, bukan rata-rata persentase.
4. Kuota tidak terhitung ganda saat digabung dengan penjualan (total Kuota dashboard sama dengan total `fact_sales_quota`).
5. Penjualan online tanpa salesperson tidak muncul sebagai realisasi salesperson.
6. Kuartal tanpa kuota menampilkan n/a, bukan 0%.
7. Seluruh filter global bekerja dan memengaruhi semua visual.
8. Drill-down pada hierarki wilayah dan waktu berfungsi.
9. Status pencapaian dan warna sesuai aturan pada bagian 4 dan 8.
10. Dashboard dapat dibuka dan didemokan tanpa error.

## 11. Ketergantungan pada Anggota Lain

| Dari | Yang dibutuhkan dashboard |
|---|---|
| Data Modeler (Anggota 2) | Star schema final dan kamus data (`fact_sales`, `fact_sales_quota`, dimensi salesperson, wilayah, dan `dim_tanggal`) |
| ETL Developer (Anggota 3) | Data AdventureWorks sudah termuat di data warehouse |
| OLAP Developer (Anggota 4) | Definisi ukuran dan KPI serta hasil query yang dipakai sebagai pembanding |

## 12. Asumsi dan Catatan

Dashboard mengikuti asumsi pada `docs/pertanyaan-bisnis.md`:

1. **Periode.** Kuota dikelompokkan memakai tahun dan kuartal kalender dari `dim_tanggal`, tanpa menggeser tanggal kuota. Terdapat 12 tanggal kuota (31 Mei 2011 sampai 1 Maret 2014), masing-masing jatuh di kuartal kalender yang berbeda. Pengelompokan ini masih perlu dikonfirmasi ke sponsor.
2. **Dasar realisasi.** Realisasi memakai `LineTotal` dari detail pesanan (tanpa pajak dan biaya kirim), dan perlu dikonfirmasi ke sponsor.
3. **Lingkup pesanan.** Dari 31.465 pesanan, 27.659 tidak memiliki `SalesPersonID` dan diarahkan ke salesperson `-1` (Online Direct Sales). Pesanan ini tidak memiliki kuota sehingga tidak dihitung sebagai realisasi salesperson.
4. **Wilayah.** Wilayah penjualan berasal dari `TerritoryID` pesanan, sedangkan wilayah kuota berasal dari riwayat wilayah salesperson pada tanggal kuota. Sebanyak 31 dari 163 baris kuota memakai wilayah `-1` (Tidak Diketahui), sehingga jawaban P3 pada kuota tersebut tidak lengkap.
5. **Kuartal tanpa kuota.** Penjualan pada kuartal 2 tahun 2014 (setelah kuota terakhir) tidak memiliki kuota, sehingga % Pencapaian bernilai kosong (NULL) dan ditampilkan sebagai n/a.
6. **Jumlah salesperson berubah.** Jumlah salesperson yang memiliki kuota bertambah dari waktu ke waktu, sehingga tren pada C-5 dibaca bersama jumlah salesperson per kuartal, yang ditampilkan pada tooltip.
