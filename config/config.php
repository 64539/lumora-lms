<?php
// config/config.php
// Lumora — Konfigurasi terpusat (XAMPP lokal & Vercel Serverless / MySQL Cloud)

/**
 * Membaca satu environment variable dari getenv() dengan fallback ke $_ENV / $_SERVER.
 */
function env_value(string $key, $default = null)
{
    $value = getenv($key);
    if ($value === false || $value === null || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
    }
    return ($value === null || $value === '') ? $default : $value;
}

/**
 * Membaca environment variable pertama yang tersedia (mendukung alias).
 * Contoh: env_any(['DB_USER', 'DB_USERNAME'], 'root').
 */
function env_any(array $keys, $default = null)
{
    foreach ($keys as $key) {
        $value = env_value($key);
        if ($value !== null) {
            return $value;
        }
    }
    return $default;
}

/**
 * Deteksi otomatis CA bundle sistem (Linux/Vercel Lambda) untuk TLS database cloud.
 * Mengembalikan path yang benar-benar ada & terbaca, atau null bila tidak ditemukan.
 */
function detect_system_ca_bundle(): ?string
{
    $candidates = [
        '/etc/pki/tls/certs/ca-bundle.crt',        // Amazon Linux / RHEL / CentOS (runtime Vercel)
        '/etc/ssl/certs/ca-certificates.crt',      // Debian / Ubuntu
        '/etc/ssl/cert.pem',                       // Alpine / macOS fallback
    ];

    foreach ($candidates as $path) {
        if (@is_readable($path) && (int) @filesize($path) > 0) {
            return $path;
        }
    }

    return null;
}

if (!defined('APP_ENV')) {
    define('APP_ENV', env_value('APP_ENV', env_value('VERCEL') ? 'production' : 'local'));
}

// ---------------------------------------------------------------------------
// BASE_URL dinamis
// - Di Vercel / domain root  => '' (path absolut dari domain)
// - Di XAMPP sub-folder      => deteksi otomatis, mis. /lumora
// ---------------------------------------------------------------------------
if (!defined('BASE_URL')) {
    $baseUrl  = '';
    $isVercel = (bool) env_value('VERCEL');

    if (!$isVercel) {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT'])
            ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'))
            : '';
        $appRoot = str_replace('\\', '/', dirname(__DIR__));

        if ($docRoot !== '' && $appRoot !== $docRoot && strpos($appRoot, $docRoot) === 0) {
            $baseUrl = substr($appRoot, strlen($docRoot)); // contoh: /lumora
        }
    }

    define('BASE_URL', rtrim($baseUrl, '/'));
}

