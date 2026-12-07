<?php
require_once __DIR__ . '/../includes/app.php';
require_login();
$me = current_user();

$msg = get_flash('success') ?? '';
$error = get_flash('error') ?? '';
$error_modal = '';

// 1. POST Action: Buat Kuis Baru oleh Guru (Modal Form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $me['role'] === 'guru' && ($_POST['form_action'] ?? '') === 'create_quiz') {
    verify_csrf();

    $judul      = trim($_POST['judul'] ?? '');
    $deskripsi  = trim($_POST['deskripsi'] ?? '');
    $tipe       = $_POST['tipe'] ?? 'essay';
    $pertanyaan = trim($_POST['pertanyaan'] ?? '');
    $opsi       = array_filter(array_map('trim', $_POST['opsi'] ?? []));
    $kunci      = trim($_POST['kunci'] ?? '');
    $materialId = !empty($_POST['material_id']) ? (int)$_POST['material_id'] : null;

    if (!$judul || !$deskripsi || !$pertanyaan || !in_array($tipe, ['essay', 'pg'], true)) {
        $error_modal = 'Lengkapi seluruh data kuis dengan benar.';
    } elseif ($tipe === 'pg' && (count($opsi) < 2 || !$kunci)) {
        $error_modal = 'Kuis pilihan ganda membutuhkan minimal 2 opsi dan 1 kunci jawaban.';
    } else {
        $newQuizId = kuis_create($me['id'], $judul, $deskripsi, $tipe, $pertanyaan, $opsi, $kunci, $materialId);

        if ($newQuizId > 0) {
            set_flash('success', "Kuis baru '" . $judul . "' berhasil diterbitkan!");
            header('Location: ' . BASE_URL . '/umum/kuis.php?tab=list');
            exit;
        }

        $error_modal = 'Kuis gagal disimpan karena kendala database. Silakan coba lagi.';
    }
}

// 2. POST Action: Input / Koreksi Penilaian Esai Manual oleh Guru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $me['role'] === 'guru' && ($_POST['form_action'] ?? '') === 'grade_essay') {
    verify_csrf();

    $isAjax = is_ajax_request();

    $attemptId = (int)($_POST['attempt_id'] ?? 0);
    $scoreRaw  = trim($_POST['score'] ?? '');

    $redirectTab = $_GET['tab'] ?? 'nilai';
    $quizFilter  = isset($_GET['quiz_id']) ? '&quiz_id=' . (int)$_GET['quiz_id'] : '';
    $statusFilter = isset($_GET['status']) && $_GET['status'] !== 'all' ? '&status=' . urlencode($_GET['status']) : '';
    $redirectUrl = BASE_URL . '/umum/kuis.php?tab=' . $redirectTab . $quizFilter . $statusFilter;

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
    header('Location: ' . $redirectUrl);
    exit;
}

// Data khusus peran Siswa
$myAttempts = [];
if ($me['role'] === 'siswa') {
    $myAttempts = kuis_get_attempts_by_user($me['id']);
}

