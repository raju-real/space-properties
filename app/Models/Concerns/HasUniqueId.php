<?php

namespace App\Models\Concerns;

use App\Support\UniqueId;

/**
 * Every model has a `unique_id` (10 random letters) that is used in URLs instead of the numeric id:
 * route('admin.clients.show', $client) gives /admin/clients/xlylydutbd and route model binding finds it.
 * The numeric id stays internal (foreign keys, joins); never print it or put it in a link or form value.
 */
trait HasUniqueId
{
    public static function bootHasUniqueId(): void
    {
        static::creating(function ($model) {
            if (empty($model->unique_id)) {
                $model->unique_id = UniqueId::make($model->getTable());
            }
        });
    }

    /** A model turned into JSON / an array never carries its numeric id */
    public function initializeHasUniqueId(): void
    {
        $this->makeHidden('id');
    }

    public function getRouteKeyName(): string
    {
        return 'unique_id';
    }

    /** Model::findByUid('xlylydutbd') */
    public static function findByUid(?string $uid): ?static
    {
        return UniqueId::valid($uid) ? static::where('unique_id', $uid)->first() : null;
    }

    /** Numeric id for a unique id (internal use only), or null */
    public static function idFromUid(?string $uid): ?int
    {
        if (! UniqueId::valid($uid)) return null;
        $q = static::query();
        if (method_exists(static::class, 'bootSoftDeletes')) $q->withTrashed();

        return ($id = $q->where('unique_id', $uid)->value('id')) ? (int) $id : null;
    }
}