// ---------------------------------------------------------------------------
// Kredensial database (fallback otomatis ke MySQL XAMPP lokal)
// Mendukung alias umum: DB_USER/DB_USERNAME, DB_PASS/DB_PASSWORD, DB_NAME/DB_DATABASE
// ---------------------------------------------------------------------------
$host    = env_value('DB_HOST', '127.0.0.1');
$port    = env_value('DB_PORT', '3306');
$db      = env_any(['DB_NAME', 'DB_DATABASE'], 'lumora');
$user    = env_any(['DB_USER', 'DB_USERNAME'], 'root');
$pass    = (string) env_any(['DB_PASS', 'DB_PASSWORD'], '');
$charset = 'utf8mb4';
$useSsl  = filter_var(env_value('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN);

$dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => 10,
];

// Opsi SSL PDO untuk database cloud (TiDB Cloud Serverless / Aiven / PlanetScale).
// TiDB Cloud Serverless mewajibkan TLS, sehingga CA sistem dipakai otomatis.
$sslCaFile = null;

if ($useSsl) {
    // 1) DB_SSL_CA eksplisit menang (mis. path ca.pem milik Aiven).
    $sslCaFile = env_value('DB_SSL_CA');

    // 2) Deteksi otomatis CA bundle sistem Linux (runtime Vercel = Amazon Linux).
    if (!$sslCaFile) {
        $sslCaFile = detect_system_ca_bundle();
    }

    if ($sslCaFile && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCaFile;
    }

    // TiDB Cloud memakai sertifikat yang tidak selalu cocok dengan bundle sistem.
    // Verifikasi nama host dinonaktifkan, koneksi tetap terenkripsi penuh (TLS).
    if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Samakan zona waktu aplikasi dengan WIB (abaikan jika provider menolak).
    try {
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (PDOException $ignore) {
        // Provider (mis. TiDB Cloud serverless) dapat membatasi variabel sesi ini.
    }

    // -----------------------------------------------------------------------
    // Pengaman ONLY_FULL_GROUP_BY (SQLSTATE[42000] 1055).
    // Sebagian provider cloud (TiDB Cloud / PlanetScale) mengaktifkan
    // sql_mode=ONLY_FULL_GROUP_BY sehingga query agregat lama langsung gagal.
    // Query di includes/*_service.php sudah ditulis patuh ONLY_FULL_GROUP_BY;
    // baris berikut hanya jaring pengaman tambahan per-sesi koneksi.
    // Bila driver/provider menolak perubahan sql_mode, error diabaikan.
    // -----------------------------------------------------------------------
    try {
        $pdo->exec("SET SESSION sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))");
    } catch (PDOException $ignore) {
    }
} catch (PDOException $e) {
    // -----------------------------------------------------------------------
    // Diagnostik: pesan asli driver ditampilkan agar kredensial/SSL mudah dicek.
    // Password TIDAK pernah ikut dicetak (PDO tidak menyertakannya di pesan).
    // -----------------------------------------------------------------------
    $errorMessage = $e->getMessage();
    $errorCode    = (string) $e->getCode();

    error_log(sprintf(
        'Lumora database connection failed: %s | code=%s | dsn=%s | user=%s | ssl=%s | ca=%s',
        $errorMessage,
        $errorCode,
        $dsn,
        $user,
        $useSsl ? 'on' : 'off',
        $sslCaFile ?? 'tidak ditemukan'
    ));

    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
    }

    $h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

    die(<<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Koneksi database gagal — Lumora</title>
<style>
  :root { color-scheme: light dark; }
  * { box-sizing: border-box; }
  body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px;
         font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
         background: #f4f6fb; color: #0f172a; }
  .card { width: 100%; max-width: 720px; padding: 32px; background: #fff;
          border-radius: 18px; box-shadow: 0 20px 50px rgba(15, 23, 42, .12); }
  h1 { margin: 0 0 8px; font-size: 20px; }
  p.lead { margin: 0 0 20px; font-size: 14px; color: #475569; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13px; }
  th, td { text-align: left; padding: 7px 10px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
  th { width: 132px; color: #64748b; font-weight: 600; }
  code { font-family: ui-monospace, "Cascadia Code", Consolas, monospace; }
  pre { margin: 0; padding: 14px 16px; overflow-x: auto; font-size: 13px; line-height: 1.55;
        border-radius: 12px; background: #0f172a; color: #fecdd3; white-space: pre-wrap; word-break: break-word; }
  ul { margin: 18px 0 0; padding-left: 20px; font-size: 13px; line-height: 1.7; color: #475569; }
  @media (prefers-color-scheme: dark) {
    body { background: #0b1120; color: #e2e8f0; }
    .card { background: #111c33; box-shadow: none; }
    p.lead, ul { color: #94a3b8; }
    th, td { border-color: #1e293b; }
    th { color: #94a3b8; }
  }
</style>
</head>
<body>
  <main class="card">
    <h1>Koneksi database gagal (503)</h1>
    <p class="lead">Server tidak dapat terhubung ke MySQL. Detail dari driver PDO:</p>
    <pre>{$h($errorMessage)}</pre>
    <table>
      <tr><th>SQLSTATE / code</th><td><code>{$h($errorCode !== '' ? $errorCode : '-')}</code></td></tr>
      <tr><th>DSN</th><td><code>{$h($dsn)}</code></td></tr>
      <tr><th>User</th><td><code>{$h($user)}</code></td></tr>
      <tr><th>SSL</th><td><code>{$h($useSsl ? 'aktif' : 'nonaktif')}</code></td></tr>
      <tr><th>CA certificate</th><td><code>{$h($sslCaFile ?? 'tidak ditemukan (pakai CA bawaan driver)')}</code></td></tr>
    </table>
    <ul>
      <li>Periksa <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_NAME</code>/<code>DB_DATABASE</code>,
          <code>DB_USER</code>/<code>DB_USERNAME</code>, <code>DB_PASS</code>/<code>DB_PASSWORD</code>.</li>
      <li>TiDB Cloud Serverless: gunakan port <code>4000</code> dan <code>DB_SSL=true</code>.
          Error <code>1045</code> berarti kredensial salah; <code>2003</code>/timeout berarti host/port/Firewall.</li>
      <li>Hapus variabel environment setelah masalah koneksi teratasi.</li>
    </ul>
  </main>
</body>
</html>
HTML
    );
}
