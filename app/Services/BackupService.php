<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Backup;
use App\Models\Setting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Backup & restore engine. Uses only PHP (PDO + ZipArchive + OpenSSL), so it needs no paid
 * service and no external tools, and works the same on any computer that runs the CRM.
 *
 * Backup types
 *  - database : complete SQL dump of every table
 *  - full     : database + uploaded photos/videos + private documents + source code & install files
 *  - csv      : every table as a CSV file (opens in Excel)
 *
 * Files are zipped and then encrypted (AES-256-CBC + HMAC-SHA256) with BACKUP_ENCRYPTION_KEY from .env.
 * Keep a copy of that key somewhere safe and separate - without it encrypted backups cannot be restored.
 */
class BackupService
{
    private const MAGIC = 'SPMBAK01';
    private const CHUNK = 1048576; // 1 MB (multiple of 16)

    // --------------------------------------------------------------- paths

    public function dir(): string
    {
        $dir = config('crm.backup_path') ?: base_path('backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return rtrim($dir, '\\/');
    }

    private function tmpDir(): string
    {
        $dir = storage_path('app/backup-tmp/' . Str::random(12));
        @mkdir($dir, 0775, true);

        return $dir;
    }

    // --------------------------------------------------------------- create

    /**
     * @param string $type     database | full | csv
     * @param string $schedule manual | daily | weekly | monthly | safety
     */
    public function create(string $type = 'database', string $schedule = 'manual', ?int $userId = null): Backup
    {
        @set_time_limit(0);
        $encrypt = (bool) Setting::get('backup_encrypt', '1') && $this->key() !== null;
        $name = 'spm-' . $type . '-' . $schedule . '-' . now()->format('Ymd-His') . '.zip' . ($encrypt ? '.enc' : '');
        $backup = Backup::create([
            'filename' => $name, 'type' => $type, 'schedule' => $schedule, 'status' => 'failed',
            'encrypted' => $encrypt, 'created_by' => $userId, 'message' => 'Running...',
        ]);

        $tmp = $this->tmpDir();
        try {
            $zipPath = $tmp . DIRECTORY_SEPARATOR . 'backup.zip';
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot create zip file in ' . $tmp);
            }

            $manifest = [
                'app' => 'Space Property Management CRM', 'type' => $type, 'schedule' => $schedule,
                'created_at' => now()->toDateTimeString(), 'database' => config('database.connections.mysql.database'),
                'tables' => [],
            ];

            if ($type === 'csv') {
                $manifest['tables'] = $this->addCsvExports($zip, $tmp);
            } else {
                $sqlFile = $tmp . DIRECTORY_SEPARATOR . 'database.sql';
                $manifest['tables'] = $this->dumpDatabase($sqlFile);
                $zip->addFile($sqlFile, 'database.sql');

                if ($type === 'full') {
                    $this->addFolder($zip, base_path('uploads'), 'files/uploads');
                    $this->addFolder($zip, storage_path('app/private'), 'files/private');
                    $this->addSourceCode($zip);
                }
            }

            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
            $zip->addFromString('README.txt', "Space Property Management CRM backup\nCreated: {$manifest['created_at']}\nType: $type\n\nRestore from Admin > Backup & Restore, or see docs/BACKUP_AND_RECOVERY.md\n");
            $zip->close();

            $target = $this->dir() . DIRECTORY_SEPARATOR . $name;
            if ($encrypt) {
                $this->encryptFile($zipPath, $target);
            } else {
                copy($zipPath, $target);
            }

            $backup->update([
                'status' => 'success', 'size' => filesize($target), 'checksum' => hash_file('sha256', $target),
                'message' => count($manifest['tables']) . ' tables, ' . array_sum($manifest['tables']) . ' rows',
            ]);
            ActivityLog::record('backup_created', $backup, "Backup created: $name");
        } catch (\Throwable $e) {
            $backup->update(['status' => 'failed', 'message' => Str::limit($e->getMessage(), 900)]);
            ActivityLog::record('backup_failed', $backup, 'Backup FAILED: ' . Str::limit($e->getMessage(), 300));
            report($e);
        } finally {
            $this->deleteDir($tmp);
        }

        return $backup->fresh();
    }

