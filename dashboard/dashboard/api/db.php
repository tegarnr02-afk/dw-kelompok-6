<?php
// Koneksi read-only ke data warehouse. Kredensial dibaca dari config.php (di .gitignore).
function db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  $c = require __DIR__ . '/config.php';
  $pdo = new PDO(
    "mysql:host={$c['host']};port={$c['port']};dbname={$c['dbname']};charset=utf8mb4",
    $c['user'], $c['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
     PDO::ATTR_EMULATE_PREPARES => false]
  );
  return $pdo;
}

function json_out($data, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-cache');
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
  exit;
}
