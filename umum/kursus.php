<?php
require_once __DIR__ . '/../includes/app.php';
require_login();
$me = current_user();

$msg = get_flash('success') ?? '';
$error = get_flash('error') ?? '';
$error_modal = '';

// 1. Proses Pendaftaran Materi (Enrollment) untuk Siswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $me['role'] === 'siswa') {
    verify_csrf();

    $materialId = (int)($_POST['material_id'] ?? 0);
    $action     = $_POST['action'] ?? '';

    $material = materi_get_by_id($materialId);
    if ($material) {
        if ($action === 'enroll') {
            if (enrollment_enroll($me['id'], $materialId)) {
                set_flash('success', "Berhasil mendaftar ke materi '" . $material['judul'] . "'.");
            } else {
                set_flash('error', "Gagal mendaftar ke materi '" . $material['judul'] . "'. Silakan coba lagi.");
            }
        } elseif ($action === 'unenroll') {
            if (enrollment_unenroll($me['id'], $materialId)) {
                set_flash('success', "Pendaftaran untuk materi '" . $material['judul'] . "' berhasil dibatalkan.");
            } else {
                set_flash('error', "Gagal membatalkan pendaftaran materi '" . $material['judul'] . "'.");
            }
        }
    } else {
        set_flash('error', 'Materi yang dipilih tidak ditemukan.');
    }
    header('Location: ' . BASE_URL . '/umum/kursus.php');
    exit;
}

// 2. Proses Pembuatan Materi Baru untuk Guru (Modal Form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $me['role'] === 'guru' && ($_POST['form_action'] ?? '') === 'create_material') {
    verify_csrf();

    $judul     = trim($_POST['judul'] ?? '');
    $kategori  = trim($_POST['kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $url       = trim($_POST['file_url'] ?? '');

    if (!$judul || !$kategori || !$deskripsi) {
        $error_modal = 'Lengkapi judul, kategori, dan deskripsi materi.';
    } elseif ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url))) {
        $error_modal = 'Link bahan belajar harus berupa URL valid dengan awalan http:// atau https://';
    } else {
        $newMaterialId = materi_create($me['id'], $judul, $kategori, $deskripsi, $url ?: null);

        if ($newMaterialId > 0) {
            set_flash('success', "Materi baru '" . $judul . "' berhasil diterbitkan!");
            header('Location: ' . BASE_URL . '/umum/kursus.php');
            exit;
        }

        $error_modal = 'Materi gagal disimpan karena kendala database. Silakan coba lagi.';
    }
}

// Ambil data untuk tampilan
$enrolledIds = ($me['role'] === 'siswa') ? enrollment_get_ids_by_user($me['id']) : [];
$materials   = materi_get_all();

$pageTitle = ($me['role'] === 'guru') ? 'Manajemen Materi' : 'Materi Pembelajaran';
require __DIR__ . '/../partials/header.php';
?>
<div class="welcome-row">
  <div>
    <p class="eyebrow"><?= ($me['role'] === 'guru') ? 'PUSAT PEMBELAJARAN' : 'PERPUSTAKAAN BELAJAR' ?></p>
    <h1><?= ($me['role'] === 'guru') ? 'Manajemen Materi Pembelajaran' : 'Jelajahi Materi Pembelajaran' ?></h1>
    <p class="muted"><?= ($me['role'] === 'guru') ? 'Publikasikan modul belajar dan bagikan bahan referensi kepada siswa.' : 'Pilih materi yang ingin Anda pelajari dan pantau status pendaftaran materi Anda.' ?></p>
  </div>
  <?php if ($me['role'] === 'guru'): ?>
    <button type="button" class="btn btn-primary" data-open="materiModal">＋ Tambah Materi</button>
  <?php endif; ?>
</div>