    /** Write a complete SQL dump (structure + data). Returns [table => row count]. */
    public function dumpDatabase(string $file): array
    {
        $pdo = DB::connection()->getPdo();
        $fh = fopen($file, 'w');
        $counts = [];

        fwrite($fh, "-- Space Property Management CRM database backup\n-- Created: " . now() . "\n");
        fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

        foreach ($this->tables() as $table) {
            $create = DB::selectOne("SHOW CREATE TABLE `$table`");
            $createSql = preg_replace('/\s*\n\s*/', ' ', $create->{'Create Table'});
            fwrite($fh, "-- Table: $table\nDROP TABLE IF EXISTS `$table`;\n$createSql;\n");

            $count = 0;
            $batch = [];
            $cols = $this->columns($table);
            $stmt = $pdo->query("SELECT * FROM `$table`");
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $batch[] = '(' . implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                $count++;
                if (count($batch) >= 200) {
                    fwrite($fh, $this->insertLine($table, $cols, $batch));
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($fh, $this->insertLine($table, $cols, $batch));
            }
            $stmt->closeCursor();
            fwrite($fh, "\n");
            $counts[$table] = $count;
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);

        return $counts;
    }

    private function insertLine(string $table, array $cols, array $rows): string
    {
        return "INSERT INTO `$table` (`" . implode('`,`', $cols) . '`) VALUES ' . implode(',', $rows) . ";\n";
    }