// Data khusus peran Guru
$activeTab = $_GET['tab'] ?? 'list';
$quizFilter = isset($_GET['quiz_id']) && is_numeric($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : null;
$statusFilter = $_GET['status'] ?? 'all';

$teacherQuizzes     = [];
$evalAttempts       = [];
$pendingCount       = 0;
$availableMaterials = [];

if ($me['role'] === 'guru') {
    $teacherQuizzes     = kuis_get_by_teacher_with_stats($me['id']);
    $pendingCount       = nilai_count_pending_for_teacher($me['id']);
    $evalAttempts       = nilai_get_attempts_for_teacher_filtered($me['id'], $quizFilter, $statusFilter);
    $availableMaterials = materi_get_all();
}

// Seluruh kuis publik (untuk siswa)
$allQuizzes = ($me['role'] === 'siswa') ? kuis_get_all() : [];

$pageTitle = ($me['role'] === 'guru') ? 'Kuis & Evaluasi' : 'Ruang Kuis';
require __DIR__ . '/../partials/header.php';
?>
<div class="welcome-row">
  <div>
    <p class="eyebrow"><?= ($me['role'] === 'guru') ? 'PUSAT EVALUASI' : 'UJI PEMAHAMAN' ?></p>
    <h1><?= ($me['role'] === 'guru') ? 'Kuis & Evaluasi Siswa' : 'Ruang Kuis Pembelajaran' ?></h1>
    <p class="muted"><?= ($me['role'] === 'guru') ? 'Kelola bank soal kuis dan lakukan evaluasi penilaian jawaban siswa secara terpadu.' : 'Latih pemahaman materi belajar Anda dengan soal pilihan ganda otomatis dan esai analitis.' ?></p>
  </div>
  <?php if ($me['role'] === 'guru'): ?>
    <div class="header-actions">
      <button type="button" class="btn btn-primary" data-open="kuisModal">＋ Buat Kuis Baru</button>
    </div>
  <?php endif; ?>
</div>

<?php if ($msg): ?><div class="success"><?= h($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>

<?php if ($me['role'] === 'guru'): ?>
  <!-- SEGMENTED TABS (KHUSUS GURU) -->
  <div class="segmented-nav">
    <a href="<?= BASE_URL ?>/umum/kuis.php?tab=list" class="tab-btn <?= $activeTab === 'list' ? 'active' : '' ?>">
      <span>Daftar Kuis (<?= count($teacherQuizzes) ?>)</span>
    </a>
    <a href="<?= BASE_URL ?>/umum/kuis.php?tab=nilai" class="tab-btn <?= $activeTab === 'nilai' ? 'active' : '' ?>">
      <span>Penilaian & Jawaban Siswa</span>
      <?php if ($pendingCount > 0): ?>
        <span class="tab-badge"><?= $pendingCount ?> Perlu Dinilai</span>
      <?php endif; ?>
    </a>
  </div>

  <?php if ($activeTab === 'list'): ?>
    <!-- TAB 1: DAFTAR KUIS GURU -->
    <div class="quiz-list">
      <?php foreach ($teacherQuizzes as $q): ?>
        <article class="quiz-card">
          <div class="quiz-symbol"><i data-lucide="help-circle"></i></div>
          <div class="quiz-info">
            <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 4px; flex-wrap: wrap;">
              <span class="tag"><?= h(strtoupper($q['tipe'])) ?></span>
              <?php if (!empty($q['materi_judul'])): ?>
                <span class="category-pill category-<?= strtolower(str_replace([' ', '/'], '-', $q['materi_kategori'] ?? 'umum')) ?>" style="font-size: 11px; padding: 3px 8px;">
                  <i data-lucide="book-open" class="icon-inline"></i> <?= h($q['materi_judul']) ?>
                </span>
              <?php endif; ?>
              <?php if ((int)$q['pending_essays'] > 0): ?>
                <span class="badge-pending-count"><i data-lucide="alert-circle" class="icon-inline"></i> <?= (int)$q['pending_essays'] ?> esai perlu dinilai</span>
              <?php endif; ?>
            </div>
            <h3><?= h($q['judul']) ?></h3>
            <p><?= h($q['deskripsi']) ?></p>
            <div class="quiz-card-stats">
              <span><i data-lucide="users" class="icon-inline"></i> Dikerjakan: <strong><?= (int)($q['total_students'] ?? $q['total_attempts']) ?> siswa</strong> (<?= (int)$q['total_attempts'] ?> kali)</span>
              <span><i data-lucide="calendar" class="icon-inline"></i> Dibuat: <?= date('d M Y', strtotime($q['created_at'])) ?></span>
            </div>
          </div>

          <div>
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/umum/kuis.php?tab=nilai&quiz_id=<?= (int)$q['id'] ?>">
              Lihat Jawaban Siswa →
            </a>
          </div>
        </article>
      <?php endforeach; ?>

      <?php if (!$teacherQuizzes): ?>
        <div class="empty-state">Belum ada kuis yang Anda buat. Klik tombol <strong>＋ Buat Kuis Baru</strong> di atas untuk mulai membuat kuis.</div>
      <?php endif; ?>
    </div>

  <?php else: ?>
    <!-- TAB 2: PENILAIAN & EVALUASI SISWA -->
    <div class="filter-bar">
      <form method="get" action="<?= BASE_URL ?>/umum/kuis.php" style="display: flex; gap: 14px; flex-wrap: wrap; width: 100%; align-items: center;">
        <input type="hidden" name="tab" value="nilai">

        <div class="filter-group">
          <label for="filterQuiz">Filter Kuis:</label>
          <select id="filterQuiz" name="quiz_id" class="filter-select" onchange="this.form.submit()">
            <option value="">Semua Kuis</option>
            <?php foreach ($teacherQuizzes as $tq): ?>
              <option value="<?= (int)$tq['id'] ?>" <?= ($quizFilter === (int)$tq['id']) ? 'selected' : '' ?>>
                <?= h($tq['judul']) ?> (<?= h(strtoupper($tq['tipe'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="filterStatus">Status:</label>
          <select id="filterStatus" name="status" class="filter-select" onchange="this.form.submit()">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Perlu Dinilai (Esai)</option>
            <option value="graded" <?= $statusFilter === 'graded' ? 'selected' : '' ?>>Sudah Dinilai</option>
          </select>
        </div>

        <?php if ($quizFilter || $statusFilter !== 'all'): ?>
          <a href="<?= BASE_URL ?>/umum/kuis.php?tab=nilai" class="resource-link" style="margin-left: auto;">Reset Filter</a>
        <?php endif; ?>
      </form>
    </div>

    <div class="panel table-panel">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Nama Siswa</th>
              <th>Kuis & Pertanyaan</th>
              <th>Jenis</th>
              <th>Jawaban Siswa</th>
              <th>Status Nilai</th>
              <th>Input / Koreksi Nilai</th>
              <th>Waktu</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($evalAttempts as $r): ?>
              <tr>
                <td>
                  <strong><?= h($r['siswa']) ?></strong><br>
                  <small class="muted"><?= h($r['email_siswa']) ?></small>
                </td>
                <td>
                  <strong><?= h($r['kuis']) ?></strong>
                  <div class="question-sub"><?= h(mb_strimwidth($r['pertanyaan'], 0, 65, '…')) ?></div>
                </td>
                <td>
                  <span class="tag"><?= h(strtoupper($r['tipe'])) ?></span>
                </td>
                <td class="answer-cell">
                  <?= nl2br(h($r['answer'])) ?>
                </td>
                <td>
                  <?php if ($r['score'] === null): ?>
                    <span class="tag tag-pending">Perlu dinilai</span>
                  <?php else: ?>
                    <strong style="font-size: 15px; color: var(--ink);"><?= (float)$r['score'] ?></strong>
                    <small class="muted">/ 100</small>
                  <?php endif; ?>
                </td>
                <td>
                  <form method="post" action="<?= BASE_URL ?>/umum/kuis.php?tab=nilai<?= $quizFilter ? '&quiz_id=' . $quizFilter : '' ?><?= $statusFilter !== 'all' ? '&status=' . h($statusFilter) : '' ?>" class="grade-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="grade_essay">
                    <input type="hidden" name="attempt_id" value="<?= (int)$r['id'] ?>">
                    <input
                      type="number"
                      name="score"
                      class="grade-input"
                      min="0"
                      max="100"
                      step="0.5"
                      value="<?= $r['score'] !== null ? (float)$r['score'] : '' ?>"
                      placeholder="0-100"
                      aria-label="Nilai untuk <?= h($r['siswa']) ?> (0-100)"
                      required
                    >
                    <button type="submit" class="btn btn-primary btn-sm">
                      <?= $r['score'] === null ? 'Beri Nilai' : 'Simpan' ?>
                    </button>
                  </form>
                </td>
                <td>
                  <small class="muted"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$evalAttempts): ?>
              <tr>
                <td colspan="7" class="empty-cell">Tidak ada data pengerjaan kuis yang sesuai dengan filter yang dipilih.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <!-- MODAL OVERLAY: BUAT KUIS BARU (GURU) -->
  <div id="kuisModal" class="modal-overlay <?= (!empty($error_modal) || ($_GET['action'] ?? '') === 'create') ? 'is-open' : '' ?>" role="dialog" aria-modal="true">
    <div class="modal-card">
      <div class="modal-header">
        <div>
          <p class="eyebrow" style="margin-bottom: 2px;">EVALUASI PEMBELAJARAN</p>
          <h2>Buat Kuis Baru</h2>
        </div>
        <button type="button" class="modal-close" data-close="modal" aria-label="Tutup">&times;</button>
      </div>

      <form method="post" action="<?= BASE_URL ?>/umum/kuis.php" class="modal-body stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="form_action" value="create_quiz">

        <?php if (!empty($error_modal)): ?>
          <div class="alert" style="margin: 0 0 10px;"><?= h($error_modal) ?></div>
        <?php endif; ?>

        <label>
          Judul Kuis
          <input class="field" name="judul" value="<?= h($_POST['judul'] ?? '') ?>" required placeholder="Contoh: Kuis Evaluasi CSS Grid & Flexbox">
        </label>

        <label>
          Petunjuk Singkat Kuis
          <input class="field" name="deskripsi" value="<?= h($_POST['deskripsi'] ?? '') ?>" required placeholder="Petunjuk pengerjaan untuk siswa">
        </label>

        <label>
          Kaitkan dengan Materi (Opsional)
          <select class="field" name="material_id">
            <option value="">-- Tanpa Kaitan Materi (Umum) --</option>
            <?php foreach ($availableMaterials as $mat): ?>
              <option value="<?= (int)$mat['id'] ?>" <?= ((int)($_POST['material_id'] ?? 0) === (int)$mat['id']) ? 'selected' : '' ?>>
                <?= h($mat['judul']) ?> (<?= h($mat['kategori']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>
          Jenis Soal
          <select class="field" id="quizType" name="tipe">
            <option value="essay" <?= (($_POST['tipe'] ?? '') === 'essay') ? 'selected' : '' ?>>Esai (Penilaian Manual Guru)</option>
            <option value="pg" <?= (($_POST['tipe'] ?? '') === 'pg') ? 'selected' : '' ?>>Pilihan Ganda (Penilaian Otomatis)</option>
          </select>
        </label>

        <label>
          Pertanyaan
          <textarea class="field textarea" name="pertanyaan" required placeholder="Tuliskan pertanyaan kuis secara jelas..."><?= h($_POST['pertanyaan'] ?? '') ?></textarea>
        </label>

        <?php 
          $postOpsi = $_POST['opsi'] ?? ['', '', '', ''];
          if (!is_array($postOpsi)) $postOpsi = ['', '', '', ''];
          while (count($postOpsi) < 4) $postOpsi[] = '';
          $postKunci = $_POST['kunci'] ?? '';
        ?>
        <div id="pgFields" <?= (($_POST['tipe'] ?? '') === 'pg') ? '' : 'hidden' ?>>
          <label>
            Opsi Jawaban
            <input class="field" name="opsi[]" placeholder="A. Opsi pertama" value="<?= h($postOpsi[0] ?? '') ?>">
            <input class="field" name="opsi[]" placeholder="B. Opsi kedua" value="<?= h($postOpsi[1] ?? '') ?>">
            <input class="field" name="opsi[]" placeholder="C. Opsi ketiga" value="<?= h($postOpsi[2] ?? '') ?>">
            <input class="field" name="opsi[]" placeholder="D. Opsi keempat" value="<?= h($postOpsi[3] ?? '') ?>">
          </label>
          <label>
            Kunci Jawaban yang Benar
            <input class="field" name="kunci" placeholder="Tulis persis sama dengan opsi yang benar (misal: B. Opsi kedua)" value="<?= h($postKunci) ?>">
          </label>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Terbitkan Kuis</button>
        </div>
      </form>
    </div>
  </div>

<?php else: ?>
  <!-- TAMPILAN KHUSUS SISWA -->
  <div class="quiz-list">
    <?php foreach ($allQuizzes as $q): ?>
      <?php $hasAttempted = array_key_exists($q['id'], $myAttempts); ?>
      <article class="quiz-card">
        <div class="quiz-symbol"><i data-lucide="help-circle"></i></div>
        <div class="quiz-info">
          <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 4px; flex-wrap: wrap;">
            <span class="tag"><?= h(strtoupper($q['tipe'])) ?></span>
            <?php if (!empty($q['materi_judul'])): ?>
              <span class="category-pill category-<?= strtolower(str_replace([' ', '/'], '-', $q['materi_kategori'] ?? 'umum')) ?>" style="font-size: 11px; padding: 3px 8px;">
                <i data-lucide="book-open" class="icon-inline"></i> <?= h($q['materi_judul']) ?>
              </span>
            <?php endif; ?>
            <?php if ($hasAttempted): ?>
              <?php if ($myAttempts[$q['id']] === null): ?>
                <span class="tag tag-pending">Menunggu Nilai Guru</span>
              <?php else: ?>
                <span class="tag tag-success">Nilai: <?= (float)$myAttempts[$q['id']] ?></span>
              <?php endif; ?>
            <?php endif; ?>
          </div>
          <h3><?= h($q['judul']) ?></h3>
          <p><?= h($q['deskripsi']) ?></p>
          <small>Dibuat oleh <?= h($q['teacher']) ?></small>
        </div>

        <div>
          <a class="btn <?= $hasAttempted ? 'btn-outline' : 'btn-primary' ?>" href="<?= BASE_URL ?>/siswa/kerjakan_kuis.php?id=<?= (int)$q['id'] ?>">
            <?= $hasAttempted ? 'Kerjakan Ulang' : 'Kerjakan Kuis' ?>
          </a>
        </div>
      </article>
    <?php endforeach; ?>

    <?php if (!$allQuizzes): ?>
      <div class="empty-state">Belum ada kuis yang tersedia.</div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/footer.php'; ?>
