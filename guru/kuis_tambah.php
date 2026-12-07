<?php
// guru/kuis_tambah.php
// Redirect backward-compatible ke Modal Buat Kuis di Kuis & Evaluasi (umum/kuis.php)
require_once __DIR__ . '/../includes/app.php';
require_role('guru');

header('Location: ' . BASE_URL . '/umum/kuis.php?action=create');
exit;