    private function tables(): array
    {
        return array_map(fn ($r) => array_values((array) $r)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
    }

    private function columns(string $table): array
    {
        return array_map(fn ($c) => $c->Field, DB::select("SHOW COLUMNS FROM `$table`"));
    }

    private function addCsvExports(ZipArchive $zip, string $tmp): array
    {
        $counts = [];
        foreach ($this->tables() as $table) {
            if (in_array($table, ['migrations', 'password_resets', 'failed_jobs', 'personal_access_tokens'], true)) continue;
            $file = $tmp . DIRECTORY_SEPARATOR . $table . '.csv';
            $fh = fopen($file, 'w');
            fwrite($fh, "\xEF\xBB\xBF");
            $cols = $this->columns($table);
            fputcsv($fh, $cols);
            $count = 0;
            foreach (DB::table($table)->orderBy($cols[0])->cursor() as $row) {
                $row = (array) $row;
                if ($table === 'users') $row['password'] = '***';
                if (isset($row['remember_token'])) $row['remember_token'] = '';
                fputcsv($fh, $row);
                $count++;
            }
            fclose($fh);
            $zip->addFile($file, 'csv/' . $table . '.csv');
            $counts[$table] = $count;
        }

        return $counts;
    }

    private function addFolder(ZipArchive $zip, string $folder, string $prefix, array $exclude = []): void
    {
        if (! is_dir($folder)) return;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! $file->isFile()) continue;
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($folder) + 1));
            foreach ($exclude as $ex) {
                if (str_starts_with($relative, $ex)) continue 2;
            }
            $zip->addFile($file->getPathname(), $prefix . '/' . $relative);
        }
    }

    /** Source code & installation files (everything except backups, caches, logs and uploads already added) */
    private function addSourceCode(ZipArchive $zip): void
    {
        $exclude = ['backups/', 'uploads/', 'storage/app/', 'storage/framework/', 'storage/logs/', 'node_modules/', '.git/', '.env'];
        $this->addFolder($zip, base_path(), 'source', $exclude);
        // .env is needed to run the CRM on a new computer; included inside the (encrypted) backup
        if (is_file(base_path('.env'))) {
            $zip->addFile(base_path('.env'), 'source/.env');
        }
    }

    // --------------------------------------------------------------- verify

    /** Checks a backup can be opened and contains a complete database. Returns [ok, messages]. */
    public function verify(Backup $backup): array
    {
        $messages = [];
        if (! $backup->fileExists()) {
            return [false, ['Backup file not found: ' . $backup->filename]];
        }
        if ($backup->checksum && hash_file('sha256', $backup->fullPath()) !== $backup->checksum) {
            return [false, ['Checksum mismatch - the file is damaged or was changed.']];
        }
        $messages[] = 'File found and checksum OK';

        $tmp = $this->tmpDir();
        try {
            $zipPath = $this->openToZip($backup, $tmp);
            $messages[] = $backup->encrypted ? 'Decryption OK' : 'Not encrypted';
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CHECKCONS) !== true) {
                return [false, array_merge($messages, ['Zip archive is corrupted'])];
            }
            $manifest = json_decode((string) $zip->getFromName('manifest.json'), true) ?: [];
            if ($backup->type !== 'csv') {
                $sql = $zip->getFromName('database.sql');
                if (! $sql || ! str_contains($sql, 'CREATE TABLE')) {
                    return [false, array_merge($messages, ['database.sql missing or empty'])];
                }
                foreach (['users', 'properties', 'clients', 'bookings', 'payments', 'commissions'] as $t) {
                    if (! str_contains($sql, "CREATE TABLE `$t`")) {
                        return [false, array_merge($messages, ["Table $t missing from backup"])];
                    }
                }
                $messages[] = 'Database dump OK (' . count($manifest['tables'] ?? []) . ' tables, ' . array_sum($manifest['tables'] ?? []) . ' rows)';
            }
            $messages[] = 'Files in archive: ' . $zip->numFiles;
            $zip->close();

            return [true, $messages];
        } catch (\Throwable $e) {
            return [false, array_merge($messages, ['Error: ' . $e->getMessage()])];
        } finally {
            $this->deleteDir($tmp);
        }
    }

    // --------------------------------------------------------------- restore

    /**
     * Restores the database (and for full backups the uploaded photos & documents).
     * A safety backup of the current data is always taken first.
     */
    public function restore(Backup $backup, ?int $userId = null, bool $restoreFiles = true): array
    {
        @set_time_limit(0);
        [$ok, $messages] = $this->verify($backup);
        if (! $ok) {
            throw new RuntimeException('Backup failed verification: ' . implode('; ', $messages));
        }
        if ($backup->type === 'csv') {
            throw new RuntimeException('CSV backups are for Excel only. Restore from a Database or Full backup.');
        }

        $safety = $this->create('database', 'safety', $userId);
        if ($safety->status !== 'success') {
            throw new RuntimeException('Could not create the safety backup, restore cancelled: ' . $safety->message);
        }

        $tmp = $this->tmpDir();
        try {
            $zipPath = $this->openToZip($backup, $tmp);
            $zip = new ZipArchive();
            $zip->open($zipPath);
            $zip->extractTo($tmp . '/x');
            $zip->close();

            $this->importSql($tmp . '/x/database.sql');
            // an older backup may predate later changes (e.g. unique_id columns): bring it up to date
            Artisan::call('migrate', ['--force' => true]);
            $done = ['Database restored from ' . $backup->filename, 'Safety backup taken first: ' . $safety->filename];

            if ($restoreFiles && $backup->type === 'full') {
                $this->copyDir($tmp . '/x/files/uploads', base_path('uploads'));
                $this->copyDir($tmp . '/x/files/private', storage_path('app/private'));
                $done[] = 'Photos, videos and documents restored';
            }

            Cache::flush();
            // keep the backup register: the restored database may not know about newer backups
            $this->resyncRegister();
            ActivityLog::record('backup_restored', null, 'Restored backup ' . $backup->filename . ' (safety copy: ' . $safety->filename . ')');

            return $done;
        } finally {
            $this->deleteDir($tmp);
        }
    }

    /** Run an SQL file statement by statement (handles our own dumps and phpMyAdmin exports) */
    public function importSql(string $file): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $fh = fopen($file, 'r');
        $statement = '';
        while (($line = fgets($fh)) !== false) {
            $trim = trim($line);
            if ($statement === '' && ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, '/*'))) continue;
            $statement .= $line;
            if (str_ends_with($trim, ';')) {
                $pdo->exec($statement);
                $statement = '';
            }
        }
        if (trim($statement) !== '') $pdo->exec($statement);
        fclose($fh);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }

    /** After a restore the backups table comes from the old copy: re-add files that exist on disk */
    public function resyncRegister(): void
    {
        foreach (glob($this->dir() . DIRECTORY_SEPARATOR . 'spm-*') as $path) {
            $name = basename($path);
            // A backup that was still "Running..." when the restored snapshot was taken: its file is complete on disk now
            $running = Backup::where('filename', $name)->where('status', 'failed')->where('message', 'Running...')->first();
            if ($running) {
                $running->update([
                    'status' => 'success', 'size' => filesize($path), 'checksum' => hash_file('sha256', $path),
                    'message' => 'Re-registered after restore',
                ]);
                continue;
            }
            if (! Backup::where('filename', $name)->exists() && preg_match('/^spm-(database|full|csv)-(\w+)-/', $name, $m)) {
                Backup::create([
                    'filename' => $name, 'type' => $m[1], 'schedule' => $m[2], 'status' => 'success',
                    'encrypted' => str_ends_with($name, '.enc'), 'size' => filesize($path),
                    'checksum' => hash_file('sha256', $path), 'message' => 'Re-registered after restore',
                ]);
            }
        }
    }

    /** Register a backup file uploaded from an external drive / USB / another computer */
    public function registerUploaded(string $uploadedPath, string $originalName, ?int $userId): Backup
    {
        $encrypted = str_ends_with(strtolower($originalName), '.enc');
        $type = preg_match('/spm-(database|full|csv)-/', $originalName, $m) ? $m[1] : 'database';
        $name = 'spm-' . $type . '-uploaded-' . now()->format('Ymd-His') . '.zip' . ($encrypted ? '.enc' : '');
        $target = $this->dir() . DIRECTORY_SEPARATOR . $name;
        copy($uploadedPath, $target);

        $backup = Backup::create([
            'filename' => $name, 'type' => $type, 'schedule' => 'uploaded', 'status' => 'success', 'encrypted' => $encrypted,
            'size' => filesize($target), 'checksum' => hash_file('sha256', $target),
            'message' => 'Uploaded from ' . Str::limit($originalName, 150), 'created_by' => $userId,
        ]);
        ActivityLog::record('backup_uploaded', $backup, 'Backup uploaded: ' . $originalName);

        return $backup;
    }

    // --------------------------------------------------------------- off-site copy & retention

    /** Copy a backup to the configured off-site / external drive / USB folder */
    public function copyOffsite(Backup $backup, ?string $folder = null): string
    {
        $folder = rtrim($folder ?: (string) Setting::get('backup_offsite_path'), '\\/');
        if (! $folder) throw new RuntimeException('No off-site / external drive folder is configured.');
        if (! is_dir($folder) && ! @mkdir($folder, 0775, true)) {
            throw new RuntimeException("Folder not reachable: $folder (is the external drive / USB connected?)");
        }
        $target = $folder . DIRECTORY_SEPARATOR . $backup->filename;
        if (! @copy($backup->fullPath(), $target) || hash_file('sha256', $target) !== $backup->checksum) {
            throw new RuntimeException("Copy to $folder failed or the copied file is damaged.");
        }
        // Emergency kit next to the backups: works on any PC with PHP, even when the CRM itself is lost
        foreach (['tools/decrypt-backup.php' => 'decrypt-backup.php', 'docs/BACKUP_AND_RECOVERY.md' => 'BACKUP_AND_RECOVERY.md'] as $src => $name) {
            if (is_file(base_path($src))) @copy(base_path($src), $folder . DIRECTORY_SEPARATOR . $name);
        }
        $backup->update(['offsite_path' => $target]);
        ActivityLog::record('backup_offsite', $backup, 'Backup copied to ' . $target);

        return $target;
    }

    /**
     * Retention: keep at least N daily and N monthly backups. Old ones are removed ONLY after the
     * newest backup of the same kind has been verified as valid.
     */
    public function cleanup(): array
    {
        $removed = [];
        $rules = [
            'daily' => max(30, (int) Setting::get('backup_daily_keep', 30)),
            'weekly' => 8,
            'monthly' => max(12, (int) Setting::get('backup_monthly_keep', 12)),
            'safety' => 10,
        ];

        foreach ($rules as $schedule => $keep) {
            $all = Backup::where('schedule', $schedule)->where('status', 'success')->latest()->get();
            if ($all->count() <= $keep) continue;

            [$newestOk] = $this->verify($all->first());
            if (! $newestOk) {
                ActivityLog::record('backup_cleanup_skipped', $all->first(), "Cleanup of $schedule backups skipped: newest backup failed verification");
                continue;
            }
            foreach ($all->slice($keep) as $old) {
                if ($old->fileExists()) @unlink($old->fullPath());
                $removed[] = $old->filename;
                $old->delete();
            }
        }
        // failed attempts older than 60 days
        Backup::where('status', 'failed')->where('created_at', '<', now()->subDays(60))->delete();
        if ($removed) ActivityLog::record('backup_cleanup', null, 'Removed old backups: ' . implode(', ', $removed));

        return $removed;
    }

    /** Runs the scheduled jobs that are due (used by the command and as a fallback when the dashboard is opened) */
    public function runDueSchedules(): array
    {
        $ran = [];
        $time = (string) Setting::get('backup_time', '02:00');
        if (now()->format('H:i') < $time) return $ran;

        if (! Backup::where('schedule', 'daily')->where('status', 'success')->whereDate('created_at', today())->exists()) {
            $b = $this->create('database', 'daily');
            $ran[] = $b;
            // weekly: full backup (with photos & documents) + Excel/CSV copy
            if (! Backup::where('schedule', 'weekly')->where('status', 'success')->where('created_at', '>=', now()->subDays(7))->exists()) {
                $ran[] = $this->create('full', 'weekly');
                $ran[] = $this->create('csv', 'weekly');
            }
            // monthly: separate full copy, sent to the off-site / external folder when configured
            if (! Backup::where('schedule', 'monthly')->where('status', 'success')->where('created_at', '>=', now()->startOfMonth())->exists()) {
                $m = $this->create('full', 'monthly');
                $ran[] = $m;
                if ($m->status === 'success' && Setting::get('backup_offsite_path')) {
                    try {
                        $this->copyOffsite($m);
                    } catch (\Throwable $e) {
                        $m->update(['message' => $m->message . ' | Off-site copy failed: ' . $e->getMessage()]);
                        ActivityLog::record('backup_failed', $m, 'Off-site copy failed: ' . $e->getMessage());
                    }
                }
            }
            if ($b->status === 'success') $this->cleanup();
        }

        return $ran;
    }

    // --------------------------------------------------------------- encryption

    private function key(): ?string
    {
        $key = (string) config('crm.backup_encryption_key', '');
        if ($key === '') return null;
        if (str_starts_with($key, 'base64:')) $key = substr($key, 7);
        $raw = base64_decode($key, true);

        return $raw !== false && strlen($raw) >= 16 ? $raw : hash('sha256', $key, true);
    }

    private function keys(): array
    {
        $key = $this->key();
        if ($key === null) {
            throw new RuntimeException('BACKUP_ENCRYPTION_KEY is not set in .env');
        }

        return [hash_hmac('sha256', 'encryption', $key, true), hash_hmac('sha256', 'authentication', $key, true)];
    }

    /** AES-256-CBC, streamed in 1 MB chunks, with an HMAC-SHA256 integrity tag at the end */
    public function encryptFile(string $source, string $target): void
    {
        [$encKey, $macKey] = $this->keys();
        $iv = random_bytes(16);
        $in = fopen($source, 'rb');
        $out = fopen($target, 'wb');
        $hmac = hash_init('sha256', HASH_HMAC, $macKey);

        fwrite($out, self::MAGIC . $iv);
        hash_update($hmac, $iv);
        $size = filesize($source);
        $read = 0;
        do {
            $chunk = (string) fread($in, self::CHUNK);
            $read += strlen($chunk);
            $last = $read >= $size;
            $cipher = openssl_encrypt($chunk, 'aes-256-cbc', $encKey, $last ? OPENSSL_RAW_DATA : OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);
            if ($cipher === false) throw new RuntimeException('Encryption failed');
            fwrite($out, $cipher);
            hash_update($hmac, $cipher);
            $iv = substr($cipher, -16);
        } while (! $last);

        fwrite($out, hash_final($hmac, true));
        fclose($in);
        fclose($out);
    }

    public function decryptFile(string $source, string $target): void
    {
        [$encKey, $macKey] = $this->keys();
        $size = filesize($source);
        $in = fopen($source, 'rb');
        if (fread($in, 8) !== self::MAGIC) throw new RuntimeException('Not a CRM encrypted backup file');
        $iv = fread($in, 16);

        // verify integrity before decrypting
        $dataEnd = $size - 32;
        $hmac = hash_init('sha256', HASH_HMAC, $macKey);
        hash_update($hmac, $iv);
        $pos = 24;
        while ($pos < $dataEnd) {
            $chunk = fread($in, min(self::CHUNK, $dataEnd - $pos));
            hash_update($hmac, $chunk);
            $pos += strlen($chunk);
        }
        $tag = fread($in, 32);
        if (! hash_equals(hash_final($hmac, true), (string) $tag)) {
            throw new RuntimeException('Wrong encryption key or damaged backup file');
        }

        fseek($in, 24);
        $out = fopen($target, 'wb');
        $pos = 24;
        while ($pos < $dataEnd) {
            $chunk = fread($in, min(self::CHUNK, $dataEnd - $pos));
            $pos += strlen($chunk);
            $last = $pos >= $dataEnd;
            $plain = openssl_decrypt($chunk, 'aes-256-cbc', $encKey, $last ? OPENSSL_RAW_DATA : OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);
            if ($plain === false) throw new RuntimeException('Decryption failed');
            fwrite($out, $plain);
            $iv = substr($chunk, -16);
        }
        fclose($in);
        fclose($out);
    }

    /** Returns path of the plain zip for a backup (decrypting into $tmp when needed) */
    private function openToZip(Backup $backup, string $tmp): string
    {
        if (! $backup->encrypted) return $backup->fullPath();
        $zip = $tmp . DIRECTORY_SEPARATOR . 'plain.zip';
        $this->decryptFile($backup->fullPath(), $zip);

        return $zip;
    }

    // --------------------------------------------------------------- fs helpers

    private function copyDir(string $from, string $to): void
    {
        if (! is_dir($from)) return;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($it as $item) {
            $dest = $to . DIRECTORY_SEPARATOR . substr($item->getPathname(), strlen($from) + 1);
            if ($item->isDir()) {
                if (! is_dir($dest)) @mkdir($dest, 0775, true);
            } else {
                if (! is_dir(dirname($dest))) @mkdir(dirname($dest), 0775, true);
                copy($item->getPathname(), $dest);
            }
        }
    }

    private function deleteDir(string $dir): void
    {
        if (! is_dir($dir)) return;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }
}
