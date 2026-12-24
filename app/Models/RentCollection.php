<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Money received against a unit bill. Rows of one payment share a receipt_no (a payment can clear several months). */
class RentCollection extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    // not LogsActivity: a payment is logged once (rent_collected) by RentCollectionController

    protected $fillable = ['receipt_no', 'bill_id', 'lease_id', 'building_id', 'tenant_id', 'amount', 'paid_at', 'method', 'reference', 'note', 'collected_by'];

    protected $casts = ['amount' => 'float', 'paid_at' => 'date'];

    public function bill() { return $this->belongsTo(UnitBill::class, 'bill_id'); }
    public function lease() { return $this->belongsTo(Lease::class)->withTrashed(); }
    public function building() { return $this->belongsTo(Building::class)->withTrashed(); }
    public function tenant() { return $this->belongsTo(Tenant::class)->withTrashed(); }
    public function collector() { return $this->belongsTo(User::class, 'collected_by'); }

    public function methodLabel(): string { return opt_label('payment_methods', $this->method); }
    public function logLabel(): string { return $this->receipt_no . ' ' . money($this->amount); }
}
