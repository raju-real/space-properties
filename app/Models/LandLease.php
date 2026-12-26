<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Land lease: a land property (or a part of it) leased to a client.
 * Rent is set for ONE period of the billing cycle (a month, a quarter, half a year, a year, N months or the
 * whole term). Bills are made per period by App\Services\LandBilling; the rent can rise by a percentage every N years.
 */
class LandLease extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity;

    protected static string $codePrefix = 'LL';

    protected $fillable = ['property_id', 'client_id', 'portion', 'land_area', 'land_use', 'start_date', 'end_date', 'billing_cycle', 'cycle_months',
        'rent_amount', 'increment_percent', 'increment_years', 'security_deposit', 'advance_amount', 'due_days', 'notice_months', 'terms',
        'status', 'ended_on', 'end_note', 'notes', 'assigned_to', 'created_by'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'ended_on' => 'date', 'rent_amount' => 'float', 'increment_percent' => 'float',
        'security_deposit' => 'float', 'advance_amount' => 'float', 'cycle_months' => 'integer', 'increment_years' => 'integer', 'due_days' => 'integer'];

    protected static function booted(): void
    {
        static::forceDeleting(fn (self $l) => $l->documents()->get()->each->delete());
    }

    /**
     * Adds the open-bill figures of each lease: due_sum, overdue_sum (pay-by date passed), open_count, oldest_due.
     * (Laravel 9's withSum cannot sum an expression such as "amount - paid".)
     */
    public function scopeWithDues($query, bool $all = false)
    {
        if (! $query->getQuery()->columns) $query->select('land_leases.*');
        $open = fn () => LandBill::query()->whereColumn('land_bills.land_lease_id', 'land_leases.id')->whereColumn('paid', '<', 'amount');
        $query->addSelect(['due_sum' => $open()->selectRaw('COALESCE(SUM(amount - paid), 0)')]);
        if ($all) {
            $query->addSelect([
                'overdue_sum' => $open()->where('due_date', '<', today()->toDateString())->selectRaw('COALESCE(SUM(amount - paid), 0)'),
                'open_count' => $open()->selectRaw('COUNT(*)'),
                'oldest_due' => $open()->selectRaw('MIN(due_date)'),
            ]);
        }

        return $query;
    }

    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function bills() { return $this->hasMany(LandBill::class)->orderByDesc('period_start'); }
    public function collections() { return $this->hasMany(LandCollection::class)->latest('paid_at')->latest('id'); }
    public function documents() { return $this->morphMany(Document::class, 'documentable')->latest('id'); }

    public function statusLabel(): string { return opt_label('lease_statuses', $this->status); }
    public function cycleLabel(): string
    {
        return $this->billing_cycle === 'custom'
            ? trans_choice('Every :count month|Every :count months', (int) $this->cycle_months, ['count' => (int) $this->cycle_months])
            : opt_label('land_billing_cycles', $this->billing_cycle);
    }
    public function landUseLabel(): string { return $this->land_use ? opt_label('land_uses', $this->land_use) : ''; }

    /** Months covered by one bill; null for a one-time lease (one bill for the whole term) */
    public function monthsPerPeriod(): ?int
    {
        if ($this->billing_cycle === 'one_time') return null;
        if ($this->billing_cycle === 'custom') return max(1, (int) $this->cycle_months);

        return config('crm.land_cycle_months.' . $this->billing_cycle, 1);
    }

    /** "per month", "per 3 months", "per year", "for the whole term" */
    public function perLabel(): string
    {
        $m = $this->monthsPerPeriod();

        return match (true) {
            $m === null => __('for the whole term'),
            $m === 1 => __('per month'),
            $m === 12 => __('per year'),
            $m % 12 === 0 => trans_choice('per :count year|per :count years', $m / 12, ['count' => $m / 12]),
            default => trans_choice('per :count month|per :count months', $m, ['count' => $m]),
        };
    }

    /** Last day the lease covers (ended early, or its expiry), or null when open-ended */
    public function lastDay(): ?Carbon
    {
        $ends = array_filter([$this->ended_on, $this->end_date]);

        return $ends ? Carbon::parse(min(array_map(fn ($d) => $d->toDateString(), $ends))) : null;
    }

    /** [start, end] of the period that starts on $start (the last period stops at the lease end) */
    public function periodRange(Carbon $start): array
    {
        $months = $this->monthsPerPeriod();
        $end = $months === null ? ($this->end_date ? $this->end_date->copy() : $start->copy()->addYear()->subDay()) : $start->copy()->addMonthsNoOverflow($months)->subDay();
        if (($last = $this->lastDay()) && $end->gt($last)) $end = $last->copy();

        return [$start->copy(), $end];
    }

    /** Start dates of every period that has begun on or before $upto */
    public function periodStarts(Carbon $upto): array
    {
        $starts = [];
        $last = $this->lastDay();
        $start = $this->start_date->copy();
        $months = $this->monthsPerPeriod();
        for ($i = 0; $i < 600; $i++) {
            $s = $months === null ? $start->copy() : $start->copy()->addMonthsNoOverflow($months * $i);
            if ($s->gt($upto) || ($last && $s->gt($last))) break;
            $starts[] = $s;
            if ($months === null) break;
        }

        return $starts;
    }

    /** Rent for the period starting on $start: the yearly increase applied, and a short last period charged by its days */
    public function amountFor(Carbon $start): float
    {
        $amount = $this->rent_amount;
        if ($this->increment_percent > 0 && $this->increment_years > 0) {
            $steps = intdiv($this->start_date->diffInYears($start), $this->increment_years);
            $amount *= (1 + $this->increment_percent / 100) ** $steps;
        }
        $months = $this->monthsPerPeriod();
        if ($months !== null) {
            [$s, $e] = $this->periodRange($start);
            $full = $s->diffInDays($s->copy()->addMonthsNoOverflow($months));
            $days = $s->diffInDays($e) + 1;
            if ($days < $full) $amount = $amount * $days / $full;
        }

        return round($amount);
    }

    /** Rent of the period running today (after increases), for lists */
    public function currentRent(): float
    {
        $starts = $this->periodStarts(today()->max($this->start_date));

        return $starts ? $this->amountFor(end($starts)) : $this->rent_amount;
    }

    /** Start of the next period that has no bill yet (null when the lease has ended) */
    public function nextPeriodStart(): ?Carbon
    {
        $months = $this->monthsPerPeriod();
        $lastBill = $this->bills()->max('period_start');
        $next = $lastBill ? ($months === null ? null : Carbon::parse($lastBill)->addMonthsNoOverflow($months)) : $this->start_date->copy();
        if (! $next || ($this->lastDay() && $next->gt($this->lastDay()))) return null;

        return $next;
    }

    public function isExpired(): bool
    {
        return $this->status === 'active' && $this->end_date && $this->end_date->lt(today());
    }

    public function isExpiringSoon(): bool
    {
        return $this->status === 'active' && $this->end_date && $this->end_date->between(today(), today()->addDays(60));
    }

    public function dueTotal(): float
    {
        return (float) $this->bills()->whereColumn('paid', '<', 'amount')->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d');
    }

    public function logLabel(): string
    {
        return $this->code . ' ' . optional($this->client)->name . ' · ' . optional($this->property)->code;
    }

    /** Lease text with its [tokens] filled in */
    public function renderedTerms(): string
    {
        $p = $this->property;
        $tokens = [
            '[lessee_name]' => e(optional($this->client)->name), '[lessee_mobile]' => e(optional($this->client)->mobile),
            '[lessee_address]' => e(optional($this->client)->address),
            '[property]' => e(optional($p)->title), '[property_id]' => e(optional($p)->code), '[address]' => e(trim(optional($p)->address . ', ' . optional($p)->location, ', ')),
            '[portion]' => e($this->portion ?: __('Whole land')), '[land_area]' => e($this->land_area ?: optional($p)->sizeLabel()), '[land_use]' => e($this->landUseLabel()),
            '[owner_name]' => e(optional($p)->owner_name ?: setting('company_name')),
            '[rent]' => e(money($this->rent_amount)), '[cycle]' => e($this->cycleLabel()), '[per]' => e($this->perLabel()),
            '[increment]' => $this->increment_percent > 0 && $this->increment_years > 0
                ? e(__(':percent% every :years year(s)', ['percent' => rtrim(rtrim(number_format($this->increment_percent, 2), '0'), '.'), 'years' => $this->increment_years])) : e(__('No increase')),
            '[deposit]' => e(money($this->security_deposit)), '[advance]' => e(money($this->advance_amount)),
            '[start_date]' => e(dt($this->start_date)), '[end_date]' => e($this->end_date ? dt($this->end_date) : __('Open')),
            '[due_days]' => (int) $this->due_days, '[notice_months]' => (int) $this->notice_months, '[company]' => e(setting('company_name')),
        ];

        return strtr(rich_text((string) $this->terms), $tokens);
    }
}
