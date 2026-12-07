<?php
require_once __DIR__ . '/../includes/app.php';
require_login();
$me = current_user();

$pageTitle = 'Pengaturan Akun';
require __DIR__ . '/../partials/header.php';
?>
<div class="welcome-row">
  <div>
    <p class="eyebrow">PREFERENSI AKUN</p>
    <h1>Pengaturan akun</h1>
    <p class="muted">Informasi data akun dan preferensi tampilan aplikasi Lumora.</p>
  </div>
</div>

<div class="settings-grid">
  <section class="panel settings-panel">
    <h2>Informasi Profil</h2>
    <div class="setting-line">
      <span>Nama Pengguna</span>
      <strong><?= h($me['nama'] ?? '') ?></strong>
    </div>
    <div class="setting-line">
      <span>Alamat Email</span>
      <strong><?= h($me['email'] ?? '') ?></strong>
    </div>
    <div class="setting-line">
      <span>Peran Akun</span>
      <strong><?= h(ucfirst($me['role'] ?? '')) ?></strong>
    </div>
  </section>
  <section class="panel settings-panel">
    <h2>Preferensi Tampilan</h2>
    <div class="setting-line">
      <span>Mode Gelap (Dark Mode)</span>
      <label class="switch">
        <input type="checkbox" id="darkMode">
        <span></span>
      </label>
    </div>
    <p class="muted">Pengaturan tema mode gelap disimpan pada browser perangkat ini.</p>
  </section>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
