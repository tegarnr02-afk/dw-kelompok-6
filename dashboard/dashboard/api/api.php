<?php
// api.php: satu pintu API untuk Dashboard, Analysis, dan Penjelajah.
// Browser hanya mengirim PARAMETER (q, tahun, kuartal, wilayah, sales, status). SQL tidak pernah dikirim dari browser.
// Contoh: api.php?q=kpi&tahun=2012&kuartal=1
require __DIR__ . '/db.php';

// ---------- Pembantu: parameter terikat ----------
final class Qb {
  public $b = [];
  public function p($v): string { $n = ':p' . (count($this->b) + 1); $this->b[$n] = $v; return $n; }
}

function rows(string $sql, Qb $qb): array {
  preg_match_all('/:p\d+\b/', $sql, $m);              // ikat hanya placeholder yang benar-benar dipakai
  $use = [];
  foreach (array_unique($m[0]) as $k) $use[$k] = $qb->b[$k];
  $st = db()->prepare($sql);
  $st->execute($use);
  return $st->fetchAll();
}

// Filter global yang divalidasi (bukan SQL): angka bulat atau whitelist.
function filt(): array {
  $i = function ($k) { $v = filter_var($_GET[$k] ?? null, FILTER_VALIDATE_INT); return $v === false ? null : $v; };
  $teks = function ($k, $pola) { $v = trim((string)($_GET[$k] ?? '')); return $v !== '' && preg_match($pola, $v) ? $v : null; };
  $st = $_GET['status'] ?? '';
  return [
    'tahun'   => $i('tahun'),
    'kuartal' => $i('kuartal'),
    'wilayah' => $i('wilayah'),      // territory_key
    'grup'    => $teks('grup', '/^[\p{L}\p{N} _-]{1,40}$/u'),
    'negara'  => $teks('negara', '/^[A-Z0-9-]{1,10}$/'),
    'sales'   => $i('sales'),        // business_entity_id
    'kategori' => $i('kategori'),    // category_id (hanya laman Eksplorasi)
    'status'  => in_array($st, ['tercapai', 'tidak'], true) ? $st : null,
  ];
}

// Kondisi WHERE untuk alias f (fakta), d (dim_tanggal), sp (dim_salesperson).
function cond(Qb $qb, array $F, bool $useStatus = true): string {
  // Sebagian query internal (misalnya P8) hanya mengirim filter yang relevan.
  // Isi field opsional dengan null agar tidak memunculkan PHP warning/HTML di respons JSON.
  $F += [
    'tahun' => null, 'kuartal' => null, 'wilayah' => null,
    'grup' => null, 'negara' => null, 'sales' => null,
    'kategori' => null, 'status' => null,
  ];
  $s = '';
  if ($F['tahun']   !== null) $s .= ' AND d.tahun = '  . $qb->p($F['tahun']);
  if ($F['kuartal'] !== null) $s .= ' AND d.kuartal = ' . $qb->p($F['kuartal']);
  if ($F['wilayah'] !== null) $s .= ' AND f.territory_key = ' . $qb->p($F['wilayah']);
  if ($F['grup'] !== null)    $s .= ' AND t.territory_group = ' . $qb->p($F['grup']);
  if ($F['negara'] !== null)  $s .= ' AND t.country_region_code = ' . $qb->p($F['negara']);
  if ($F['sales']   !== null) $s .= ' AND sp.business_entity_id = ' . $qb->p($F['sales']);
  if ($useStatus && $F['status'] !== null)
    $s .= ' AND (sp.business_entity_id, d.tahun, d.kuartal) IN (SELECT be, tahun, kuartal FROM ok)';
  return $s;
}

