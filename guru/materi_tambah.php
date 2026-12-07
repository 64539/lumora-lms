<?php
// guru/materi_tambah.php
// Redirect backward-compatible ke Modal Tambah Materi di Manajemen Materi (umum/kursus.php)
require_once __DIR__ . '/../includes/app.php';
require_role('guru');

header('Location: ' . BASE_URL . '/umum/kursus.php?action=create');
exit;
