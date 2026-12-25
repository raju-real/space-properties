<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * php artisan crm:demo-reset            -> asks for confirmation, takes a FULL backup, wipes ALL data and files, loads the demo data
 * php artisan crm:demo-reset --force    -> same without the question (scripts / training PCs)
 * php artisan crm:demo-reset --empty    -> wipe and start with only the Super Admin (no demo data)
 *
 * The backup is taken first and the command stops if it fails, so the old data can always be restored
 * from Backup & Restore (or: php artisan crm:restore).
 */
class DemoResetCommand extends Command
{
    protected $signature = 'crm:demo-reset {--force : Do not ask for confirmation} {--empty : Do not load demo data, only the Super Admin}';

    protected $description = 'Back up, then wipe all CRM data and uploaded files and load the demo data';

    /** Upload folders that belong to records (cleared together with the database) */
    private const FOLDERS = ['uploads/properties', 'uploads/branding', 'storage/app/private/documents', 'storage/app/private/properties'];

    public function handle(BackupService $backups): int
    {
        $this->warn('This deletes EVERY record (properties, clients, leads, buildings, users ...) and every uploaded photo, video and document.');
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('The app is in production mode: add --force if you really want to do this.');

            return self::INVALID;
        }
        if (! $this->option('force') && ! $this->confirm('A full backup is taken first. Continue?')) {
            $this->info('Cancelled. Nothing was changed.');

            return self::SUCCESS;
        }

        $this->info('1/4 Taking a full backup ...');
        $backup = $backups->create('full', 'manual');
        if ($backup->status !== 'success') {
            $this->error('Backup FAILED, nothing was deleted: ' . $backup->message);

            return self::FAILURE;
        }
        $this->line('    ' . $backup->fullPath() . ' (' . human_size($backup->size) . ')');

        $this->info('2/4 Rebuilding the database ...');
        Artisan::call('migrate:fresh', ['--force' => true]);

        $this->info('3/4 Removing uploaded files ...');
        foreach (self::FOLDERS as $folder) {
            File::deleteDirectory(base_path($folder), true); // keep the folder itself (and its .htaccess)
        }

        $this->info('4/4 Loading data ...');
        Artisan::call('db:seed', ['--class' => $this->option('empty') ? 'Database\\Seeders\\DatabaseSeeder' : DemoDataSeeder::class, '--force' => true]);
        $this->line(trim(Artisan::output()));

        // the backups table was emptied too: register the backup files that are on disk again
        $backups->resyncRegister();
        Cache::flush();

        $this->info('Done. Your previous data is in ' . $backup->filename . ' (Settings -> Backup & Restore -> Restore).');

        return self::SUCCESS;
    }
}
