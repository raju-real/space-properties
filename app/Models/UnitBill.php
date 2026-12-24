<?php

namespace App\Models;

use App\Models\Concerns\HasCharges;
use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** One month's bill of an agreement: rent + charges; paid is kept in step with its collections */
class UnitBill extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use HasCode, HasCharges; // not LogsActivity: Monthly Collection logs one line per action instead of one per bill

    protected static string $codePrefix = 'INV';

    protected $fillable = ['lease_id', 'building_id', 'unit_id', 'tenant_id', 'month', 'charges', 'amount', 'paid', 'status', 'due_date', 'note', 'created_by'];

    protected $casts = ['amount' => 'float', 'paid' => 'float', 'due_date' => 'date'];

    public function lease() { return $this->belongsTo(Lease::class)->withTrashed(); }
    public function building() { return $this->belongsTo(Building::class)->withTrashed(); }
    public function unit() { return $this->belongsTo(BuildingUnit::class, 'unit_id')->withTrashed(); }
    public function tenant() { return $this->belongsTo(Tenant::class)->withTrashed(); }
    public function collections() { return $this->hasMany(RentCollection::class, 'bill_id')->latest('paid_at')->latest('id'); }

    public function due(): float { return max(0, round($this->amount - $this->paid, 2)); }
    public function statusLabel(): string { return opt_label('bill_statuses', $this->status); }
    public function monthLabel(): string { return self::labelForMonth($this->month); }

    public static function labelForMonth(string $month): string
    {
        return __(Carbon::createFromFormat('Y-m-d', $month . '-01')->format('F')) . ' ' . Carbon::createFromFormat('Y-m-d', $month . '-01')->format('Y');
    }

    /** Recount paid from the collections and set the status */
    public function refreshPaid(): void
    {
        $paid = (float) RentCollection::where('bill_id', $this->id)->sum('amount');
        $this->forceFill([
            'paid' => $paid,
            'status' => $paid <= 0 ? 'due' : ($paid + 0.009 >= $this->amount ? 'paid' : 'partial'),
        ])->save();
    }

    public function logLabel(): string { return $this->code . ' ' . $this->month . ' ' . optional($this->unit)->name; }
}
