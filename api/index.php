<?php
// api/index.php — Lumora Front Controller
// -----------------------------------------------------------------------------
// Satu-satunya Serverless Function di Vercel (Hobby Plan dibatasi 12 functions).
// vercel.json mengarahkan SELURUH request PHP ke berkas ini, lalu controller
// meneruskannya ke berkas halaman asli di root proyek sehingga perilaku
// (BASE_URL, menu .active, redirect, CSRF, session) identik dengan XAMPP.
// -----------------------------------------------------------------------------
declare(strict_types=1);

/**
 * Hentikan eksekusi dengan halaman galat ringan.
 * Sengaja TIDAK memuat config/config.php agar tidak membuka koneksi database
 * hanya untuk menampilkan 403/404.
 */
function lumora_reject(int $status, string $title, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    $safeTitle   = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$safeTitle} — Lumora</title>
<style>
  :root { color-scheme: light dark; }
  * { box-sizing: border-box; }
  body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px;
         font-family: "Segoe UI", system-ui, -apple-system, "Plus Jakarta Sans", sans-serif;
         background: #f4f6fb; color: #0f172a; }
  .card { width: 100%; max-width: 480px; padding: 40px 32px; text-align: center;
          background: #ffffff; border-radius: 20px; box-shadow: 0 24px 60px rgba(15, 23, 42, .12); }
  .code { margin: 0; font-size: 56px; font-weight: 800; letter-spacing: -.03em; color: #2563eb; }
  h1 { margin: 8px 0 12px; font-size: 20px; }
  p { margin: 0 0 24px; font-size: 15px; line-height: 1.6; color: #475569; }
  a { display: inline-block; padding: 12px 22px; border-radius: 12px; font-weight: 600;
      background: #2563eb; color: #ffffff; text-decoration: none; }
  a:hover { background: #1d4ed8; }
  @media (prefers-color-scheme: dark) {
    body { background: #0b1120; color: #e2e8f0; }
    .card { background: #111c33; box-shadow: none; }
    p { color: #94a3b8; }
  }
</style>
</head>
<body>
  <main class="card">
    <p class="code">{$status}</p>
    <h1>{$safeTitle}</h1>
    <p>{$safeMessage}</p>
    <a href="/">Kembali ke beranda</a>
  </main>
</body>
</html>
HTML;

    exit;
}

$projectRoot = realpath(__DIR__ . '/..');
if ($projectRoot === false) {
    lumora_reject(500, 'Kesalahan server', 'Root proyek tidak dapat ditemukan.');
}
$projectRoot = str_replace('\\', '/', rtrim($projectRoot, '/'));

// -----------------------------------------------------------------------------
// 1. Ambil path dari REQUEST_URI (query string otomatis tetap utuh)
// -----------------------------------------------------------------------------
$rawPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$rawPath = is_string($rawPath) ? rawurldecode($rawPath) : '/';
$rawPath = str_replace('\\', '/', $rawPath);

// -----------------------------------------------------------------------------
// 2. Normalisasi segmen: buang kosong/"." dan tolak ".." (path traversal)
// -----------------------------------------------------------------------------
$segments = [];
foreach (explode('/', $rawPath) as $segment) {
    if ($segment === '' || $segment === '.') {
        continue;
    }
    if ($segment === '..') {
        lumora_reject(404, 'Halaman tidak ditemukan', 'Alamat yang Anda tuju tidak valid.');
    }
    $segments[] = $segment;
}

// Root situs diarahkan ke halaman depan.
$path = $segments === [] ? '/index.php' : '/' . implode('/', $segments);

// -----------------------------------------------------------------------------
// 3. Kunci endpoint seeding (/seed.php) — HTTP 403 Forbidden.
//    Database produksi (TiDB Cloud) sudah selesai di-seed, sehingga skrip ini
//    tidak boleh dipicu ulang oleh publik lewat web. Seeding tetap dapat
//    dijalankan manual melalui CLI (php seed.php) oleh operator.
// -----------------------------------------------------------------------------
if (strtolower(trim($path, '/')) === 'seed.php') {
    lumora_reject(
        403,
        'Akses ditolak',
        'Endpoint seeding (seed.php) sudah dikunci dan tidak dapat dijalankan dari web.'
    );
}

// -----------------------------------------------------------------------------
// 4. Tolak folder internal proyek (config, includes, partials, api)
// -----------------------------------------------------------------------------
$blockedDirs  = ['config', 'includes', 'partials', 'api'];
$firstSegment = strtolower($segments[0] ?? '');

if (in_array($firstSegment, $blockedDirs, true)) {
    lumora_reject(403, 'Akses ditolak', 'Folder ini bersifat internal dan tidak dapat diakses langsung.');
}

// -----------------------------------------------------------------------------
// 5. Tolak berkas non-publik (SQL, env, markdown, konfigurasi, dsb.)
// -----------------------------------------------------------------------------
$fileName  = basename($path);
$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

$blockedExtensions = [
    'sql', 'env', 'md', 'json', 'lock', 'ini', 'log',
    'bak', 'txt', 'yml', 'yaml', 'dist', 'example', 'sh', 'gitignore',
];

if (in_array($extension, $blockedExtensions, true)) {
    lumora_reject(403, 'Akses ditolak', 'Berkas konfigurasi dan dokumentasi tidak tersedia untuk publik.');
}

// Dotfile (.env, .htaccess, ...) tidak pernah dieksekusi maupun diunduh.
if ($fileName !== '' && $fileName[0] === '.') {
    lumora_reject(404, 'Halaman tidak ditemukan', 'Alamat yang Anda tuju tidak tersedia.');
}

// Hanya berkas .php yang boleh dijalankan oleh controller.
if ($extension !== 'php') {
    lumora_reject(404, 'Halaman tidak ditemukan', 'Alamat yang Anda tuju tidak tersedia atau sudah dipindahkan.');
}

// seed.php TIDAK lagi diteruskan ke publik: akses web-nya sudah diblokir (403)
// pada langkah 3 di atas. Skrip tersebut kini hanya boleh dijalankan lewat CLI
// oleh operator (php seed.php) karena database produksi sudah selesai di-seed.

// -----------------------------------------------------------------------------
// 6. Validasi target dengan realpath + pastikan masih di dalam root proyek
// -----------------------------------------------------------------------------
$target = realpath($projectRoot . $path);
if ($target === false || !is_file($target)) {
    lumora_reject(404, 'Halaman tidak ditemukan', 'Alamat yang Anda tuju tidak tersedia atau sudah dipindahkan.');
}

$target = str_replace('\\', '/', $target);

// realpath() sudah meruntuhkan "../", validasi ini menjaga agar symlink/berkas
// di luar proyek tidak pernah dieksekusi.
if (strncmp($target, $projectRoot . '/', strlen($projectRoot) + 1) !== 0) {
    lumora_reject(404, 'Halaman tidak ditemukan', 'Alamat yang Anda tuju tidak tersedia.');
}

$relativePath = substr($target, strlen($projectRoot) + 1);
if (in_array(strtolower(explode('/', $relativePath)[0]), $blockedDirs, true)) {
    lumora_reject(403, 'Akses ditolak', 'Folder ini bersifat internal dan tidak dapat diakses langsung.');
}

if (strtolower(pathinfo($target, PATHINFO_EXTENSION)) !== 'php') {
    lumora_reject(404, 'Halaman tidak ditemukan', 'Alamat yang Anda tuju tidak tersedia.');
}

// -----------------------------------------------------------------------------
// 7. Samakan environment dengan Apache/XAMPP sebelum mengeksekusi halaman
//    - SCRIPT_NAME / PHP_SELF dipakai deteksi menu .active (basename)
//    - DOCUMENT_ROOT dipakai config.php saat menghitung BASE_URL
// -----------------------------------------------------------------------------
$_SERVER['SCRIPT_NAME']     = $path;
$_SERVER['PHP_SELF']        = $path;
$_SERVER['SCRIPT_FILENAME'] = $target;
$_SERVER['DOCUMENT_ROOT']   = $projectRoot;

chdir(dirname($target));

require $target;
