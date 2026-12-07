<?php
require_once __DIR__ . '/config/auth.php';
require_login();
$user = current_user();
header('Location: ' . BASE_URL . ($user['role'] === 'guru' ? '/guru/guru.php' : '/siswa/siswa.php'));
exit;
