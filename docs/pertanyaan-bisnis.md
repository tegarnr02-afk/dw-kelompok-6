# Pertanyaan Bisnis: Kinerja Sales vs Target

| | |
|---|---|
| Kelompok | 6 |
| Proses bisnis | Kinerja Sales vs Target |
| Sumber data | AdventureWorks (SQL only) |
| Penyusun | Muhammad Tegar Nur Rachma (NPM 23082010059), OLAP Developer |

## 1. Konteks

Manajemen Adventure Works menetapkan kuota penjualan untuk setiap salesperson pada setiap kuartal. Manajemen perlu tahu siapa dan wilayah mana yang mencapai kuota, siapa yang tertinggal, dan bagaimana tren pencapaiannya dari waktu ke waktu. Dokumen ini merinci pertanyaan bisnis yang harus bisa dijawab oleh data warehouse dan dashboard.

- **Target** berasal dari tabel `salespersonquotahistory` (kuota per salesperson per tanggal kuota).
- **Realisasi** berasal dari tabel `salesorderdetail` (kolom `LineTotal`), dengan salesperson, wilayah, dan tanggal dari `salesorderheader`.
- **Pelengkap dimensi:** `salesperson`, `salesterritory`, `salesterritoryhistory`, dan tabel orang (`person`) untuk nama salesperson.

Catatan penamaan: pada dump MySQL/MariaDB, tabel memakai awalan skema, misalnya `sales_salesorderheader`. Pada PostgreSQL, penulisannya `sales.salesorderheader`.

## 2. Definisi ukuran dan KPI

| Ukuran | Definisi | Sifat | Sumber |
|---|---|---|---|
| Kuota | Nilai kuota salesperson pada satu kuartal | Aditif | `fact_sales_quota.quota_amount` (sumber `salespersonquotahistory.SalesQuota`) |
| Realisasi | Jumlah `LineTotal` penjualan salesperson pada kuartal yang sama (tidak termasuk penjualan online tanpa salesperson) | Aditif | `fact_sales.sales_amount` (sumber `salesorderdetail.LineTotal`) |
| Jumlah pesanan | Banyaknya pesanan (`SalesOrderID` berbeda) pada kuartal tersebut | Dihitung dengan distinct count | `fact_sales.sales_order_id` |
| Selisih | Realisasi dikurangi Kuota (negatif berarti di bawah kuota) | Aditif | Turunan |
| % Pencapaian | Realisasi dibagi Kuota, dikali 100% | **Non-aditif** | Turunan |
| Status pencapaian | **Tercapai** jika % Pencapaian >= 100%, selain itu **Tidak tercapai** | Atribut turunan | Turunan |

Aturan penting: % Pencapaian selalu dihitung dari total Realisasi dibagi total Kuota pada tingkat agregasi yang ditampilkan. Jangan merata-ratakan persentase antarbaris.

## 3. Pertanyaan bisnis

### P1. Pencapaian kuota per salesperson
**Pertanyaan:** Berapa persen pencapaian kuota tiap salesperson pada setiap kuartal?

- **Keputusan yang didukung:** Evaluasi kinerja individu dan dasar pemberian bonus atau pembinaan.
- **Fakta:** Kuota, Realisasi
- **Dimensi:** Salesperson, Tanggal (Tahun, Kuartal)
- **KPI jawaban:** % Pencapaian dan Status pencapaian per salesperson per kuartal

### P2. Salesperson yang konsisten di bawah kuota
**Pertanyaan:** Salesperson mana yang konsisten tidak mencapai kuota?

- **Keputusan yang didukung:** Menentukan salesperson yang perlu pendampingan atau evaluasi target.
- **Fakta:** Kuota, Realisasi
- **Dimensi:** Salesperson, Tanggal
- **KPI jawaban:** Persentase kuartal tercapai = jumlah kuartal berstatus Tercapai dibagi total kuartal yang memiliki kuota. Draf ambang "konsisten di bawah kuota": persentase kuartal tercapai kurang dari 50%. Ambang ini perlu disepakati tim dan sponsor.

### P3. Wilayah dengan selisih terbesar dari kuota
**Pertanyaan:** Wilayah mana yang total realisasinya paling jauh di bawah total kuota pada tiap kuartal?

- **Keputusan yang didukung:** Penentuan wilayah prioritas untuk penambahan sumber daya atau penyesuaian target.
- **Fakta:** Kuota, Realisasi
- **Dimensi:** Wilayah (Group, Negara, Territory), Tanggal
- **KPI jawaban:** Selisih dan % Pencapaian per wilayah per kuartal, diurutkan dari yang terendah

### P4. Tren pencapaian dari kuartal ke kuartal
**Pertanyaan:** Bagaimana tren % Pencapaian seluruh tim penjualan dari satu kuartal ke kuartal berikutnya?

