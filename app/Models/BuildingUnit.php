<?php

namespace App\Models;

use App\Models\Concerns\HasCharges;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A flat / shop / office ... of a building, with its monthly rent and charges */
class BuildingUnit extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, LogsActivity, HasCharges;

    protected $fillable = ['building_id', 'name', 'floor', 'unit_type', 'size', 'bedrooms', 'bathrooms', 'charges', 'total_rent', 'status', 'is_active', 'sort', 'notes'];

    protected $casts = ['total_rent' => 'float', 'is_active' => 'boolean'];

    public function building() { return $this->belongsTo(Building::class)->withTrashed(); }
    public function leases() { return $this->hasMany(Lease::class, 'unit_id')->latest('start_date'); }
    public function activeLease() { return $this->hasOne(Lease::class, 'unit_id')->where('status', 'active')->latestOfMany('start_date'); }
    public function bills() { return $this->hasMany(UnitBill::class, 'unit_id'); }

    public function typeLabel(): string { return opt_label('unit_types', $this->unit_type); }
    public function statusLabel(): string { return opt_label('unit_statuses', $this->status); }

    /** "Green View · 3B" */
    public function fullName(): string
    {
        return ($this->building->name ?? '') . ' · ' . $this->name;
    }

    public function logLabel(): string { return $this->fullName(); }
}
