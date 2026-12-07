<?php
require_once __DIR__ . '/../includes/app.php';
require_role('siswa');

// Parameter filter
$kategori   = trim($_GET['kategori'] ?? '');
$materialId = isset($_GET['material_id']) && is_numeric($_GET['material_id']) && (int)$_GET['material_id'] > 0 
                ? (int)$_GET['material_id'] 
                : null;

if ($kategori === '' || $kategori === 'Semua') {
    $kategoriFilter = null;
} else {
    $kategoriFilter = $kategori;
}

// Mengambil leaderboard melalui Service Layer dengan filter kustom
$leaders      = nilai_get_leaderboard($kategoriFilter, $materialId, 10);
$allMaterials = materi_get_all();

$categories = ['Semua', 'Pengembangan Web', 'Basis Data', 'Desain UI/UX'];

// Detail materi terpilih jika ada filter spesifik
$selectedMaterial = $materialId ? materi_get_by_id($materialId) : null;

$pageTitle = 'Peringkat Siswa';
require __DIR__ . '/../partials/header.php';
?>
<div class="welcome-row">
  <div>
    <p class="eyebrow">APRESIASI BELAJAR</p>
    <h1>Peringkat prestasi siswa</h1>
    <p class="muted">
      <?php if ($selectedMaterial): ?>
        Menampilkan peringkat terbaik siswa khusus untuk materi <strong><?= h($selectedMaterial['judul']) ?></strong>.
      <?php elseif ($kategoriFilter): ?>
        Menampilkan peringkat terbaik siswa pada kategori <strong><?= h($kategoriFilter) ?></strong>.
      <?php else: ?>
        Peringkat dihitung berdasarkan rata-rata skor terbaik dari seluruh kuis yang telah dinilai.
      <?php endif; ?>
    </p>
  </div>
  <span class="date-chip">Papan Peringkat Prestasi</span>
</div>

<!-- CATEGORY FILTER PILLS -->
<div class="cat-filter-group">
  <?php foreach ($categories as $cat): ?>
    <?php 
      $isActive = ($cat === 'Semua' && (empty($kategori) || $kategori === 'Semua')) || ($kategori === $cat);
      $catUrl = BASE_URL . '/siswa/peringkat.php?kategori=' . urlencode($cat);
    ?>
    <a href="<?= $catUrl ?>" class="cat-filter-btn <?= $isActive ? 'active' : '' ?>">
      <?= h($cat) ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- MATERIAL SELECT DROPDOWN -->
<div class="filter-bar" style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
  <form method="get" action="<?= BASE_URL ?>/siswa/peringkat.php" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
    <input type="hidden" name="kategori" value="<?= h($kategori ?: 'Semua') ?>">
    <label for="filterMaterial" style="font-size: 13px; font-weight: 700; color: var(--ink);">Filter Materi:</label>
    <select id="filterMaterial" name="material_id" class="filter-select" onchange="this.form.submit()">
      <option value="">Semua Materi (<?= h($kategori ?: 'Semua') ?>)</option>
      <?php foreach ($allMaterials as $m): ?>
        <?php if (empty($kategoriFilter) || $m['kategori'] === $kategoriFilter): ?>
          <option value="<?= (int)$m['id'] ?>" <?= ($materialId === (int)$m['id']) ? 'selected' : '' ?>>
            <?= h($m['judul']) ?> (<?= h($m['kategori']) ?>)
          </option>
        <?php endif; ?>
      <?php endforeach; ?>
    </select>
  </form>

  <?php if (($kategori && $kategori !== 'Semua') || $materialId): ?>
    <a href="<?= BASE_URL ?>/siswa/peringkat.php" class="resource-link" style="font-size: 13px; font-weight: 600;">✕ Reset Semua Filter</a>
  <?php endif; ?>
</div>

<div class="leaderboard-layout">
  <?php if (!empty($leaders)): ?>
    <section class="podium">
      <?php foreach (array_slice($leaders, 0, 3) as $i => $l): ?>
        <article class="podium-person place-<?= $i + 1 ?>">
          <div class="podium-avatar"><?= strtoupper(substr($l['nama'], 0, 1)) ?></div>
          <strong><?= h($l['nama']) ?></strong>
          <small><?= round((float)$l['nilai'], 1) ?> poin</small>
          <div class="podium-block"><?= $i + 1 ?></div>
        </article>
      <?php endforeach; ?>
    </section>

    <section class="panel ranking-panel">
      <h2>Daftar peringkat teratas</h2>
      <?php foreach ($leaders as $i => $l): ?>
        <div class="rank-row">
          <span class="rank-number"><?= $i + 1 ?></span>
          <span class="rank-avatar avatar"><?= strtoupper(substr($l['nama'], 0, 1)) ?></span>
          <div style="flex: 1; min-width: 0;">
            <strong style="display: block; font-size: 14px;"><?= h($l['nama']) ?></strong>
            <small class="muted" style="font-size: 11px;"><?= (int)$l['total_quizzes'] ?> kuis diselesaikan (<?= (int)$l['total'] ?> attempt)</small>
          </div>
          <span class="rank-score"><?= round((float)$l['nilai'], 1) ?> poin</span>
        </div>
      <?php endforeach; ?>
    </section>
  <?php else: ?>
    <div class="empty-state" style="grid-column: 1 / -1; width: 100%;">
      Belum ada data nilai kuis yang sesuai dengan filter kategori atau materi yang dipilih.
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
