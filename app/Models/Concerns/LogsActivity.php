<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/**
 * Writes created / updated / deleted / restored events to the activity log.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($m) => ActivityLog::record('created', $m));
        static::updated(function ($m) {
            $changes = collect($m->getChanges())->except(['updated_at', 'code'])->all();
            if ($changes) {
                $old = collect($changes)->mapWithKeys(fn ($v, $k) => [$k => $m->getOriginal($k)])->all();
                ActivityLog::record('updated', $m, null, ['old' => $old, 'new' => $changes]);
            }
        });
        static::deleted(fn ($m) => ActivityLog::record(
            method_exists($m, 'isForceDeleting') && ! $m->isForceDeleting() ? 'deleted' : 'force_deleted', $m
        ));
        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($m) => ActivityLog::record('restored', $m));
        }
    }

    /** Short label used in logs and the recycle bin */
    public function logLabel(): string
    {
        return trim(($this->code ?? $this->unique_id) . ' ' . ($this->title ?? $this->name ?? ''));
    }
}
