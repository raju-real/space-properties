<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** One period's bill of a land lease (a month, a quarter, a year...). paid is kept in step with its collections. */
class LandBill extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use HasCode; // not LogsActivity: the collection page logs one line per action instead of one per bill

    protected static string $codePrefix = 'LB';

    protected $fillable = ['land_lease_id', 'property_id', 'client_id', 'period_start', 'period_end', 'amount', 'paid', 'status', 'due_date', 'note', 'created_by'];

    protected $casts = ['amount' => 'float', 'paid' => 'float', 'period_start' => 'date', 'period_end' => 'date', 'due_date' => 'date'];

    public function lease() { return $this->belongsTo(LandLease::class, 'land_lease_id')->withTrashed(); }
    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function collections() { return $this->hasMany(LandCollection::class, 'bill_id')->latest('paid_at')->latest('id'); }

    public function due(): float { return max(0, round($this->amount - $this->paid, 2)); }
    public function statusLabel(): string { return opt_label('bill_statuses', $this->status); }
    public function isOverdue(): bool { return $this->due() > 0 && $this->due_date && $this->due_date->lt(today()); }

    /** "January 2026" for a calendar month, "Jan 2026 - Mar 2026" for whole months, else the two dates */
    public function periodLabel(): string
    {
        return self::labelFor($this->period_start, $this->period_end);
    }

    public static function labelFor(Carbon $s, Carbon $e): string
    {
        $wholeMonths = $s->day === 1 && $e->isSameDay($e->copy()->endOfMonth());
        if ($wholeMonths && $s->isSameMonth($e)) return __($s->format('F')) . ' ' . $s->format('Y');
        if ($wholeMonths) return __($s->format('M')) . ' ' . $s->format('Y') . ' – ' . __($e->format('M')) . ' ' . $e->format('Y');

        return dt($s) . ' – ' . dt($e);
    }

    /** Recount paid from the collections and set the status */
    public function refreshPaid(): void
    {
        $paid = (float) LandCollection::where('bill_id', $this->id)->sum('amount');
        $this->forceFill([
            'paid' => $paid,
            'status' => $paid <= 0 && $this->amount > 0 ? 'due' : ($paid + 0.009 >= $this->amount ? 'paid' : 'partial'),
        ])->save();
    }

    public function logLabel(): string { return $this->code . ' ' . $this->period_start->toDateString(); }
}
