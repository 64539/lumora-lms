<?php
// guru/nilai.php
// Redirect backward-compatible ke Tab Penilaian & Jawaban Siswa di Kuis & Evaluasi (umum/kuis.php)
require_once __DIR__ . '/../includes/app.php';
require_role('guru');

header('Location: ' . BASE_URL . '/umum/kuis.php?tab=nilai');
exit;
