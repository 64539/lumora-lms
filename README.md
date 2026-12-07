# Lumora — Platform Pembelajaran Digital

Website e-learning modern berbasis PHP Native, MySQL (PDO Prepared Statements), HTML5, CSS3, dan JavaScript dengan arsitektur bersih (*Clean Architecture* & Service Layer). Siap di-deploy ke **Vercel (Free Tier)** dengan **MySQL Cloud** (TiDB Cloud / Aiven).

## Fitur Utama
- **Otentikasi Tanpa Friksi**: Login hanya dengan email + password. Peran (`siswa` / `guru`) dideteksi otomatis dari database setelah `password_verify()` berhasil, tanpa dropdown peran.
- **Keamanan Ketat**: Proteksi CSRF berbasis token, proteksi Session Fixation (`session_regenerate_id`), sanitasi XSS (`h()`), dan cookie sesi aman (`HttpOnly`, `SameSite=Lax`).
- **Dashboard Guru**: Metrik statistik, pembuatan materi, pembuatan kuis (Pilihan Ganda & Esai), serta **penilaian esai inline via AJAX** tanpa reload halaman.
- **Dashboard Siswa Jujur**: Target mingguan & streak belajar dihitung dari data riil tabel `quiz_attempts`. Jika belum ada aktivitas, tampil empty state `0%` / `0 hari` tanpa angka dummy.
- **Perpustakaan Materi & Enrollment**: Pendaftaran materi, pembatalan, pencarian instan, dan link materi eksternal.
- **Ruang Kuis & Evaluasi**: Kuis pilihan ganda (nilai otomatis) dan esai (nilai manual guru) dengan riwayat pengerjaan.
- **Papan Peringkat**: Dihitung dengan `INNER JOIN` + subquery `MAX(score)` per `(user_id, quiz_id)` dan `score IS NOT NULL`.
- **Responsif & Dark Mode**: Fixed **bottom navigation** pada viewport `<= 960px` (termasuk akses Logout), serta kontras teks `>= 4.5:1`.

## Struktur Singkat
```
.
├── assets/            # css, js, img (logo), vendor
├── config/config.php  # env-based config + BASE_URL otomatis
├── includes/          # app.php, *_service.php, db_session.php
├── guru/ siswa/ umum/ # halaman per peran
├── partials/          # header.php (sidebar/topbar), footer.php (bottom nav)
├── api/index.php      # Front Controller: satu-satunya Serverless Function
├── database.sql       # skema + tabel sessions
├── seed.php           # data demo realistis (idempoten, CLI only)
├── vercel.json        # 1 function PHP + static assets
├── .vercelignore      # berkas yang tidak diunggah ke Vercel
└── .env.example       # template environment variable
```

## Cara Menjalankan (XAMPP Lokal)
1. Salin folder proyek ke `C:/xampp/htdocs/lumora` (nama folder bebas; `BASE_URL` dideteksi otomatis).
2. Nyalakan modul **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database `lumora`, lalu impor `database.sql`.
4. Tanpa `.env`, `config/config.php` otomatis memakai kredensial XAMPP (`127.0.0.1:3306`, user `root`, password kosong).
5. Jalankan seeding: `php seed.php` via terminal, atau buka `http://localhost/lumora/seed.php?key=lumora2026` di browser (idempoten & aman diulang).
6. Buka `http://localhost/lumora/` di browser.

## Daftar Akun Demo (password di-hash Bcrypt)

### Akun Guru
| Nama | Email | Password |
| --- | --- | --- |
| Budi Santoso, M.Kom | `budi.guru@lumora.id` | `guru123` |
| Siti Rahmawati, S.Kom | `siti.guru@lumora.id` | `guru123` |
| Guru Demo | `guru@lumora.id` | `guru123` |

### Akun Siswa
| Nama | Email | Password |
| --- | --- | --- |
| Ahmad Fauzi | `ahmad.siswa@lumora.id` | `siswa123` |
| Rina Maharani | `rina.siswa@lumora.id` | `siswa123` |
| Dimas Pratama | `dimas.siswa@lumora.id` | `siswa123` |
| Nadia Putri | `nadia.siswa@lumora.id` | `siswa123` |
| Bintang Ramadhan | `bintang.siswa@lumora.id` | `siswa123` |
| Siswa Demo | `siswa@lumora.id` | `siswa123` |

