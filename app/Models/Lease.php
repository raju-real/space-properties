<?php

namespace App\Models;

use App\Models\Concerns\HasCharges;
use App\Models\Concerns\HasCode;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/** Rent agreement between the building and a tenant for one unit */
class Lease extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, HasCharges;

    protected static string $codePrefix = 'AGR';

    protected $fillable = ['building_id', 'unit_id', 'tenant_id', 'start_date', 'end_date', 'charges', 'total_rent', 'security_deposit', 'advance_amount',
        'rent_due_day', 'notice_months', 'terms', 'status', 'ended_on', 'end_note', 'notes', 'created_by'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'ended_on' => 'date',
        'total_rent' => 'float', 'security_deposit' => 'float', 'advance_amount' => 'float'];

    public function building() { return $this->belongsTo(Building::class)->withTrashed(); }
    public function unit() { return $this->belongsTo(BuildingUnit::class, 'unit_id')->withTrashed(); }
    public function tenant() { return $this->belongsTo(Tenant::class)->withTrashed(); }
    public function bills() { return $this->hasMany(UnitBill::class)->orderByDesc('month'); }
    public function collections() { return $this->hasMany(RentCollection::class)->latest('paid_at')->latest('id'); }
    protected static function booted(): void
    {
        static::forceDeleting(fn (self $l) => $l->documents()->get()->each->delete());
    }

    public function documents() { return $this->morphMany(Document::class, 'documentable')->latest('id'); }

    public function statusLabel(): string { return opt_label('lease_statuses', $this->status); }

    /** Agreements that cover any day of the month (Y-m) */
    public function scopeActiveIn($q, string $month)
    {
        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        return $q->where('start_date', '<=', $end->toDateString())
            ->where(fn ($w) => $w->whereNull('end_date')->orWhere('end_date', '>=', $start->toDateString()))
            ->where(fn ($w) => $w->where('status', 'active')->orWhere('ended_on', '>=', $start->toDateString()));
    }

    public function isExpired(): bool
    {
        return $this->status === 'active' && $this->end_date && $this->end_date->lt(today());
    }

    public function isExpiringSoon(): bool
    {
        return $this->status === 'active' && $this->end_date && $this->end_date->between(today(), today()->addDays(30));
    }

    public function dueTotal(): float
    {
        return (float) $this->bills()->whereColumn('paid', '<', 'amount')->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d');
    }

    public function logLabel(): string
    {
        return $this->code . ' ' . optional($this->tenant)->name . ' · ' . optional($this->unit)->name;
    }

    /** Agreement text with its [tokens] filled in */
    public function renderedTerms(): string
    {
        $tokens = [
            '[tenant_name]' => e(optional($this->tenant)->name), '[tenant_nid]' => e(optional($this->tenant)->nid),
            '[tenant_mobile]' => e(optional($this->tenant)->mobile),
            '[building]' => e(optional($this->building)->name), '[address]' => e(optional($this->building)->address),
            '[unit]' => e(optional($this->unit)->name), '[floor]' => e(optional($this->unit)->floor),
            '[owner_name]' => e(optional($this->building)->owner_name ?: setting('company_name')),
            '[total_rent]' => e(money($this->total_rent)), '[deposit]' => e(money($this->security_deposit)), '[advance]' => e(money($this->advance_amount)),
            '[start_date]' => e(dt($this->start_date)), '[end_date]' => e($this->end_date ? dt($this->end_date) : __('Open')),
            '[due_day]' => (int) $this->rent_due_day, '[notice_months]' => (int) $this->notice_months, '[company]' => e(setting('company_name')),
        ];

        return strtr(rich_text((string) $this->terms), $tokens);
    }
}
