<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels, VisibleToUser;

    protected static string $codePrefix = 'BKG';

    protected $fillable = [
        'client_id', 'property_id', 'lead_id', 'booking_date', 'agreed_price', 'booking_amount', 'status', 'agreement_no',
        'agreement_date', 'agreement_notes', 'sale_status', 'sold_at', 'notes', 'assigned_to', 'created_by',
    ];

    protected $casts = [
        'booking_date' => 'date', 'agreement_date' => 'date', 'sold_at' => 'date',
        'agreed_price' => 'float', 'booking_amount' => 'float',
    ];

    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function lead() { return $this->belongsTo(Lead::class)->withTrashed(); }
    public function payments() { return $this->hasMany(Payment::class)->orderBy('paid_at')->orderBy('id'); }
    public function commissions() { return $this->hasMany(Commission::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to')->withTrashed(); }

    public function paidTotal(): float
    {
        return (float) ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }

    public function dueAmount(): float
    {
        return max(0, $this->agreed_price - $this->paidTotal());
    }

    public function statusLabel(): string { return self::optionLabel('booking_statuses', $this->status); }
    public function saleStatusLabel(): string { return self::optionLabel('sale_statuses', $this->sale_status); }
}
