<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A titled private file (NID, signed agreement, deed ...) attached to a tenant, agreement or building */
class Document extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;

    /** documentable_type alias => model (registered as the morph map in AppServiceProvider) */
    public const OWNERS = ['tenant' => Tenant::class, 'lease' => Lease::class, 'building' => Building::class, 'property' => Property::class, 'land_lease' => LandLease::class];

    protected $fillable = ['documentable_type', 'documentable_id', 'title', 'disk', 'path', 'original_name', 'mime', 'size', 'uploaded_by'];

    protected static function booted(): void
    {
        static::deleted(fn (Document $d) => $d->path ? Storage::disk($d->disk)->delete($d->path) : null);
    }

    public function documentable() { return $this->morphTo()->withTrashed(); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function isImage(): bool { return str_starts_with((string) $this->mime, 'image/'); }

    public function icon(): string
    {
        return match (true) {
            $this->isImage() => 'bi-file-earmark-image text-success',
            str_contains((string) $this->mime, 'pdf') => 'bi-file-earmark-pdf text-danger',
            str_contains((string) $this->mime, 'word') => 'bi-file-earmark-word text-primary',
            str_contains((string) $this->mime, 'sheet') || str_contains((string) $this->mime, 'excel') => 'bi-file-earmark-excel text-success',
            default => 'bi-file-earmark-text',
        };
    }
}
