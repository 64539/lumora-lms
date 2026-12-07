<?php
require_once __DIR__ . '/../includes/app.php';
require_role('guru');
$me = current_user();

// POST: Input penilaian esai cepat langsung dari dashboard guru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'grade_essay') {
    verify_csrf();

    $isAjax = is_ajax_request();

    $attemptId = (int)($_POST['attempt_id'] ?? 0);
    $scoreRaw  = trim($_POST['score'] ?? '');

    if ($scoreRaw === '' || !is_numeric($scoreRaw)) {
        $errText = 'Nilai harus berupa angka yang valid.';
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $errText]);
            exit;
        }
        set_flash('error', $errText);
    } else {
        $score = (float)$scoreRaw;
        if ($score < 0 || $score > 100) {
            $errText = 'Nilai harus berada dalam rentang 0 sampai 100.';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $errText]);
                exit;
            }
            set_flash('error', $errText);
        } else {
            $result = nilai_update_score($attemptId, $me['id'], $score);
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'    => $result['success'],
                    'message'    => $result['message'],
                    'score'      => $score,
                    'attempt_id' => $attemptId
                ]);
                exit;
            }
            if ($result['success']) {
                set_flash('success', $result['message']);
            } else {
                set_flash('error', $result['message']);
            }
        }
    }
    header('Location: ' . BASE_URL . '/guru/guru.php');
    exit;
}

$msg   = get_flash('success') ?? '';
$error = get_flash('error') ?? '';

// Service Layer data
$materials     = materi_count($me['id']);
$quizzes       = kuis_count($me['id']);
$pendingCount  = nilai_count_pending_for_teacher($me['id']);
$pendingEssays = nilai_get_pending_essays_for_teacher($me['id'], 5);

$pageTitle = 'Beranda Guru';
require __DIR__ . '/../partials/header.php';
?>

<div class="welcome-row">
  <div>
    <p class="eyebrow">PANEL PENGAJAR</p>
    <h1>Selamat datang, <?= h($me['nama']) ?>.</h1>
    <p class="muted">Kelola materi pembelajaran, kuis evaluasi, dan pantau perkembangan nilai siswa.</p>
  </div>
  <div class="header-actions">
    <a href="<?= BASE_URL ?>/umum/kursus.php?action=create" class="btn btn-outline">＋ Materi Baru</a>
    <a href="<?= BASE_URL ?>/umum/kuis.php?action=create" class="btn btn-primary">＋ Kuis Baru</a>
  </div>
</div>

<?php if ($msg): ?>
  <div class="alert alert-success" style="margin-bottom: 24px;">
    <strong>Berhasil:</strong> <?= h($msg) ?>
  </div>
<?php endif; ?>

<?php if ($error): ?>
  <div class="alert alert-error" style="margin-bottom: 24px;">
    <strong>Gagal:</strong> <?= h($error) ?>
  </div>
<?php endif; ?>

<section class="stats-grid">
  <article class="stat-card">
    <span class="stat-icon"><i data-lucide="book-open"></i></span>
    <div>
      <small>Materi dibuat</small>
      <strong><?= $materials ?></strong>
    </div>
  </article>
  <article class="stat-card">
    <span class="stat-icon"><i data-lucide="check-square"></i></span>
    <div>
      <small>Kuis dibuat</small>
      <strong><?= $quizzes ?></strong>
    </div>
  </article>
  <article class="stat-card" style="<?= $pendingCount > 0 ? 'border-color: #fde68a;' : '' ?>">
    <span class="stat-icon" style="<?= $pendingCount > 0 ? 'background: #fffbeb; color: #b45309;' : '' ?>"><i data-lucide="clock"></i></span>
    <div>
      <small>Menunggu Penilaian</small>
      <strong style="<?= $pendingCount > 0 ? 'color: #b45309;' : '' ?>"><?= $pendingCount ?></strong>
    </div>
  </article>
</section>

<!-- Operational Panel: Menunggu Evaluasi (Perlu Dinilai) -->
<section style="margin-top: 10px; margin-bottom: 30px;">
  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
    <div>
      <p class="eyebrow" style="margin: 0; color: var(--accent);">EVALUASI SISWA</p>
      <h2 style="font-size: 18px; font-weight: 800; color: var(--ink); margin: 4px 0 0;">Menunggu Evaluasi (Perlu Dinilai)</h2>
    </div>
    <?php if ($pendingCount > 0): ?>
      <a href="<?= BASE_URL ?>/umum/kuis.php?tab=nilai&status=pending" class="btn btn-outline" style="font-size: 12px; padding: 6px 12px;">
        Lihat Semua Antrean (<?= $pendingCount ?>) →
      </a>
    <?php endif; ?>
  </div>

  <?php if (empty($pendingEssays)): ?>
    <div class="empty-state-card">
      <div class="empty-state-icon"><i data-lucide="check-circle-2"></i></div>
      <h3 style="font-size: 15px; font-weight: 700; color: var(--ink); margin: 0 0 4px;">Semua tugas esai siswa telah dinilai</h3>
      <p class="muted" style="font-size: 13px; margin: 0;">Tidak ada antrean penilaian esai yang tertunda saat ini. Semua siswa telah menerima evaluasi.</p>
    </div>
  <?php else: ?>
    <div class="pending-eval-list">
      <?php foreach ($pendingEssays as $item): ?>
        <article class="pending-card">
          <div class="pending-card-top">
            <div>
              <span class="pending-student-name"><?= h($item['siswa']) ?></span>
              <span class="pending-student-email">(<?= h($item['email_siswa']) ?>)</span>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
              <span class="pending-quiz-badge"><i data-lucide="file-edit" class="icon-inline"></i> <?= h($item['kuis']) ?></span>
              <a href="<?= BASE_URL ?>/umum/kuis.php?tab=nilai&quiz_id=<?= (int)$item['quiz_id'] ?>" style="font-size: 12px; color: var(--accent); text-decoration: none;" title="Buka di lembar nilai">Detail →</a>
            </div>
          </div>

          <div class="pending-question">
            Pertanyaan: <?= h($item['pertanyaan']) ?>
          </div>

          <div class="pending-answer-box"><?= h(mb_strimwidth($item['answer'], 0, 300, '...')) ?></div>

          <div class="pending-card-bottom">
            <span class="pending-time">
              Diserahkan: <?= date('d M Y, H:i', strtotime($item['created_at'])) ?>
            </span>
            <form method="POST" action="<?= BASE_URL ?>/guru/guru.php" class="inline-grade-form">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="form_action" value="grade_essay">
              <input type="hidden" name="attempt_id" value="<?= (int)$item['id'] ?>">
              <label style="font-size: 12px; font-weight: 700; color: var(--muted);">Beri Nilai (0-100):</label>
              <input type="number" name="score" min="0" max="100" step="1" required placeholder="0-100" class="inline-grade-input" aria-label="Beri nilai untuk <?= h($item['siswa']) ?> (0-100)">
              <button type="submit" class="btn btn-primary" style="padding: 7px 14px; font-size: 12px;">Simpan</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<div class="panel info-panel">
  <h3>Panduan Pembelajaran di Lumora</h3>
  <p class="muted">Gunakan materi yang terstruktur dengan referensi terpercaya, lakukan evaluasi berkala dengan kuis, dan berikan umpan balik langsung pada lembar penilaian siswa.</p>
</div>

<?php require __DIR__ . '/../partials/footer.php'; ?>
