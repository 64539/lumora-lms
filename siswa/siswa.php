<?php
require_once __DIR__ . '/../includes/app.php';
require_role('siswa');
$me = current_user();

// Mengambil data melalui Service Layer
$courseCount = enrollment_count_by_user($me['id']);
$quizCount   = nilai_get_student_attempt_count($me['id']);
$avg         = nilai_get_student_average($me['id']);
$enrolledIds = enrollment_get_ids_by_user($me['id']);
$materials   = materi_get_latest(3);
$weekly      = nilai_get_weekly_progress($me['id'], 5);
$streak      = nilai_get_streak_data($me['id']);
$dayLabels   = ['S', 'S', 'R', 'K', 'J', 'S', 'M'];
$dayNames    = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

$pageTitle = 'Beranda Siswa';
require __DIR__ . '/../partials/header.php';
?>
<div class="welcome-row">
  <div>
    <p class="eyebrow">RUANG BELAJARMU</p>
    <h1>Halo, <?= h($me['nama']) ?>!</h1>
    <p class="muted">Siap menambah pengetahuan dan keterampilan baru hari ini?</p>
  </div>
  <div class="date-chip"><?= date('d M Y') ?></div>
</div>

<section class="hero-banner">
  <div>
    <span class="hero-kicker">LANGKAH KECIL, HASIL BESAR</span>
    <h2>Belajar hari ini,<br>untuk masa depan nanti.</h2>
    <p>Pilih materi berkualitas, kerjakan kuis evaluasi, dan pantau perkembangan belajarmu secara konsisten.</p>
    <a class="btn btn-white" href="<?= BASE_URL ?>/umum/kursus.php">Jelajahi Materi <span>→</span></a>
  </div>
</section>

<section class="stats-grid">
  <article class="stat-card">
    <span class="stat-icon"><i data-lucide="book-open"></i></span>
    <div>
      <small>Materi diikuti</small>
      <strong><?= $courseCount ?></strong>
    </div>
  </article>
  <article class="stat-card">
    <span class="stat-icon"><i data-lucide="check-square"></i></span>
    <div>
      <small>Kuis dikerjakan</small>
      <strong><?= $quizCount ?></strong>
    </div>
  </article>
  <article class="stat-card">
    <span class="stat-icon"><i data-lucide="trending-up"></i></span>
    <div>
      <small>Rata-rata nilai</small>
      <strong><?= $avg ?>%</strong>
    </div>
  </article>
</section>

<section class="section-heading">
  <div>
    <p class="eyebrow">JAGA KONSISTENSI</p>
    <h2>Progres belajarmu</h2>
  </div>
  <span class="muted">Terus tingkatkan kemampuanmu</span>
</section>

<section class="progress-streak-grid">
  <article class="panel progress-panel">
    <div class="panel-title">
      <div>
        <h3>Target mingguan</h3>
        <p class="muted"><?= $weekly['done'] > 0 ? 'Progres belajar minggu ini' : 'Mulai kuis untuk mengejar target' ?></p>
      </div>
      <strong class="progress-number"><?= (int)$weekly['percentage'] ?>%</strong>
    </div>
    <div class="progress-track"><span style="width:<?= (int)$weekly['percentage'] ?>%"></span></div>
    <div class="progress-foot">
      <span><?= (int)$weekly['done'] ?> dari <?= (int)$weekly['target'] ?> kuis selesai</span>
      <span>Minggu ini</span>
    </div>
  </article>
  <article class="panel streak-panel">
    <div class="streak-top">
      <span class="streak-icon"><i data-lucide="flame"></i></span>
      <div>
        <h3>Streak belajar</h3>
        <p class="muted"><?= $streak['streak'] > 0 ? 'Pertahankan ritme belajarmu' : 'Belajar hari ini untuk menyalakan streak' ?></p>
      </div>
    </div>
    <strong class="streak-count"><?= (int)$streak['streak'] ?> hari</strong>
    <div class="week-days">
      <?php foreach ($dayLabels as $idx => $label): ?>
        <span class="<?= !empty($streak['week_status'][$idx]) ? 'done' : '' ?>" title="<?= $dayNames[$idx] ?>"><?= $label ?></span>
      <?php endforeach; ?>
    </div>
  </article>
</section>

<section class="section-heading">
  <div>
    <p class="eyebrow">MULAI DARI SINI</p>
    <h2>Materi terbaru</h2>
  </div>
  <a class="resource-link" href="<?= BASE_URL ?>/umum/kursus.php">Lihat semua materi →</a>
</section>

<section class="course-grid">
  <?php if (!$materials): ?>
    <div class="empty-state">Belum ada materi pembelajaran. Materi dari guru akan muncul di sini.</div>
  <?php endif; ?>
  <?php foreach ($materials as $m): ?>
    <?php $isEnrolled = in_array($m['id'], $enrolledIds, false); ?>
    <article class="course-card">
      <div class="course-card-header">
        <span class="category-pill category-<?= strtolower(str_replace([' ', '/'], '-', $m['kategori'])) ?>">
          <?= h($m['kategori']) ?>
        </span>
        <?php if ($isEnrolled): ?>
          <span class="badge-enrolled"><i data-lucide="check" class="icon-inline"></i> Terdaftar</span>
        <?php endif; ?>
      </div>
      <div class="course-card-content">
        <h3 class="course-title"><?= h($m['judul']) ?></h3>
        <p class="course-desc"><?= h(mb_strimwidth($m['deskripsi'], 0, 110, '…')) ?></p>
        <div class="course-meta">
          <span class="meta-instructor">
            <span class="mini-avatar"><?= strtoupper(substr($m['teacher'] ?? 'G', 0, 1)) ?></span>
            <span><?= h($m['teacher']) ?></span>
          </span>
          <a class="resource-link" href="<?= BASE_URL ?>/umum/kursus.php">
            <?= $isEnrolled ? 'Pelajari →' : 'Ikuti →' ?>
          </a>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>
