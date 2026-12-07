<?php
// config/config.php
// Lumora — Konfigurasi terpusat (XAMPP lokal & Vercel Serverless / MySQL Cloud)

/**
 * Membaca environment variable dari getenv() dengan fallback ke $_ENV / $_SERVER.
 */
function env_value(string $key, $default = null)
{
    $value = getenv($key);
    if ($value === false || $value === null || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
    }
    return ($value === null || $value === '') ? $default : $value;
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
// ---------------------------------------------------------------------------
$host    = env_value('DB_HOST', '127.0.0.1');
$port    = env_value('DB_PORT', '3306');
$db      = env_value('DB_NAME', 'lumora');
$user    = env_value('DB_USER', 'root');
$pass    = env_value('DB_PASS', '');
$charset = 'utf8mb4';
$useSsl  = filter_var(env_value('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN);

$dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => 10,
];

// Opsi SSL PDO untuk database cloud (TiDB Cloud / Aiven / PlanetScale).
if ($useSsl) {
    $sslCa = env_value('DB_SSL_CA');
    if ($sslCa && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    }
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
} catch (PDOException $e) {
    error_log('Lumora database connection failed: ' . $e->getMessage());
    http_response_code(503);
    die('Koneksi database gagal. Periksa environment DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS (serta DB_SSL=true untuk database cloud).');
}
