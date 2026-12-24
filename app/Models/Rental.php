<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rental extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels;

    protected static string $codePrefix = 'RNT';

    protected $fillable = ['property_id', 'tenant_id', 'monthly_rent', 'security_deposit', 'start_date', 'end_date', 'rent_due_day', 'status', 'notes', 'created_by'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'monthly_rent' => 'float', 'security_deposit' => 'float'];

    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function tenant() { return $this->belongsTo(Client::class, 'tenant_id')->withTrashed(); }
    public function payments() { return $this->hasMany(RentPayment::class)->orderByDesc('month')->orderByDesc('id'); }
    public function maintenance() { return $this->hasMany(MaintenanceRecord::class)->latest('date'); }

    public function statusLabel(): string { return self::optionLabel('rental_statuses', $this->status); }

    public function isExpiringSoon(): bool
    {
        return $this->status === 'active' && $this->end_date && $this->end_date->between(today(), today()->addDays(30));
    }

    public function isExpired(): bool
    {
        return $this->status === 'active' && $this->end_date && $this->end_date->lt(today());
    }

    public function paidForMonth(string $month): float
    {
        return (float) $this->payments->where('month', $month)->sum('amount');
    }
}
