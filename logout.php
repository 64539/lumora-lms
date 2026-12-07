<?php
require_once __DIR__ . '/includes/app.php';

logout_user();

header('Location: ' . BASE_URL . '/login.php');
exit;
