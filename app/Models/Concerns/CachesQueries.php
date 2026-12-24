<?php

namespace App\Models\Concerns;

use App\Support\CachedQueryBuilder;

/**
 * Model cache: every query of this model goes through the cache (see App\Support\QueryCache).
 * The ModelCacheObserver refreshes the model's table on create / update / delete / restore.
 */
trait CachesQueries
{
    protected function newBaseQueryBuilder()
    {
        $connection = $this->getConnection();

        return new CachedQueryBuilder($connection, $connection->getQueryGrammar(), $connection->getPostProcessor());
    }
}
