// app.js  |  Fungsi bersama untuk laman Dashboard dan Analysis.
const APP = window.APP;

// ---------- format angka ----------
const fmt = {
  rp:   v => v == null ? '-' : (v < 0 ? '-' : '') + '$' + Math.round(Math.abs(v)).toLocaleString('id-ID'),
  jt:   v => v == null ? '-' : (v < 0 ? '-' : '') + '$' + (Math.abs(v) / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' juta',
  bil:  v => v == null ? '-' : Math.round(v).toLocaleString('id-ID'),
  pct:  v => v == null ? '-' : (v * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%',
  pp:   v => v == null ? '-' : (v * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' poin',
  hari: v => v == null ? '-' : Number(v).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' hari',
  th:   v => v == null ? '-' : String(v),
  teks: v => v == null ? '-' : String(v),
  tgl:  v => v ? new Date(v + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-',
  bln:  v => v ? new Date(v + 'T00:00:00').toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }) : '-'
};
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const WARNA = ['#176B4A', '#2F8A68', '#75B79B', '#A6CDB8', '#B4443B', '#397F6B', '#74877C'];
const WARNA_GARIS = '#C65D12'; // Oranye hangat, kontras dengan palet hijau dan latar putih.
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

// ---------- memanggil API ----------
async function api(q, param = {}) {
  const p = new URLSearchParams({ q });
  Object.entries(param).forEach(([k, v]) => { if (v !== '' && v != null) p.set(k, v); });
  const r = await fetch(APP.api + '?' + p);
  if (!r.ok) throw new Error('API ' + q + ' gagal (' + r.status + ')');
  return r.json();
}

// Tautan ke satu query di OLAP view
// Bila alamat Tomcat belum diisi (APP.olap kosong), tautan mengarah ke laman penampung olap.html.
const olapLink = id => APP.olap ? APP.olap + 'view.jsp?query=' + encodeURIComponent(id) : 'olap.html';

// ---------- navigasi empat laman ----------
function renderNav(aktif) {
  const L = [['dashboard', 'Dashboard', 'index.html'], ['analysis', 'Analysis', 'analysis.html'],
             ['eksplorasi', 'Eksplorasi', 'eksplorasi.html'], ['olap', 'OLAP view', APP.olap || 'olap.html']];
  document.getElementById('appnav').innerHTML =
    `<div class="navin"><a class="brand" href="index.html">${esc(APP.judul)}<small>${esc(APP.kelompok)}</small></a>
     <nav aria-label="Laman">${L.map(([k, t, h]) =>
       `<a href="${esc(h)}" ${k === aktif ? 'aria-current="page"' : ''}>${t}</a>`).join('')}</nav></div>`;
}

// ---------- chart: buat baru atau perbarui ----------
const charts = {};
if (typeof Chart !== 'undefined') Chart.defaults.locale = 'id-ID';   // pemisah ribuan sama dengan teks
function gambar(id, type, data, options) {
  if (typeof Chart === 'undefined') return;
  if (charts[id]) { charts[id].data = data; charts[id].update(); return; }
  charts[id] = new Chart(document.getElementById(id), { type, data,
    options: Object.assign({ responsive: true, maintainAspectRatio: false }, options) });
}

function tampilkanError(el, e) {
  el.textContent = 'Data gagal dimuat: ' + e.message + '. Cek api/config.php dan koneksi database.';
  el.hidden = false;
}

// ---------- garis acuan (mis. 100% atau 50%) pada chart ----------
// pakai: plugins: { acuan: { nilai: 100, sumbu: 'x' } }  (sumbu = sumbu yang memuat nilai: 'x' untuk bar horizontal, 'y' untuk line/bar tegak)
if (typeof Chart !== 'undefined') Chart.register({ id: 'acuan', afterDraw(c, a, o) {
  if (o.nilai == null) return;
  const sb = o.sumbu || 'y', px = c.scales[sb].getPixelForValue(o.nilai), A = c.chartArea, x = c.ctx;
  x.save(); x.setLineDash([5, 4]); x.strokeStyle = '#5B6B7F'; x.beginPath();
  if (sb === 'x') { x.moveTo(px, A.top); x.lineTo(px, A.bottom); } else { x.moveTo(A.left, px); x.lineTo(A.right, px); }
  x.stroke(); x.restore();
} });

// ---------- tabel yang bisa diurutkan ----------
function tabel(el, kolom, rows, pageSize = 0) {
  let urut = null, turun = true, halaman = 1;
  let pager = null;
  if (pageSize) {
    pager = el.parentElement.nextElementSibling;
    if (!pager || !pager.classList.contains('table-pager')) {
      pager = document.createElement('div'); pager.className = 'table-pager';
      el.parentElement.insertAdjacentElement('afterend', pager);
    }
  }
  const render = () => {
    const r = [...rows];
    if (urut) r.sort((a, b) => ((a[urut] ?? -Infinity) > (b[urut] ?? -Infinity) ? 1 : (a[urut] ?? -Infinity) < (b[urut] ?? -Infinity) ? -1 : 0) * (turun ? -1 : 1));
    const totalHalaman = pageSize ? Math.max(1, Math.ceil(r.length / pageSize)) : 1;
    halaman = Math.min(halaman, totalHalaman);
    const tampil = pageSize ? r.slice((halaman - 1) * pageSize, halaman * pageSize) : r;
    el.innerHTML = '<thead><tr>' + kolom.map(k => `<th class="sort ${k.n ? 'n' : ''}" data-k="${k.k}">${k.t}</th>`).join('') + '</tr></thead><tbody>' +
      tampil.map(x => '<tr>' + kolom.map(k => `<td class="${k.n ? 'n' : ''}">${k.f ? k.f(x[k.k], x) : esc(x[k.k])}</td>`).join('') + '</tr>').join('') + '</tbody>';
    el.querySelectorAll('th').forEach(th => th.onclick = () => { turun = urut === th.dataset.k ? !turun : true; urut = th.dataset.k; halaman = 1; render(); });
    if (pager) {
      const mulai = r.length ? (halaman - 1) * pageSize + 1 : 0, akhir = Math.min(halaman * pageSize, r.length);
      pager.innerHTML = `<span>Menampilkan ${mulai}–${akhir} dari ${r.length} baris</span><div class="table-pager-actions"><button type="button" ${halaman <= 1 ? 'disabled' : ''} data-arah="prev">Sebelumnya</button><span>Halaman ${halaman} dari ${totalHalaman}</span><button type="button" ${halaman >= totalHalaman ? 'disabled' : ''} data-arah="next">Berikutnya</button></div>`;
      pager.querySelector('[data-arah="prev"]').onclick = () => { halaman--; render(); };
      pager.querySelector('[data-arah="next"]').onclick = () => { halaman++; render(); };
    }
  };
  render();
}
// Status pencapaian + warna: hijau >= 100%, kuning 80% sampai < 100%, merah < 80%, abu-abu tanpa kuota
const warnaPct = p => p == null ? '#B8CDBF' : p >= 1 ? '#176B4A' : p >= 0.8 ? '#C88A22' : '#B4441B';
const lencana = (st, p) => `<span style="padding:2px 8px;border-radius:999px;font-size:12px;font-weight:650;color:#fff;background:${warnaPct(st === 'Tanpa kuota' ? null : p)}">${esc(st)}</span>`;
