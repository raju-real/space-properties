<?php

namespace App\Console\Commands;

use App\Models\Backup;
use App\Services\BackupService;
use Illuminate\Console\Command;

/**
 * Command-line restore (for very large backups, or when the web panel cannot be opened).
 *
 * php artisan crm:restore --list                                   -> list backups in the backup folder
 * php artisan crm:restore spm-full-monthly-20260101-020000.zip.enc -> restore a file from the backup folder
 * php artisan crm:restore "E:\SPM-Backups\spm-full-....zip.enc"    -> restore a file from an external drive / USB
 * php artisan crm:restore <file> --no-files                         -> database only (skip photos / documents)
 */
class RestoreCommand extends Command
{
    protected $signature = 'crm:restore {file? : Backup file name (in the backup folder) or full path} {--list : List available backups} {--no-files : Restore the database only} {--force : Do not ask for confirmation}';

    protected $description = 'Restore the CRM from a backup file (a safety backup of the current data is taken first)';

    public function handle(BackupService $service): int
    {
        if ($this->option('list') || ! $this->argument('file')) {
            $rows = collect(glob($service->dir() . DIRECTORY_SEPARATOR . 'spm-*'))
                ->map(fn ($p) => [basename($p), human_size(filesize($p)), date('Y-m-d H:i', filemtime($p))])
                ->sortByDesc(2)->values()->all();
            $this->table(['File', 'Size', 'Date'], $rows);
            $this->line('Backup folder: ' . $service->dir());

            return self::SUCCESS;
        }

        $file = $this->argument('file');
        $inDir = $service->dir() . DIRECTORY_SEPARATOR . basename($file);
        $path = is_file($file) ? realpath($file) : (is_file($inDir) ? $inDir : null);
        if (! $path) {
            $this->error('Backup file not found: ' . $file);

            return self::FAILURE;
        }

        // Files outside the backup folder are copied in and registered first
        $backup = dirname($path) === rtrim($service->dir(), '\\/')
            ? Backup::firstWhere('filename', basename($path))
            : null;
        if (! $backup) {
            $backup = $service->registerUploaded($path, basename($path), null);
        }

        [$ok, $messages] = $service->verify($backup);
        foreach ($messages as $m) $this->line(' - ' . $m);
        if (! $ok) {
            $this->error('The backup file is NOT valid. Nothing was changed.');

            return self::FAILURE;
        }

        $this->warn('ALL current data will be replaced with the data in: ' . $backup->filename);
        $this->line('A safety backup of the current data is taken first.');
        if (! $this->option('force') && ! $this->confirm('Continue with the restore?')) {
            $this->info('Cancelled.');

            return self::SUCCESS;
        }

        try {
            $done = $service->restore($backup, null, ! $this->option('no-files'));
        } catch (\Throwable $e) {
            $this->error('Restore failed: ' . $e->getMessage());

            return self::FAILURE;
        }
        foreach ($done as $d) $this->info(' ✔ ' . $d);
        $this->info('Restore completed.');

        return self::SUCCESS;
    }
}
