<?php

namespace App\Models;

use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceRecord extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, LogsActivity, Labels;

    protected $fillable = ['property_id', 'rental_id', 'date', 'title', 'description', 'cost', 'vendor', 'status', 'created_by'];

    protected $casts = ['date' => 'date', 'cost' => 'float'];

    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function rental() { return $this->belongsTo(Rental::class)->withTrashed(); }

    public function statusLabel(): string { return self::optionLabel('maintenance_statuses', $this->status); }
}
