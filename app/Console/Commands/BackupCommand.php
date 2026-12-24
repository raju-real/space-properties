<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

/**
 * php artisan crm:backup                 -> run whatever scheduled backups are due (daily/weekly/monthly)
 * php artisan crm:backup database        -> database backup now
 * php artisan crm:backup full            -> full backup (database + photos + documents + source code)
 * php artisan crm:backup csv             -> Excel/CSV export of every table
 * php artisan crm:backup full --offsite  -> full backup and copy it to the off-site / external folder
 * php artisan crm:backup --cleanup       -> apply the retention rules only
 */
class BackupCommand extends Command
{
    protected $signature = 'crm:backup {type? : database | full | csv} {--offsite : Copy the new backup to the off-site folder} {--cleanup : Only remove old backups}';

    protected $description = 'Create CRM backups (database / full / csv) or run due scheduled backups';

    public function handle(BackupService $service): int
    {
        if ($this->option('cleanup')) {
            $removed = $service->cleanup();
            $this->info('Removed ' . count($removed) . ' old backup(s).');

            return self::SUCCESS;
        }

        $type = $this->argument('type');
        if (! $type) {
            $ran = $service->runDueSchedules();
            if (! $ran) $this->info('No scheduled backup is due right now.');
            foreach ($ran as $b) $this->line(strtoupper($b->status) . '  ' . $b->filename . '  ' . $b->message);

            return collect($ran)->contains('status', 'failed') ? self::FAILURE : self::SUCCESS;
        }

        if (! in_array($type, ['database', 'full', 'csv'], true)) {
            $this->error('Type must be database, full or csv');

            return self::INVALID;
        }

        $backup = $service->create($type, 'manual');
        if ($backup->status !== 'success') {
            $this->error('Backup FAILED: ' . $backup->message);

            return self::FAILURE;
        }
        $this->info('Backup created: ' . $backup->fullPath() . ' (' . human_size($backup->size) . ')');

        if ($this->option('offsite')) {
            $this->info('Copied to: ' . $service->copyOffsite($backup));
        }

        return self::SUCCESS;
    }
}
