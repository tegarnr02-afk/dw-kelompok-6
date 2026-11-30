# Laporan Progres Proyek — Pekan 14

N# Laporan Progres Pekan 14
Kelompok       : Kelompok 6
Proses bisnis  : Kinerja Sales vs Target
Status         : Hijau

---

## 1. Target dan Capaian Pekan 14

| No | Target Pekerjaan | PIC | Status | Bukti (Link File / Dokumentasi) |
| :--- | :--- | :--- | :--- | :--- |
| 1 | olap/schema.xml | [Tegar Nur Rachma] | Selesai | [schema.xml](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/olap/schema.xml) |
| 2 | Dimensi Waktu lewat DimensionUsage | [Tegar Nur Rachma] | Selesai | [schema.xml](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/olap/schema.xml) |
| 3 | Minimal satu calculated member | [Tegar Nur Rachma] | Selesai | [schema.xml](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/olap/schema.xml) |
| 4 | Minimal 5 query MDX | [Tegar Nur Rachma] | Selesai | [query.mdx] (https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/olap/query.mdx)
| 5 | Bukti MDX sama dengan SQL | [Tegar Nur Rachma] | Selesai | [bukti](https://github.com/tegarnr02-afk/dw-kelompok-6/tree/main/olap/bukti) |
| 6 | Laporan pekan 14 | [Rika Nurul Ain] | Selesai | [Laporan_Progres_Pekan_14.md](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/Laporan/Laporan_Progres_Pekan_14.md) |

---

## 2. Kendala Pengerjaan (Teknis)

Tidak ada kendala selama proses pengerjaan maupun pengujian OLAP pada pekan ini.

---

## 3. Kendala Tim dan Koordinasi

Tidak ada kendala. Seluruh anggota tim berkoordinasi dengan baik sesuai peran masing-masing.

---

## 4. Keputusan yang butuh persetujuan sponsor

## 6. Keputusan yang Perlu Persetujuan Sponsor

1. Rumus Metrik Utama di Cube (`olap/schema.xml`) (https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/olap/schema.xml): Memakai perhitungan `% Pencapaian` (`Realisasi Salesperson / Kuota`) dan `Perubahan vs Kuartal Sebelumnya` sebagai patokan angka kinerja di OLAP dan dashboard nanti.
2. Acuan Pertanyaan Bisnis & Filter Dashboard: Mengunci 5 query (`P1`–`P5`) dan filter waktu (Tahun/Kuartal) sebagai dasar pembuatan API dan tampilan dashboard pekan depan supaya angkanya sama persis dengan hasil SQL dan MDX.

---

## 5. Rencana pekan depan
| Target | Penanggung jawab |
|--------|------------------|
- Backend API : membuat query berparameter pakai akun khusus baca-saja (read-only) | M. Tegar Nur R. |
- Dashboard (`dashboard/`): susun tampilan sesuai wireframe pekan 10 yang menjawab minimal 5 pertanyaan bisnis | Michael Krisna |
- Filter global: pasang minimal satu filter global yang bisa mengubah semua grafik sekaligus | M. Tegar Nur R. & Putri Andini R. |
- Bukti angka cocok: dokumentasikan bukti pencocokan satu angka di dashboard terhadap hasil SQL pembanding dan MDX untuk setiap grafik | Rika Nurul Ain & Eka Wahyudinarti |
- Catatan keputusan: semua keputusan teknis yang bikin angka berbeda ke dalam catatan kaki dan kamus data | Eka Wahyudinarti |
- README & tag rilis: langkah menjalankan proyek dari nol di `README` dan buat `Tag v1.0` | Rika Nurul Ain |
- Latihan demo: simulasi demo lengkap satu kali utuh sambil mencatat durasi waktunya | Rika Nurul Ain, Putri Andini R., Eka Wahyudinarti, M. Tegar Nur R., & Michael Krisna |

---

## 6. Kontribusi Anggota

| Nama | Peran | Yang Dikerjakan Pekan Ini | Bukti Commit |
| :--- | :--- | :--- | :--- |
| Rika Nurul Ain | Project Manager | Mengcroscheck kelengkapan tugas pekan ini serta menyusun laporan progres pekan 14 | [Laporan_Progres_Pekan_14.md](https://github.com/tegarnr02-afk/dw-kelompok-6/blob/main/Laporan/Laporan_Progres_Pekan_14.md) |
| Putri Andini R. | Data Modeler | Tidak ada pengerjaan di pekan ini | - |
| Eka Wahyudinarti | ETL Dev | Tidak ada pengerjaan di pekan ini | - |
| M. Tegar Nur R. | OLAP Dev | Mengerjakan `olap/schema.xml` (termasuk analisis kuartal dan `DimensionUsage` waktu), calculated member, minimal 5 kueri MDX di `olap/query.mdx`, serta bukti perbandingan hasil MDX dan SQL | [Commit OLAP Pekan 14](https://github.com/tegarnr02-afk/dw-kelompok-6/tree/main/olap) |
| Michael Krisna | Dashboard Dev | Tidak ada pengerjaan di pekan ini | - |