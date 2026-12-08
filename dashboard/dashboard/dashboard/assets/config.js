// config.js | Pengaturan bersama laman Dashboard dan Analysis. Tidak berisi kata sandi, aman di-commit.
window.APP = {
  kelompok: 'Kelompok 6',
  judul: 'Kinerja Sales vs Target',
  api: 'api/api.php',
  // Alamat OLAP view di Tomcat. Kosongkan ('') selama Tomcat belum jalan: menu OLAP view membuka olap.html.
  // Di balik virtual host dosen, isi dengan '/olap/'. Tanpa virtual host: 'http://localhost:8080/olap/'.
  olap: 'http://localhost:8080/olap-penjualan/'
};
