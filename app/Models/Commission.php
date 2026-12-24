<?php

namespace App\Models;

use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * party = buyer / seller : commission the company earns (paid_amount = received)
 * party = staff          : commission the company pays to a staff member (paid_amount = paid out)
 */
class Commission extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, LogsActivity, Labels;

    protected $fillable = ['property_id', 'booking_id', 'party', 'user_id', 'party_name', 'amount', 'paid_amount', 'status', 'date', 'note', 'created_by'];

    protected $casts = ['date' => 'date', 'amount' => 'float', 'paid_amount' => 'float'];

    protected static function booted(): void
    {
        static::saving(function (Commission $c) {
            $c->paid_amount = min((float) $c->paid_amount, (float) $c->amount);
            $c->status = $c->paid_amount <= 0 ? 'due' : ($c->paid_amount >= $c->amount ? 'paid' : 'partial');
        });
    }

    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function booking() { return $this->belongsTo(Booking::class)->withTrashed(); }
    public function staff() { return $this->belongsTo(User::class, 'user_id')->withTrashed(); }

    public function logLabel(): string { return $this->unique_id . ' ' . $this->party . ' ' . money($this->amount); }

    public function dueAmount(): float { return max(0, $this->amount - $this->paid_amount); }
    public function partyLabel(): string { return self::optionLabel('commission_parties', $this->party); }
    public function statusLabel(): string { return self::optionLabel('commission_statuses', $this->status); }
    public function partyName(): string { return $this->party === 'staff' ? (optional($this->staff)->name ?? '-') : ($this->party_name ?: '-'); }
}
