<?php
$role = $role ?? 'siswa';
$currentScript = $currentScript ?? basename($_SERVER['PHP_SELF']);
?>
    </main>
  </div>
</div>

<!-- FIXED MOBILE BOTTOM NAVIGATION BAR (Viewport <= 960px) -->
<nav class="mobile-bottom-nav" aria-label="Navigasi Bawah">
  <?php if ($role === 'guru'): ?>
    <a href="<?= BASE_URL ?>/guru/guru.php" class="mob-nav-item <?= in_array($currentScript, ['guru.php', 'dashboard.php'], true) ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="layout-dashboard"></i></span>
      <span class="mob-nav-label">Dashboard</span>
    </a>
    <a href="<?= BASE_URL ?>/umum/kursus.php" class="mob-nav-item <?= in_array($currentScript, ['kursus.php', 'materi_tambah.php'], true) ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="book-open"></i></span>
      <span class="mob-nav-label">Materi</span>
    </a>
    <a href="<?= BASE_URL ?>/umum/kuis.php" class="mob-nav-item <?= in_array($currentScript, ['kuis.php', 'kuis_tambah.php', 'nilai.php'], true) ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="check-square"></i></span>
      <span class="mob-nav-label">Evaluasi</span>
    </a>
    <a href="<?= BASE_URL ?>/umum/pengaturan.php" class="mob-nav-item <?= $currentScript === 'pengaturan.php' ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="settings"></i></span>
      <span class="mob-nav-label">Akun</span>
    </a>
    <a href="<?= BASE_URL ?>/logout.php" class="mob-nav-item mob-nav-logout">
      <span class="mob-nav-icon"><i data-lucide="log-out"></i></span>
      <span class="mob-nav-label">Keluar</span>
    </a>
  <?php else: ?>
    <a href="<?= BASE_URL ?>/siswa/siswa.php" class="mob-nav-item <?= in_array($currentScript, ['siswa.php', 'dashboard.php'], true) ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="layout-dashboard"></i></span>
      <span class="mob-nav-label">Beranda</span>
    </a>
    <a href="<?= BASE_URL ?>/umum/kursus.php" class="mob-nav-item <?= $currentScript === 'kursus.php' ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="book-open"></i></span>
      <span class="mob-nav-label">Materi</span>
    </a>
    <a href="<?= BASE_URL ?>/umum/kuis.php" class="mob-nav-item <?= in_array($currentScript, ['kuis.php', 'kerjakan_kuis.php'], true) ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="check-square"></i></span>
      <span class="mob-nav-label">Kuis</span>
    </a>
    <a href="<?= BASE_URL ?>/siswa/peringkat.php" class="mob-nav-item <?= $currentScript === 'peringkat.php' ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="trophy"></i></span>
      <span class="mob-nav-label">Peringkat</span>
    </a>
    <a href="<?= BASE_URL ?>/umum/pengaturan.php" class="mob-nav-item <?= $currentScript === 'pengaturan.php' ? 'active' : '' ?>">
      <span class="mob-nav-icon"><i data-lucide="settings"></i></span>
      <span class="mob-nav-label">Akun</span>
    </a>
    <a href="<?= BASE_URL ?>/logout.php" class="mob-nav-item mob-nav-logout">
      <span class="mob-nav-icon"><i data-lucide="log-out"></i></span>
      <span class="mob-nav-label">Keluar</span>
    </a>
  <?php endif; ?>
</nav>

<!-- Vendor Scripts: Lenis (Smooth Scroll), GSAP & ScrollTrigger (Fluid Motion), Lucide Icons -->
<script src="<?= BASE_URL ?>/assets/vendor/lenis.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/gsap.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/ScrollTrigger.min.js"></script>
<script src="<?= BASE_URL ?>/assets/vendor/lucide.min.js"></script>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