<?php if ($msg): ?><div class="success"><?= h($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert"><?= h($error) ?></div><?php endif; ?>

<div class="filter-row">
  <input class="field search-input" id="courseSearch" placeholder="Cari judul atau kategori materi...">
  <span class="muted"><?= count($materials) ?> materi tersedia</span>
</div>

<div class="course-grid course-grid-large" id="courseGrid">
  <?php foreach ($materials as $m): ?>
    <?php $isEnrolled = in_array($m['id'], $enrolledIds, false); ?>
    <article class="course-card searchable">
      <div class="course-card-header">
        <span class="category-pill category-<?= strtolower(str_replace([' ', '/'], '-', $m['kategori'])) ?>">
          <?= h($m['kategori']) ?>
        </span>
        <?php if ($me['role'] === 'siswa' && $isEnrolled): ?>
          <span class="badge-enrolled"><i data-lucide="check" class="icon-inline"></i> Terdaftar</span>
        <?php endif; ?>
      </div>

      <div class="course-card-content">
        <h3 class="course-title"><?= h($m['judul']) ?></h3>
        <p class="course-desc"><?= h($m['deskripsi']) ?></p>

        <div class="course-meta">
          <span class="meta-instructor">
            <span class="mini-avatar"><?= strtoupper(substr($m['teacher'] ?? 'G', 0, 1)) ?></span>
            <span><?= h($m['teacher']) ?></span>
          </span>
          <?php if (!empty($m['file_url'])): ?>
            <a class="resource-link" target="_blank" rel="noopener noreferrer" href="<?= h($m['file_url']) ?>" title="Buka tautan referensi">
              Bahan Belajar <i data-lucide="external-link" class="icon-inline"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($me['role'] === 'siswa'): ?>
        <div class="course-card-footer">
          <form method="post" action="<?= BASE_URL ?>/umum/kursus.php">
            <?= csrf_field() ?>
            <input type="hidden" name="material_id" value="<?= (int)$m['id'] ?>">
            <?php if ($isEnrolled): ?>
              <input type="hidden" name="action" value="unenroll">
              <button type="submit" class="btn btn-outline btn-sm btn-block">Batalkan Pendaftaran</button>
            <?php else: ?>
              <input type="hidden" name="action" value="enroll">
              <button type="submit" class="btn btn-primary btn-sm btn-block">＋ Ikuti Materi Ini</button>
            <?php endif; ?>
          </form>
        </div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>

  <?php if (!$materials): ?>
    <div class="empty-state">Belum ada materi pembelajaran yang ditambahkan.</div>
  <?php endif; ?>
</div>

<!-- MODAL OVERLAY: TAMBAH MATERI BARU (GURU) -->
<?php if ($me['role'] === 'guru'): ?>
<div id="materiModal" class="modal-overlay <?= (!empty($error_modal) || ($_GET['action'] ?? '') === 'create') ? 'is-open' : '' ?>" role="dialog" aria-modal="true">
  <div class="modal-card">
    <div class="modal-header">
      <div>
        <p class="eyebrow" style="margin-bottom: 2px;">MODUL BELAJAR</p>
        <h2>Tambah Materi Baru</h2>
      </div>
      <button type="button" class="modal-close" data-close="modal" aria-label="Tutup">&times;</button>
    </div>

    <form method="post" action="<?= BASE_URL ?>/umum/kursus.php" class="modal-body stack-form">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="create_material">

      <?php if (!empty($error_modal)): ?>
        <div class="alert" style="margin: 0 0 10px;"><?= h($error_modal) ?></div>
      <?php endif; ?>

      <label>
        Judul Materi
        <input class="field" name="judul" value="<?= h($_POST['judul'] ?? '') ?>" required placeholder="Contoh: Dasar HTML5 & Semantik Web">
      </label>

      <label>
        Kategori Pembelajaran
        <select class="field" name="kategori" required>
          <option value="">Pilih kategori...</option>
          <option <?= (($_POST['kategori'] ?? '') === 'Pengembangan Web') ? 'selected' : '' ?>>Pengembangan Web</option>
          <option <?= (($_POST['kategori'] ?? '') === 'Basis Data') ? 'selected' : '' ?>>Basis Data</option>
          <option <?= (($_POST['kategori'] ?? '') === 'Desain UI/UX') ? 'selected' : '' ?>>Desain UI/UX</option>
          <option <?= (($_POST['kategori'] ?? '') === 'Umum') ? 'selected' : '' ?>>Umum</option>
        </select>
      </label>

      <label>
        Deskripsi Ringkas
        <textarea class="field textarea" name="deskripsi" required placeholder="Jelaskan ringkasan materi dan target pemahaman siswa..."><?= h($_POST['deskripsi'] ?? '') ?></textarea>
      </label>

      <label>
        Link Bahan Belajar Eksternal (Opsional)
        <input class="field" type="url" name="file_url" value="<?= h($_POST['file_url'] ?? '') ?>" placeholder="https://example.com/modul-pembelajaran">
      </label>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Terbitkan Materi</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../partials/footer.php'; ?>
