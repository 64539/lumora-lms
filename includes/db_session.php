<?php
// includes/db_session.php
// Stateless Serverless Session Handler berbasis MySQL.
// Vercel (dan hosting serverless lain) tidak mempertahankan file /tmp antar-request,
// sehingga sesi PHP disimpan ke tabel `sessions` di database cloud.

if (!class_exists('LumoraDbSessionHandler')) {

    class LumoraDbSessionHandler implements SessionHandlerInterface
    {
        private ?PDO $pdo;
        private int $ttl;
        private bool $tableChecked = false;

        public function __construct(?PDO $pdo = null, int $ttl = 86400)
        {
            $this->pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);
            $this->ttl = $ttl > 0 ? $ttl : 86400;

            if ($this->pdo instanceof PDO) {
                $this->ensureTable();
            }
        }

        /**
         * Pastikan tabel sessions tersedia (bootstrap otomatis untuk database cloud baru).
         */
        private function ensureTable(): void
        {
            if ($this->tableChecked || !($this->pdo instanceof PDO)) {
                return;
            }
            $this->tableChecked = true;

            try {
                $this->pdo->query('SELECT 1 FROM sessions LIMIT 1');
            } catch (\PDOException $e) {
                try {
                    $this->pdo->exec(
                        'CREATE TABLE IF NOT EXISTS sessions ('
                        . 'id VARCHAR(128) NOT NULL PRIMARY KEY, '
                        . 'data MEDIUMTEXT NOT NULL, '
                        . 'timestamp INT UNSIGNED NOT NULL'
                        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
                    );
                } catch (\PDOException $inner) {
                    error_log('Lumora session table bootstrap failed: ' . $inner->getMessage());
                }
            }
        }

        public function open(string $path, string $name): bool
        {
            return true;
        }

        public function close(): bool
        {
            return true;
        }

        public function read(string $id): string|false
        {
            if (!($this->pdo instanceof PDO)) {
                return '';
            }

            try {
                $stmt = $this->pdo->prepare('SELECT data FROM sessions WHERE id = ? LIMIT 1');
                $stmt->execute([$id]);
                $data = $stmt->fetchColumn();

                return ($data === false || $data === null) ? '' : (string) $data;
            } catch (\PDOException $e) {
                error_log('Lumora session read failed: ' . $e->getMessage());
                return '';
            }
        }

        public function write(string $id, string $data): bool
        {
            if (!($this->pdo instanceof PDO)) {
                return false;
            }

            try {
                $stmt = $this->pdo->prepare('REPLACE INTO sessions (id, data, timestamp) VALUES (?, ?, ?)');
                return $stmt->execute([$id, $data, time()]);
            } catch (\PDOException $e) {
                error_log('Lumora session write failed: ' . $e->getMessage());
                return false;
            }
        }

        public function destroy(string $id): bool
        {
            if (!($this->pdo instanceof PDO)) {
                return false;
            }

            try {
                $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE id = ?');
                return $stmt->execute([$id]);
            } catch (\PDOException $e) {
                error_log('Lumora session destroy failed: ' . $e->getMessage());
                return false;
            }
        }

        public function gc(int $max_lifetime): int|false
        {
            if (!($this->pdo instanceof PDO)) {
                return 0;
            }

            $lifetime = $max_lifetime > 0 ? $max_lifetime : $this->ttl;

            try {
                $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE timestamp < ?');
                $stmt->execute([time() - $lifetime]);
                return $stmt->rowCount();
            } catch (\PDOException $e) {
                error_log('Lumora session gc failed: ' . $e->getMessage());
                return 0;
            }
        }
    }
}
