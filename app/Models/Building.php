<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A building with rentable units (Building Management) */
class Building extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity;

    protected static string $codePrefix = 'BLD';

    protected $fillable = ['name', 'property_id', 'address', 'location', 'owner_name', 'owner_mobile', 'caretaker_name', 'caretaker_mobile',
        'floors', 'rent_due_day', 'notes', 'is_active', 'created_by'];

    protected $casts = ['is_active' => 'boolean'];

    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function units() { return $this->hasMany(BuildingUnit::class)->orderBy('sort')->orderBy('name'); }
    public function leases() { return $this->hasMany(Lease::class); }
    public function bills() { return $this->hasMany(UnitBill::class); }
    public function collections() { return $this->hasMany(RentCollection::class); }
    /** Permanent delete (recycle bin): the database removes units, agreements, bills and receipts; remove the document files too */
    protected static function booted(): void
    {
        static::forceDeleting(function (self $b) {
            Document::whereIn('documentable_id', $b->leases()->withTrashed()->pluck('id'))->where('documentable_type', 'lease')->get()->each->delete();
            $b->documents()->get()->each->delete();
        });
    }

    public function documents() { return $this->morphMany(Document::class, 'documentable')->latest('id'); }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) return $q;

        return $q->where(fn ($w) => $w->where('code', 'like', "%$term%")->orWhere('name', 'like', "%$term%")
            ->orWhere('location', 'like', "%$term%")->orWhere('address', 'like', "%$term%")->orWhere('owner_name', 'like', "%$term%"));
    }
}
