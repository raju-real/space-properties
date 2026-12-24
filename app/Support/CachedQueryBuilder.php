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

    /** Bulk inserts skip model events, so give every new row its unique_id here */
    private function withUniqueIds(array $values): array
    {
        if ($values === []) return $values;
        $single = ! is_array(reset($values));
        $rows = $single ? [$values] : $values;
        foreach ($rows as &$row) {
            if (empty($row['unique_id'])) $row['unique_id'] = UniqueId::make($this->from);
        }

        return $single ? $rows[0] : $rows;
    }

    public function insert(array $values)
    {
        return tap(parent::insert($this->withUniqueIds($values)), fn () => $this->changed());
    }

    public function insertGetId(array $values, $sequence = null)
    {
        return tap(parent::insertGetId($this->withUniqueIds($values), $sequence), fn () => $this->changed());
    }

    public function insertOrIgnore(array $values)
    {
        return tap(parent::insertOrIgnore($this->withUniqueIds($values)), fn () => $this->changed());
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
        $values = $this->withUniqueIds($values);
        // New rows get a unique_id; existing rows must keep theirs
        $first = is_array(reset($values)) ? reset($values) : $values;
        $update = array_values(array_diff($update ?? array_keys($first), ['unique_id']));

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
