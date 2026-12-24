<?php

namespace App\Observers;

use App\Support\QueryCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Run-time cache refresh: when a record is created, changed, deleted or restored,
 * every cached query that read its table is refreshed on the next request.
 */
class ModelCacheObserver
{
    public function saved(Model $model): void
    {
        QueryCache::bump($model->getTable());
    }

    public function deleted(Model $model): void
    {
        QueryCache::bump($model->getTable());
    }

    public function restored(Model $model): void
    {
        QueryCache::bump($model->getTable());
    }

    public function forceDeleted(Model $model): void
    {
        QueryCache::bump($model->getTable());
    }
}
