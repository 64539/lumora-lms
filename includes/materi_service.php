<?php
// includes/materi_service.php

function materi_get_all(?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->query("
        SELECT m.*, u.nama AS teacher 
        FROM materials m 
        JOIN users u ON u.id = m.teacher_id 
        ORDER BY m.created_at DESC
    ");
    return $stmt->fetchAll();
}

function materi_get_latest(int $limit = 3, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("
        SELECT m.*, u.nama AS teacher 
        FROM materials m 
        JOIN users u ON u.id = m.teacher_id 
        ORDER BY m.created_at DESC 
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function materi_get_by_id(int $id, ?PDO $pdo = null): ?array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("SELECT * FROM materials WHERE id = ?");
    $stmt->execute([$id]);
    $mat = $stmt->fetch();
    return $mat ?: null;
}

function materi_create(int $teacher_id, string $judul, string $kategori, string $deskripsi, ?string $file_url, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    try {
        $stmt = $db->prepare("INSERT INTO materials(teacher_id, judul, kategori, deskripsi, file_url) VALUES(?, ?, ?, ?, ?)");
        $stmt->execute([$teacher_id, $judul, $kategori, $deskripsi, $file_url]);
        return (int)$db->lastInsertId();
    } catch (\PDOException $e) {
        error_log("Error in materi_create: " . $e->getMessage());
        return 0;
    }
}

function materi_count(?int $teacher_id = null, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    if ($teacher_id !== null) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM materials WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
    } else {
        $stmt = $db->query("SELECT COUNT(*) FROM materials");
    }
    return (int)$stmt->fetchColumn();
}
