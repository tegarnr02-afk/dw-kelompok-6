# Kriteria Dashboard: Kinerja Sales vs Target

| | |
|---|---|
| Kelompok | 6 |
| Proses bisnis | Kinerja Sales vs Target |
| Sumber data | AdventureWorks (SQL only) melalui data warehouse star schema MySQL |
| Penyusun | Dashboard Developer (Anggota 5) |
| Dokumen acuan | `docs/pertanyaan-bisnis.md` |

## 1. Tujuan Dashboard

Dashboard menyajikan pencapaian kuota penjualan Adventure Works secara ringkas sehingga manajemen dapat:

1. Mengetahui siapa dan wilayah mana yang mencapai kuota dan yang tertinggal.
2. Mengenali salesperson yang konsisten di bawah kuota.
3. Memantau tren pencapaian dari satu periode kuota ke periode berikutnya.
4. Menelusuri angka dari ringkasan ke detail (drill-down) pada dimensi salesperson, wilayah, dan waktu.

## 2. Pengguna dan Kebutuhan

| Pengguna | Kebutuhan utama |
|---|---|
| Manajer penjualan | Melihat pencapaian per salesperson dan per wilayah, serta menentukan siapa yang perlu pendampingan |
| Manajemen / direktur | Melihat gambaran total pencapaian dan tren antarperiode secara cepat |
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

## 4. Definisi Ukuran dan KPI

Definisi sama dengan `docs/pertanyaan-bisnis.md`.

| Ukuran | Definisi | Sifat |
|---|---|---|
| Kuota | Nilai kuota salesperson pada satu periode kuota (`SalesQuota`) | Aditif |
| Realisasi | Jumlah `SubTotal` pesanan salesperson pada periode kuota yang sama | Aditif |
| Jumlah pesanan | Banyaknya `SalesOrderID` berbeda pada periode tersebut | Aditif |
| Selisih | Realisasi dikurangi Kuota (negatif berarti di bawah kuota) | Aditif |
| % Pencapaian | Realisasi dibagi Kuota, dikali 100% | Non-aditif |
| Status pencapaian | Tercapai jika % Pencapaian >= 100%, selain itu Tidak tercapai | Atribut turunan |
| Persentase periode tercapai | Jumlah periode berstatus Tercapai dibagi total periode yang memiliki kuota | Non-aditif |
| Rata-rata nilai per pesanan | Realisasi dibagi Jumlah pesanan | Non-aditif |

Aturan perhitungan di dashboard:

- % Pencapaian selalu dihitung dari total Realisasi dibagi total Kuota pada tingkat agregasi yang sedang ditampilkan. Persentase antarbaris tidak dirata-ratakan.
- Salesperson dinyatakan konsisten di bawah kuota jika persentase periode tercapai kurang dari 50% (ambang draf sesuai dokumen pertanyaan bisnis).

### KPI card di bagian atas dashboard

| KPI | Isi |
|---|---|
| Total Kuota | Jumlah Kuota pada filter terpilih |
| Total Realisasi | Jumlah Realisasi pada filter terpilih |
| % Pencapaian | Total Realisasi dibagi Total Kuota |
| Selisih | Total Realisasi dikurangi Total Kuota |
| Salesperson Tercapai | Jumlah salesperson berstatus Tercapai dibanding jumlah salesperson yang memiliki kuota |

## 5. Tata Letak

```
+--------------------------------------------------------------------+
| HEADER: Dashboard Kinerja Sales vs Target                          |
| Filter: Periode Kuota | Tahun | Wilayah | Salesperson | Status     |
+--------------------------------------------------------------------+
| Total Kuota | Total Realisasi | % Pencapaian | Selisih | Tercapai  |
+-----------------------------------+--------------------------------+
| C-1 Realisasi vs Kuota per        | C-5 Tren % Pencapaian          |
|     periode (bar berkelompok)     |     antarperiode (line)        |
+-----------------------------------+--------------------------------+
| C-2 % Pencapaian per salesperson  | C-4 Selisih per wilayah        |
|     (bar horizontal)              |     (bar horizontal)           |
+-----------------------------------+--------------------------------+
| C-3 Persentase periode tercapai   | C-7 Pesanan dan rata-rata nilai|
|     per salesperson               |     menurut status pencapaian  |
+-----------------------------------+--------------------------------+
| C-6 Tabel detail: Salesperson | Wilayah | Periode | Kuota |        |
|     Realisasi | Selisih | % Pencapaian | Status                    |
+--------------------------------------------------------------------+
```

## 6. Spesifikasi Chart

