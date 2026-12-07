<?php
// seed.php — Lumora data seeder (idempoten).
// -----------------------------------------------------------------------------
// Dapat dijalankan melalui:
//   • CLI   : php seed.php                         (tanpa syarat tambahan)
//   • Web   : /seed.php?key=lumora2026             (mis. di Vercel)
//
// Eksekusi non-CLI (web) WAJIB menyertakan parameter query yang cocok dengan
// kunci di bawah. Bila tidak cocok, permintaan ditolak dengan HTTP 403 sebelum
// koneksi database dibuka, sehingga tidak ada sumber daya terpakai.
// -----------------------------------------------------------------------------
$seedKey = 'lumora2026';

if (PHP_SAPI !== 'cli') {
    // Output berupa teks polos agar log seeding terbaca rapi di browser.
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    $providedKey = isset($_GET['key']) && is_string($_GET['key']) ? $_GET['key'] : '';

    if (!hash_equals($seedKey, $providedKey)) {
        http_response_code(403);
        echo "403 Forbidden — seeding hanya dapat dijalankan melalui CLI,\n";
        echo "atau via web dengan parameter query ?key=... yang valid.\n";
        exit;
    }
}

require_once __DIR__ . '/config/config.php';

echo "=== MEMULAI SEEDING DATA REALISTIS LUMORA ===\n";

// ---------------------------------------------------------
// 0. PASTIKAN SKEMA DATABASE TERSEDIA (DDL IDEMPOTEN)
//    Seeding harus tetap berjalan pada database yang masih kosong
//    (mis. TiDB Cloud Serverless / Aiven yang baru dibuat), sehingga
//    seluruh tabel dibuat lebih dulu dengan CREATE TABLE IF NOT EXISTS.
//    Definisi kolom, tipe, index, dan Foreign Key identik dengan database.sql.
// ---------------------------------------------------------

/**
 * Cek keberadaan tabel pada database yang sedang dipakai koneksi.
 */
function seed_table_exists(PDO $pdo, string $table): bool
{
    try {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
        );
        $stmt->execute([$table]);

        return (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        // Fallback bila information_schema dibatasi oleh provider.
        $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));

        return $stmt !== false && $stmt->fetchColumn() !== false;
    }
}

