<?php
require_once __DIR__ . '/../includes/app.php';
require_role('siswa');

$me = current_user();
$id = (int)($_GET['id'] ?? 0);

$quiz = kuis_get_by_id($id);
if (!$quiz) {
    http_response_code(404);
    die('Kuis tidak ditemukan.');
}

$success = get_flash('success') ?? '';
$error = get_flash('error') ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $jawaban = trim($_POST['jawaban'] ?? '');

    if ($jawaban === '') {
        set_flash('error', 'Jawaban tidak boleh kosong.');
    } else {
        $score = null;
        if ($quiz['tipe'] === 'pg') {
            $score = (strcasecmp($jawaban, trim($quiz['kunci'] ?? '')) === 0) ? 100.00 : 0.00;
        }

        $attemptId = kuis_submit_attempt($id, $me['id'], $jawaban, $score);

        if ($attemptId > 0) {
            set_flash('success', 'Jawaban Anda berhasil dikirim! ' . ($quiz['tipe'] === 'pg' ? "Nilai otomatis Anda: {$score}/100." : 'Jawaban esai Anda telah tersimpan dan akan dinilai oleh guru.'));
        } else {
            set_flash('error', 'Jawaban gagal disimpan karena kendala database. Silakan kirim ulang.');
        }
    }
    header('Location: ' . BASE_URL . '/siswa/kerjakan_kuis.php?id=' . $id);
    exit;
}

// Ambil riwayat pengerjaan terakhir oleh siswa ini
$lastAttempt = kuis_get_last_attempt($id, $me['id']);

$pageTitle = 'Kerjakan Kuis: ' . $quiz['judul'];
require __DIR__ . '/../partials/header.php';

$opsi = $quiz['opsi'] ? json_decode($quiz['opsi'], true) : [];
if (!is_array($opsi)) {
    $opsi = [];
}
?>
<a class="back-link" href="<?= BASE_URL ?>/umum/kuis.php">← Kembali ke daftar kuis</a>
<div class="form-panel quiz-work">
  <p class="eyebrow"><?= h(strtoupper($quiz['tipe'])) ?> • KUIS</p>
  <h1><?= h($quiz['judul']) ?></h1>
  <p class="muted"><?= h($quiz['deskripsi']) ?></p>

  <div class="question-box">
    <span class="question-number">PERTANYAAN 1</span>
    <h3><?= h($quiz['pertanyaan']) ?></h3>
  </div>

  <?php if ($success): ?>
    <div class="success"><?= h($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <?php if ($lastAttempt): ?>
    <div class="panel" style="padding: 16px; margin-bottom: 20px; background: #fbfdff; border-left: 4px solid var(--accent);">
      <strong>Catatan Pengerjaan Terakhir:</strong>
      <p class="muted" style="margin: 4px 0 0;">
        Dikerjakan pada <?= date('d/m/Y H:i', strtotime($lastAttempt['created_at'])) ?>.<br>
        Status Nilai: 
        <?php if ($lastAttempt['score'] === null): ?>
          <span class="tag tag-pending">Sedang menunggu penilaian guru</span>
        <?php else: ?>
          <span class="tag tag-success">Nilai: <?= (float)$lastAttempt['score'] ?>/100</span>
        <?php endif; ?>
      </p>
      <small class="muted">Anda dapat mengirimkan jawaban baru di bawah ini jika ingin mengulang.</small>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= BASE_URL ?>/siswa/kerjakan_kuis.php?id=<?= (int)$quiz['id'] ?>" class="stack-form">
    <?= csrf_field() ?>
    <?php if ($quiz['tipe'] === 'pg'): ?>
      <?php foreach ($opsi as $i => $o): ?>
        <label class="option-row">
          <input type="radio" name="jawaban" value="<?= h($o) ?>" <?= ($lastAttempt && $lastAttempt['answer'] === $o) ? 'checked' : '' ?> required>
          <?= h($o) ?>
        </label>
      <?php endforeach; ?>
    <?php else: ?>
      <label>
        Jawaban Anda
        <textarea class="field textarea essay-answer" name="jawaban" required minlength="10" placeholder="Tuliskan jawaban esai Anda dengan jelas..."><?= $lastAttempt ? h($lastAttempt['answer']) : '' ?></textarea>
      </label>
      <small class="muted">Jawaban esai Anda akan diperiksa dan diberikan penilaian langsung oleh guru.</small>
    <?php endif; ?>
    <button class="btn btn-primary" type="submit">Kirim Jawaban</button>
  </form>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