| ID | Judul | Jenis | Sumbu X / kategori | Sumbu Y / nilai | Dimensi | Ukuran |
|---|---|---|---|---|---|---|
| C-1 | Realisasi vs Kuota per Periode | Bar berkelompok (2 seri) | Periode kuota | Nilai uang | Tanggal | Kuota, Realisasi |
| C-2 | % Pencapaian per Salesperson | Bar horizontal terurut | Nama salesperson | % Pencapaian | Salesperson, Tanggal | % Pencapaian, Status |
| C-3 | Persentase Periode Tercapai | Bar horizontal dengan garis ambang 50% | Nama salesperson | Persentase periode tercapai | Salesperson, Tanggal | Persentase periode tercapai |
| C-4 | Selisih Kuota per Wilayah | Bar horizontal, urut dari terendah | Wilayah | Selisih | Wilayah, Tanggal | Selisih, % Pencapaian |
| C-5 | Tren % Pencapaian | Line chart | Periode kuota | % Pencapaian total | Tanggal | % Pencapaian, perubahan dibanding periode sebelumnya |
| C-6 | Tabel Detail Pencapaian | Tabel dengan pengurutan kolom | Baris per salesperson per periode | Kuota, Realisasi, Selisih, % Pencapaian, Status | Salesperson, Wilayah, Tanggal | Semua ukuran utama |
| C-7 | Pesanan menurut Status Pencapaian | Bar berkelompok | Status pencapaian | Jumlah pesanan dan rata-rata nilai per pesanan | Salesperson, Tanggal, Status pencapaian | Jumlah pesanan, rata-rata nilai per pesanan |

## 7. Filter dan Interaksi

**Filter global** (memengaruhi semua visual):

- Periode kuota (12 tanggal kuota, dari 2011-05-31 sampai 2014-03-01)
- Tahun
- Wilayah (Group, Negara, Territory)
- Salesperson
- Status pencapaian (Tercapai / Tidak tercapai)

**Hierarki drill-down:**

- Wilayah: Group, Negara, Territory
- Waktu: Tahun, Periode kuota
- Salesperson: seluruh tim, lalu salesperson individu (ditelusuri melalui tabel detail)

**Interaksi lain:**

- Tooltip pada setiap chart menampilkan Kuota, Realisasi, Selisih, dan % Pencapaian.
- Klik batang pada C-2 atau C-4 memfilter visual lain sesuai salesperson atau wilayah yang dipilih.
- Tabel detail dapat diurutkan per kolom.

## 8. Rancangan Visual

- Warna data: biru untuk Realisasi, abu-abu untuk Kuota.
- Warna status: hijau untuk Tercapai (>= 100%), kuning untuk 80% sampai kurang dari 100%, merah untuk di bawah 80%. Status resmi tetap dua nilai (Tercapai atau Tidak tercapai), warna kuning hanya penanda visual.
- Setiap chart memiliki judul yang menjelaskan isinya dan satuan pada sumbu.
- Nilai uang ditampilkan dalam format ribuan dengan satuan mata uang yang konsisten.
- Tata letak responsif untuk layar desktop dan tablet.

## 9. Teknologi dan Sumber Data

| Komponen | Pilihan |
|---|---|
| Aplikasi web | Laravel (Blade) dijalankan lokal dengan Laragon |
| Chart library | Chart.js |
| Basis data | Data warehouse star schema pada MySQL |
| Pengambilan data | Query SQL ke tabel fakta dan dimensi di data warehouse |

Angka pada dashboard harus sama dengan hasil query verifikasi di folder `sql/` dan hasil cube OLAP.

## 10. Kriteria Penerimaan

Dashboard dianggap memenuhi kriteria jika:

1. Setiap pertanyaan bisnis P1 sampai P5 dijawab oleh minimal satu visual.
2. Angka Kuota, Realisasi, dan % Pencapaian sama dengan hasil query langsung ke data warehouse pada sampel pengujian.
3. % Pencapaian pada semua tingkat agregasi dihitung dari total Realisasi dibagi total Kuota, bukan rata-rata persentase.
4. Seluruh filter global bekerja dan memengaruhi semua visual.
5. Drill-down pada hierarki wilayah dan waktu berfungsi.
6. Status pencapaian dan warna sesuai aturan pada bagian 4 dan 8.
7. Dashboard dapat dibuka dan didemokan tanpa error.

## 11. Ketergantungan pada Anggota Lain

| Dari | Yang dibutuhkan dashboard |
|---|---|
| Data Modeler (Anggota 2) | Star schema final dan kamus data (tabel fakta, dimensi salesperson, wilayah, tanggal) |
| ETL Developer (Anggota 3) | Data AdventureWorks sudah termuat di data warehouse |
| OLAP Developer (Anggota 4) | Definisi ukuran dan KPI serta hasil query yang dipakai sebagai pembanding |

## 12. Asumsi dan Catatan

1. Dashboard mengikuti keputusan dokumen pertanyaan bisnis untuk periode kuota, dasar realisasi (`SubTotal`), lingkup pesanan (hanya yang memiliki salesperson), dan pesanan sebelum kuota pertama (tidak dihitung).
2. Wilayah salesperson mengikuti atribut wilayah pada dimensi di data warehouse. Jika tim memutuskan memakai riwayat wilayah, tampilan C-4 mengikuti keputusan tersebut tanpa mengubah rancangan visual.
3. Jumlah salesperson yang memiliki kuota bertambah dari waktu ke waktu, sehingga tren pada C-5 perlu dibaca bersama jumlah salesperson per periode, yang ditampilkan pada tooltip.
