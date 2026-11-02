# Pertanyaan Bisnis: Kinerja Sales vs Target

| | |
|---|---|
| Kelompok | 6 |
| Proses bisnis | Kinerja Sales vs Target |
| Sumber data | AdventureWorks (SQL only) |
| Penyusun | Muhammad Tegar Nur Rachma (NPM 23082010059), OLAP Developer |

## 1. Konteks

Manajemen Adventure Works menetapkan kuota penjualan untuk setiap salesperson pada setiap periode. Manajemen perlu tahu siapa dan wilayah mana yang mencapai kuota, siapa yang tertinggal, dan bagaimana tren pencapaiannya dari waktu ke waktu. Dokumen ini merinci pertanyaan bisnis yang harus bisa dijawab oleh data warehouse dan dashboard.

- **Target** berasal dari tabel `salespersonquotahistory` (kuota per salesperson per tanggal kuota).
- **Realisasi** berasal dari tabel `salesorderheader` (pesanan yang dibuat oleh salesperson).
- **Pelengkap dimensi:** `salesperson`, `salesterritory`, `salesterritoryhistory`, dan tabel orang (`person`) untuk nama salesperson.

Catatan penamaan: pada dump MySQL/MariaDB, tabel memakai awalan skema, misalnya `sales_salesorderheader`. Pada PostgreSQL, penulisannya `sales.salesorderheader`.

## 2. Definisi ukuran dan KPI

| Ukuran | Definisi | Sifat | Sumber |
|---|---|---|---|
| Kuota | Nilai kuota salesperson pada satu periode kuota | Aditif | `salespersonquotahistory.SalesQuota` |
| Realisasi | Jumlah `SubTotal` pesanan salesperson pada periode kuota yang sama | Aditif | `salesorderheader.SubTotal` |
| Jumlah pesanan | Banyaknya pesanan (`SalesOrderID` berbeda) pada periode tersebut | Aditif | `salesorderheader.SalesOrderID` |
| Selisih | Realisasi dikurangi Kuota (negatif berarti di bawah kuota) | Aditif | Turunan |
| % Pencapaian | Realisasi dibagi Kuota, dikali 100% | **Non-aditif** | Turunan |
| Status pencapaian | **Tercapai** jika % Pencapaian >= 100%, selain itu **Tidak tercapai** | Atribut turunan | Turunan |

Aturan penting: % Pencapaian selalu dihitung dari total Realisasi dibagi total Kuota pada tingkat agregasi yang ditampilkan. Jangan merata-ratakan persentase antarbaris.

## 3. Pertanyaan bisnis

### P1. Pencapaian kuota per salesperson
**Pertanyaan:** Berapa persen pencapaian kuota tiap salesperson pada setiap periode kuota?

- **Keputusan yang didukung:** Evaluasi kinerja individu dan dasar pemberian bonus atau pembinaan.
- **Fakta:** Kuota, Realisasi
- **Dimensi:** Salesperson, Tanggal (periode kuota)
- **KPI jawaban:** % Pencapaian dan Status pencapaian per salesperson per periode

### P2. Salesperson yang konsisten di bawah kuota
**Pertanyaan:** Salesperson mana yang konsisten tidak mencapai kuota?

- **Keputusan yang didukung:** Menentukan salesperson yang perlu pendampingan atau evaluasi target.
- **Fakta:** Kuota, Realisasi
- **Dimensi:** Salesperson, Tanggal
- **KPI jawaban:** Persentase periode tercapai = jumlah periode berstatus Tercapai dibagi total periode yang memiliki kuota. Draf ambang "konsisten di bawah kuota": persentase periode tercapai kurang dari 50%. Ambang ini perlu disepakati tim dan sponsor.

### P3. Wilayah dengan selisih terbesar dari kuota
**Pertanyaan:** Wilayah mana yang total realisasinya paling jauh di bawah total kuota pada tiap periode?

