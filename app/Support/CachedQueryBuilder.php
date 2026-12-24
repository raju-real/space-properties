<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

/**
 * Query builder used by every CRM model (trait CachesQueries).
 * SELECTs are answered from the cache; inserts / updates / deletes give the table a new version
 * so the next read is fresh. This also covers bulk writes such as Model::where(...)->update(),
 * which do not fire model events.
 */
class CachedQueryBuilder extends Builder
{
    protected function runSelect()
    {
        $sql = $this->toSql();
        if (! QueryCache::cacheable($this, $sql)) {
            return parent::runSelect();
        }

        return QueryCache::select($this, $sql, $this->getBindings(), fn () => parent::runSelect());
    }

    private function changed()
    {
        QueryCache::bump($this->from);
    }

    public function insert(array $values)
    {
        return tap(parent::insert($values), fn () => $this->changed());
    }

    public function insertGetId(array $values, $sequence = null)
    {
        return tap(parent::insertGetId($values, $sequence), fn () => $this->changed());
    }

    public function insertOrIgnore(array $values)
    {
        return tap(parent::insertOrIgnore($values), fn () => $this->changed());
    }

    public function insertUsing(array $columns, $query)
    {
        return tap(parent::insertUsing($columns, $query), fn () => $this->changed());
    }

    public function update(array $values)
    {
        return tap(parent::update($values), fn () => $this->changed());
    }

    public function upsert(array $values, $uniqueBy, $update = null)
    {
        return tap(parent::upsert($values, $uniqueBy, $update), fn () => $this->changed());
    }

    public function delete($id = null)
    {
        return tap(parent::delete($id), fn () => $this->changed());
    }

    public function truncate()
    {
        parent::truncate();
        $this->changed();
    }
}