// CTE bersama. Kuota dan penjualan diagregasi TERPISAH dulu pada tingkat salesperson-kuartal,
// baru digabung, agar kuota tidak terhitung ganda.
//   nm = nama salesperson (satu baris per orang, SCD2 disatukan lewat business_entity_id)
//   ok = pasangan salesperson-kuartal yang punya kuota (+ saringan Status bila dipilih)
function withOk(Qb $qb, array $F): string {
  $c1 = cond($qb, $F, false);
  $c2 = cond($qb, $F, false);
  $st = '';
  if ($F['status'] === 'tercapai') $st = ' AND COALESCE(kr.realisasi,0) >= kq.kuota';
  if ($F['status'] === 'tidak')    $st = ' AND COALESCE(kr.realisasi,0) <  kq.kuota';
  return "WITH nm AS (
      SELECT business_entity_id AS be, MAX(salesperson_name) AS nama, MAX(job_title) AS jabatan
        FROM dim_salesperson WHERE salesperson_key <> -1 GROUP BY business_entity_id),
    kq AS (
      SELECT sp.business_entity_id AS be, d.tahun, d.kuartal, SUM(f.quota_amount) AS kuota, MAX(t.territory_name) AS wilayah
        FROM fact_sales_quota f
        JOIN dim_tanggal d    ON d.tanggal_key = f.tanggal_key
        JOIN dim_salesperson sp ON sp.salesperson_key = f.salesperson_key
        JOIN dim_territory t  ON t.territory_key = f.territory_key
       WHERE f.salesperson_key <> -1 $c1
       GROUP BY sp.business_entity_id, d.tahun, d.kuartal),
    kr AS (
      SELECT sp.business_entity_id AS be, d.tahun, d.kuartal, SUM(f.sales_amount) AS realisasi, COUNT(DISTINCT f.sales_order_id) AS pesanan
        FROM fact_sales f
        JOIN dim_tanggal d    ON d.tanggal_key = f.tanggal_key
        JOIN dim_salesperson sp ON sp.salesperson_key = f.salesperson_key
        JOIN dim_territory t  ON t.territory_key = f.territory_key
       WHERE f.salesperson_key <> -1 $c2
       GROUP BY sp.business_entity_id, d.tahun, d.kuartal),
    ok AS (
      SELECT kq.be, kq.tahun, kq.kuartal, kq.kuota, kq.wilayah,
             COALESCE(kr.realisasi,0) AS realisasi, COALESCE(kr.pesanan,0) AS pesanan
        FROM kq LEFT JOIN kr ON kr.be = kq.be AND kr.tahun = kq.tahun AND kr.kuartal = kq.kuartal
       WHERE kq.kuota > 0 $st)";
}

// Jalankan query: $build(WITH, kondisi) mengembalikan SQL lengkap.
function run(array $F, callable $build, bool $useStatus = true): array {
  $qb = new Qb;
  $w  = withOk($qb, $F);
  $c  = cond($qb, $F, $useStatus);
  return rows($build($w, $c), $qb);
}

const J_Q = 'FROM fact_sales_quota f
  JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_key
  JOIN dim_salesperson sp ON sp.salesperson_key = f.salesperson_key
  JOIN dim_territory t ON t.territory_key = f.territory_key';
const J_S = 'FROM fact_sales f
  JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_key
  JOIN dim_salesperson sp ON sp.salesperson_key = f.salesperson_key
  JOIN dim_territory t ON t.territory_key = f.territory_key';

// % Pencapaian selalu = total Realisasi / total Kuota pada tingkat yang ditampilkan. Tanpa kuota = null (n/a), bukan 0.
function pct($real, $kuota) { return $kuota > 0 ? $real / $kuota : null; }
function status($real, $kuota) { return $kuota > 0 ? ($real >= $kuota ? 'Tercapai' : 'Tidak tercapai') : 'Tanpa kuota'; }

// Rentang tanggal data penjualan (satu kali per permintaan). Dipakai untuk menandai periode yang tidak penuh.
function rentang(): array {
  static $r = null;
  if ($r === null) $r = rows('SELECT MIN(d.tanggal) AS awal, MAX(d.tanggal) AS akhir FROM fact_sales f JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_key', new Qb)[0];
  return $r;
}
function kuartal_penuh(int $th, int $q, array $rg): bool {
  $mulai = sprintf('%04d-%02d-01', $th, ($q - 1) * 3 + 1);
  $akhir = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $th, $q * 3)));
  return $rg['awal'] <= $mulai && $rg['akhir'] >= $akhir;
}

