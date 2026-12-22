<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BackupLog;
use App\Models\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

final class BackupService
{
    private const RETENTION_DEFAULT_DAYS = 30;
    private const MAX_FILE_SIZE = 1024 * 1024 * 1024; // 1 GB
    private const R2_BACKUP_PREFIX = 'backup';

    /** @var string */
    private $backupDir;

    /** @var string */
    private $tempDir;

    public function __construct()
    {
        $this->backupDir = storage_path('app/private/siskedo/backups');
        $this->tempDir   = storage_path('app/private/siskedo/tmp');
        foreach ([$this->backupDir, $this->tempDir] as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }
    }

    /** ═══════════════════════════════════════════════════════════════
     *  DRIVER DETEKSI
     *  ═══════════════════════════════════════════════════════════════ */
    public function driverName(): string
    {
        return DB::connection()->getDriverName();
    }

    /** ═══════════════════════════════════════════════════════════════
     *  BUAT LOG BARU (mulai proses)
     *  ═══════════════════════════════════════════════════════════════ */
    public function createLog(string $type = 'backup'): BackupLog
    {
        return BackupLog::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'type' => $type,
            'status' => 'running',
            'started_at' => now(),
            'driver' => $type === 'backup' ? $this->driverName() : null,
            'created_by' => auth()->id(),
        ]);
    }

    /** ═══════════════════════════════════════════════════════════════
     *  CADANGAN OFFSITE (R2) — salinan kedua selain file lokal
     *  ═══════════════════════════════════════════════════════════════ */

    /**
     * Unggah file ZIP backup yang sudah ada di lokal ke R2.
     * Bersifat best-effort: kegagalan R2 tidak menghapus/menggagalkan backup lokal.
     */
    public function uploadToR2(BackupLog $log, bool $throw = false): bool
    {
        if ($log->r2_path) {
            try {
                if (Storage::disk('r2')->exists($log->r2_path)) {
                    return true;
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal memverifikasi salinan R2 backup', [
                    'uuid' => $log->uuid,
                    'path' => $log->r2_path,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $diskPath = $log->disk_path ?: ('siskedo/backups/'.$log->filename);
        $localPath = storage_path('app/private/'.ltrim((string) $diskPath, '/'));

        if (! is_file($localPath)) {
            $message = 'File backup lokal tidak ditemukan: '.$localPath;
            $log->r2_error = $message;
            $log->appendStep('Upload ke R2 gagal: '.$message);
            if ($throw) {
                throw new \RuntimeException($message);
            }

            return false;
        }

        $key = self::R2_BACKUP_PREFIX.'/'.ltrim((string) ($log->filename ?: basename($localPath)), '/');
        $stream = @fopen($localPath, 'rb');

        if ($stream === false) {
            $message = 'Gagal membuka stream file backup untuk diunggah ke R2.';
            $log->r2_error = $message;
            $log->appendStep('Upload ke R2 gagal: '.$message);
            if ($throw) {
                throw new \RuntimeException($message);
            }

            return false;
        }

        try {
            $uploaded = Storage::disk('r2')->put($key, $stream, 'private');

            if (! $uploaded || ! Storage::disk('r2')->exists($key)) {
                throw new \RuntimeException('Upload ke R2 tidak terverifikasi (exists=false).');
            }

            $log->r2_path = $key;
            $log->r2_error = null;
            $log->appendStep('Salinan cadangan diunggah ke R2 (offsite)');

            return true;
        } catch (\Throwable $e) {
            $log->r2_path = null;
            $log->r2_error = $e->getMessage();
            $log->appendStep('Upload ke R2 gagal: '.$e->getMessage());

            Log::warning('Backup R2 upload gagal', [
                'uuid' => $log->uuid,
                'local_path' => $localPath,
                'r2_key' => $key,
                'error' => $e->getMessage(),
            ]);

            if ($throw) {
                throw $e;
            }

            return false;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * Unggah ulang salinan R2 untuk backup yang sebelumnya gagal (dipanggil dari UI).
     */
    public function syncToR2(BackupLog $log): bool
    {
        if (! $log->isBackup()) {
            return false;
        }

        return $this->uploadToR2($log);
    }

    /** ═══════════════════════════════════════════════════════════════
     *  BACKUP UTAMA (jalankan sekali untuk SQLite, atau mulih processStep buat MySQL)
     *  ═══════════════════════════════════════════════════════════════ */
    public function run(): BackupLog
    {
        $log = $this->createLog('backup');
        try {
            $driver = $this->driverName();
            if ($driver === 'sqlite') {
                $this->doSqlite($log);
            } elseif ($driver === 'mysql' || $driver === 'mariadb') {
                // MySQL: inisialisasi payload; langkah pertama dijalankan, sisanya via polling processStep
                $this->processStep($log);
            } else {
                throw new \RuntimeException('Driver database tidak didukung: '.$driver);
            }

            // Cek status setelah jalankan; untuk SQLite sudah selesai, MySQL masih running
            $fresh = $log->fresh();
            if ($fresh->status === 'running') {
                // Masih running (MySQL); biarkan processStep polling melanjutkan
                return $fresh;
            }
            // SQLite selesai atau error
            return $fresh;
        } catch (\Throwable $e) {
            $log->finish('failed', $e->getMessage());
            throw $e;
        }
    }

    /** ═══════════════════════════════════════════════════════════════
     *  PROCESS STEP (dipanggil polling oleh browser untuk melanjutkan backup MySQL)
     *  ═══════════════════════════════════════════════════════════════ */
    public function processStep(BackupLog $log): void
    {
        if ($log->status !== 'running') {
            return;
        }

        $driver = $log->driver ?? $this->driverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $payload = $log->payload ?? [];

            if (empty($payload['tables'])) {
                // Inisialisasi: baca daftar tabel buat buat file SQL + payload
                $pdo = DB::connection()->getPdo();
                $tables = $pdo->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);
                $payload['tables'] = array_values($tables);
                $payload['index'] = 0;
                $payload['sql_file'] = $this->tempDir.'/dump_'.date('Ymd_His').'.sql';
                $payload['zip_file'] = $this->backupDir.'/'.$log->uuid.'.zip';
                $log->payload = $payload;
                $log->appendStep('Membaca daftar tabel ('.count($tables).' tabel)');

                $f = fopen($payload['sql_file'], 'w');
                fwrite($f, "-- DUMP DATABASE SISKEDO\n");
                fwrite($f, "-- Tanggal: ".now()->format('d/m/Y H:i:s')."\n");
                fwrite($f, "-- Driver: MySQL\n\n");
                fwrite($f, "SET FOREIGN_KEY_CHECKS=0;\n\n");
                fclose($f);
                $log->save();

                if (count($payload['tables']) === 0) {
                    $this->finishZip($log);
                    return;
                }
            }

            $index = (int) ($payload['index'] ?? 0);
            $tables = $payload['tables'];

            if ($index >= count($tables)) {
                $this->finishZip($log);
                return;
            }

            $table = $tables[$index];
            $pdo = DB::connection()->getPdo();

            // Struktur tabel (jangan ulangi jika sudah ada)
            if (empty($payload['done_structure'][$table] ?? false)) {
                $schema = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetchColumn();
                file_put_contents($payload['sql_file'], "-- Struktur `{$table}`\n".$schema.";\n\n", FILE_APPEND);
                $payload['done_structure'][$table] = true;
                $log->payload = $payload;
                $log->appendStep("Struktur `{$table}`");
                $log->save();
            }

            // Data (chunked 500 baris)
            $chunk = 500;
            $offset = (int) ($payload['table_offset'][$table] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM `{$table}` LIMIT ? OFFSET ?");
            $stmt->execute([$chunk, $offset]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            if ($rows) {
                $columns = array_keys($rows[0]);
                $sqlRows = [];
                foreach ($rows as $row) {
                    $vals = array_map(function ($v) use ($pdo) {
                        return is_null($v) ? 'NULL' : $pdo->quote((string) $v);
                    }, array_values($row));
                    $sqlRows[] = 'INSERT INTO `'.$table.'` (`'.implode('`, `', $columns).'`) VALUES ('.implode(', ', $vals).');';
                }
                file_put_contents($payload['sql_file'], implode("\n", $sqlRows)."\n\n", FILE_APPEND);
            }

            $payload['table_offset'][$table] = $offset + count($rows);

            if (count($rows) < $chunk) {
                // Selesai tabel ini
                $index++;
                $payload['index'] = $index;
                unset($payload['table_offset'][$table]);
                $payload['done_structure'][$table] = true;
                $log->appendStep("Tabel `{$table}` selesai");
                $log->save();

                if ($index >= count($tables)) {
                    $this->finishZip($log);
                    return;
                }
            }

            $log->save();
        }
        // driver sqlite: tidak perlu processStep (selesai di run())
    }

    private function finishZip(BackupLog $log): void
    {
        $payload = $log->payload ?? [];
        $sqlFile = $payload['sql_file'] ?? null;

        if ($sqlFile && file_exists($sqlFile)) {
            file_put_contents($sqlFile, "SET FOREIGN_KEY_CHECKS=1;\n-- Selesai ".now()->format('d/m/Y H:i:s')."\n", FILE_APPEND);

            $zipFile = $payload['zip_file'] ?? ($this->backupDir.'/'.$log->uuid.'.zip');

            $zip = new ZipArchive();
            if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Gagal membuka ZIP untuk ditulis');
            }
            $zip->addFile($sqlFile, 'dump.sql');

            $checksum = hash_file('sha256', $sqlFile);
            $manifest = [
                'version' => '1.0',
                'created_at' => now()->toISOString(),
                'driver' => 'mysql',
                'checksum' => $checksum,
                'file' => 'dump.sql',
                'tables' => $payload['tables'] ?? [],
            ];
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
            $zip->close();

            if (file_exists($sqlFile)) {
                @unlink($sqlFile);
            }

            $log->disk_path = ltrim(str_replace(['\\', '/'], '/', str_replace(storage_path('app/private'), '', $zipFile)), '/');
            $log->filename = basename($zipFile);
            $log->save();
        }

        $log->finish('success', null, $this->fileSize($log->disk_path));

        // Unggah salinan ke R2 (offsite) — gagal R2 tidak membatalkan status backup lokal
        try {
            $this->uploadToR2($log->fresh());
        } catch (\Throwable $e) {
            Log::warning('Backup selesai lokal, tapi gagal unggah ke R2', [
                'uuid' => $log->uuid,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** ═══════════════════════════════════════════════════════════════
     *  BACKUP SQLITE (VACUUM INTO - selesai dalam 1 request)
     *  ═══════════════════════════════════════════════════════════════ */
    private function doSqlite(BackupLog $log): void
    {
        $pdo = DB::connection()->getPdo();
        $dbPath = $this->sqlitePath();

        if (!file_exists($dbPath)) {
            throw new \RuntimeException('File database SQLite tidak ditemukan');
        }

        $zipFile = $this->backupDir.'/'.$log->uuid.'.zip';
        $dumpFile = $this->tempDir.'/dump_'.date('Ymd_His').'.sqlite';

        // VACUUM INTO menghasilkan snapshot bersih
        $pdo->exec('VACUUM INTO '.$pdo->quote($dumpFile));
        $pdo = null;

        // Tampilkan progress per tabel (SQLite biasanya sedikit)
        $tables = [];
        $tmpPdo = new \PDO('sqlite:'.$dumpFile);
        $res = $tmpPdo->query("SELECT name FROM sqlite_master WHERE type='table'");
        foreach ($res->fetchAll(\PDO::FETCH_COLUMN) as $t) {
            $tables[] = $t;
            $log->appendStep("Tabel `{$t}`");
        }
        $tmpPdo = null;

        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat ZIP');
        }
        $zip->addFile($dumpFile, 'dump.sqlite');

        $checksum = hash_file('sha256', $dumpFile);
        $manifest = [
            'version' => '1.0',
            'created_at' => now()->toISOString(),
            'driver' => 'sqlite',
            'checksum' => $checksum,
            'file' => 'dump.sqlite',
            'tables' => $tables,
        ];
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
        $zip->close();

        @unlink($dumpFile);

        $log->disk_path = ltrim(str_replace(['\\', '/'], '/', str_replace(storage_path('app/private'), '', $zipFile)), '/');
        $log->filename = basename($zipFile);
        $log->save();
        $log->finish('success', null, $this->fileSize($log->disk_path));

        // Unggah salinan ke R2 (offsite) — gagal R2 tidak membatalkan status backup lokal
        try {
            $this->uploadToR2($log->fresh());
        } catch (\Throwable $e) {
            Log::warning('Backup SQLite selesai lokal, tapi gagal unggah ke R2', [
                'uuid' => $log->uuid,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** ═══════════════════════════════════════════════════════════════
     *  RESTORE (dari arsip ZIP atau file eksternal)
     *  ═══════════════════════════════════════════════════════════════ */
    public function restoreFromArchive(string $absolutePath, ?string $confirmPassword = null): array
    {
        $result = ['status' => 'failed', 'error' => null];

        if (!file_exists($absolutePath)) {
            $result['error'] = 'File tidak ditemukan';
            return $result;
        }

        $driver = $this->driverName();
        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $size = filesize($absolutePath);

        if ($size > self::MAX_FILE_SIZE) {
            $result['error'] = 'File terlalu besar (maks 1 GB)';
            return $result;
        }

        // Simpan riwayat backup milik server ini SEBELUM restore. Arsip backup membawa
        // tabel backup_logs milik server sumber; tanpa ini, restore akan menimpa bagian
        // Backup dengan riwayat server lain (termasuk baris 'running' yang tertangkap
        // saat dump). Kita pertahankan riwayat server ini agar restore TIDAK mengubah
        // bagian Backup sama sekali.
        $backupLogsSnapshot = $this->snapshotBackupLogs();

        // Validasi TANDAN FILE (signature) — validasi ketat
        if ($ext === 'zip') {
            $this->validateZipIntegrity($absolutePath);
            $extractDir = sys_get_temp_dir().'/siskedo_restore_'.uniqid();
            @mkdir($extractDir, 0755, true);
            $zip = new ZipArchive();
            if ($zip->open($absolutePath) !== true) {
                $result['error'] = 'ZIP tidak valid';
                $this->cleanDir($extractDir);
                return $result;
            }
            $zip->extractTo($extractDir);
            $zip->close();
            // Cari manifest
            $manifestFile = $extractDir.'/manifest.json';
            if (!file_exists($manifestFile)) {
                $result['error'] = 'manifest.json tidak ditemukan di dalam ZIP';
                $this->cleanDir($extractDir);
                return $result;
            }
            $manifest = json_decode(file_get_contents($manifestFile), true);
            if (!$manifest) {
                $result['error'] = 'manifest.json rusak';
                $this->cleanDir($extractDir);
                return $result;
            }

            // Validasi driver cocok
            if ((string)($manifest['driver'] ?? '') !== $driver) {
                $result['error'] = 'Driver tidak cocok: backup '.$manifest['driver'].' vs DB sekarang '.$driver;
                $this->cleanDir($extractDir);
                return $result;
            }

            // Validasi checksum
            $fileInside = $manifest['file'] ?? null;
            if ($fileInside && file_exists($extractDir.'/'.$fileInside)) {
                if (hash_file('sha256', $extractDir.'/'.$fileInside) !== ($manifest['checksum'] ?? null)) {
                    $result['error'] = 'Checksum tidak cocok (file rusak atau diubah)';
                    $this->cleanDir($extractDir);
                    return $result;
                }
                $dumpPath = $extractDir.'/'.$fileInside;
            } else {
                $dumpPath = glob($extractDir.'/dump.*')[0] ?? null;
                if (!$dumpPath) {
                    $result['error'] = 'File dump tidak ditemukan di dalam ZIP';
                    $this->cleanDir($extractDir);
                    return $result;
                }
            }

            $this->executeRestore($dumpPath, $driver, $manifest);
            $this->restoreBackupLogsSnapshot($backupLogsSnapshot);
            $this->cleanDir($extractDir);
            $result['status'] = 'success';
            return $result;

        } elseif ($ext === 'sql') {
            // Eksternal .sql — hanya untuk MySQL
            if ($driver !== 'mysql' && $driver !== 'mariadb') {
                $result['error'] = 'File .sql hanya untuk database MySQL';
                return $result;
            }
            $this->validateSqlFile($absolutePath);
            $this->executeRestore($absolutePath, $driver, []);
            $this->restoreBackupLogsSnapshot($backupLogsSnapshot);
            $result['status'] = 'success';
            return $result;

        } elseif ($ext === 'sqlite') {
            if ($driver !== 'sqlite') {
                $result['error'] = 'File .sqlite hanya untuk database SQLite';
                return $result;
            }
            $this->validateSqliteFile($absolutePath);
            $this->restoreSqliteFile($absolutePath);
            $this->restoreBackupLogsSnapshot($backupLogsSnapshot);
            $result['status'] = 'success';
            return $result;
        }

        $result['error'] = 'Ekstensi file tidak didukung';
        return $result;
    }

    private function validateZipIntegrity(string $zip): void
    {
        $za = new ZipArchive();
        if ($za->open($zip) !== true) {
            throw new \RuntimeException('ZIP tidak dapat dibuka');
        }
        $za->close();
    }

    private function validateSqlFile(string $path): void
    {
        $content = file_get_contents($path, false, null, 0, 256);
        if (strpos($content, 'INTO OUTFILE') !== false || strpos($content, 'LOAD_FILE') !== false) {
            throw new \RuntimeException('File SQL mengandung perintah berbahaya');
        }
    }

    private function validateSqliteFile(string $path): void
    {
        $header = file_get_contents($path, false, null, 0, 16);
        if ($header !== 'SQLite format 3'."\0") {
            throw new \RuntimeException('Bukan file SQLite yang valid');
        }
    }

    /** ═══════════════════════════════════════════════════════════════
     *  PISAH STRUKTUR SQL SECARA LINE-BASED
     *  ════════════════════════════════════════════════════════════════ */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        foreach (explode("\n", $sql) as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) continue;
            $buffer .= $line."\n";
            if (preg_match('/;\s*$/', $trimmed)) {
                $statements[] = $buffer;
                $buffer = '';
            }
        }
        if (trim($buffer)) {
            $statements[] = $buffer;
        }
        return $statements;
    }

    /** Path file SQLite aktif (menghormati config, bukan hanya database_path). */
    private function sqlitePath(): string
    {
        $configured = (string) config('database.connections.sqlite.database', '');

        return ($configured !== '' && $configured !== ':memory:') ? $configured : database_path('database.sqlite');
    }

    private function restoreSqliteFile(string $path): void
    {
        $dbPath = $this->sqlitePath();

        // Tutup koneksi agar file tidak terkunci (terutama di Windows)
        DB::disconnect();
        DB::purge();

        $stamp = date('Ymd_His');
        $oldPath = $dbPath.'.old_'.$stamp;

        if (file_exists($dbPath)) {
            @rename($dbPath, $oldPath);
        }
        @unlink($dbPath.'-wal');
        @unlink($dbPath.'-shm');

        if (!copy($path, $dbPath)) {
            // Pulihkan file lama bila penyalinan gagal
            if (file_exists($oldPath) && !file_exists($dbPath)) {
                @rename($oldPath, $dbPath);
            }
            throw new \RuntimeException('Gagal copy file SQLite baru');
        }

        $pdo = new \PDO('sqlite:'.$dbPath);
        $pdo->exec('VACUUM');
        $pdo = null;
    }

    /** ════════════════════════════════════════════════════════════════
     *  EKSEKUSI RESTORE DARI FILE DUMP
     *  ════════════════════════════════════════════════════════════════ */
    private function executeRestore(string $path, string $driver, array $manifest): void
    {
        if ($driver === 'mysql' || $driver === 'mariadb') {
            $host = config('database.connections.mysql.host', '127.0.0.1');
            $db   = config('database.connections.mysql.database', 'siskedo');
            $user = config('database.connections.mysql.username', 'root');
            $pass = config('database.connections.mysql.password', '');

            $pdo = new \PDO("mysql:host=$host;dbname=$db", $user, $pass);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');

            $statements = $this->splitSqlStatements(file_get_contents($path));
            foreach ($statements as $stmt) {
                if (trim($stmt)) {
                    $pdo->exec($stmt);
                }
            }

            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        } elseif ($driver === 'sqlite') {
            $this->restoreSqliteFile($path);
        }
    }

    /** ════════════════════════════════════════════════════════════════
     *  PRUNE (hapus >30 hari)
     *  ════════════════════════════════════════════════════════════════ */
    public function prune(): array
    {
        $days = (int) Settings::get('backup.retention_days', self::RETENTION_DEFAULT_DAYS);
        $cutoff = now()->subDays($days)->timestamp;
        $deleted = 0;
        $deletedR2 = 0;
        $errors = [];

        // 1) Hapus file lokal lama
        foreach (glob($this->backupDir.'/*.zip') as $file) {
            if (@filemtime($file) < $cutoff) {
                if (@unlink($file)) {
                    $deleted++;
                } else {
                    $errors[] = $file;
                }
            }
        }

        // 2) Hapus salinan R2 untuk backup yang melewati retensi
        try {
            $r2 = Storage::disk('r2');

            $oldLogs = BackupLog::query()
                ->whereNotNull('r2_path')
                ->where('started_at', '<', now()->subDays($days))
                ->get();

            foreach ($oldLogs as $log) {
                $key = $log->r2_path;
                try {
                    if ($r2->exists($key)) {
                        $r2->delete($key);
                        $deletedR2++;
                    }
                    $log->forceFill(['r2_path' => null, 'r2_error' => null])->save();
                } catch (\Throwable $e) {
                    $errors[] = 'r2:'.$key;
                    Log::warning('Gagal menghapus salinan backup R2', [
                        'uuid' => $log->uuid,
                        'key' => $key,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Jaring pengaman: hapus objek R2 yatim di folder backup/ yang tidak tercatat di DB
            try {
                foreach ($r2->files(self::R2_BACKUP_PREFIX) as $key) {
                    try {
                        if ($r2->lastModified($key) < $cutoff) {
                            $r2->delete($key);
                            $deletedR2++;
                        }
                    } catch (\Throwable $e) {
                        // abaikan objek yang gagal dibaca
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal menyapu folder R2 backup', ['error' => $e->getMessage()]);
            }
        } catch (\Throwable $e) {
            $errors[] = 'r2:listing';
            Log::warning('Prune R2 gagal total', ['error' => $e->getMessage()]);
        }

        // Log prune action
        BackupLog::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'prune',
            'status' => empty($errors) ? 'success' : 'failed',
            'started_at' => now(),
            'finished_at' => now(),
            'driver' => 'none',
            'steps' => [['at'=>now()->format('H:i:s'), 'message'=>"Hapus {$deleted} file lokal + {$deletedR2} salinan R2 (retention {$days} hari)"]],
        ]);

        return [
            'deleted_files' => $deleted,
            'deleted_r2' => $deletedR2,
            'retention_days' => $days,
            'errors' => $errors,
        ];
    }

    /** ════════════════════════════════════════════════════════════════
     *  HELPER
     *  ════════════════════════════════════════════════════════════════ */
    private function fileSize(?string $diskPath): ?int
    {
        if (!$diskPath) return null;
        $full = storage_path('app/private/'.$diskPath);
        return file_exists($full) ? (int) filesize($full) : null;
    }

    private function repairRestoredLogs(): void
    {
        // Minimal guard: jika snapshot gagal/dikeluar, bersihkan entri 'running' tanpa file
        // sebagai pelindung supaya tidak pernah muncul entri "Gagal" palsu.
        $stale = BackupLog::query()->where('status', 'running')->get();
        foreach ($stale as $log) {
            $file = $this->backupDir.'/'.$log->uuid.'.zip';
            if (!is_file($file)) {
                $log->delete();
            }
        }
    }

    private function snapshotBackupLogs(): array
    {
        try {
            return DB::table('backup_logs')->get()->map(fn ($r) => (array) $r)->all();
        } catch (\Throwable $e) {
            Log::warning('Gagal mengambil snapshot backup_logs sebelum restore', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    private function restoreBackupLogsSnapshot(array $snapshot): void
    {
        if (!empty($snapshot)) {
            try {
                DB::table('backup_logs')->delete();
                foreach (array_chunk($snapshot, 100) as $chunk) {
                    DB::table('backup_logs')->insert($chunk);
                }
                return;
            } catch (\Throwable $e) {
                Log::warning('Gagal memulihkan backup_logs setelah restore', [
                    'error' => $e->getMessage(),
                ]);
            }
        }
        // Fallback supaya tidak ada entri 'running' palsu di hasil restore.
        $this->repairRestoredLogs();
    }

    private function cleanDir(string $dir): void
    {
        if (!is_dir($dir)) return;
        foreach (glob($dir.'/*') as $f) @unlink($f);
        @rmdir($dir);
    }
}