> Peran tidak dipilih saat login — sistem membaca kolom `role` dari database.

---

## Deploy ke Vercel (Free Tier) + MySQL Cloud

### 1. Siapkan database MySQL cloud gratis
Pilih salah satu:

**Opsi A — TiDB Cloud (Serverless, gratis)**
1. Daftar di <https://tidbcloud.com> → buat cluster **Serverless**.
2. Buka **Connect** → pilih **MySQL CLI / General** → salin host, port (`4000`), user, dan password.
3. TLS wajib aktif → set `DB_SSL=true`.

**Opsi B — Aiven for MySQL (Free Plan)**
1. Daftar di <https://aiven.io> → buat service **MySQL** plan *Free*.
2. Unduh sertifikat CA (`ca.pem`) bila penyedia mewajibkannya.
3. Salin host, port, user, password, dan nama database.

### 2. Impor skema & data
Seed script bersifat **self-bootstrapping**: `php seed.php` lebih dulu mengeksekusi DDL
`CREATE TABLE IF NOT EXISTS` untuk `users`, `materials`, `quizzes`, `enrollments`, `quiz_attempts`,
dan `sessions` (persis seperti `database.sql`), lalu menyuntikkan akun & data demo.

1. Jalankan seeding ke DB cloud **dari komputer lokal** (kredensial cloud di-set sebagai env, atau
   sementara di `.env`): `php seed.php`. Tabel yang belum ada akan dibuat otomatis; tabel yang sudah
   ada dilewati sehingga aman diulang. Di lingkungan tanpa akses terminal (mis. Vercel), seeding dapat
   dijalankan lewat browser dengan parameter kunci: `https://<domain>/seed.php?key=lumora2026`.
   Tanpa `?key` yang valid, `seed.php` membalas **403** sehingga seeding tidak bisa dipicu sembarangan.
2. *(Opsional)* Jika ingin membuat skema manual, impor `database.sql` via **phpMyAdmin**
   (koneksi remote) atau **MySQL Workbench** sebelum menjalankan seeding.
   - Bila provider menolak `CREATE DATABASE`, hapus baris `CREATE DATABASE ...;` dan `USE ...;`,
     lalu jalankan sisa statement di database yang sudah dibuat.
3. Verifikasi: `users`, `materials`, `quizzes`, `enrollments`, `quiz_attempts`, dan `sessions`
   terbentuk serta berisi data demo.

### 3. Deploy ke Vercel
1. Push repo ke GitHub.
2. Buka <https://vercel.com/new> → **Import Git Repository** → pilih repo Lumora.
3. Framework Preset: **Other**; Build Command & Output Directory **dikosongkan**.
4. Tambahkan **Environment Variables** (Settings → Environment Variables):

| Key | Alias yang didukung | Contoh Nilai | Wajib |
| --- | --- | --- | --- |
| `APP_ENV` | — | `production` | ya |
| `DB_HOST` | — | `gateway01.ap-southeast-1.prod.aws.tidbcloud.com` | ya |
| `DB_PORT` | — | `4000` | ya |
| `DB_NAME` | `DB_DATABASE` | `lumora` | ya |
| `DB_USER` | `DB_USERNAME` | `3xAbCdEf.root` | ya |
| `DB_PASS` | `DB_PASSWORD` | `********` | ya |
| `DB_SSL` | — | `true` | ya (cloud) |
| `DB_SSL_CA` | — | *(kosongkan di Vercel)* | opsional |

5. Klik **Deploy**. `vercel.json` hanya membangun **1 Serverless Function** (`api/index.php`) dengan
   runtime `vercel-php@0.7.3` + `assets/**` sebagai static file, sehingga aman dari batas 12 functions
   pada Hobby Plan.
6. Buka domain `*.vercel.app` lalu login memakai akun demo.

**Catatan koneksi DB (TiDB Cloud Serverless):**
- `config/config.php` menerima alias env dari provider lain: `DB_NAME`/`DB_DATABASE`,
  `DB_USER`/`DB_USERNAME`, `DB_PASS`/`DB_PASSWORD` (nama pertama yang terisi yang dipakai).
