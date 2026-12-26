<?php

namespace App\Models;

use App\Models\Concerns\HasCode;
use App\Models\Concerns\Labels;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Property extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use SoftDeletes, HasCode, LogsActivity, Labels, VisibleToUser;

    /** Used only when the property type has no short code */
    protected static string $codePrefix = 'P';

    protected $fillable = [
        'code', 'title', 'type', 'purpose', 'location', 'city', 'address', 'size', 'size_unit', 'price', 'price_negotiable',
        'owner_name', 'owner_mobile', 'road_width', 'facing', 'floor_no', 'flat_no', 'bedrooms', 'bathrooms',
        'description', 'commission_type', 'commission_value', 'commission_note', 'status', 'is_active',
        'is_featured', 'assigned_to', 'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean', 'is_featured' => 'boolean', 'price_negotiable' => 'boolean',
        'size' => 'float', 'price' => 'float', 'commission_value' => 'float',
    ];

    // Relations
    public function media() { return $this->hasMany(PropertyMedia::class)->orderBy('sort')->orderBy('id'); }
    public function photos() { return $this->hasMany(PropertyMedia::class)->where('type', 'photo')->orderBy('sort')->orderBy('id'); }
    public function videos() { return $this->hasMany(PropertyMedia::class)->where('type', 'video')->orderBy('sort')->orderBy('id'); }
    /** Titled private documents (documents table, owner type "property") */
    public function documents() { return $this->morphMany(Document::class, 'documentable')->latest('id'); }
    public function coverPhoto() { return $this->hasOne(PropertyMedia::class)->where('type', 'photo')->orderBy('sort')->orderBy('id'); }
    public function inquiries() { return $this->hasMany(Inquiry::class); }
    public function leads() { return $this->hasMany(Lead::class); }
    public function siteVisits() { return $this->hasMany(SiteVisit::class); }
    public function bookings() { return $this->hasMany(Booking::class); }
    public function rentals() { return $this->hasMany(Rental::class); }
    public function buildings() { return $this->hasMany(Building::class); }
    public function activeRental() { return $this->hasOne(Rental::class)->where('status', 'active')->latestOfMany(); }
    public function landLeases() { return $this->hasMany(LandLease::class)->latest('start_date'); }

    /** Let out (a running rental or land lease) => status "rented"; free again => back to "available" */
    public function syncOccupancy(): void
    {
        $occupied = $this->rentals()->where('status', 'active')->exists() || $this->landLeases()->where('status', 'active')->exists();
        if ($occupied && $this->status !== 'rented') {
            $this->update(['status' => 'rented']);
        } elseif (! $occupied && $this->status === 'rented') {
            $this->update(['status' => 'available']);
        }
    }
    public function maintenance() { return $this->hasMany(MaintenanceRecord::class); }
    public function commissions() { return $this->hasMany(Commission::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to')->withTrashed(); }
    public function creator() { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }

    // Scopes
    public function scopeActive($q) { return $q->where('is_active', true); }

    /** What the public website shows: active listings that are still on the market */
    public function scopePublished($q) { return $q->where('is_active', true)->whereIn('status', ['available', 'on_hold']); }

    /** A property taken off the featured list loses its place there; featured again, it starts at the top as new. */
    protected static function booted(): void
    {
        static::saving(function (Property $p) {
            if ($p->isDirty('is_featured') && ! $p->is_featured) $p->featured_sort = null;
        });
        // a permanent delete also removes the files: thumbnail, photos, videos and documents
        static::forceDeleting(function (Property $p) {
            $p->deleteThumbnailFile();
            $p->media()->get()->each->delete();
            $p->documents()->get()->each->delete();
        });
    }

    /** Home page featured section (Website Order -> Featured). Not yet arranged first, newest first; then the arranged order. */
    public function scopeFeaturedOrder($q) { return $q->orderByRaw('featured_sort IS NOT NULL')->orderBy('featured_sort')->orderByDesc('created_at')->orderByDesc('id'); }

    /** Order chosen in Properties -> Website Order. Not yet arranged (NULL) comes first: featured, then newest (the automatic order). */
    public function scopeWebsiteOrder($q) { return $q->orderByRaw('website_sort IS NOT NULL')->orderBy('website_sort')->orderByDesc('is_featured')->orderByDesc('created_at')->orderByDesc('id'); }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) return $q;
        return $q->where(function ($q) use ($term) {
            $q->where('code', 'like', "%$term%")->orWhere('title', 'like', "%$term%")
              ->orWhere('location', 'like', "%$term%")->orWhere('address', 'like', "%$term%")
              ->orWhere('city', 'like', "%$term%")
              ->orWhere('owner_name', 'like', "%$term%")->orWhere('owner_mobile', 'like', "%$term%");
        });
    }

    // Helpers
    /** Private documents: Super Admin, Manager and the staff member this property is assigned to */
    public function canViewDocuments(?User $user): bool
    {
        if (! $user) return false;
        if (in_array($user->role, config('crm.document_roles', ['super_admin', 'manager']), true)) return true;

        return $this->assigned_to && (int) $this->assigned_to === (int) $user->id;
    }

    public function typeLabel(): string { return self::optionLabel('property_types', $this->type); }
    public function statusLabel(): string { return self::optionLabel('property_statuses', $this->status); }
    public function purposeLabel(): string { return self::optionLabel('property_purposes', $this->purpose); }

    public function sizeLabel(): string
    {
        return $this->size ? num($this->size) . ' ' . self::optionLabel('size_units', $this->size_unit) : '-';
    }

    /** Title suggestions for the "add more" document rows */
    public static function documentTitles(): array
    {
        return [__('Deed (Dolil)'), __('Khatian'), __('Mutation (Namjari)'), __('DCR'), __('Land development tax receipt'), __('Holding tax receipt'),
            __('Power of attorney'), __('Approved building plan'), __('Allotment letter'), __('Sale agreement'), __('Owner NID card'), __('Utility bill')];
    }

    /** Thumbnail: an image or a video on the public uploads disk; the website shows it first */
    public function hasThumbnail(): bool { return (bool) $this->thumbnail; }
    public function thumbnailIsVideo(): bool { return $this->thumbnail && $this->thumbnail_type === 'video'; }
    public function thumbnailUrl(): ?string { return $this->thumbnail ? asset('uploads/' . $this->thumbnail) : null; }

    public function deleteThumbnailFile(): void
    {
        if ($this->thumbnail) \Illuminate\Support\Facades\Storage::disk('uploads')->delete($this->thumbnail);
    }

    /** An image for places that need a picture (img tags, link previews): image thumbnail, else the first photo, else a placeholder */
    public function coverUrl(): string
    {
        if ($this->thumbnail && $this->thumbnail_type === 'image') return $this->thumbnailUrl();
        $cover = $this->relationLoaded('coverPhoto') ? $this->coverPhoto : $this->coverPhoto()->first();

        return $cover ? $cover->url() : asset('assets/img/property-placeholder.svg');
    }

    /** Expected commission (money) based on the property's commission info */
    public function expectedCommission(): float
    {
        if (! $this->commission_value) return 0;

        return $this->commission_type === 'percent'
            ? round(($this->price ?? 0) * $this->commission_value / 100, 2)
            : (float) $this->commission_value;
    }

    public function commissionLabel(): string
    {
        if (! $this->commission_value) return '-';

        return $this->commission_type === 'percent'
            ? num($this->commission_value) . '% (' . money($this->expectedCommission()) . ')'
            : money($this->commission_value);
    }

    /**
     * Property ID built from the type's short code and the record number: F-00012 (Flat), L-00012 (Land).
     * The admin may type another ID; if a hand-typed ID already holds this one, a suffix keeps it unique.
     */
    public function autoCode(?string $type = null): string
    {
        $base = $this->codeBase($type);
        $code = $base;
        for ($n = 2; static::withTrashed()->where('code', $code)->where('id', '!=', $this->id)->exists(); $n++) $code = $base . '-' . $n;

        return $code;
    }

    /** The record number the next new property will most likely get (shown in the form before saving) */
    public static function nextId(): int
    {
        $ai = \Illuminate\Support\Facades\DB::selectOne("SELECT AUTO_INCREMENT AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'properties'");

        return max((int) ($ai->n ?? 0), (int) static::withTrashed()->max('id') + 1);
    }

    /** True when the ID is still the automatic one for the given type (so a type change may rebuild it) */
    public function hasAutoCode(?string $type = null): bool
    {
        return $this->code !== null && preg_match('/^' . preg_quote($this->codeBase($type), '/') . '(-\d+)?$/', $this->code) === 1;
    }

    private function codeBase(?string $type): string
    {
        return (opt_code('property_types', $type ?? $this->type) ?: static::$codePrefix) . '-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