- **Keputusan yang didukung:** Penentuan wilayah prioritas untuk penambahan sumber daya atau penyesuaian target.
- **Fakta:** Kuota, Realisasi
- **Dimensi:** Wilayah (Group, Negara, Territory), Tanggal
- **KPI jawaban:** Selisih dan % Pencapaian per wilayah per periode, diurutkan dari yang terendah

### P4. Tren pencapaian dari periode ke periode
**Pertanyaan:** Bagaimana tren % Pencapaian seluruh tim penjualan dari satu periode kuota ke periode berikutnya?

- **Keputusan yang didukung:** Menilai apakah kinerja membaik atau memburuk dan apakah target realistis.
- **Fakta:** Kuota, Realisasi
- **Dimensi:** Tanggal (Tahun, periode kuota)
- **KPI jawaban:** % Pencapaian total per periode, dan perubahannya dibanding periode sebelumnya

### P5. Jumlah pesanan pada periode tercapai vs tidak tercapai
**Pertanyaan:** Berapa jumlah pesanan dan rata-rata nilai per pesanan pada periode yang mencapai kuota dibandingkan periode yang tidak?

- **Keputusan yang didukung:** Memahami apakah pencapaian kuota lebih ditentukan oleh jumlah pesanan atau oleh nilai pesanan.
- **Fakta:** Jumlah pesanan, Realisasi
- **Dimensi:** Salesperson, Tanggal, Status pencapaian
- **KPI jawaban:** Jumlah pesanan, dan rata-rata nilai per pesanan (Realisasi dibagi Jumlah pesanan), dikelompokkan menurut Status pencapaian

## 4. Ringkasan fakta dan dimensi

| # | Pertanyaan (ringkas) | Fakta | Dimensi |
|---|---|---|---|
| P1 | % pencapaian kuota per salesperson per periode | Kuota, Realisasi | Salesperson, Tanggal |
| P2 | Salesperson yang konsisten di bawah kuota | Kuota, Realisasi | Salesperson, Tanggal |
| P3 | Wilayah dengan selisih terbesar dari kuota | Kuota, Realisasi | Wilayah, Tanggal |
| P4 | Tren % pencapaian antarperiode | Kuota, Realisasi | Tanggal |
| P5 | Jumlah pesanan pada periode tercapai vs tidak | Jumlah pesanan, Realisasi | Salesperson, Tanggal, Status pencapaian |

**Grain fakta (usulan):** satu baris mewakili kuota dan realisasi penjualan satu salesperson dalam satu periode kuota.

## 5. Asumsi dan keputusan yang perlu disetujui

1. **Periode kuota.** Tanggal kuota pada data tidak jatuh di awal kuartal kalender (12 tanggal, dari 2011-05-31 sampai 2014-03-01). Usulan: satu periode berlaku dari satu tanggal kuota sampai sebelum tanggal kuota berikutnya. Periode terakhir berlaku sampai pesanan terakhir pada data.
2. **Dasar realisasi.** Realisasi memakai `SubTotal` (tanpa pajak dan biaya kirim). Perlu dikonfirmasi ke sponsor.
3. **Lingkup pesanan.** Hanya pesanan yang memiliki `SalesPersonID` yang dihitung. Pesanan online tanpa salesperson berada di luar lingkup.
4. **Wilayah salesperson.** Belum diputuskan apakah wilayah diambil dari wilayah saat ini (`salesperson.TerritoryID`) atau dari riwayat wilayah (`salesterritoryhistory`). Keputusan ini memengaruhi jawaban P3.
5. **Pesanan sebelum kuota pertama.** Pesanan yang terjadi sebelum tanggal kuota pertama tidak memiliki pasangan kuota dan tidak ikut dihitung.
6. **Jumlah salesperson berubah.** Jumlah salesperson yang memiliki kuota bertambah dari waktu ke waktu, sehingga perbandingan antarperiode (P4) harus memperhatikan perubahan ini.

## 6. Rencana verifikasi

Setiap pertanyaan akan diverifikasi dengan query SQL pada database sumber, lalu hasilnya dibandingkan dengan jawaban dari cube OLAP. Query disimpan di folder `sql/`, dan hasil rekonsiliasi dicatat di laporan.
