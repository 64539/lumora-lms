<?php
require_once __DIR__ . '/includes/app.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $error = 'Sesi form telah kedaluwarsa. Silakan muat ulang halaman.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Silakan masukkan alamat email dan password Anda.';
        } else {
            $user = user_get_by_email($email);
            if ($user && password_verify($password, $user['password'])) {
                login_user($user);
                header('Location: ' . BASE_URL . '/dashboard.php');
                exit;
            }
            $error = 'Alamat email atau password yang Anda masukkan salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — Lumora</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<script>
  (function() {
    try {
      var d = localStorage.getItem('lumora-dark');
      if (d === '1') {
        document.documentElement.classList.add('dark-mode');
      }
    } catch(e) {}
  })();
</script>
</head>

<body class="login-page">

<div class="login-shell">
  <section class="login-intro">
    <div class="brand brand-light">
      <div class="logo-pill">
        <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Lumora" class="login-logo-img">
      </div>
    </div>
    <div class="intro-copy">
      <p class="eyebrow">PLATFORM PEMBELAJARAN DIGITAL</p>
      <h1>Belajar lebih terarah, berkembang setiap hari.</h1>
      <p>Temukan materi, kerjakan kuis terstruktur, dan pantau progres belajarmu dalam satu ekosistem terpadu.</p>
    </div>
    <div class="intro-bottom">Belajar • Berlatih • Bertumbuh bersama Lumora</div>
  </section>
  <main class="login-card">
    <div class="brand brand-dark">
      <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Lumora" class="login-card-logo">
    </div>
    <p class="eyebrow">SELAMAT DATANG</p>
    <h2>Masuk ke akun Anda</h2>
    <p class="muted">Masukkan alamat email dan password akun Anda.</p>
    <?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>
    <form method="post" action="<?= BASE_URL ?>/login.php">
      <?= csrf_field() ?>
      <label class="field-label" for="email">Alamat Email</label>
      <input class="field" id="email" type="email" name="email" value="<?= h($_POST['email'] ?? '') ?>" placeholder="nama@email.com" required>
      <label class="field-label" for="password">Password</label>
      <input class="field" id="password" type="password" name="password" placeholder="Masukkan password" required>
      <button class="btn btn-primary btn-full" type="submit">Masuk ke Lumora</button>
    </form>
    <p class="login-note">
      Akun Guru: <code>budi.guru@lumora.id</code> / <code>guru123</code><br>
      Akun Siswa: <code>ahmad.siswa@lumora.id</code> / <code>siswa123</code>
    </p>
  </main>
</div>
<script src="<?= BASE_URL ?>/assets/vendor/lenis.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/gsap.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/ScrollTrigger.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/lucide.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
