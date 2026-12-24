<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels;

    protected static string $codePrefix = 'RCPT';

    protected $fillable = ['booking_id', 'client_id', 'amount', 'method', 'purpose', 'paid_at', 'reference', 'note', 'received_by', 'created_by'];

    protected $casts = ['paid_at' => 'date', 'amount' => 'float'];

    public function booking() { return $this->belongsTo(Booking::class)->withTrashed(); }
    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function receiver() { return $this->belongsTo(User::class, 'received_by')->withTrashed(); }

    public function logLabel(): string { return $this->code . ' ' . money($this->amount); }

    public function methodLabel(): string { return self::optionLabel('payment_methods', $this->method); }
    public function purposeLabel(): string { return self::optionLabel('payment_purposes', $this->purpose); }
}