// Pembantu laman Eksplorasi. Alias: f (fakta penjualan), d (dim_tanggal), p (dim_produk).
function ekCond(Qb $qb, array $F, bool $tahun = true, bool $kategori = true): string {
  $s = '';
  if ($tahun && $F['tahun'] !== null)       $s .= ' AND d.tahun = ' . $qb->p($F['tahun']);
  if ($kategori && $F['kategori'] !== null) $s .= ' AND p.category_id = ' . $qb->p($F['kategori']);
  return $s;
}
const J_E = 'FROM fact_sales f
  JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_key
  JOIN dim_salesperson sp ON sp.salesperson_key = f.salesperson_key
  JOIN dim_territory t ON t.territory_key = f.territory_key
  JOIN dim_produk p ON p.product_key = f.product_key';
// Persentil dengan interpolasi linear (sama dengan PERCENTILE_CONT).
function persentil(array $a, float $q) {
  sort($a); $n = count($a); if (!$n) return null;
  $pos = ($n - 1) * $q; $lo = (int)floor($pos); $hi = (int)ceil($pos);
  return $a[$lo] + ($a[$hi] - $a[$lo]) * ($pos - $lo);
}

// ---------- Router (daftar q tetap) ----------
function ep(string $q, array $F): array {
  switch ($q) {

    // Pilihan untuk dropdown filter global.
    case 'filters':
      $qb = new Qb;
      $tahun = rows("SELECT DISTINCT tahun FROM (
          SELECT d.tahun FROM fact_sales f JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_key
          UNION SELECT d.tahun FROM fact_sales_quota f JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_key) x
          ORDER BY tahun", $qb);
      $wil = rows("SELECT territory_key AS id, territory_name AS nama, territory_group AS grup, country_region_code AS negara
                     FROM dim_territory ORDER BY (territory_key = -1), territory_group, territory_name", $qb);
      $area = rows("SELECT DISTINCT territory_group AS grup, country_region_code AS kode,
                      CASE country_region_code WHEN 'US' THEN 'United States' WHEN 'CA' THEN 'Canada'
                        WHEN 'FR' THEN 'France' WHEN 'DE' THEN 'Germany' WHEN 'GB' THEN 'United Kingdom'
                        WHEN 'AU' THEN 'Australia' ELSE country_region_code END AS negara
                      FROM dim_territory WHERE territory_key <> -1 ORDER BY territory_group, negara", $qb);
      $sal = rows("SELECT business_entity_id AS id, MAX(salesperson_name) AS nama
                     FROM dim_salesperson WHERE salesperson_key <> -1 GROUP BY business_entity_id ORDER BY nama", $qb);
      $kat = rows("SELECT category_id AS id, category_name AS nama FROM dim_produk WHERE category_id <> -1 GROUP BY category_id, category_name ORDER BY category_name", $qb);
      return (['tahun' => array_column($tahun, 'tahun'), 'kuartal' => [1, 2, 3, 4], 'wilayah' => $wil,
                'grup' => array_values(array_unique(array_column($area, 'grup'))), 'negara' => $area,
                'salesperson' => $sal, 'kategori' => $kat,
                'status' => [['id' => 'tercapai', 'nama' => 'Tercapai'], ['id' => 'tidak', 'nama' => 'Tidak tercapai']]]);

    // Cakupan data: dipakai untuk catatan "tahun belum penuh" di Dashboard dan Analysis.
    case 'periode':
      $rg = rentang();
      $T = rows("SELECT d.tahun, MIN(d.tanggal) AS awal, MAX(d.tanggal) AS akhir, COUNT(DISTINCT d.bulan) AS bulan
                   FROM fact_sales f JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_key GROUP BY d.tahun ORDER BY d.tahun", new Qb);
      foreach ($T as &$t) $t['penuh'] = $t['awal'] <= $t['tahun'] . '-01-01' && $t['akhir'] >= $t['tahun'] . '-12-31';
      $kq = rows("SELECT MAX(d.tahun * 10 + d.kuartal) AS k FROM fact_sales_quota f JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_key", new Qb)[0]['k'];
      return ['awal' => $rg['awal'], 'akhir' => $rg['akhir'], 'tahun' => $T,
              'kuota_terakhir' => ['tahun' => intdiv((int)$kq, 10), 'kuartal' => (int)$kq % 10]];

    // KPI card.
    case 'kpi':
      $kuota = run($F, fn($w, $c) => "$w SELECT COALESCE(SUM(f.quota_amount),0) AS v " . J_Q . " WHERE 1=1 $c")[0]['v'];
      $real  = run($F, fn($w, $c) => "$w SELECT COALESCE(SUM(f.sales_amount),0) AS v " . J_S . " WHERE f.salesperson_key <> -1 $c")[0]['v'];
      $sp    = run($F, fn($w, $c) => "$w SELECT be, SUM(kuota) AS k, SUM(realisasi) AS r FROM ok GROUP BY be");
      $tercapai = 0;
      foreach ($sp as $r) if ($r['k'] > 0 && $r['r'] >= $r['k']) $tercapai++;
      return (['total_kuota' => $kuota, 'total_realisasi' => $real, 'selisih' => $real - $kuota,
                'pct_pencapaian' => pct($real, $kuota), 'sp_tercapai' => $tercapai, 'sp_berkuota' => count($sp)]);

    // C-1 dan C-5 (P4): per tahun-kuartal, plus perubahan terhadap kuartal sebelumnya.
    case 'kuartal':
      $K = run($F, fn($w, $c) => "$w SELECT d.tahun, d.kuartal, SUM(f.quota_amount) AS kuota, COUNT(DISTINCT sp.business_entity_id) AS n_sp "
            . J_Q . " WHERE 1=1 $c GROUP BY d.tahun, d.kuartal");
      $R = run($F, fn($w, $c) => "$w SELECT d.tahun, d.kuartal, SUM(f.sales_amount) AS realisasi "
            . J_S . " WHERE f.salesperson_key <> -1 $c GROUP BY d.tahun, d.kuartal");
      $m = [];
      foreach ($K as $r) $m[$r['tahun'] . '-' . $r['kuartal']] = ['tahun' => $r['tahun'], 'kuartal' => $r['kuartal'], 'kuota' => $r['kuota'], 'n_sp' => $r['n_sp'], 'realisasi' => 0];
      foreach ($R as $r) {
        $k = $r['tahun'] . '-' . $r['kuartal'];
        if (!isset($m[$k])) $m[$k] = ['tahun' => $r['tahun'], 'kuartal' => $r['kuartal'], 'kuota' => 0, 'n_sp' => 0];
        $m[$k]['realisasi'] = $r['realisasi'];
      }
      ksort($m);
      $rg = rentang();
      $out = []; $prev = null;
      foreach ($m as $k => $r) {
        $r['label'] = $r['tahun'] . ' Q' . $r['kuartal'];
        $r['penuh'] = kuartal_penuh($r['tahun'], $r['kuartal'], $rg);   // false bila data penjualan tidak mencakup seluruh kuartal
        $r['pct_pencapaian'] = pct($r['realisasi'], $r['kuota']);
        $r['perubahan'] = ($prev !== null && $prev['pct_pencapaian'] !== null && $r['pct_pencapaian'] !== null)
                          ? $r['pct_pencapaian'] - $prev['pct_pencapaian'] : null;
        $out[] = $r; $prev = $r;
      }
      return ($out);

    // C-2 dan C-3 (P1, P2): ringkasan per salesperson.
    case 'salesperson':
      $R = run($F, fn($w, $c) => "$w SELECT o.be, n.nama, n.jabatan, SUM(o.kuota) AS kuota, SUM(o.realisasi) AS realisasi,
              COUNT(*) AS kuartal_berkuota, SUM(o.realisasi >= o.kuota) AS kuartal_tercapai
            FROM ok o JOIN nm n ON n.be = o.be GROUP BY o.be, n.nama, n.jabatan");
      $out = [];
      foreach ($R as $r) {
        $r['selisih'] = $r['realisasi'] - $r['kuota'];
        $r['pct_pencapaian'] = pct($r['realisasi'], $r['kuota']);
        $r['status'] = status($r['realisasi'], $r['kuota']);
        $r['pct_kuartal_tercapai'] = $r['kuartal_berkuota'] > 0 ? $r['kuartal_tercapai'] / $r['kuartal_berkuota'] : null;
        $r['konsisten_di_bawah'] = $r['pct_kuartal_tercapai'] !== null && $r['pct_kuartal_tercapai'] < 0.5;   // ambang draf 50%
        $out[] = $r;
      }
      usort($out, fn($a, $b) => $b['pct_pencapaian'] <=> $a['pct_pencapaian']);
      return ($out);

    // C-6 (P1 P2 P3): tabel detail, satu baris per salesperson per kuartal.
    case 'detail':
      $R = run($F, fn($w, $c) => "$w SELECT o.be, n.nama, o.wilayah, o.tahun, o.kuartal, o.kuota, o.realisasi
            FROM ok o JOIN nm n ON n.be = o.be ORDER BY o.tahun, o.kuartal, n.nama");
      foreach ($R as &$r) {
        $r['label'] = $r['tahun'] . ' Q' . $r['kuartal'];
        $r['selisih'] = $r['realisasi'] - $r['kuota'];
        $r['pct_pencapaian'] = pct($r['realisasi'], $r['kuota']);
        $r['status'] = status($r['realisasi'], $r['kuota']);
      }
      return ($R);

    // C-4 (P3): selisih kuota per wilayah, urut dari yang paling jauh di bawah kuota.
    case 'wilayah':
      $K = run($F, fn($w, $c) => "$w SELECT t.territory_key AS id, t.territory_name AS nama, t.territory_group AS grup, SUM(f.quota_amount) AS kuota "
            . J_Q . " WHERE 1=1 $c GROUP BY t.territory_key, t.territory_name, t.territory_group");
      $R = run($F, fn($w, $c) => "$w SELECT t.territory_key AS id, t.territory_name AS nama, t.territory_group AS grup, SUM(f.sales_amount) AS realisasi "
            . J_S . " WHERE f.salesperson_key <> -1 $c GROUP BY t.territory_key, t.territory_name, t.territory_group");
      $m = [];
      foreach ($K as $r) $m[$r['id']] = ['id' => $r['id'], 'nama' => $r['nama'], 'grup' => $r['grup'], 'kuota' => $r['kuota'], 'realisasi' => 0];
      foreach ($R as $r) {
        if (!isset($m[$r['id']])) $m[$r['id']] = ['id' => $r['id'], 'nama' => $r['nama'], 'grup' => $r['grup'], 'kuota' => 0];
        $m[$r['id']]['realisasi'] = $r['realisasi'];
      }
      $out = [];
      foreach ($m as $r) {
        $r['selisih'] = $r['realisasi'] - $r['kuota'];
        $r['pct_pencapaian'] = pct($r['realisasi'], $r['kuota']);
        $r['wilayah_tidak_diketahui'] = ((int)$r['id'] === -1);   // untuk catatan kaki di C-4
        $out[] = $r;
      }
      usort($out, fn($a, $b) => $a['selisih'] <=> $b['selisih']);
      return ($out);

    // C-7 (P5): jumlah pesanan dan rata-rata nilai per pesanan menurut status (ditentukan per salesperson-kuartal).
    case 'status':
      $R = run($F, fn($w, $c) => "$w SELECT (realisasi >= kuota) AS tercapai, COUNT(*) AS pasangan, SUM(pesanan) AS pesanan, SUM(realisasi) AS realisasi
            FROM ok GROUP BY (realisasi >= kuota)");
      $out = ['Tercapai' => ['status' => 'Tercapai', 'pasangan' => 0, 'pesanan' => 0, 'realisasi' => 0],
              'Tidak tercapai' => ['status' => 'Tidak tercapai', 'pasangan' => 0, 'pesanan' => 0, 'realisasi' => 0]];
      foreach ($R as $r) $out[$r['tercapai'] ? 'Tercapai' : 'Tidak tercapai'] = array_merge($out[$r['tercapai'] ? 'Tercapai' : 'Tidak tercapai'],
          ['pasangan' => $r['pasangan'], 'pesanan' => $r['pesanan'], 'realisasi' => $r['realisasi']]);
      foreach ($out as &$r) $r['rata_per_pesanan'] = $r['pesanan'] > 0 ? $r['realisasi'] / $r['pesanan'] : null;
      return (array_values($out));

    // Penjelajah pesanan: daftar pesanan berhalaman (sales_order_id adalah degenerate dimension).
    case 'pesanan':
      $per = 20;
      $hal = max(1, (int)(filter_var($_GET['hal'] ?? 1, FILTER_VALIDATE_INT) ?: 1));
      $cari = filter_var($_GET['cari'] ?? null, FILTER_VALIDATE_INT);
      $base = fn($c) => J_S . " LEFT JOIN nm n ON n.be = sp.business_entity_id WHERE 1=1 $c"
              . ($cari !== false && $cari !== null ? ' AND f.sales_order_id = ' . (int)$cari : '');
      $tot = run($F, fn($w, $c) => "$w SELECT COUNT(DISTINCT f.sales_order_id) AS n " . $base($c), false)[0]['n'];
      $R = run($F, fn($w, $c) => "$w SELECT f.sales_order_id AS pesanan, MIN(d.tanggal) AS tanggal,
              COALESCE(MAX(n.nama), 'Tidak Diketahui') AS salesperson, MAX(t.territory_name) AS wilayah,
              COUNT(*) AS baris, SUM(f.order_qty) AS unit, SUM(f.sales_amount) AS nilai " . $base($c)
              . " GROUP BY f.sales_order_id ORDER BY f.sales_order_id DESC LIMIT $per OFFSET " . (($hal - 1) * $per), false);
      return ['total' => $tot, 'hal' => $hal, 'per_hal' => $per, 'rows' => $R];

    // ===== Laman Eksplorasi (P6 sampai P9). Semua memakai Realisasi = penjualan yang punya salesperson, sama seperti Dashboard. =====

    // P6: Pareto Realisasi per salesperson (filter: tahun, kategori).
    case 'pareto':
      $qb = new Qb;
      $R = rows("SELECT sp.business_entity_id AS be, MAX(sp.salesperson_name) AS nama, SUM(f.sales_amount) AS realisasi " . J_E
          . " WHERE f.salesperson_key <> -1" . ekCond($qb, $F) . " GROUP BY sp.business_entity_id ORDER BY realisasi DESC, nama", $qb);
      $tot = array_sum(array_column($R, 'realisasi')); $kum = 0;
      foreach ($R as &$r) { $kum += $r['realisasi']; $r['kumulatif'] = $tot > 0 ? $kum / $tot : null; $r['porsi'] = $tot > 0 ? $r['realisasi'] / $tot : null; }
      unset($r);
      $n = count($R); $top = $n ? max(1, (int)ceil($n * 0.2)) : 0;
      $nilaiTop = array_sum(array_column(array_slice($R, 0, $top), 'realisasi'));
      return ['rows' => $R, 'n' => $n, 'total' => $tot, 'top_n' => $top, 'top_share' => $tot > 0 ? $nilaiTop / $tot : null];

    // P7: Waterfall perubahan Realisasi per wilayah, periode yang sama dengan tahun sebelumnya (filter: kategori).
    // Periode = 1 Januari sampai tanggal data terakhir pada tahun terakhir, dibandingkan dengan rentang yang sama setahun sebelumnya.
    case 'waterfall':
      $rg = rentang(); $thn = (int)substr($rg['akhir'], 0, 4);
      $kA = "$thn-01-01"; $kB = $rg['akhir'];
      $lA = ($thn - 1) . '-01-01'; $lB = date('Y-m-d', strtotime($rg['akhir'] . ' -1 year'));
      $qb = new Qb;
      $R = rows("SELECT t.territory_key AS id, t.territory_name AS nama,
              SUM(CASE WHEN d.tanggal BETWEEN " . $qb->p($kA) . " AND " . $qb->p($kB) . " THEN f.sales_amount ELSE 0 END) AS kini,
              SUM(CASE WHEN d.tanggal BETWEEN " . $qb->p($lA) . " AND " . $qb->p($lB) . " THEN f.sales_amount ELSE 0 END) AS lalu " . J_E
          . " WHERE f.salesperson_key <> -1 AND d.tanggal BETWEEN " . $qb->p($lA) . " AND " . $qb->p($kB) . ekCond($qb, $F, false, true)
          . " GROUP BY t.territory_key, t.territory_name", $qb);
      foreach ($R as &$r) $r['delta'] = $r['kini'] - $r['lalu'];
      unset($r);
      usort($R, fn($a, $b) => $b['delta'] <=> $a['delta']);
      return ['periode' => ['kini_awal' => $kA, 'kini_akhir' => $kB, 'lalu_awal' => $lA, 'lalu_akhir' => $lB],
              'lalu' => array_sum(array_column($R, 'lalu')), 'kini' => array_sum(array_column($R, 'kini')), 'rows' => $R];

    // P8: Sebaran % Pencapaian per kuartal untuk tiap salesperson (filter: tahun). Kuartal yang datanya tidak penuh dikeluarkan.
    case 'sebaran':
      $N = ['tahun' => $F['tahun'], 'kuartal' => null, 'wilayah' => null, 'sales' => null, 'status' => null, 'kategori' => null];
      $R = run($N, fn($w, $c) => "$w SELECT o.be, n.nama, o.tahun, o.kuartal, o.kuota, o.realisasi FROM ok o JOIN nm n ON n.be = o.be");
      $rg = rentang(); $by = []; $keluar = [];
      foreach ($R as $r) {
        if (!kuartal_penuh((int)$r['tahun'], (int)$r['kuartal'], $rg)) { $keluar[$r['tahun'] . ' Q' . $r['kuartal']] = true; continue; }
        $by[$r['be']]['nama'] = $r['nama'];
        $by[$r['be']]['p'][] = $r['realisasi'] / $r['kuota'];
      }
      $out = [];
      foreach ($by as $be => $x) {
        $p = $x['p']; $n = count($p);
        $b = [0, 0, 0, 0];
        foreach ($p as $v) $b[$v < 0.5 ? 0 : ($v < 0.8 ? 1 : ($v < 1 ? 2 : 3))]++;
        $out[] = ['be' => $be, 'nama' => $x['nama'], 'n' => $n, 'median' => persentil($p, 0.5), 'p90' => persentil($p, 0.9),
                  'kelas' => $b, 'porsi' => array_map(fn($v) => $v / $n, $b)];
      }
      usort($out, fn($a, $b) => $b['median'] <=> $a['median']);
      return ['rows' => $out, 'dikeluarkan' => array_keys($keluar)];

    // P9: Arus Realisasi: grup wilayah -> wilayah -> kategori produk (filter: tahun, kategori).
    case 'arus':
      $qb = new Qb;
      $R = rows("SELECT t.territory_group AS grup, t.territory_name AS wilayah, p.category_name AS kategori, SUM(f.sales_amount) AS nilai " . J_E
          . " WHERE f.salesperson_key <> -1" . ekCond($qb, $F) . " GROUP BY t.territory_group, t.territory_name, p.category_name HAVING nilai > 0", $qb);
      $a = []; $b = []; $tot = 0;
      foreach ($R as $r) {
        $a[$r['grup'] . '|' . $r['wilayah']] = ($a[$r['grup'] . '|' . $r['wilayah']] ?? 0) + $r['nilai'];
        $b[$r['wilayah'] . '|' . $r['kategori']] = $r['nilai']; $tot += $r['nilai'];
      }
      $links = [];
      foreach ($a as $k => $v) { [$d, $e] = explode('|', $k); $links[] = ['dari' => $d, 'ke' => $e, 'nilai' => $v, 'tingkat' => 1]; }
      foreach ($b as $k => $v) { [$d, $e] = explode('|', $k); $links[] = ['dari' => $d, 'ke' => $e, 'nilai' => $v, 'tingkat' => 2]; }
      return ['links' => $links, 'total' => $tot];

    // Semua angka laman Analysis dalam satu JSON. Selalu seluruh data (tanpa filter).
    case 'analisis':
      $N = ['tahun' => null, 'kuartal' => null, 'wilayah' => null, 'grup' => null, 'negara' => null,
            'sales' => null, 'kategori' => null, 'status' => null];
      $r = ep('kpi', $N);
      $x = run($N, fn($w, $c) => "$w SELECT MIN(d.tanggal) AS awal, MAX(d.tanggal) AS akhir, COUNT(DISTINCT f.sales_order_id) AS pesanan "
            . J_S . " WHERE 1=1 $c")[0];
      $r['awal'] = $x['awal']; $r['akhir'] = $x['akhir']; $r['jumlah_pesanan'] = $x['pesanan'];
      $kq = rows("SELECT COUNT(*) AS baris, SUM(salesperson_key = -1) AS tanpa_sp, SUM(territory_key = -1) AS tanpa_wilayah,
                         SUM(CASE WHEN salesperson_key = -1 THEN quota_amount ELSE 0 END) AS nilai_tanpa_sp FROM fact_sales_quota", new Qb)[0];
      $po = rows("SELECT COUNT(DISTINCT sales_order_id) AS total,
                         COUNT(DISTINCT CASE WHEN salesperson_key = -1 THEN sales_order_id END) AS tanpa_sp FROM fact_sales", new Qb)[0];
      $kt = ep('kuartal', $N);
      $tanpa = array_values(array_filter($kt, fn($k) => $k['kuota'] == 0));
      return [
        'ringkasan' => $r, 'kuartal' => $kt, 'salesperson' => ep('salesperson', $N), 'wilayah' => ep('wilayah', $N), 'status' => ep('status', $N),
        'kualitas' => [
          'baris_kuota' => $kq['baris'], 'baris_kuota_tanpa_sp' => $kq['tanpa_sp'], 'nilai_kuota_tanpa_sp' => $kq['nilai_tanpa_sp'],
          'baris_kuota_tanpa_wilayah' => $kq['tanpa_wilayah'], 'pesanan_total' => $po['total'], 'pesanan_tanpa_sp' => $po['tanpa_sp'],
          'n_kuartal_tanpa_kuota' => count($tanpa), 'realisasi_kuartal_tanpa_kuota' => array_sum(array_column($tanpa, 'realisasi'))]];

    default:
      throw new InvalidArgumentException('q');
  }
}

// ---------- Router ----------
try {
  json_out(ep($_GET['q'] ?? '', filt()));
} catch (InvalidArgumentException $e) {
  json_out(['error' => 'Parameter q tidak dikenal'], 400);
} catch (Throwable $e) {
  error_log('api.php: ' . $e->getMessage());        // detail hanya di log server, tidak dikirim ke browser
  json_out(['error' => 'Gagal mengambil data'], 500);
}
