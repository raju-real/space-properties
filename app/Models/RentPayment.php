<?php

namespace App\Models;

use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class RentPayment extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use LogsActivity, Labels;

    protected $fillable = ['rental_id', 'month', 'amount', 'paid_at', 'method', 'note', 'created_by'];

    protected $casts = ['paid_at' => 'date', 'amount' => 'float'];

    public function rental() { return $this->belongsTo(Rental::class)->withTrashed(); }

    public function logLabel(): string { return $this->unique_id . ' ' . $this->month . ' ' . money($this->amount); }

    public function methodLabel(): string { return self::optionLabel('payment_methods', $this->method); }
}
