<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels, VisibleToUser;

    protected static string $codePrefix = 'CLT';

    protected $fillable = [
        'name', 'mobile', 'whatsapp', 'email', 'type', 'budget_min', 'budget_max', 'preferred_location',
        'preferred_property_type', 'address', 'source', 'registered_at', 'notes', 'assigned_to', 'created_by',
    ];

    protected $casts = ['registered_at' => 'date', 'budget_min' => 'float', 'budget_max' => 'float'];

    public function requirements() { return $this->hasMany(Requirement::class)->latest(); }
    public function inquiries() { return $this->hasMany(Inquiry::class)->latest('inquiry_at'); }
    public function leads() { return $this->hasMany(Lead::class)->latest(); }
    public function followUps() { return $this->hasMany(FollowUp::class)->latest('follow_up_at'); }
    public function siteVisits() { return $this->hasMany(SiteVisit::class)->latest('visit_at'); }
    public function bookings() { return $this->hasMany(Booking::class)->latest('booking_date'); }
    public function payments() { return $this->hasMany(Payment::class)->latest('paid_at'); }
    public function rentals() { return $this->hasMany(Rental::class, 'tenant_id'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to')->withTrashed(); }
    public function creator() { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) return $q;
        return $q->where(function ($q) use ($term) {
            $q->where('code', 'like', "%$term%")->orWhere('name', 'like', "%$term%")
              ->orWhere('mobile', 'like', "%$term%")->orWhere('whatsapp', 'like', "%$term%")
              ->orWhere('email', 'like', "%$term%")->orWhere('preferred_location', 'like', "%$term%");
        });
    }

    /** Keep only digits and drop the 880 country code so duplicates are detected reliably */
    public static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) return null;
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '880')) $digits = substr($digits, 2);

        return $digits ?: null;
    }

    /** Possible duplicate clients by mobile / WhatsApp number (matches on the last 10 digits) */
    public static function findDuplicates(?string $mobile, ?string $whatsapp = null, ?int $exceptId = null)
    {
        $numbers = array_filter(array_unique([self::normalizePhone($mobile), self::normalizePhone($whatsapp)]));
        $numbers = array_filter($numbers, fn ($n) => strlen($n) >= 6);
        if (! $numbers) return collect();

        return static::query()
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where(function ($q) use ($numbers) {
                foreach ($numbers as $n) {
                    $tail = substr($n, -10);
                    $q->orWhere('mobile', 'like', "%$tail")->orWhere('whatsapp', 'like', "%$tail");
                }
            })->get();
    }

    public function typeLabel(): string { return self::optionLabel('client_types', $this->type); }
    public function sourceLabel(): string { return self::optionLabel('sources', $this->source); }

    public function whatsappLink(?string $text = null): ?string
    {
        $n = self::normalizePhone($this->whatsapp ?: $this->mobile);

        return $n ? 'https://wa.me/88' . $n . ($text ? '?text=' . rawurlencode($text) : '') : null;
    }

    public function budgetLabel(): string
    {
        if (! $this->budget_min && ! $this->budget_max) return '-';

        return money($this->budget_min ?: 0) . ' - ' . money($this->budget_max ?: 0);
    }

    /** "Name (mobile)" label for dropdowns */
    public function selectLabel(): string
    {
        return $this->code . ' - ' . $this->name . ' (' . $this->mobile . ')';
    }
}
