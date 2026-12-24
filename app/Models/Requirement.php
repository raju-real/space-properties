<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A manually entered client requirement, e.g. a client sends on WhatsApp:
 * "I need a 3-bed flat in Mirpur under 80 lakh". Staff record it with a next follow-up date
 * and the CRM suggests matching properties.
 */
class Requirement extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels, VisibleToUser;

    protected static string $codePrefix = 'REQ';

    protected $fillable = [
        'client_id', 'purpose', 'property_type', 'preferred_location', 'budget_min', 'budget_max', 'size_min', 'size_max',
        'size_unit', 'bedrooms', 'details', 'source', 'priority', 'status', 'next_follow_up_at', 'assigned_to', 'created_by',
    ];

    protected $casts = [
        'next_follow_up_at' => 'datetime',
        'budget_min' => 'float', 'budget_max' => 'float', 'size_min' => 'float', 'size_max' => 'float',
    ];

    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function followUps() { return $this->hasMany(FollowUp::class)->latest('follow_up_at'); }
    public function leads() { return $this->hasMany(Lead::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to')->withTrashed(); }
    public function creator() { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }

    public function logLabel(): string { return $this->code . ' ' . optional($this->client)->name; }

    public function scopeOpen($q) { return $q->whereIn('status', ['open', 'in_progress', 'matched']); }

    public function statusLabel(): string { return self::optionLabel('requirement_statuses', $this->status); }
    public function priorityLabel(): string { return self::optionLabel('priorities', $this->priority); }
    public function purposeLabel(): string { return self::optionLabel('requirement_purposes', $this->purpose); }
    public function sourceLabel(): string { return self::optionLabel('sources', $this->source); }
    public function typeLabel(): string { return $this->property_type ? self::optionLabel('property_types', $this->property_type) : __('Any'); }

    public function budgetLabel(): string
    {
        if (! $this->budget_min && ! $this->budget_max) return __('Any');
        if (! $this->budget_min) return __('Up to') . ' ' . money($this->budget_max);
        if (! $this->budget_max) return __('From') . ' ' . money($this->budget_min);

        return money($this->budget_min) . ' - ' . money($this->budget_max);
    }

    public function sizeLabel(): string
    {
        if (! $this->size_min && ! $this->size_max) return __('Any');
        $unit = self::optionLabel('size_units', $this->size_unit);

        return trim(($this->size_min ? num($this->size_min) : '0') . ' - ' . ($this->size_max ? num($this->size_max) : '∞') . ' ' . $unit);
    }

    /** Active, available properties that match this requirement (purpose, type, location, budget, size, beds) */
    public function matchingProperties(int $limit = 12)
    {
        return Property::query()->with('coverPhoto')
            ->active()->where('status', 'available')
            ->where('purpose', $this->purpose === 'rent' ? 'rent' : 'sale')
            ->when($this->property_type, fn ($q) => $q->where('type', $this->property_type))
            ->when($this->preferred_location, function ($q) {
                $words = array_filter(
                    preg_split('/[\s,\/]+/u', $this->preferred_location, -1, PREG_SPLIT_NO_EMPTY),
                    fn ($w) => mb_strlen($w) >= 3
                );
                if ($words) {
                    $q->where(function ($q) use ($words) {
                        foreach ($words as $w) {
                            $q->orWhere('location', 'like', "%$w%")->orWhere('address', 'like', "%$w%")->orWhere('city', 'like', "%$w%");
                        }
                    });
                }
            })
            // up to 10% above max budget / 20% below min budget is still shown
            ->when($this->budget_max, fn ($q) => $q->where(fn ($q) => $q->whereNull('price')->orWhere('price', '<=', $this->budget_max * 1.10)))
            ->when($this->budget_min, fn ($q) => $q->where(fn ($q) => $q->whereNull('price')->orWhere('price', '>=', $this->budget_min * 0.8)))
            ->when($this->size_min && $this->size_unit, fn ($q) => $q->where(fn ($q) => $q->where('size_unit', '!=', $this->size_unit)->orWhereNull('size')->orWhere('size', '>=', $this->size_min)))
            ->when($this->size_max && $this->size_unit, fn ($q) => $q->where(fn ($q) => $q->where('size_unit', '!=', $this->size_unit)->orWhereNull('size')->orWhere('size', '<=', $this->size_max)))
            ->when($this->bedrooms, fn ($q) => $q->where(fn ($q) => $q->whereNull('bedrooms')->orWhere('bedrooms', '>=', $this->bedrooms)))
            ->latest()->limit($limit)->get();
    }
}
