# Kriteria Dashboard: Kinerja Sales vs Target

> **Peran:** Dashboard Developer (Anggota 5)
> **Proses bisnis:** Kinerja Sales vs Target
> **Sumber data:** Data Warehouse (star schema MySQL) dan cube OLAP (Mondrian/MDX)
> **Status:** DRAFT. Bagian bertanda `[ISI]` harus disesuaikan dengan dokumen anggota lain.

---

## 1. Tujuan Dashboard

Dashboard menyajikan pencapaian penjualan terhadap target secara ringkas sehingga manajemen dapat:

1. Mengetahui apakah target penjualan periode berjalan tercapai.
2. Menemukan sales, produk, atau wilayah yang berada di bawah target.
3. Melihat tren pencapaian dari waktu ke waktu dan melakukan drill-down dari ringkasan ke detail.

## 2. Pengguna dan Kebutuhan

| Pengguna | Kebutuhan utama |
|---|---|
| Manajer Penjualan | Melihat pencapaian tim dan wilayah, serta sales yang perlu dibina |
| Direktur / Manajemen | Melihat gambaran pencapaian total dan tren secara cepat |
| Sales | Melihat pencapaian pribadi terhadap target |

## 3. Pertanyaan Bisnis yang Dijawab

Mengacu pada `docs/pertanyaan-bisnis.md` (Anggota 4).

| No | Pertanyaan bisnis | Visual yang menjawab |
|---|---|---|
| PB-1 | `[ISI]` Berapa total penjualan vs target pada periode terpilih? | KPI card + gauge |
| PB-2 | `[ISI]` Bagaimana tren pencapaian per bulan/kuartal? | Line chart (actual vs target) |
| PB-3 | `[ISI]` Sales mana yang di atas/di bawah target? | Bar chart horizontal terurut |
| PB-4 | `[ISI]` Wilayah mana yang pencapaiannya terendah? | Bar chart / peta wilayah |
| PB-5 | `[ISI]` Produk/kategori apa yang berkontribusi paling besar? | Stacked bar / treemap |

## 4. Indikator Kinerja Utama (KPI)

Definisi harus konsisten dengan `docs/pertanyaan-bisnis.md`.

| KPI | Rumus | Satuan | Ambang status |
|---|---|---|---|
| Total Sales (Actual) | `SUM(sales_amount)` | Rupiah/USD | n/a |
| Total Target | `SUM(target_amount)` | Rupiah/USD | n/a |
| Achievement % | `Actual / Target x 100` | % | Hijau >= 100%, Kuning 80-99%, Merah < 80% `[ISI]` |
| Variance | `Actual - Target` | Rupiah/USD | Positif = surplus |
| YTD Achievement | Akumulasi Actual / akumulasi Target dari awal tahun | % | Sama dengan Achievement % |

## 5. Tata Letak (Wireframe)

```
+----------------------------------------------------------------+
| HEADER: Judul dashboard           [Filter: Tahun | Kuartal |    |
|                                    Wilayah | Produk]           |
+----------------------------------------------------------------+
| KPI-1 Actual | KPI-2 Target | KPI-3 Achievement % | KPI-4 Var. |
+---------------------------------+------------------------------+
| LINE CHART                      | GAUGE / DONUT                |
| Tren Actual vs Target / bulan   | Achievement periode terpilih |
+---------------------------------+------------------------------+
| BAR CHART                       | BAR CHART / PETA             |
| Pencapaian per Sales            | Pencapaian per Wilayah       |
+---------------------------------+------------------------------+
| TABEL DETAIL: Sales | Produk | Actual | Target | Ach.% | Status  |
+----------------------------------------------------------------+
```

Wireframe visual (gambar) dilampirkan di `docs/wireframe-dashboard.png` `[ISI]`.

## 6. Spesifikasi Chart

| ID | Judul | Jenis | Sumbu X / Kategori | Sumbu Y / Nilai | Dimensi | Measure | Sumber (MDX/SQL) |
|---|---|---|---|---|---|---|---|
| C-1 | Ringkasan KPI | KPI card | n/a | Nilai tunggal | Waktu | Actual, Target, Ach.%, Variance | `[ISI]` |
| C-2 | Tren Actual vs Target | Line (2 seri) | Bulan | Rupiah | Waktu | Actual, Target | `[ISI]` |
| C-3 | Pencapaian per Sales | Bar horizontal | Nama sales | Ach.% | Sales | Ach.% | `[ISI]` |
| C-4 | Pencapaian per Wilayah | Bar / peta | Wilayah | Ach.% | Wilayah | Ach.% | `[ISI]` |
| C-5 | Kontribusi Produk | Stacked bar / treemap | Kategori | Actual | Produk | Actual | `[ISI]` |
| C-6 | Tabel Detail | Tabel | n/a | n/a | Sales, Produk, Waktu | Actual, Target, Ach.%, Status | `[ISI]` |

## 7. Filter dan Interaksi

- **Filter global:** Tahun, Kuartal/Bulan, Wilayah, Produk/Kategori. Semua chart ikut berubah saat filter diubah.
- **Drill-down (hierarki dimensi):** Tahun -> Kuartal -> Bulan; Wilayah -> Negara -> Kota; Kategori -> Subkategori -> Produk.
- **Tooltip:** menampilkan Actual, Target, Ach.% dan Variance.
- **Pewarnaan status:** hijau, kuning, merah sesuai ambang pada bagian 4.
- **Ekspor:** opsional, tabel detail dapat diekspor ke CSV.

## 8. Rancangan Visual

- Skema warna: biru (Actual), abu/oranye (Target), hijau/kuning/merah (status).
- Maksimal 6 visual per halaman agar tidak padat.
- Judul chart bersifat informatif dan satuan ditulis jelas.
- Tata letak responsif untuk desktop dan tablet.

## 9. Teknologi

| Komponen | Pilihan |
|---|---|
| Front-end / web | `[ISI]` (mis. Laravel + Blade) |
| Chart library | `[ISI]` (mis. Chart.js / ApexCharts / ECharts) |
| Sumber data | `[ISI]` (query MDX via Mondrian / SQL ke MySQL DW) |
| Hosting demo | `[ISI]` (mis. Laragon lokal) |

## 10. Kriteria Penerimaan

Dashboard dianggap selesai jika:

- [ ] Seluruh pertanyaan bisnis PB-1 s.d. PB-5 terjawab oleh minimal satu visual.
- [ ] Angka pada dashboard sama dengan hasil query langsung ke DW/cube (diuji pada sampel).
- [ ] Filter bekerja dan memengaruhi semua visual.
- [ ] Minimal satu hierarki drill-down berfungsi.
- [ ] Status warna sesuai ambang KPI.
- [ ] Waktu muat halaman wajar (di bawah ±3 detik pada data demo).
- [ ] Dapat didemokan saat presentasi tanpa error.

## 11. Ketergantungan

| Dari | Yang dibutuhkan | Status |
|---|---|---|
| Data Modeler (Anggota 2) | Star schema final dan kamus data | `[ISI]` |
| ETL Developer (Anggota 3) | Data sudah termuat di DW | `[ISI]` |
| OLAP Developer (Anggota 4) | Schema Mondrian/query MDX dan definisi KPI | `[ISI]` |

## 12. Rencana dan Catatan

- Tenggat dashboard: `[ISI]`
- Risiko: data target belum lengkap, granularity penjualan dan target berbeda, atau jumlah data demo terlalu sedikit.
