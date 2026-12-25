<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Restricts a query to records the user may see:
 * Super Admin / Manager / Accountant see everything, other roles only
 * records assigned to them or created by them.
 */
trait VisibleToUser
{
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user || $user->seesAllRecords()) {
            return $query;
        }
        $table = $this->getTable();

        return $query->where(function ($q) use ($user, $table) {
            $q->where("$table.assigned_to", $user->id)->orWhere("$table.created_by", $user->id);
        });
    }

    /** Same rule as scopeVisibleTo() for one loaded record: use it before linking to the record */
    public function isVisibleTo(?User $user): bool
    {
        return $user && ($user->seesAllRecords() || (int) $this->assigned_to === $user->id || (int) $this->created_by === $user->id);
    }
}
