<?php
// includes/kuis_service.php

function kuis_get_all(?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->query("
        SELECT q.*, u.nama AS teacher, m.judul AS materi_judul, m.kategori AS materi_kategori
        FROM quizzes q 
        JOIN users u ON u.id = q.teacher_id 
        LEFT JOIN materials m ON m.id = q.material_id
        ORDER BY q.created_at DESC
    ");
    return $stmt->fetchAll();
}

/**
 * Daftar kuis milik guru beserta statistik pengerjaan.
 *
 * Catatan ONLY_FULL_GROUP_BY: seluruh agregasi (COUNT/SUM) dipindahkan ke
 * subquery yang di-LEFT JOIN, sehingga query utama TIDAK memakai GROUP BY dan
 * aman pada MySQL 8 / MariaDB / TiDB Cloud yang mengaktifkan
 * sql_mode=ONLY_FULL_GROUP_BY (error SQLSTATE[42000] 1055).
 */
function kuis_get_by_teacher_with_stats(int $teacher_id, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("
        SELECT q.*, u.nama AS teacher,
               m.judul AS materi_judul, m.kategori AS materi_kategori,
               COALESCE(st.total_attempts, 0) AS total_attempts,
               COALESCE(st.total_students, 0) AS total_students,
               CASE WHEN q.tipe = 'essay' THEN COALESCE(st.pending_attempts, 0) ELSE 0 END AS pending_essays
        FROM quizzes q
        JOIN users u ON u.id = q.teacher_id
        LEFT JOIN materials m ON m.id = q.material_id
        LEFT JOIN (
            SELECT quiz_id,
                   COUNT(id) AS total_attempts,
                   COUNT(DISTINCT user_id) AS total_students,
                   SUM(CASE WHEN score IS NULL THEN 1 ELSE 0 END) AS pending_attempts
            FROM quiz_attempts
            GROUP BY quiz_id
        ) st ON st.quiz_id = q.id
        WHERE q.teacher_id = ?
        ORDER BY q.created_at DESC
    ");
    $stmt->execute([$teacher_id]);
    return $stmt->fetchAll();
}

function kuis_get_by_id(int $id, ?PDO $pdo = null): ?array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("
        SELECT q.*, u.nama AS teacher, m.judul AS materi_judul, m.kategori AS materi_kategori
        FROM quizzes q
        JOIN users u ON u.id = q.teacher_id
        LEFT JOIN materials m ON m.id = q.material_id
        WHERE q.id = ?
    ");
    $stmt->execute([$id]);
    $quiz = $stmt->fetch();
    return $quiz ?: null;
}

function kuis_create(int $teacher_id, string $judul, string $deskripsi, string $tipe, string $pertanyaan, ?array $opsi, ?string $kunci, ?int $material_id = null, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    $opsiJson = ($tipe === 'pg' && $opsi) ? json_encode(array_values($opsi), JSON_UNESCAPED_UNICODE) : null;
    $kunciVal = ($tipe === 'pg') ? $kunci : null;
    $matId    = ($material_id && $material_id > 0) ? $material_id : null;

    try {
        $stmt = $db->prepare("INSERT INTO quizzes(teacher_id, material_id, judul, deskripsi, tipe, pertanyaan, opsi, kunci) VALUES(?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$teacher_id, $matId, $judul, $deskripsi, $tipe, $pertanyaan, $opsiJson, $kunciVal]);
        return (int)$db->lastInsertId();
    } catch (\PDOException $e) {
        error_log("Error in kuis_create: " . $e->getMessage());
        return 0;
    }
}

function kuis_count(?int $teacher_id = null, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    if ($teacher_id !== null) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM quizzes WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
    } else {
        $stmt = $db->query("SELECT COUNT(*) FROM quizzes");
    }
    return (int)$stmt->fetchColumn();
}

function kuis_get_attempts_by_user(int $user_id, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("SELECT quiz_id, score FROM quiz_attempts WHERE user_id = ? ORDER BY created_at ASC");
    $stmt->execute([$user_id]);
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[$row['quiz_id']] = $row['score'];
    }
    return $result;
}

function kuis_get_last_attempt(int $quiz_id, int $user_id, ?PDO $pdo = null): ?array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("SELECT * FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$quiz_id, $user_id]);
    $attempt = $stmt->fetch();
    return $attempt ?: null;
}

function kuis_submit_attempt(int $quiz_id, int $user_id, string $answer, ?float $score, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    try {
        $stmt = $db->prepare("INSERT INTO quiz_attempts(quiz_id, user_id, answer, score) VALUES(?, ?, ?, ?)");
        $stmt->execute([$quiz_id, $user_id, $answer, $score]);
        return (int)$db->lastInsertId();
    } catch (\PDOException $e) {
        error_log("Error in kuis_submit_attempt: " . $e->getMessage());
        return 0;
    }
}
