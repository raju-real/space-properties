<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A tenant of a building unit (Building Management) */
class Tenant extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity;

    protected static string $codePrefix = 'TNT';

    protected $fillable = ['name', 'mobile', 'alt_mobile', 'email', 'nid', 'occupation', 'family_members', 'present_address', 'permanent_address',
        'emergency_name', 'emergency_mobile', 'emergency_relation', 'notes', 'is_active', 'created_by'];

    protected $casts = ['is_active' => 'boolean'];

    public function leases() { return $this->hasMany(Lease::class)->latest('start_date'); }
    public function activeLeases() { return $this->hasMany(Lease::class)->where('status', 'active'); }
    public function bills() { return $this->hasMany(UnitBill::class); }
    public function collections() { return $this->hasMany(RentCollection::class)->latest('paid_at')->latest('id'); }
    /** Permanent delete (recycle bin): the database removes the agreements, bills and receipts; remove the document files too */
    protected static function booted(): void
    {
        static::forceDeleting(function (self $t) {
            Document::whereIn('documentable_id', $t->leases()->withTrashed()->pluck('id'))->where('documentable_type', 'lease')->get()->each->delete();
            $t->documents()->get()->each->delete();
        });
    }

    public function documents() { return $this->morphMany(Document::class, 'documentable')->latest('id'); }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) return $q;

        return $q->where(fn ($w) => $w->where('code', 'like', "%$term%")->orWhere('name', 'like', "%$term%")
            ->orWhere('mobile', 'like', "%$term%")->orWhere('alt_mobile', 'like', "%$term%")->orWhere('nid', 'like', "%$term%"));
    }

    public function whatsappLink(?string $text = null): ?string
    {
        $n = Client::normalizePhone($this->mobile);

        return $n ? 'https://wa.me/88' . $n . ($text ? '?text=' . rawurlencode($text) : '') : null;
    }

    /** Unpaid total of all bills */
    public function dueTotal(): float
    {
        return (float) $this->bills()->whereColumn('paid', '<', 'amount')->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d');
    }
}
