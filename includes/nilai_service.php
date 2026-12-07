<?php
// includes/nilai_service.php

function nilai_get_attempts_for_teacher(int $teacher_id, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("
        SELECT a.*, u.nama AS siswa, u.email AS email_siswa, q.judul AS kuis, q.tipe, q.pertanyaan
        FROM quiz_attempts a
        JOIN users u ON u.id = a.user_id
        JOIN quizzes q ON q.id = a.quiz_id
        WHERE q.teacher_id = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$teacher_id]);
    return $stmt->fetchAll();
}

function nilai_get_attempts_for_teacher_filtered(int $teacher_id, ?int $quiz_id = null, ?string $status = null, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    
    $sql = "
        SELECT a.*, u.nama AS siswa, u.email AS email_siswa, q.judul AS kuis, q.tipe, q.pertanyaan
        FROM quiz_attempts a
        JOIN users u ON u.id = a.user_id
        JOIN quizzes q ON q.id = a.quiz_id
        WHERE q.teacher_id = ?
    ";
    $params = [$teacher_id];

    if ($quiz_id !== null && $quiz_id > 0) {
        $sql .= " AND a.quiz_id = ?";
        $params[] = $quiz_id;
    }

    if ($status === 'pending') {
        $sql .= " AND a.score IS NULL";
    } elseif ($status === 'graded') {
        $sql .= " AND a.score IS NOT NULL";
    }

    $sql .= " ORDER BY (a.score IS NULL) DESC, a.created_at DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function nilai_get_pending_essays_for_teacher(int $teacher_id, int $limit = 5, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("
        SELECT a.*, u.nama AS siswa, u.email AS email_siswa, q.judul AS kuis, q.pertanyaan
        FROM quiz_attempts a
        JOIN users u ON u.id = a.user_id
        JOIN quizzes q ON q.id = a.quiz_id
        WHERE q.teacher_id = ? AND a.score IS NULL AND q.tipe = 'essay'
        ORDER BY a.created_at DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $teacher_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function nilai_count_pending_for_teacher(int $teacher_id, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("
        SELECT COUNT(a.id)
        FROM quiz_attempts a
        JOIN quizzes q ON q.id = a.quiz_id
        WHERE q.teacher_id = ? AND a.score IS NULL AND q.tipe = 'essay'
    ");
    $stmt->execute([$teacher_id]);
    return (int)$stmt->fetchColumn();
}

function nilai_update_score(int $attempt_id, int $teacher_id, float $score, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];

    try {
        // Validasi apakah attempt ini terkait kuis yang dimiliki guru yang bersangkutan
        $stmt = $db->prepare("
            SELECT a.id, u.nama AS siswa, q.judul AS kuis
            FROM quiz_attempts a
            JOIN quizzes q ON q.id = a.quiz_id
            JOIN users u ON u.id = a.user_id
            WHERE a.id = ? AND q.teacher_id = ?
        ");
        $stmt->execute([$attempt_id, $teacher_id]);
        $attempt = $stmt->fetch();

        if (!$attempt) {
            return ['success' => false, 'message' => 'Data pengerjaan kuis tidak ditemukan atau bukan milik kuis Anda.'];
        }

        $upd = $db->prepare("UPDATE quiz_attempts SET score = ? WHERE id = ?");
        $upd->execute([$score, $attempt_id]);

        return [
            'success' => true,
            'message' => "Nilai untuk " . h($attempt['siswa']) . " pada '" . h($attempt['kuis']) . "' berhasil diperbarui menjadi {$score}."
        ];
    } catch (\PDOException $e) {
        error_log('nilai_update_score error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Gagal memperbarui nilai pada database. Silakan coba beberapa saat lagi.'];
    }
}

function nilai_get_leaderboard(?string $kategori = null, ?int $materialId = null, int $limit = 10, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];

    $whereClauses = ["a.score IS NOT NULL"];
    $params = [];

    if (!empty($kategori) && $kategori !== 'Semua') {
        $whereClauses[] = "m.kategori = ?";
        $params[] = $kategori;
    }

    if (!empty($materialId) && $materialId > 0) {
        $whereClauses[] = "q.material_id = ?";
        $params[] = $materialId;
    }

    $whereSql = implode(' AND ', $whereClauses);

    // Struktur 3 tingkat agar patuh ONLY_FULL_GROUP_BY (SQLSTATE[42000] 1055):
    //   best => MAX(score) per (user_id, quiz_id)
    //   stat => agregasi nilai per user_id (GROUP BY hanya pada kolom user_id,
    //           kolom non-agregat lain tidak ikut di-SELECT)
    //   luar => tidak ada GROUP BY sama sekali, hanya join ke users
    $sql = "
        SELECT
            u.id,
            u.nama,
            COALESCE(stat.nilai, 0)         AS nilai,
            COALESCE(stat.total_quizzes, 0) AS total_quizzes,
            COALESCE(stat.total, 0)         AS total
        FROM users u
        INNER JOIN (
            SELECT
                best.user_id,
                ROUND(AVG(best.best_score), 1) AS nilai,
                COUNT(best.quiz_id)            AS total_quizzes,
                SUM(best.attempt_count)        AS total
            FROM (
                SELECT
                    a.user_id,
                    a.quiz_id,
                    MAX(a.score) AS best_score,
                    COUNT(a.id)  AS attempt_count
                FROM quiz_attempts a
                INNER JOIN quizzes q ON q.id = a.quiz_id
                LEFT JOIN materials m ON m.id = q.material_id
                WHERE {$whereSql}
                GROUP BY a.user_id, a.quiz_id
            ) best
            GROUP BY best.user_id
        ) stat ON stat.user_id = u.id
        WHERE u.role = 'siswa'
        ORDER BY nilai DESC, total_quizzes DESC, total DESC
        LIMIT ?
    ";

    $stmt = $db->prepare($sql);
    $idx = 1;
    foreach ($params as $p) {
        $stmt->bindValue($idx++, $p);
    }
    $stmt->bindValue($idx, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function nilai_get_student_average(int $user_id, ?PDO $pdo = null): float {
    $db = $pdo ?? $GLOBALS['pdo'];
    // Aman ONLY_FULL_GROUP_BY: kolom non-agregat (quiz_id) ada di GROUP BY dan
    // agregasi luar hanya memakai AVG() tanpa kolom tambahan.
    $stmt = $db->prepare("
        SELECT COALESCE(AVG(best_score), 0)
        FROM (
            SELECT MAX(score) AS best_score
            FROM quiz_attempts
            WHERE user_id = ? AND score IS NOT NULL
            GROUP BY quiz_id
        ) t
    ");
    $stmt->execute([$user_id]);
    return round((float)$stmt->fetchColumn(), 1);
}

function nilai_get_student_attempt_count(int $user_id, ?PDO $pdo = null): int {
    $db = $pdo ?? $GLOBALS['pdo'];
    $stmt = $db->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

function nilai_get_weekly_progress(int $user_id, int $target = 5, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    try {
        $stmt = $db->prepare("
            SELECT COUNT(DISTINCT quiz_id) 
            FROM quiz_attempts 
            WHERE user_id = ? AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)
        ");
        $stmt->execute([$user_id]);
        $done = (int)$stmt->fetchColumn();
        $target = max(1, $target);
        $percentage = min(100, (int)round(($done / $target) * 100));

        return [
            'done'       => $done,
            'target'     => $target,
            'percentage' => $percentage
        ];
    } catch (\PDOException $e) {
        error_log('nilai_get_weekly_progress error: ' . $e->getMessage());
        return ['done' => 0, 'target' => $target, 'percentage' => 0];
    }
}

function nilai_get_streak_data(int $user_id, ?PDO $pdo = null): array {
    $db = $pdo ?? $GLOBALS['pdo'];
    try {
        // Ambil tanggal unik pengerjaan kuis berurutan dari yang terbaru
        $stmt = $db->prepare("
            SELECT DISTINCT DATE(created_at) AS act_date 
            FROM quiz_attempts 
            WHERE user_id = ? 
            ORDER BY act_date DESC
        ");
        $stmt->execute([$user_id]);
        $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $streak = 0;
        if (!empty($dates)) {
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));

            // Streak aktif jika ada aktivitas hari ini atau kemarin
            $firstDate = $dates[0];
            if ($firstDate === $today || $firstDate === $yesterday) {
                $expected = $firstDate;
                foreach ($dates as $d) {
                    if ($d === $expected) {
                        $streak++;
                        $expected = date('Y-m-d', strtotime($expected . ' -1 day'));
                    } else {
                        break;
                    }
                }
            }
        }

        // Ambil hari aktif dalam minggu ini (0=Senin, 1=Selasa, ..., 6=Minggu)
        $stmtWeek = $db->prepare("
            SELECT DISTINCT WEEKDAY(created_at) AS wday 
            FROM quiz_attempts 
            WHERE user_id = ? AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)
        ");
        $stmtWeek->execute([$user_id]);
        $activeWdays = $stmtWeek->fetchAll(PDO::FETCH_COLUMN);
        $weekStatus = [];
        for ($i = 0; $i < 7; $i++) {
            $weekStatus[$i] = in_array($i, $activeWdays, false);
        }

        return [
            'streak'      => $streak,
            'week_status' => $weekStatus // index 0 (Senin) .. 6 (Minggu)
        ];
    } catch (\PDOException $e) {
        error_log('nilai_get_streak_data error: ' . $e->getMessage());
        return [
            'streak'      => 0,
            'week_status' => array_fill(0, 7, false)
        ];
    }
}
