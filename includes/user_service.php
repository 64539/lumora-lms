<?php
// includes/user_service.php

function user_get_by_email(string $email, ?PDO $pdo = null): ?array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare('SELECT id, nama, email, password, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function user_count_by_role(string $role, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare('SELECT COUNT(*) FROM users WHERE role = ?');
    $stmt->execute([$role]);
    return (int)$stmt->fetchColumn();
}
