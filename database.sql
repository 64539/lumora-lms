CREATE DATABASE IF NOT EXISTS lumora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lumora;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('siswa','guru') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT NOT NULL,
  judul VARCHAR(180) NOT NULL,
  kategori VARCHAR(80) NOT NULL,
  deskripsi TEXT NOT NULL,
  file_url VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE quizzes (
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
);

CREATE TABLE enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  material_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_enrollment(user_id, material_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE
);

CREATE TABLE quiz_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  user_id INT NOT NULL,
  answer TEXT NOT NULL,
  score DECIMAL(5,2) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Akun demo. Password di-hash menggunakan password_hash() PHP.
-- seed.php kini membuat tabel di atas otomatis (CREATE TABLE IF NOT EXISTS)
-- sehingga impor file ini bersifat opsional: cukup jalankan `php seed.php`.

-- ---------------------------------------------------------------------------
-- Tabel sesi serverless (wajib untuk deploy Vercel).
-- Vercel tidak mempertahankan file /tmp antar-request, sehingga sesi PHP
-- disimpan ke MySQL melalui includes/db_session.php.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(128) NOT NULL PRIMARY KEY,
  data MEDIUMTEXT NOT NULL,
  timestamp INT UNSIGNED NOT NULL,
  KEY idx_sessions_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