- **Keputusan yang didukung:** Menilai apakah kinerja membaik atau memburuk dan apakah target realistis.
- **Fakta:** Kuota, Realisasi
- **Dimensi:** Tanggal (Tahun, Kuartal)
- **KPI jawaban:** % Pencapaian total per kuartal, dan perubahannya dibanding kuartal sebelumnya

### P5. Jumlah pesanan pada kuartal tercapai vs tidak tercapai
**Pertanyaan:** Berapa jumlah pesanan dan rata-rata nilai per pesanan pada kuartal yang mencapai kuota dibandingkan kuartal yang tidak?

- **Keputusan yang didukung:** Memahami apakah pencapaian kuota lebih ditentukan oleh jumlah pesanan atau oleh nilai pesanan.
- **Fakta:** Jumlah pesanan, Realisasi
- **Dimensi:** Salesperson, Tanggal, Status pencapaian
- **KPI jawaban:** Jumlah pesanan, dan rata-rata nilai per pesanan (Realisasi dibagi Jumlah pesanan), dikelompokkan menurut Status pencapaian

## 4. Ringkasan fakta dan dimensi

| # | Pertanyaan (ringkas) | Fakta | Dimensi |
|---|---|---|---|
| P1 | % pencapaian kuota per salesperson per kuartal | Kuota, Realisasi | Salesperson, Tanggal |
| P2 | Salesperson yang konsisten di bawah kuota | Kuota, Realisasi | Salesperson, Tanggal |
| P3 | Wilayah dengan selisih terbesar dari kuota | Kuota, Realisasi | Wilayah, Tanggal |
| P4 | Tren % pencapaian antarkuartal | Kuota, Realisasi | Tanggal |
| P5 | Jumlah pesanan pada kuartal tercapai vs tidak | Jumlah pesanan, Realisasi | Salesperson, Tanggal, Status pencapaian |

**Grain fakta (Star Schema V2):** terdapat dua tabel fakta.

- `fact_sales`: satu baris mewakili satu detail pesanan (satu `SalesOrderDetailID` pada satu `SalesOrderID`).
- `fact_sales_quota`: satu baris mewakili satu kuota satu salesperson pada satu tanggal kuota.

Perbandingan realisasi dan kuota dilakukan di cube pada tingkat salesperson dan kuartal, memakai dimensi bersama (Waktu, Salesperson, Wilayah).

## 5. Asumsi dan keputusan yang perlu disetujui

1. **Pengelompokan kuota per kuartal.** Tanggal kuota pada data berjumlah 12 (31 Mei 2011 sampai 1 Maret 2014) dan tidak jatuh di awal kuartal. Kuota dikelompokkan memakai tahun dan kuartal kalender dari `dim_tanggal`, tanpa menggeser tanggal kuota. Setiap tanggal kuota jatuh di kuartal kalender yang berbeda. Perlu dikonfirmasi ke sponsor bahwa pengelompokan ini sesuai makna kuota. Seluruh dokumen memakai kuartal kalender sebagai satu-satunya satuan waktu pembanding.
2. **Dasar realisasi.** Realisasi memakai `LineTotal` dari detail pesanan (tanpa pajak dan biaya kirim). Perlu dikonfirmasi ke sponsor.
3. **Lingkup pesanan.** Pesanan tanpa `SalesPersonID` (27.659 dari 31.465 pesanan, menurut profiling data) diarahkan ke salesperson `-1` ("Tidak Diketahui"). Salesperson `-1` berarti salesperson tidak teridentifikasi, bukan penanda pesanan online. Jenis pesanan dibedakan lewat `online_order_flag`. Pesanan ini tetap tercatat sebagai penjualan, tetapi tidak dihitung sebagai realisasi salesperson karena tidak memiliki kuota.
4. **Wilayah.** Wilayah pada penjualan berasal dari `TerritoryID` pesanan. Wilayah pada kuota berasal dari riwayat wilayah salesperson pada tanggal kuota. Dari 163 baris kuota, 31 baris tidak memiliki pasangan riwayat wilayah dan memakai wilayah `-1` ("Unknown Territory"), sehingga perbandingan per wilayah (P3) pada kuota tersebut tidak lengkap.
5. **Kuartal tanpa kuota.** Penjualan pada kuartal 2 tahun 2014 (setelah kuota terakhir) tidak memiliki kuota, sehingga % Pencapaian bernilai kosong (NULL).
6. **Jumlah salesperson berubah.** Jumlah salesperson yang memiliki kuota bertambah dari waktu ke waktu, sehingga perbandingan antarkuartal (P4) harus memperhatikan perubahan ini.

## 6. Rencana verifikasi

Setiap pertanyaan akan diverifikasi dengan query SQL pada database sumber, lalu hasilnya dibandingkan dengan jawaban dari cube OLAP. Query disimpan di folder `sql/`, dan hasil rekonsiliasi dicatat di laporan.
