<%@ page session="true" contentType="text/html; charset=UTF-8" pageEncoding="UTF-8" %>
<%@ taglib uri="http://java.sun.com/jstl/core" prefix="c" %>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>OLAP view Kinerja Sales vs Target</title>
  <link rel="stylesheet" href="css/olap-view.css">
</head>
<body class="pv-home">
<header class="pv-header"><div class="wrap">
  <a class="pv-brand" href="./">OLAP view Kinerja Sales vs Target</a>
  <%@ include file="/WEB-INF/nav.jspf" %>
</div></header>

<main class="wrap">
  <h1 class="pv-title">Telusuri cube sendiri</h1>
  <p class="pv-sub">Setiap query membuka tabel pivot dari cube <b>Kinerja Sales vs Target</b>. Tabel bisa di-drill, diputar, difilter, dan diekspor.
    Ada 5 query dalam 5 kelompok, mengikuti bagian di laman Analysis.</p>

  <section class="pv-group">
    <div class="pv-group-head"><h2>Waktu</h2><span class="pv-count">1 query</span></div>
    <div class="pv-grid">
      <a class="pv-cube" href="view.jsp?query=p4"><strong>Tren persen pencapaian seluruh tim per kuartal</strong><span>Persen pencapaian tiap kuartal beserta perubahannya dari kuartal sebelumnya.</span><em>Buka</em></a>
    </div>
  </section>
  <section class="pv-group">
    <div class="pv-group-head"><h2>Salesperson</h2><span class="pv-count">1 query</span></div>
    <div class="pv-grid">
      <a class="pv-cube" href="view.jsp?query=p1"><strong>Pencapaian kuota per salesperson tiap kuartal</strong><span>Kuota, realisasi, dan persen pencapaian untuk setiap kombinasi salesperson dan kuartal yang punya kuota.</span><em>Buka</em></a>
    </div>
  </section>
  <section class="pv-group">
    <div class="pv-group-head"><h2>Konsistensi</h2><span class="pv-count">1 query</span></div>
    <div class="pv-grid">
      <a class="pv-cube" href="view.jsp?query=p2"><strong>Salesperson yang tidak mencapai kuota</strong><span>Kombinasi salesperson dan kuartal dengan persen pencapaian di bawah 100%. Salesperson yang muncul berulang adalah yang konsisten di bawah kuota.</span><em>Buka</em></a>
    </div>
  </section>
  <section class="pv-group">
    <div class="pv-group-head"><h2>Wilayah</h2><span class="pv-count">1 query</span></div>
    <div class="pv-grid">
      <a class="pv-cube" href="view.jsp?query=p3"><strong>Wilayah dengan realisasi terjauh di bawah kuota</strong><span>Territory dan kuartal diurutkan dari selisih paling negatif (realisasi dikurangi kuota).</span><em>Buka</em></a>
    </div>
  </section>
  <section class="pv-group">
    <div class="pv-group-head"><h2>Pesanan dan status</h2><span class="pv-count">1 query</span></div>
    <div class="pv-grid">
      <a class="pv-cube" href="view.jsp?query=p5"><strong>Pesanan pada salesperson-kuartal tercapai vs tidak tercapai</strong><span>Jumlah pesanan dan rata-rata nilai per pesanan untuk kombinasi yang mencapai kuota dibanding yang tidak.</span><em>Buka</em></a>
    </div>
  </section>

  <section class="pv-card pv-tips">
    <div class="pv-card-title">Cara pakai singkat</div>
    <ol>
      <li>Klik tanda <b>+</b> atau <b>&minus;</b> di judul baris atau kolom untuk drill down atau menutup kembali.</li>
      <li>Tombol <b>kubus</b> di toolbar membuka navigator: pindahkan dimensi ke baris, kolom, atau filter.</li>
      <li>Tombol <b>tukar sumbu</b> memutar tabel. Tombol <b>grafik</b> menampilkan chart dari tabel yang sama.</li>
      <li>Ikon <b>Excel</b> dan <b>PDF</b> mengekspor tampilan saat ini.</li>
    </ol>
  </section>
</main>
<footer class="pv-footer">Sumber: data warehouse kelompok 6, schema <code>/WEB-INF/queries/schema-kinerja.xml</code>. Mondrian dan JPivot.</footer>
</body>
</html>