- Bila `DB_SSL=true`, CA sistem dideteksi otomatis dari `/etc/pki/tls/certs/ca-bundle.crt`
  (Amazon Linux — runtime Vercel), lalu `/etc/ssl/certs/ca-certificates.crt`,
  lalu `/etc/ssl/cert.pem`. Set `DB_SSL_CA` hanya bila ingin memakai berkas CA khusus (mis. `ca.pem` Aiven).
  `PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT` selalu `false` agar sertifikat TiDB Cloud diterima
  (koneksi tetap terenkripsi TLS).
- Saat koneksi gagal, halaman **503 "Koneksi database gagal"** menampilkan `$e->getMessage()` mentah
  (mis. `SQLSTATE[HY000] [1045] Access denied ...`) plus DSN, user, status SSL, dan path CA yang dipakai,
  sehingga salah konfigurasi bisa langsung diketahui tanpa membuka log Vercel.

### 4. Cara Kerja Front Controller (`api/index.php`)
- Seluruh request PHP diarahkan ke `api/index.php` (route `/(.*)`); `assets/` dilayani static route `/assets/(.*)`.
- Path diambil dari `parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)`; `/` dipetakan ke `/index.php`.
- Target divalidasi dengan `realpath(__DIR__ . '/..' . $path)` dan wajib berada di dalam root proyek
  (menolak `../` maupun symlink keluar proyek) → 404 bila tidak ditemukan.
- Akses langsung ke folder internal (`/config/`, `/includes/`, `/partials/`, `/api/`) dan berkas non-publik
  (`.sql`, `.env`, `.md`, `.json`, `.lock`, dst.) ditolak **403**; `seed.php` diizinkan lewat web tetapi
  memproteksi dirinya sendiri (non-CLI wajib `?key=lumora2026`, jika tidak → 403).
- Sebelum `require`, controller menyetel `SCRIPT_NAME`/`PHP_SELF` (agar deteksi menu `.active` tetap benar)
  dan `DOCUMENT_ROOT` (agar `BASE_URL` dihitung sama seperti Apache/XAMPP), lalu `chdir()` ke folder halaman.
- `.vercelignore` membuang `node_modules`, `.git`, `.env*`, `*.sql`, `*.md`, dan screenshot root `*.png`
  agar bundle Lambda ringan (`assets/img/logo.png` tetap ikut).

### 5. Catatan Stateless Serverless
- Sesi PHP **tidak** disimpan di `/tmp` (tidak persisten antar-request). `includes/db_session.php` menyimpan sesi ke tabel `sessions` (`REPLACE INTO sessions ...`) dan didaftarkan di `includes/auth_service.php` sebelum `session_start()`.
- Handler otomatis membuat tabel `sessions` bila belum ada (bootstrap DB cloud baru).
- `BASE_URL` bernilai kosong (`''`) di Vercel dan otomatis berisi sub-folder (mis. `/lumora`) di XAMPP.

---

## Arsitektur Kode (`includes/`)
- `includes/app.php` — bootstrapper terpusat.
- `config/config.php` — environment, SSL, dan `BASE_URL` dinamis.
- `includes/auth_service.php` — sesi (DB handler), role guard, CSRF, escaping, flash PRG, helper JSON.
- `includes/db_session.php` — `SessionHandlerInterface` berbasis MySQL untuk hosting serverless.
- `includes/user_service.php` — operasi data pengguna.
- `includes/materi_service.php` — operasi data materi.
- `includes/kuis_service.php` — operasi data kuis & pengiriman jawaban.
- `includes/enrollment_service.php` — pendaftaran materi.
- `includes/nilai_service.php` — penilaian esai, progres mingguan, streak, dan leaderboard.

## Pola Backend
- **Post/Redirect/Get (PRG)**: aksi POST non-AJAX memakai `$_SESSION['flash_success']` / `$_SESSION['flash_error']` lalu redirect.
- **AJAX Inline Grading**: deteksi header `X-Requested-With: XMLHttpRequest` → balasan JSON `{ success: true, score: ... }` tanpa reload.
- **Anti White Screen**: mutasi database dibungkus `try { ... } catch (\PDOException $e)` dengan `error_log()`.