// Urutan penting: tabel induk harus dibuat sebelum tabel yang memiliki Foreign Key.
$schemaStatements = [
    'users' => <<<'SQL'
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('siswa','guru') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,

    'materials' => <<<'SQL'
CREATE TABLE IF NOT EXISTS materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  judul VARCHAR(180) NOT NULL,
  kategori VARCHAR(80) NOT NULL,
  deskripsi TEXT NOT NULL,
  file_url VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,

    'quizzes' => <<<'SQL'
CREATE TABLE IF NOT EXISTS quizzes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  material_id INT NULL,
  judul VARCHAR(180) NOT NULL,
  deskripsi TEXT NOT NULL,
  tipe ENUM('essay','pg') NOT NULL DEFAULT 'essay',
  pertanyaan TEXT NOT NULL,
  opsi JSON NULL,
  kunci VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,

    'enrollments' => <<<'SQL'
CREATE TABLE IF NOT EXISTS enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  material_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_enrollment(user_id, material_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,

    'quiz_attempts' => <<<'SQL'
CREATE TABLE IF NOT EXISTS quiz_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  user_id INT NOT NULL,
  answer TEXT NOT NULL,
  score DECIMAL(5,2) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,

    'sessions' => <<<'SQL'
CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(128) NOT NULL PRIMARY KEY,
  data MEDIUMTEXT NOT NULL,
  timestamp INT UNSIGNED NOT NULL,
  KEY idx_sessions_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];

$createdTables = [];
$existingTables = [];

foreach ($schemaStatements as $tableName => $ddl) {
    if (seed_table_exists($pdo, $tableName)) {
        $existingTables[] = $tableName;
        echo "• Tabel `{$tableName}` sudah ada — DDL dilewati.\n";
        continue;
    }

    try {
        // IF NOT EXISTS tetap dipakai untuk mengantisipasi dua proses seeding paralel.
        $pdo->exec($ddl);
        $createdTables[] = $tableName;
        echo "✓ Tabel `{$tableName}` dibuat (CREATE TABLE IF NOT EXISTS).\n";
    } catch (PDOException $e) {
        echo "✗ Gagal membuat tabel `{$tableName}`: " . $e->getMessage() . "\n";
        echo "  Pastikan user database memiliki izin CREATE/ALTER pada database ini,\n";
        echo "  atau impor database.sql secara manual lalu jalankan ulang seed.php.\n";
        exit(1);
    }
}

if ($createdTables === []) {
    echo '✓ Skema lengkap: ' . count($existingTables) . " tabel sudah ada, tidak ada DDL yang dijalankan.\n";
} else {
    echo '✓ Skema disiapkan: ' . count($createdTables) . ' tabel dibuat (' . implode(', ', $createdTables)
        . '), ' . count($existingTables) . " tabel sudah ada.\n";
}

// ---------------------------------------------------------
// 1. SEED PENGGUNA (GURU & SISWA)
// ---------------------------------------------------------
$usersData = [
    // Guru (Minimal 2 Guru + Akun Demo Guru)
    [
        'nama'     => 'Guru Demo',
        'email'    => 'guru@lumora.id',
        'password' => 'guru123',
        'role'     => 'guru',
    ],
    [
        'nama'     => 'Budi Santoso, M.Kom',
        'email'    => 'budi.guru@lumora.id',
        'password' => 'guru123',
        'role'     => 'guru',
    ],
    [
        'nama'     => 'Siti Rahmawati, S.Kom',
        'email'    => 'siti.guru@lumora.id',
        'password' => 'guru123',
        'role'     => 'guru',
    ],
    // Siswa (Minimal 5 Siswa + Akun Demo Siswa)
    [
        'nama'     => 'Siswa Demo',
        'email'    => 'siswa@lumora.id',
        'password' => 'siswa123',
        'role'     => 'siswa',
    ],
    [
        'nama'     => 'Ahmad Fauzi',
        'email'    => 'ahmad.siswa@lumora.id',
        'password' => 'siswa123',
        'role'     => 'siswa',
    ],
    [
        'nama'     => 'Rina Maharani',
        'email'    => 'rina.siswa@lumora.id',
        'password' => 'siswa123',
        'role'     => 'siswa',
    ],
    [
        'nama'     => 'Dimas Pratama',
        'email'    => 'dimas.siswa@lumora.id',
        'password' => 'siswa123',
        'role'     => 'siswa',
    ],
    [
        'nama'     => 'Nadia Putri',
        'email'    => 'nadia.siswa@lumora.id',
        'password' => 'siswa123',
        'role'     => 'siswa',
    ],
    [
        'nama'     => 'Bintang Ramadhan',
        'email'    => 'bintang.siswa@lumora.id',
        'password' => 'siswa123',
        'role'     => 'siswa',
    ],
];

$userMap = []; // email => user_id

foreach ($usersData as $u) {
    $chk = $pdo->prepare("SELECT id, password FROM users WHERE email = ?");
    $chk->execute([$u['email']]);
    $existing = $chk->fetch();

    if ($existing) {
        $userMap[$u['email']] = (int)$existing['id'];
        // Pastikan password berupa hash bcrypt valid
        if (!password_verify($u['password'], $existing['password'])) {
            $upd = $pdo->prepare("UPDATE users SET password = ?, nama = ?, role = ? WHERE id = ?");
            $upd->execute([password_hash($u['password'], PASSWORD_DEFAULT), $u['nama'], $u['role'], $existing['id']]);
        }
    } else {
        $ins = $pdo->prepare("INSERT INTO users(nama, email, password, role) VALUES(?, ?, ?, ?)");
        $ins->execute([$u['nama'], $u['email'], password_hash($u['password'], PASSWORD_DEFAULT), $u['role']]);
        $userMap[$u['email']] = (int)$pdo->lastInsertId();
    }
}
echo "✓ " . count($userMap) . " Pengguna (Guru & Siswa) berhasil disinkronkan.\n";

// ---------------------------------------------------------
// 2. SEED MATERI PEMBELAJARAN (MINIMAL 4-6 MATERI)
// ---------------------------------------------------------
$materialsData = [
    [
        'teacher_email' => 'budi.guru@lumora.id',
        'judul'         => 'Pengenalan HTML5 & Struktur Semantik Web',
        'kategori'      => 'Pengembangan Web',
        'deskripsi'     => 'Mempelajari struktur dokumen HTML5 modern, tag semantik (header, nav, main, article, section, footer), dan aksesibilitas web.',
        'file_url'      => 'https://developer.mozilla.org/id/docs/Learn/HTML',
    ],
    [
        'teacher_email' => 'siti.guru@lumora.id',
        'judul'         => 'Modern CSS: Flexbox & CSS Grid Mastery',
        'kategori'      => 'Pengembangan Web',
        'deskripsi'     => 'Teknik merancang tata letak web responsif tingkat lanjut menggunakan Flexbox satu dimensi dan CSS Grid dua dimensi tanpa framework.',
        'file_url'      => 'https://css-tricks.com/snippets/css/a-guide-to-flexbox/',
    ],
    [
        'teacher_email' => 'budi.guru@lumora.id',
        'judul'         => 'Perancangan Database Relasional & Normalisasi',
        'kategori'      => 'Basis Data',
        'deskripsi'     => 'Konsep fundamental normalisasi (1NF sampai 3NF), relasi tabel (One-to-One, One-to-Many, Many-to-Many), dan integritas referensial Foreign Key.',
        'file_url'      => null,
    ],
    [
        'teacher_email' => 'siti.guru@lumora.id',
        'judul'         => 'Prinsip Desain UI/UX & Design System',
        'kategori'      => 'Desain UI/UX',
        'deskripsi'     => 'Panduan merancang antarmuka pengguna berbasis visual hierarchy, tipografi, konsistensi warna, dan penerapan design token pada antarmuka modern.',
        'file_url'      => 'https://www.nngroup.com/articles/ten-usability-heuristics/',
    ],
    [
        'teacher_email' => 'budi.guru@lumora.id',
        'judul'         => 'Optimasi Query SQL & Indexing MySQL',
        'kategori'      => 'Basis Data',
        'deskripsi'     => 'Strategi menulis query performa tinggi dengan klausa EXPLAIN, pemilihan index B-Tree yang tepat, serta pencegahan Table Scan pada tabel berskala besar.',
        'file_url'      => null,
    ],
    [
        'teacher_email' => 'siti.guru@lumora.id',
        'judul'         => 'Prototyping & Usability Testing Interaktif',
        'kategori'      => 'Desain UI/UX',
        'deskripsi'     => 'Langkah praktis menyusun skenario usability testing, pembuatan wireframe interaktif, dan analisis metrik kepuasan pengguna (System Usability Scale).',
        'file_url'      => null,
    ],
];

$materialMap = []; // judul => material_id

foreach ($materialsData as $m) {
    $teacherId = $userMap[$m['teacher_email']] ?? null;
    if (!$teacherId) continue;

    $chk = $pdo->prepare("SELECT id FROM materials WHERE judul = ? AND teacher_id = ?");
    $chk->execute([$m['judul'], $teacherId]);
    $existingId = $chk->fetchColumn();

    if ($existingId) {
        $materialMap[$m['judul']] = (int)$existingId;
    } else {
        $ins = $pdo->prepare("INSERT INTO materials(teacher_id, judul, kategori, deskripsi, file_url) VALUES(?, ?, ?, ?, ?)");
        $ins->execute([$teacherId, $m['judul'], $m['kategori'], $m['deskripsi'], $m['file_url']]);
        $materialMap[$m['judul']] = (int)$pdo->lastInsertId();
    }
}
echo "✓ " . count($materialMap) . " Materi pembelajaran berhasil disinkronkan.\n";

// ---------------------------------------------------------
// 3. SEED KUIS (CAMPURAN PG & ESAI)
// ---------------------------------------------------------
$quizzesData = [
    [
        'teacher_email'  => 'budi.guru@lumora.id',
        'material_judul' => 'Pengenalan HTML5 & Struktur Semantik Web',
        'judul'          => 'Kuis Semantik HTML & Layout CSS',
        'deskripsi'      => 'Uji pemahaman dasar mengenai tag semantik HTML5 dan teknik layout web.',
        'tipe'           => 'pg',
        'pertanyaan'     => 'Elemen HTML5 manakah yang paling tepat digunakan untuk membungkus konten utama yang independen dan dapat didistribusikan ulang (seperti artikel berita atau posting blog)?',
        'opsi'           => ['A. <section>', 'B. <article>', 'C. <main>', 'D. <aside>'],
        'kunci'          => 'B. <article>',
    ],
    [
        'teacher_email'  => 'budi.guru@lumora.id',
        'material_judul' => 'Perancangan Database Relasional & Normalisasi',
        'judul'          => 'Kuis Perancangan Database Relasional',
        'deskripsi'      => 'Uji pemahaman seputar Foreign Key dan relasi tabel.',
        'tipe'           => 'pg',
        'pertanyaan'     => 'Pada relasi One-to-Many di database relasional, di tabel manakah letak Foreign Key yang tepat ditempatkan?',
        'opsi'           => ['A. Di tabel sisi One', 'B. Di tabel sisi Many', 'C. Di kedua tabel sekaligus', 'D. Di tabel junction terpisah'],
        'kunci'          => 'B. Di tabel sisi Many',
    ],
    [
        'teacher_email'  => 'siti.guru@lumora.id',
        'material_judul' => 'Prinsip Desain UI/UX & Design System',
        'judul'          => 'Kuis Teori Warna & Kontras Aksesibilitas',
        'deskripsi'      => 'Uji pemahaman seputar pedoman kontras WCAG dan aksesibilitas UI.',
        'tipe'           => 'pg',
        'pertanyaan'     => 'Menurut standar WCAG 2.1 level AA, berapakah rasio kontras minimum yang disyaratkan untuk teks ukuran normal (normal text) terhadap warna latarnya?',
        'opsi'           => ['A. 3:1', 'B. 4.5:1', 'C. 7:1', 'D. 2:1'],
        'kunci'          => 'B. 4.5:1',
    ],
    [
        'teacher_email'  => 'siti.guru@lumora.id',
        'material_judul' => 'Prototyping & Usability Testing Interaktif',
        'judul'          => 'Kuis Evaluasi Desain UI/UX (Heuristik Nielsen)',
        'deskripsi'      => 'Jawab dengan penjelasan analitis yang jelas berdasarkan 10 prinsip heuristik Jakob Nielsen.',
        'tipe'           => 'essay',
        'pertanyaan'     => 'Jelaskan prinsip "Visibility of System Status" dalam 10 prinsip heuristik Jakob Nielsen dan berikan 1 contoh konkret penerapannya pada aplikasi web pembelajaran!',
        'opsi'           => null,
        'kunci'          => null,
    ],
    [
        'teacher_email'  => 'budi.guru@lumora.id',
        'material_judul' => 'Optimasi Query SQL & Indexing MySQL',
        'judul'          => 'Analisis Arsitektur Database & ACID Transaksi',
        'deskripsi'      => 'Tuliskan pemahaman mendalam Anda mengenai sifat ACID pada sistem manajemen database relasional.',
        'tipe'           => 'essay',
        'pertanyaan'     => 'Jelaskan apa yang dimaksud dengan sifat Atomicity dan Isolation pada konsep ACID transaksi database MySQL, serta jelaskan mengapa keduanya sangat krusial dalam sistem transaksi!',
        'opsi'           => null,
        'kunci'          => null,
    ],
];

$quizMap = []; // judul => quiz_id

foreach ($quizzesData as $q) {
    $teacherId = $userMap[$q['teacher_email']] ?? null;
    if (!$teacherId) continue;

    $materialId = isset($q['material_judul']) ? ($materialMap[$q['material_judul']] ?? null) : null;

    $chk = $pdo->prepare("SELECT id FROM quizzes WHERE judul = ? AND teacher_id = ?");
    $chk->execute([$q['judul'], $teacherId]);
    $existingId = $chk->fetchColumn();

    $opsiJson = ($q['tipe'] === 'pg' && $q['opsi']) ? json_encode($q['opsi'], JSON_UNESCAPED_UNICODE) : null;
    $kunciVal = ($q['tipe'] === 'pg') ? $q['kunci'] : null;

    if ($existingId) {
        $upd = $pdo->prepare("UPDATE quizzes SET material_id = ?, deskripsi = ?, tipe = ?, pertanyaan = ?, opsi = ?, kunci = ? WHERE id = ?");
        $upd->execute([$materialId, $q['deskripsi'], $q['tipe'], $q['pertanyaan'], $opsiJson, $kunciVal, $existingId]);
        $quizMap[$q['judul']] = (int)$existingId;
    } else {
        $ins = $pdo->prepare("INSERT INTO quizzes(teacher_id, material_id, judul, deskripsi, tipe, pertanyaan, opsi, kunci) VALUES(?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$teacherId, $materialId, $q['judul'], $q['deskripsi'], $q['tipe'], $q['pertanyaan'], $opsiJson, $kunciVal]);
        $quizMap[$q['judul']] = (int)$pdo->lastInsertId();
    }
}
echo "✓ " . count($quizMap) . " Kuis (Pilihan Ganda & Esai) berhasil disinkronkan.\n";

// ---------------------------------------------------------
// 4. SEED ENROLLMENTS (PENDAFTARAN MATERI OLEH SISWA)
// ---------------------------------------------------------
$enrollmentsData = [
    ['ahmad.siswa@lumora.id', 'Pengenalan HTML5 & Struktur Semantik Web'],
    ['ahmad.siswa@lumora.id', 'Modern CSS: Flexbox & CSS Grid Mastery'],
    ['ahmad.siswa@lumora.id', 'Perancangan Database Relasional & Normalisasi'],
    ['rina.siswa@lumora.id',  'Modern CSS: Flexbox & CSS Grid Mastery'],
    ['rina.siswa@lumora.id',  'Prinsip Desain UI/UX & Design System'],
    ['rina.siswa@lumora.id',  'Prototyping & Usability Testing Interaktif'],
    ['dimas.siswa@lumora.id', 'Pengenalan HTML5 & Struktur Semantik Web'],
    ['dimas.siswa@lumora.id', 'Perancangan Database Relasional & Normalisasi'],
    ['dimas.siswa@lumora.id', 'Optimasi Query SQL & Indexing MySQL'],
    ['nadia.siswa@lumora.id', 'Perancangan Database Relasional & Normalisasi'],
    ['nadia.siswa@lumora.id', 'Prinsip Desain UI/UX & Design System'],
    ['bintang.siswa@lumora.id','Pengenalan HTML5 & Struktur Semantik Web'],
    ['bintang.siswa@lumora.id','Prinsip Desain UI/UX & Design System'],
    ['siswa@lumora.id',       'Pengenalan HTML5 & Struktur Semantik Web'],
    ['siswa@lumora.id',       'Modern CSS: Flexbox & CSS Grid Mastery'],
    ['siswa@lumora.id',       'Perancangan Database Relasional & Normalisasi'],
];

$enrolledCount = 0;
foreach ($enrollmentsData as $enr) {
    $userId = $userMap[$enr[0]] ?? null;
    $matId  = $materialMap[$enr[1]] ?? null;
    if ($userId && $matId) {
        $ins = $pdo->prepare("INSERT IGNORE INTO enrollments(user_id, material_id) VALUES(?, ?)");
        $ins->execute([$userId, $matId]);
        $enrolledCount++;
    }
}
echo "✓ " . $enrolledCount . " Relasi Enrollment siswa berhasil disinkronkan.\n";

// ---------------------------------------------------------
// 5. SEED QUIZ ATTEMPTS (PILIHAN GANDA & ESAI DINILAI/PENDING)
// ---------------------------------------------------------
$attemptsData = [
    // --- Attempt Kuis PG (Otomatis Dinilai: 100 atau 0) ---
    [
        'user_email' => 'ahmad.siswa@lumora.id',
        'quiz_judul' => 'Kuis Semantik HTML & Layout CSS',
        'answer'     => 'B. <article>',
        'score'      => 100.00,
    ],
    [
        'user_email' => 'ahmad.siswa@lumora.id',
        'quiz_judul' => 'Kuis Perancangan Database Relasional',
        'answer'     => 'B. Di tabel sisi Many',
        'score'      => 100.00,
    ],
    [
        'user_email' => 'rina.siswa@lumora.id',
        'quiz_judul' => 'Kuis Semantik HTML & Layout CSS',
        'answer'     => 'B. <article>',
        'score'      => 100.00,
    ],
    [
        'user_email' => 'rina.siswa@lumora.id',
        'quiz_judul' => 'Kuis Teori Warna & Kontras Aksesibilitas',
        'answer'     => 'B. 4.5:1',
        'score'      => 100.00,
    ],
    [
        'user_email' => 'dimas.siswa@lumora.id',
        'quiz_judul' => 'Kuis Perancangan Database Relasional',
        'answer'     => 'B. Di tabel sisi Many',
        'score'      => 100.00,
    ],
    [
        'user_email' => 'nadia.siswa@lumora.id',
        'quiz_judul' => 'Kuis Teori Warna & Kontras Aksesibilitas',
        'answer'     => 'B. 4.5:1',
        'score'      => 100.00,
    ],
    [
        'user_email' => 'bintang.siswa@lumora.id',
        'quiz_judul' => 'Kuis Semantik HTML & Layout CSS',
        'answer'     => 'A. <section>',
        'score'      => 0.00,
    ],
    [
        'user_email' => 'siswa@lumora.id',
        'quiz_judul' => 'Kuis Semantik HTML & Layout CSS',
        'answer'     => 'B. <article>',
        'score'      => 100.00,
    ],

    // --- Attempt Kuis Esai (Sudah Dinilai Manual oleh Guru) ---
    [
        'user_email' => 'ahmad.siswa@lumora.id',
        'quiz_judul' => 'Kuis Evaluasi Desain UI/UX (Heuristik Nielsen)',
        'answer'     => 'Visibility of system status adalah prinsip di mana sistem harus selalu menginformasikan status proses yang sedang berjalan kepada pengguna secara tepat waktu. Contohnya adalah indikator progress bar atau spinner animasi saat mengunggah tugas di Lumora.',
        'score'      => 95.00,
    ],
    [
        'user_email' => 'rina.siswa@lumora.id',
        'quiz_judul' => 'Kuis Evaluasi Desain UI/UX (Heuristik Nielsen)',
        'answer'     => 'Sistem harus transparan terhadap apa yang sedang terjadi. Contohnya memberikan konfirmasi visual atau notifikasi centang hijau ketika jawaban kuis berhasil terkirim ke server.',
        'score'      => 90.00,
    ],
    [
        'user_email' => 'dimas.siswa@lumora.id',
        'quiz_judul' => 'Analisis Arsitektur Database & ACID Transaksi',
        'answer'     => 'Atomicity memastikan bahwa seluruh pernyataan SQL dalam transaksi commit secara utuh atau rollback total jika ada error. Isolation menjamin transaksi yang terjadi serentak tidak saling merusak pembacaan data.',
        'score'      => 88.00,
    ],

    // --- Attempt Kuis Esai (Status NULL / 'Perlu dinilai' untuk pengujian fitur Guru) ---
    [
        'user_email' => 'nadia.siswa@lumora.id',
        'quiz_judul' => 'Analisis Arsitektur Database & ACID Transaksi',
        'answer'     => 'Atomicity adalah sifat all-or-nothing pada eksekusi query database. Jika terjadi kegagalan jaringan di tengah proses pemotongan saldo atau pencatatan kuis, seluruh perubahan dibatalkan. Sedangkan Isolation mengatur tingkat visibilitas perubahan sebelum di-commit agar terhindar dari dirty read.',
        'score'      => null, // Menunggu dinilai guru Budi Santoso
    ],
    [
        'user_email' => 'bintang.siswa@lumora.id',
        'quiz_judul' => 'Kuis Evaluasi Desain UI/UX (Heuristik Nielsen)',
        'answer'     => 'Prinsip ini menuntut antarmuka memberikan respon seketika, misalnya tombol berubah menjadi loading state saat diklik agar pengguna tidak menekan tombol berulang kali.',
        'score'      => null, // Menunggu dinilai guru Siti Rahmawati
    ],
    [
        'user_email' => 'siswa@lumora.id',
        'quiz_judul' => 'Analisis Arsitektur Database & ACID Transaksi',
        'answer'     => 'Atomicity berarti semua perintah SQL berhasil atau semua gagal. Isolation artinya setiap transaksi berjalan terisolasi satu sama lain tanpa saling mengganggu konsistensi data.',
        'score'      => null, // Menunggu dinilai guru Budi Santoso
    ],
];

$attemptCount = 0;
foreach ($attemptsData as $at) {
    $userId = $userMap[$at['user_email']] ?? null;
    $quizId = $quizMap[$at['quiz_judul']] ?? null;
    if ($userId && $quizId) {
        $chk = $pdo->prepare("SELECT id FROM quiz_attempts WHERE user_id = ? AND quiz_id = ?");
        $chk->execute([$userId, $quizId]);
        $existingId = $chk->fetchColumn();

        if ($existingId) {
            $upd = $pdo->prepare("UPDATE quiz_attempts SET answer = ?, score = ? WHERE id = ?");
            $upd->execute([$at['answer'], $at['score'], $existingId]);
        } else {
            $ins = $pdo->prepare("INSERT INTO quiz_attempts(quiz_id, user_id, answer, score) VALUES(?, ?, ?, ?)");
            $ins->execute([$quizId, $userId, $at['answer'], $at['score']]);
        }
        $attemptCount++;
    }
}
echo "✓ " . $attemptCount . " Pengerjaan Kuis (PG dinilai, Esai dinilai, & Esai pending) berhasil disinkronkan.\n";

echo "\n=== PROSES SEEDING BERHASIL DILAKUKAN SECARA LENGKAP & IDEMPOTEN! ===\n";
