<?php
require_once __DIR__ . '/../includes/app.php';
require_login();
$me = current_user();
$pageTitle = $pageTitle ?? 'Dashboard';
$currentScript = basename($_SERVER['PHP_SELF']);
$role = $me['role'] ?? 'siswa';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> — Lumora</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/vendor/lenis.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<meta name="description" content="Lumora — Platform pembelajaran digital modern terstruktur untuk siswa dan pengajar.">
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
<body>
<a href="#mainContent" class="skip-link">Lewati ke konten utama</a>
<div class="app-shell">
  <!-- SIDEBAR KIRI PERSISTEN (RAMPING & TERSTRUKTUR) -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <a href="<?= BASE_URL ?>/dashboard.php" class="brand-link" title="Lumora Dashboard">
        <div class="sidebar-logo-card">
          <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Lumora" class="sidebar-logo-img">
        </div>
      </a>
    </div>

    <nav class="sidebar-nav">
      <p class="nav-label">NAVIGASI UTAMA</p>
      <?php if ($role === 'guru'): ?>
        <a href="<?= BASE_URL ?>/guru/guru.php" class="side-link <?= in_array($currentScript, ['guru.php', 'dashboard.php'], true) ? 'active' : '' ?>">
          <i data-lucide="layout-dashboard" class="nav-lucide-icon"></i>
          <span>Dashboard</span>
        </a>
        <a href="<?= BASE_URL ?>/umum/kursus.php" class="side-link <?= in_array($currentScript, ['kursus.php', 'materi_tambah.php'], true) ? 'active' : '' ?>">
          <i data-lucide="book-open" class="nav-lucide-icon"></i>
          <span>Manajemen Materi</span>
        </a>
        <a href="<?= BASE_URL ?>/umum/kuis.php" class="side-link <?= in_array($currentScript, ['kuis.php', 'kuis_tambah.php', 'nilai.php'], true) ? 'active' : '' ?>">
          <i data-lucide="check-square" class="nav-lucide-icon"></i>
          <span>Kuis & Evaluasi</span>
        </a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/siswa/siswa.php" class="side-link <?= in_array($currentScript, ['siswa.php', 'dashboard.php'], true) ? 'active' : '' ?>">
          <i data-lucide="layout-dashboard" class="nav-lucide-icon"></i>
          <span>Dashboard</span>
        </a>
        <a href="<?= BASE_URL ?>/umum/kursus.php" class="side-link <?= $currentScript === 'kursus.php' ? 'active' : '' ?>">
          <i data-lucide="book-open" class="nav-lucide-icon"></i>
          <span>Materi Pembelajaran</span>
        </a>
        <a href="<?= BASE_URL ?>/umum/kuis.php" class="side-link <?= in_array($currentScript, ['kuis.php', 'kerjakan_kuis.php'], true) ? 'active' : '' ?>">
          <i data-lucide="check-square" class="nav-lucide-icon"></i>
          <span>Ruang Kuis</span>
        </a>
        <a href="<?= BASE_URL ?>/siswa/peringkat.php" class="side-link <?= $currentScript === 'peringkat.php' ? 'active' : '' ?>">
          <i data-lucide="trophy" class="nav-lucide-icon"></i>
          <span>Peringkat Siswa</span>
        </a>
      <?php endif; ?>

      <p class="nav-label" style="margin-top: 24px;">PREFERENSI</p>
      <a href="<?= BASE_URL ?>/umum/pengaturan.php" class="side-link <?= $currentScript === 'pengaturan.php' ? 'active' : '' ?>">
        <i data-lucide="settings" class="nav-lucide-icon"></i>
        <span>Pengaturan</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <a href="<?= BASE_URL ?>/logout.php" class="logout-btn">
        <i data-lucide="log-out" class="nav-lucide-icon"></i>
        <span>Keluar dari Akun</span>
      </a>
    </div>
  </aside>

  <!-- AREA KONTEN UTAMA -->
  <div class="main-wrapper">
    <header class="topbar">
      <div class="topbar-left">
        <div class="breadcrumb">
          <span class="breadcrumb-item breadcrumb-home">Lumora</span>
          <span class="breadcrumb-sep">/</span>
          <span class="breadcrumb-item breadcrumb-active"><?= h($pageTitle) ?></span>
        </div>
      </div>
      <div class="topbar-right">
        <div class="topbar-user-badge">
          <span class="avatar avatar-sm"><?= strtoupper(substr($me['nama'] ?? 'U', 0, 1)) ?></span>
          <div class="topbar-user-text">
            <strong><?= h($me['nama'] ?? '') ?></strong>
            <small><?= $role === 'guru' ? 'Pengajar' : 'Siswa' ?></small>
          </div>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="mobile-logout-btn" title="Keluar dari Akun">
          <i data-lucide="log-out" class="icon-inline"></i>
        </a>
      </div>
    </header>

    <main class="content" id="mainContent">
