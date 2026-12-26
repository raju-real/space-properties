<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Money received against a land bill. Rows of one payment share a receipt_no (a payment can clear several periods). */
class LandCollection extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    // not LogsActivity: a payment is logged once (land_rent_collected) by LandCollectionController

    protected $fillable = ['receipt_no', 'bill_id', 'land_lease_id', 'property_id', 'client_id', 'amount', 'paid_at', 'method', 'reference', 'note', 'collected_by'];

    protected $casts = ['amount' => 'float', 'paid_at' => 'date'];

    public function bill() { return $this->belongsTo(LandBill::class, 'bill_id'); }
    public function lease() { return $this->belongsTo(LandLease::class, 'land_lease_id')->withTrashed(); }
    public function property() { return $this->belongsTo(Property::class)->withTrashed(); }
    public function client() { return $this->belongsTo(Client::class)->withTrashed(); }
    public function collector() { return $this->belongsTo(User::class, 'collected_by'); }

    public function methodLabel(): string { return opt_label('payment_methods', $this->method); }
    public function logLabel(): string { return $this->receipt_no . ' ' . money($this->amount); }
}
